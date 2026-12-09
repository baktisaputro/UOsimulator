// Bundel uo-core untuk simulator web: IIFE dengan global `UOCore`, diminifikasi.
// Hasil di-commit (apps/uo-simulator/uo-core.js) agar server & deploy tidak butuh Node.
// `node build.mjs --check` gagal bila hasil commit tidak sama dengan sumber (dipakai CI).
import { build } from 'esbuild';
import fs from 'node:fs';
import path from 'node:path';

const here = path.dirname(new URL(import.meta.url).pathname);
const out = path.join(here, '../../apps/uo-simulator/uo-core.js');
const r = await build({
  entryPoints: [path.join(here, 'src/index.ts')], bundle: true, format: 'iife', globalName: 'UOCore',
  target: ['es2019'], minify: true, write: false, legalComments: 'none', charset: 'utf8',
  banner: { js: '/* uo-core: dibangun dari packages/uo-core (node packages/uo-core/build.mjs). Jangan disunting langsung. */' },
});
const code = r.outputFiles[0].text;
if (process.argv.includes('--check')) {
  const cur = fs.existsSync(out) ? fs.readFileSync(out, 'utf8') : '';
  if (cur !== code) { console.error('uo-core.js tidak mutakhir. Jalankan: node packages/uo-core/build.mjs'); process.exit(1); }
  console.log('uo-core.js mutakhir', code.length, 'B');
} else {
  fs.writeFileSync(out, code);
  console.log('ditulis', path.relative(process.cwd(), out), code.length, 'B');
}
