import { execFileSync } from 'node:child_process';
import { readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { resolve, dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const { transform } = require('lightningcss');

const __dirname = dirname(fileURLToPath(import.meta.url));
const root = resolve(__dirname, '..');
const cssDir = resolve(root, 'assets/css');
const jsDir = resolve(root, 'assets/js');

const SKIP_JS = new Set(['admin-options.js']);

function minifyJsSafe(source) {
  const out = [];
  const len = source.length;
  let i = 0;
  let canStartRegex = true;
  const tplBraceStack = [];

  const isIdentChar = (ch) => /[A-Za-z0-9_$]/.test(ch);
  const regexPrevKeywords = new Set([
    'return', 'throw', 'case', 'delete', 'void', 'typeof', 'in', 'instanceof', 'new', 'else', 'do', 'yield', 'await'
  ]);

  let pendingSpace = false;
  let pendingNewline = false;
  let lineHasCode = false;
  let wordBuf = '';

  const flushWhitespace = () => {
    if (pendingNewline) {
      if (out.length && out[out.length - 1] !== '\n') {
        out.push('\n');
      }
      pendingNewline = false;
      pendingSpace = false;
      lineHasCode = false;
    } else if (pendingSpace && lineHasCode) {
      out.push(' ');
      pendingSpace = false;
    } else {
      pendingSpace = false;
    }
  };

  while (i < len) {
    const ch = source[i];
    const next = i + 1 < len ? source[i + 1] : '';

    // Line comment
    if (ch === '/' && next === '/') {
      i += 2;
      while (i < len && source[i] !== '\n') i++;
      if (lineHasCode) pendingNewline = true;
      continue;
    }

    // Block comment
    if (ch === '/' && next === '*') {
      i += 2;
      let hadNewline = false;
      while (i < len && !(source[i] === '*' && source[i + 1] === '/')) {
        if (source[i] === '\n') hadNewline = true;
        i++;
      }
      i += 2;
      if (hadNewline && lineHasCode) pendingNewline = true;
      else if (lineHasCode) pendingSpace = true;
      continue;
    }

    // Horizontal whitespace
    if (ch === ' ' || ch === '\t' || ch === '\r') {
      if (lineHasCode) pendingSpace = true;
      i++;
      continue;
    }

    // Newline (preserved safely between lines of code to eliminate ASI issues)
    if (ch === '\n') {
      if (lineHasCode) pendingNewline = true;
      i++;
      continue;
    }

    // Quoted strings ('...' / "...")
    if (ch === "'" || ch === '"') {
      flushWhitespace();
      const quote = ch;
      let lit = ch;
      i++;
      while (i < len) {
        const c = source[i];
        lit += c;
        i++;
        if (c === '\\' && i < len) {
          lit += source[i];
          i++;
        } else if (c === quote) {
          break;
        }
      }
      out.push(lit);
      lineHasCode = true;
      wordBuf = '';
      canStartRegex = false;
      continue;
    }

    // Template literal (`...${...}...`)
    if (ch === '`' || (tplBraceStack.length && ch === '}' && tplBraceStack[tplBraceStack.length - 1] === 0)) {
      if (ch === '`') {
        flushWhitespace();
      } else {
        // Closing `}` returns to template literal body
        tplBraceStack.pop();
        pendingSpace = false;
        pendingNewline = false;
      }
      let seg = ch;
      i++;
      let enteredExpr = false;
      while (i < len) {
        const c = source[i];
        if (c === '\\' && i + 1 < len) {
          seg += c + source[i + 1];
          i += 2;
          continue;
        }
        if (c === '$' && i + 1 < len && source[i + 1] === '{') {
          seg += '${';
          i += 2;
          tplBraceStack.push(0);
          enteredExpr = true;
          break;
        }
        seg += c;
        i++;
        if (c === '`') break;
      }
      out.push(seg);
      lineHasCode = true;
      wordBuf = '';
      canStartRegex = enteredExpr;
      continue;
    }

    // Regex literal (/pattern/flags)
    if (ch === '/' && canStartRegex) {
      flushWhitespace();
      let re = '/';
      i++;
      let inClass = false;
      while (i < len) {
        const c = source[i];
        re += c;
        i++;
        if (c === '\\' && i < len) {
          re += source[i];
          i++;
        } else if (c === '[' && !inClass) {
          inClass = true;
        } else if (c === ']' && inClass) {
          inClass = false;
        } else if (c === '/' && !inClass) {
          break;
        } else if (c === '\n') {
          break;
        }
      }
      while (i < len && /[a-z]/i.test(source[i])) {
        re += source[i];
        i++;
      }
      out.push(re);
      lineHasCode = true;
      wordBuf = '';
      canStartRegex = false;
      continue;
    }

    flushWhitespace();

    if (tplBraceStack.length && ch === '{') {
      tplBraceStack[tplBraceStack.length - 1]++;
    } else if (tplBraceStack.length && ch === '}' && tplBraceStack[tplBraceStack.length - 1] > 0) {
      tplBraceStack[tplBraceStack.length - 1]--;
    }

    out.push(ch);
    lineHasCode = true;
    i++;

    if (isIdentChar(ch)) {
      wordBuf += ch;
      canStartRegex = false;
    } else {
      if (wordBuf && regexPrevKeywords.has(wordBuf)) {
        canStartRegex = true;
      } else if (ch === ')' || ch === ']' || ch === '}') {
        // Post-paren `if (...) /re/` or post-expr division
        canStartRegex = false;
        if (wordBuf === '' && ch === ')') {
          // Conservative: allow regex only when not clearly division; `node --check` verifies syntax
        }
      } else {
        canStartRegex = !/[)\]]/.test(ch);
      }
      wordBuf = '';
    }
  }

  return out.join('').trim() + '\n';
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

// 3. Minify frontend JS files in assets/js/*.js -> *.min.js & verify syntax with node --check
let jsSaved = 0;
for (const file of readdirSync(jsDir).sort()) {
  if (!file.endsWith('.js') || file.endsWith('.min.js') || SKIP_JS.has(file)) continue;
  const fullPath = join(jsDir, file);
  const minPath = join(jsDir, file.replace(/\.js$/, '.min.js'));
  const raw = readFileSync(fullPath, 'utf8');
  const min = minifyJsSafe(raw);
  writeFileSync(minPath, min, 'utf8');
  execFileSync(process.execPath, ['--check', minPath], { stdio: 'inherit' });
  const rawBytes = Buffer.byteLength(raw, 'utf8');
  const minBytes = Buffer.byteLength(min, 'utf8');
  const delta = rawBytes - minBytes;
  jsSaved += delta;
  console.log(`JS  ${file} (${rawBytes} B) -> ${file.replace(/\.js$/, '.min.js')} (${minBytes} B, -${Math.round((delta / Math.max(1, rawBytes)) * 100)}%)`);
}

console.log(`Total minified savings: CSS -${cssSaved} B, JS -${jsSaved} B`);
