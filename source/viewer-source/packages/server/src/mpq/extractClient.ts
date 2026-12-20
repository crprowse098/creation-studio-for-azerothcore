import { mkdir, readdir, writeFile, readFile, rename, stat, lstat, realpath } from "node:fs/promises";
import { dirname, join, resolve } from "node:path";
import { archiveChain } from "./chain.js";
import { MpqArchive, UnsupportedCompression, type MpqFile } from "./Archive.js";

export interface ExtractOptions {
	/** Client install root: the folder holding `Data`. */
	clientDir: string;
	/** Where the extracted tree goes; the base archives' contents land in it, the locale ones in `<locale>`. */
	outDir: string;
	/** Four-letter locale. Detected from the archives in `Data` when omitted. */
	locale?: string;
	/** How many files to read at once from one archive. */
	concurrency?: number;
	checkpoint?: boolean;
	onProgress?: (progress: ExtractProgress) => void;
}

export interface ExtractProgress {
	archive: string;
	/** Position of the archive in the chain, 1-based. */
	index: number;
	total: number;
	/** Whether this archive is done, as opposed to a report from part-way through it. */
	finished: boolean;
	written: number;
	bytes: number;
}

export interface ExtractResult {
	locale: string;
	archives: string[];
	written: number;
	bytes: number;
	/** Paths a higher-priority archive already supplied. */
	shadowed: number;
	/** Paths a patch archive deletes, so no archive below it may supply them. */
	deleted: number;
	/** Files left out, keyed by why: one entry per reason with a few example paths. */
	skipped: Map<string, { count: number; examples: string[] }>;
}

const PROGRESS_EVERY = 2000;

/**
 * Extracts a client's archives into `outDir`: the base archives' contents at its root and the locale
 * ones under `<locale>`, which is how the client addresses them from inside `Data`.
 *
 * Archives are walked highest priority first and the first archive to claim a path wins, so a file
 * patched late in the client's life replaces the original rather than the other way round. That
 * ordering is the whole point of the tool: an extract built in archive-file order quietly serves
 * pre-patch models, which looks like a renderer bug rather than stale data.
 */
export async function extractClient(options: ExtractOptions): Promise<ExtractResult> {
	// Writing at the client's own root would scatter extracted files among the archives.
	if (resolve(options.clientDir) === resolve(options.outDir))
		throw new Error(`The output directory must not be the client install itself (${resolve(options.outDir)})`);

	const dataDir = join(options.clientDir, "Data");
	const locale = options.locale ?? (await detectLocale(dataDir));
	const chain = await archiveChain(dataDir, locale);
	if (chain.length === 0) throw new Error(`No MPQ archives found in ${dataDir}`);

	const claimed = new Set<string>();
	const limit = options.concurrency ?? 8;
	if (!Number.isInteger(limit) || limit < 1) throw new Error("Invalid concurrency");
	const fingerprint = JSON.stringify(await Promise.all(chain.map(async e => {
		const st = await stat(e.path);
		const a = await MpqArchive.open(e.path);
		try { await a.listFiles(); } finally { await a.close(); }
		return [await realpath(e.path), e.outDir, st.size, st.mtimeMs];
	})));
	const statePath = resolve(options.outDir) + ".mpq-checkpoint.json";
	let completed = 0;
	const madeDirs = new Set<string>();
	const skipped = new Map<string, { count: number; examples: string[] }>();
	const result: ExtractResult = {
		locale,
		archives: chain.map((e) => e.path),
		written: 0,
		bytes: 0,
		shadowed: 0,
		deleted: 0,
		skipped,
	};

	if (options.checkpoint) {
		const output = await lstat(options.outDir).catch(e => { if (e.code === "ENOENT") return null; throw e; });
		if (output && (!output.isDirectory() || output.isSymbolicLink())) throw new Error("Invalid output directory");
		const raw = await readFile(statePath, "utf8").catch(e => { if (e.code === "ENOENT") return null; throw e; });
		if (raw !== null) {
			const state = JSON.parse(raw);
			if (!output || state.version !== 1 || state.fingerprint !== fingerprint || state.locale !== locale || state.out !== resolve(options.outDir) || !Number.isInteger(state.completed) || state.completed < 0 || state.completed > chain.length) throw new Error("Checkpoint does not match source or output; preserve files and inspect before restarting");
			completed = state.completed;
			for (const key of state.claimed as string[]) claimed.add(key);
			for (const [key, value] of state.skipped as [string, {count:number; examples:string[]}][]) skipped.set(key,value);
			for (const key of ["written","bytes","shadowed","deleted"] as const) result[key] = state[key];
		} else {
			if (output && (await readdir(options.outDir)).length) throw new Error("Existing output has no checkpoint; use a fresh directory");
			await mkdir(options.outDir,{recursive:true});
		}
	}
	const save = async (count: number) => {
		if (!options.checkpoint) return;
		await writeFile(statePath + ".tmp", JSON.stringify({version:1,fingerprint,locale,out:resolve(options.outDir),completed:count,claimed:[...claimed],skipped:[...skipped],written:result.written,bytes:result.bytes,shadowed:result.shadowed,deleted:result.deleted}), {mode:0o600});
		await rename(statePath + ".tmp", statePath);
	};
	if (options.checkpoint && completed === 0) await save(0);
	// One report before any work, so a caller's progress display knows the chain length up front.
	options.onProgress?.({ archive: "", index: completed, total: chain.length, finished: true, written: result.written, bytes: result.bytes });

	const note = (reason: string, path: string) => {
		const seen = skipped.get(reason) ?? { count: 0, examples: [] };
		seen.count++;
		if (seen.examples.length < 5) seen.examples.push(path);
		skipped.set(reason, seen);
	};

	for (const [index, entry] of chain.entries()) {
		if (index < completed) continue;
		const archive = await MpqArchive.open(entry.path);
		try {
			const files = await archive.listFiles();
			if (files.length === 0) note("no (listfile)", entry.path);
			// Claim every path first: a delete marker must shadow lower archives even though the
			// sibling files around it are still being written.
			const mine: MpqFile[] = [];
			for (const file of files) {
				const key = file.name.replace(/\\/g, "/").toLowerCase();
				if (claimed.has(key)) {
					result.shadowed++;
					continue;
				}
				if (file.name.startsWith("(")) continue; // the archive's own index and attributes
				claimed.add(key);
				if (file.deleted) {
					result.deleted++;
					continue;
				}
				mine.push(file);
			}

			let done = 0;
			await pool(mine, limit, async (file) => {
				const relative = file.name.replace(/\\/g, "/");
				if (!safeRelativePath(relative)) {
					note("unsafe path", file.name);
					return;
				}
				let data: Buffer | null;
				try {
					data = await archive.read(file.name);
				} catch (e) {
					note(e instanceof UnsupportedCompression ? e.message : `read failed: ${describe(e)}`, file.name);
					return;
				}
				if (!data) return;
				const target = join(options.outDir, entry.outDir, ...relative.split("/"));
				const dir = dirname(target);
				if (!madeDirs.has(dir)) {
					await mkdir(dir, { recursive: true });
					madeDirs.add(dir);
				}
				await writeFile(target, data);
				result.written++;
				result.bytes += data.length;
				if (++done % PROGRESS_EVERY === 0) {
					options.onProgress?.({
						archive: entry.path,
						index: index + 1,
						total: chain.length,
						finished: false,
						written: result.written,
						bytes: result.bytes,
					});
				}
			});
		} finally {
			await archive.close();
		}
		await save(index + 1);
		options.onProgress?.({archive:entry.path,index:index+1,total:chain.length,finished:true,written:result.written,bytes:result.bytes});
	}
	return result;
}

/** The locale whose archives sit in `Data/<locale>`; the first one found, alphabetically. */
export async function detectLocale(dataDir: string): Promise<string> {
	const names = await readdir(dataDir).catch(() => []);
	for (const name of names.filter((n) => /^[a-z]{4}$/i.test(n)).sort()) {
		const inside = await readdir(join(dataDir, name)).catch(() => []);
		if (inside.some((n) => n.toLowerCase() === `locale-${name.toLowerCase()}.mpq`)) return name;
	}
	throw new Error(`No locale directory with a locale-<locale>.MPQ found in ${dataDir}`);
}

/** Keeps an archive path inside the output tree: no absolute paths, no climbing out. */
function safeRelativePath(relative: string): boolean {
	if (relative.length === 0 || relative.startsWith("/") || /^[a-z]:/i.test(relative)) return false;
	return !relative.split("/").some((part) => part === ".." || part === "." || part === "");
}

/** Runs `task` over `items` with at most `limit` in flight. */
async function pool<T>(items: readonly T[], limit: number, task: (item: T) => Promise<void>): Promise<void> {
	let next = 0;
	const workers = Array.from({ length: Math.min(limit, items.length) }, async () => {
		while (next < items.length) await task(items[next++]);
	});
	const settled = await Promise.allSettled(workers);
	for (const item of settled) if (item.status === "rejected") throw item.reason;
}

function describe(e: unknown): string {
	return e instanceof Error ? e.message : String(e);
}
