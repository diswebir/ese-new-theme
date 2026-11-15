#!/usr/bin/env node
/**
 * PHP syntax linter for the erfansanat-pro theme.
 *
 * Parses every .php file in the theme with the pure-JavaScript `php-parser`
 * (no PHP binary required) and reports syntax errors with file + line. This is
 * what CI and `npm run check` use to guarantee the theme ships parse-clean.
 *
 * Usage:
 *   node ./tools/lint-php.mjs            # lint the whole theme
 *   node ./tools/lint-php.mjs inc inc/Core   # lint specific paths
 */

import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { dirname } from 'node:path';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');

const SKIP_DIRS = new Set(['.cache', 'node_modules', '.git', 'vendor', 'dist', 'build', '.idea', '.vscode']);

/** Collect .php files recursively. */
function collectPhpFiles(target) {
	const stat = statSync(target, { throwIfNoEntry: false });
	if (!stat) {
		return [];
	}

	if (stat.isFile()) {
		return target.endsWith('.php') ? [target] : [];
	}

	const files = [];
	for (const entry of readdirSync(target, { withFileTypes: true })) {
		if (entry.isDirectory()) {
			if (SKIP_DIRS.has(entry.name)) {
				continue;
			}
			files.push(...collectPhpFiles(join(target, entry.name)));
		} else if (entry.isFile() && entry.name.endsWith('.php')) {
			files.push(join(target, entry.name));
		}
	}

	return files;
}

const { default: PhpParser } = await import('php-parser');

const parser = new PhpParser({
	parser: { extractDoc: true, suppressErrors: false },
	ast: { withPositions: true },
	lexer: { all_tokens: true, comment_tokens: true, mode: 'php' },
});

const targets = process.argv.slice(2);
const roots = (targets.length > 0 ? targets : ['.']).map((p) => join(ROOT, p));

const files = [...new Set(roots.flatMap(collectPhpFiles))].sort();

if (files.length === 0) {
	console.error('lint-php: no .php files found for the given targets.');
	process.exit(1);
}

let failures = 0;

for (const file of files) {
	const rel = relative(ROOT, file);
	const code = readFileSync(file, 'utf8');

	try {
		parser.parseCode(code, rel);
	} catch (error) {
		failures += 1;
		const line = error?.loc?.start?.line ?? '?';
		console.error(`✗ ${rel}:${line} — ${error?.message ?? String(error)}`);
	}
}

if (failures > 0) {
	console.error(`\nlint-php: ${failures} of ${files.length} file(s) failed to parse.`);
	process.exit(1);
}

console.log(`lint-php: ${files.length} file(s) parsed cleanly.`);
