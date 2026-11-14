#!/usr/bin/env node
/**
 * Erfan Sanat Pro — theme zip packager.
 *
 * Produces a production-ready `erfansanat-pro.zip` in the repository root,
 * ready to upload via Appearance → Themes → Add New → Upload Theme (or to
 * extract into `wp-content/themes/erfansanat-pro`).
 *
 * Excluded: dev tooling (`tools/`, `package.json`), `node_modules/`,
 * `preview-dist/`, VCS metadata and editor/OS noise. Built assets
 * (`assets/css/*.css`, `assets/js/*.min.js`, `assets/fonts/`) are included —
 * production servers have no Node.js.
 *
 * Usage:
 *   node tools/package.mjs            # → ./erfansanat-pro.zip
 *   node tools/package.mjs --check    # validate the zip contents only
 */

import { execFileSync } from 'node:child_process';
import { existsSync, readdirSync, statSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const THEME = 'erfansanat-pro';
const ZIP = path.join(ROOT, `${THEME}.zip`);
const checkOnly = process.argv.includes('--check');

/** Directories never shipped with the theme. */
const EXCLUDED_DIRS = new Set([
	'.git',
	'node_modules',
	'tools',
	'preview-dist',
	'.cache',
	'.idea',
	'.vscode',
]);

/** Files never shipped with the theme. */
const EXCLUDED_FILES = new Set([
	'package.json',
	'package-lock.json',
	'.gitignore',
	'.gitattributes',
	'.editorconfig',
	'.DS_Store',
	'Thumbs.db',
]);

/** Walk the theme tree and return the ship list (POSIX-style, relative). */
function collect(dir, base = '') {
	const entries = [];

	for (const name of readdirSync(dir)) {
		const full = path.join(dir, name);
		const rel = base ? `${base}/${name}` : name;

		if (statSync(full).isDirectory()) {
			if (EXCLUDED_DIRS.has(name)) {
				continue;
			}
			entries.push(...collect(full, rel));
			continue;
		}

		if (EXCLUDED_FILES.has(name) || name.endsWith('.zip') || name.endsWith('.log')) {
			continue;
		}

		entries.push(rel);
	}

	return entries;
}

function main() {
	const files = collect(ROOT).sort();

	// Sanity checks: the theme must be installable as-is.
	const required = ['style.css', 'functions.php', 'index.php', 'header.php', 'footer.php', 'assets/css/app.css', 'assets/js/app.min.js'];
	const missing = required.filter((file) => !files.includes(file));

	if (missing.length) {
		console.error(`✘ missing required files: ${missing.join(', ')}`);
		console.error('  Run "node tools/build.mjs" first, then package again.');
		process.exit(1);
	}

	if (files.some((file) => file.includes('theme.json') || file.endsWith('.html'))) {
		console.error('✘ block-theme artefacts (theme.json / *.html) must never ship in a classic theme.');
		process.exit(1);
	}

	if (checkOnly) {
		console.log(`✔ ${files.length} files — zip contents are valid.`);
		return;
	}

	if (existsSync(ZIP)) {
		execFileSync('rm', ['-f', ZIP]);
	}

	// Stage under a top-level folder named after the theme (WP requirement).
	const staging = path.join(ROOT, '.package-stage', THEME);
	execFileSync('rm', ['-rf', path.join(ROOT, '.package-stage')]);
	execFileSync('mkdir', ['-p', staging]);

	for (const file of files) {
		const target = path.join(staging, file);
		execFileSync('mkdir', ['-p', path.dirname(target)]);
		execFileSync('cp', [path.join(ROOT, file), target]);
	}

	execFileSync('zip', ['-qr', ZIP, THEME], { cwd: path.join(ROOT, '.package-stage') });
	execFileSync('rm', ['-rf', path.join(ROOT, '.package-stage')]);

	const size = (statSync(ZIP).size / 1024).toFixed(1);
	console.log(`✔ ${THEME}.zip — ${files.length} files, ${size} KB`);
	console.log('  Upload via Appearance → Themes → Add New → Upload Theme.');
}

main();
