import { stat, realpath, readFile } from 'node:fs/promises';
import { join } from 'node:path';
import { archiveChain } from './chain.js';
import { MpqArchive } from './Archive.js';
const [client, locale, checkpoint] = process.argv.slice(2);
if (!client || !locale) throw new Error('Client and locale required');
const chain = await archiveChain(join(client,'Data'),locale);
if (!chain.length) throw new Error('Empty archive chain');
if (checkpoint) {
 const saved=JSON.parse(await readFile(checkpoint,'utf8'));
 const fingerprint=JSON.stringify(await Promise.all(chain.map(async e=>{const st=await stat(e.path);return [await realpath(e.path),e.outDir,st.size,st.mtimeMs]})));
 if(saved.fingerprint!==fingerprint) throw new Error('Existing extraction archive chain differs; preserve assets and inspect');
}
for (const entry of chain) {
 const archive = await MpqArchive.open(entry.path);
 try { await archive.listFiles(); } finally { await archive.close(); }
 console.log('MPQ validated: '+entry.path);
}
