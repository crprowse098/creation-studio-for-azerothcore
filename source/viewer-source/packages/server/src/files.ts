import { readdir, stat } from "node:fs/promises";
import { join } from "node:path";

/**
 * Resolves client paths (case-insensitive, `\` or `/`) against a list of root directories,
 * first match wins. Directory listings are cached for the process lifetime.
 */
export class FileResolver {
    private readonly dirs = new Map<
        string,
        Promise<Map<string, string[]>>
    >();

    constructor(readonly roots: string[]) {}

    async resolve(clientPath: string): Promise<string | null> {
        const parts = clientPath
            .replace(/\\/g, "/")
            .split("/")
            .filter(Boolean);

        if (
            parts.length === 0 ||
            parts.some((p) =>
                p === ".." ||
                p === "." ||
                p.includes("\0")
            )
        ) return null;

        for (const root of this.roots) {
            const result = await this.resolveParts(
                root, parts, 0
            );

            if (result !== null) return result;
        }

        return null;
    }

    private async resolveParts(
        dir: string,
        parts: string[],
        index: number
    ): Promise<string | null> {

        if (index === parts.length) {
            return (await stat(dir).catch(() => null))
                ?.isFile() ? dir : null;
        }

        const part = parts[index];
        const listing = await this.list(dir);
        const matches = listing.get(part.toLowerCase());

        if (!matches?.length) return null;

        // Prefer exact spelling, but search every matching
        // branch if the requested file is not found.
        const ordered = [...matches].sort((a, b) => {
            if (a === b) return 0;
            if (a === part) return -1;
            if (b === part) return 1;
            return a < b ? -1 : 1;
        });

        for (const name of ordered) {
            const result = await this.resolveParts(
                join(dir, name),
                parts,
                index + 1
            );

            if (result !== null) return result;
        }

        return null;
    }

    private list(
        dir: string
    ): Promise<Map<string, string[]>> {

        let p = this.dirs.get(dir);

        if (!p) {
            p = readdir(dir).then(
                (names) => {
                    const result =
                        new Map<string, string[]>();

                    for (const name of names) {
                        const key = name.toLowerCase();
                        const matches = result.get(key);

                        if (matches) {
                            matches.push(name);
                        } else {
                            result.set(key, [name]);
                        }
                    }

                    return result;
                },
                () => {
                    this.dirs.delete(dir);
                    return new Map<string, string[]>();
                }
            );

            this.dirs.set(dir, p);
        }

        return p;
    }
}

/** Locale folder names a 3.3.5a client ships. Matched by name because `Item` is four letters too. */
const LOCALES = new Set([
	"enus",
	"engb",
	"encn",
	"entw",
	"frfr",
	"dede",
	"eses",
	"esmx",
	"itit",
	"ptbr",
	"ptpt",
	"ruru",
	"kokr",
	"zhcn",
	"zhtw",
]);

/**
 * Default search order inside an extracted client: its locale folders first, then the root. A locale
 * archive outranks the base ones it overlaps, and the extractor already resolved the rest of the
 * precedence by writing each path once, so these roots are enough.
 */
export async function defaultRoots(clientDir: string): Promise<string[]> {
	const locales = (await readdir(clientDir, { withFileTypes: true }).catch(() => []))
		.filter((e) => e.isDirectory() && LOCALES.has(e.name.toLowerCase()))
		.map((e) => join(clientDir, e.name))
		.sort();
	return [...locales, clientDir];
}
