// Prints the gzipped size of the front-end bundle (engine + loader).
// Budget 15 KB, hard cap 20 KB (plan 001). Exit 1 over the cap.
import { readFileSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
const f = new URL('../assets/js/pxfe.min.js', import.meta.url);
const raw = readFileSync(f);
const kb = gzipSync(raw, { level: 9 }).length / 1024;
console.log(`pxfe.min.js: ${(raw.length / 1024).toFixed(1)} KB raw, ${kb.toFixed(2)} KB gzipped (budget 15, cap 20)`);
process.exit(kb > 20 ? 1 : 0);
