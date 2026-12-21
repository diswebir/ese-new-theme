import { execFileSync } from 'node:child_process';
import { readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { resolve, dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { transform } = require('lightningcss');
const esbuild = require('esbuild');

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = resolve(__dirname, '..');
const cssDir = resolve(root, 'assets/css');
const jsDir = resolve(root, 'assets/js');

const SKIP_JS = new Set();

function minifyJsWithEsbuild(source, filename) {
  const result = esbuild.transformSync(source, {
    loader: 'js',
    sourcefile: filename,
    minify: true,
    target: 'es2020',
    legalComments: 'none',
    charset: 'utf8',
  });
  return result.code.trimEnd() + '\n';
}

// 1. Rebuild main Tailwind stylesheet first
execFileSync(process.execPath, [resolve(root, 'scripts/build-css.mjs')], {
  cwd: root,
  stdio: 'inherit',
});

// 2. Minify all CSS files in assets/css/*.css -> *.min.css via lightningcss
let cssSaved = 0;
for (const file of readdirSync(cssDir).sort()) {
  if (!file.endsWith('.css') || file.endsWith('.min.css')) continue;
  const fullPath = join(cssDir, file);
  const minPath = join(cssDir, file.replace(/\.css$/, '.min.css'));
  const raw = readFileSync(fullPath);
  const res = transform({
    filename: file,
    code: raw,
    minify: true,
    errorRecovery: false,
  });
  writeFileSync(minPath, res.code);
  const delta = raw.length - res.code.length;
  cssSaved += delta;
  console.log(`CSS ${file} (${raw.length} B) -> ${file.replace(/\.css$/, '.min.css')} (${res.code.length} B, -${Math.round((delta / Math.max(1, raw.length)) * 100)}%)`);
}

// 3. Minify JS files in assets/js/*.js -> *.min.js via esbuild & verify syntax with node --check
let jsSaved = 0;
for (const file of readdirSync(jsDir).sort()) {
  if (!file.endsWith('.js') || file.endsWith('.min.js') || SKIP_JS.has(file)) continue;
  const fullPath = join(jsDir, file);
  const minPath = join(jsDir, file.replace(/\.js$/, '.min.js'));
  const raw = readFileSync(fullPath, 'utf8');
  const min = minifyJsWithEsbuild(raw, file);
  writeFileSync(minPath, min, 'utf8');
  execFileSync(process.execPath, ['--check', minPath], { stdio: 'inherit' });
  const rawBytes = Buffer.byteLength(raw, 'utf8');
  const minBytes = Buffer.byteLength(min, 'utf8');
  const delta = rawBytes - minBytes;
  jsSaved += delta;
  console.log(`JS  ${file} (${rawBytes} B) -> ${file.replace(/\.js$/, '.min.js')} (${minBytes} B, -${Math.round((delta / Math.max(1, rawBytes)) * 100)}%)`);
}

console.log(`Total minified savings: CSS -${cssSaved} B, JS -${jsSaved} B`);
