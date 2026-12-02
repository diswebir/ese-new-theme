import { execFileSync } from 'node:child_process';
import { readFileSync, writeFileSync } from 'node:fs';
import { resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = resolve(__dirname, '..');
const inputPath = resolve(root, 'assets/css/src/input.css');
const customPath = resolve(root, 'assets/css/src/custom-theme.css');
const outputPath = resolve(root, 'assets/css/styles.css');
const twCli = resolve(root, 'node_modules/@tailwindcss/cli/dist/index.mjs');

const compiledTw = execFileSync(process.execPath, [twCli, '-i', inputPath, '--minify'], {
  cwd: root,
  encoding: 'utf8',
  maxBuffer: 16 * 1024 * 1024,
});

const customCss = readFileSync(customPath, 'utf8');
const nextCss = `${compiledTw.trimEnd()}\n\n${customCss.trimStart()}`;

if (process.argv.includes('--check')) {
  const currentCss = readFileSync(outputPath, 'utf8');
  if (currentCss.replace(/\r\n/g, '\n') !== nextCss.replace(/\r\n/g, '\n')) {
    console.error('assets/css/styles.css is out of date. Run: npm run build:css');
    process.exit(1);
  }
  console.log('assets/css/styles.css is up to date.');
  process.exit(0);
}

writeFileSync(outputPath, nextCss, 'utf8');
console.log(`Built assets/css/styles.css (${Buffer.byteLength(nextCss, 'utf8')} bytes)`);
