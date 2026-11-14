#!/usr/bin/env node
/**
 * Erfan Sanat Pro — PHP syntax linter.
 *
 * Runs every PHP file of the theme through a real PHP 8.4 parser (php-wasm) via
 * token_get_all( ... , TOKEN_PARSE ), which throws a ParseError on invalid
 * syntax — the same class of diagnostics as `php -l` on the command line.
 *
 * Usage:
 *   node tools/php-lint.mjs                 # lint everything
 *   node tools/php-lint.mjs inc/ front-page.php
 *
 * Exit code is non-zero when at least one file fails to parse.
 */

import { readdirSync, readFileSync, statSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

const IGNORED_DIRS = new Set([
	'.git',
	'node_modules',
	'vendor',
	'.cache',
	'preview-dist',
	'dist',
	'build',
]);

const targets = process.argv.slice(2);

/** Recursively collect every *.php file below $dir. */
function collect(dir, found = []) {
	for (const entry of readdirSync(dir, { withFileTypes: true })) {
		if (entry.isDirectory()) {
			if (IGNORED_DIRS.has(entry.name)) {
				continue;
			}

			collect(path.join(dir, entry.name), found);
			continue;
		}

		if (entry.isFile() && entry.name.endsWith('.php')) {
			found.push(path.join(dir, entry.name));
		}
	}

	return found;
}

const files = new Set();

for (const target of targets.length ? targets : ['.']) {
	const resolved = path.resolve(ROOT, target);

	let stat;
	try {
		stat = statSync(resolved);
	} catch {
		console.error(`⚠  not found: ${target}`);
		continue;
	}

	if (stat.isDirectory()) {
		collect(resolved).forEach((file) => files.add(file));
	} else if (resolved.endsWith('.php')) {
		files.add(resolved);
	}
}

const list = [...files].sort();

if (!list.length) {
	console.error('No PHP files found.');
	process.exit(1);
}

const { PhpNode } = await import('php-wasm/PhpNode.mjs');

const php = new PhpNode({ version: '8.4' });

/** Create a directory path inside the virtual filesystem (mkdir is not recursive). */
const madeDirs = new Set(['/lint']);

async function ensureDir(target) {
	if (target === '/' || madeDirs.has(target)) {
		return;
	}

	await ensureDir(path.posix.dirname(target));

	try {
		await php.mkdir(target);
	} catch {
		/* Already exists — ignore. */
	}

	madeDirs.add(target);
}

/** Copy every source file into the virtual filesystem, then lint in one PHP process. */
try {
	await php.mkdir('/lint');
} catch {
	/* Already exists — ignore. */
}

for (const file of list) {
	const rel = path.relative(ROOT, file).split(path.sep).join('/');
	const target = `/lint/${rel}`;

	await ensureDir(path.posix.dirname(target));
	await php.writeFile(target, readFileSync(file, 'utf8'));
}

/*
 * `exec()` evaluates a single PHP expression, so the linter is one self-invoking
 * closure that returns JSON — no output-buffer plumbing required.
 */
const expression = String.raw`(static function (): string {
	$results = array();

	$walk = static function (string $dir) use (&$walk, &$results): void {
		$entries = scandir($dir);

		if (false === $entries) {
			return;
		}

		foreach ($entries as $entry) {
			if ('.' === $entry || '..' === $entry) {
				continue;
			}

			$path = $dir . '/' . $entry;

			if (is_dir($path)) {
				$walk($path);
				continue;
			}

			if ('.php' !== substr($entry, -4)) {
				continue;
			}

			$relative = ltrim(substr($path, 5), '/');
			$source   = (string) file_get_contents($path);

			try {
				token_get_all($source, TOKEN_PARSE);
				$results[] = array('ok', $relative, '', 0);
			} catch (ParseError $e) {
				$results[] = array('fail', $relative, $e->getMessage(), (int) $e->getLine());
			} catch (Throwable $e) {
				$results[] = array('fail', $relative, get_class($e) . ': ' . $e->getMessage(), (int) $e->getLine());
			}
		}
	};

	$walk('/lint');

	return (string) json_encode($results, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
})()`;

const raw = String(await php.exec(expression)).trim();

let results;

try {
	results = JSON.parse(raw);
} catch {
	console.error('Could not parse linter output:');
	console.error(raw);
	process.exit(1);
}

const failed = results.filter(([status]) => 'fail' === status);

for (const [, file, message, line] of failed) {
	console.error(`✖ ${file}:${line} — ${message}`);
}

const runtime = await php.exec('PHP_VERSION');

console.log(
	`\n${failed.length ? '✖' : '✔'} PHP ${runtime} — linted ${results.length} file(s), ${failed.length} error(s).\n`,
);

process.exit(failed.length ? 1 : 0);
