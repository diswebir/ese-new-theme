#!/usr/bin/env node
/**
 * Erfan Sanat Pro — asset build pipeline.
 *
 * Responsibilities:
 *   1. Fonts  — copy the self-hosted Vazirmatn + Space Grotesk variable fonts
 *               from node_modules into assets/fonts (once; they are committed).
 *   2. CSS    — compile assets/css/source/app.source.css with Tailwind CSS v4
 *               into the committed, minified assets/css/app.css.
 *   3. JS     — bundle each entry in assets/js/src/ with esbuild into
 *               assets/js/<name>.min.js (IIFE, minified, no jQuery).
 *   4. Report — print a compact size report and fail loudly on errors.
 *
 * Usage:
 *   node tools/build.mjs                 # everything
 *   node tools/build.mjs --css-only
 *   node tools/build.mjs --js-only
 *   node tools/build.mjs --fonts-only
 *   node tools/build.mjs --watch
 */

import { spawn } from 'node:child_process';
import { copyFileSync, existsSync, mkdirSync, readdirSync, statSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import { build as esbuild } from 'esbuild';

const ROOT = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');

const PATHS = {
	cssEntries: [
		{ source: path.join(ROOT, 'assets/css/source/app.source.css'), output: path.join(ROOT, 'assets/css/app.css') },
		{ source: path.join(ROOT, 'assets/css/source/admin.source.css'), output: path.join(ROOT, 'assets/css/admin.css') },
		{ source: path.join(ROOT, 'assets/css/source/editor.source.css'), output: path.join(ROOT, 'assets/css/editor.css') },
	],
	jsSourceDir: path.join(ROOT, 'assets/js/src'),
	jsOutputDir: path.join(ROOT, 'assets/js'),
	fontDir: path.join(ROOT, 'assets/fonts'),
	tailwindBin: path.join(ROOT, 'node_modules/.bin/tailwindcss'),
};

const flags = new Set(process.argv.slice(2));
const watch = flags.has('--watch');

const only = {
	css: flags.has('--css-only'),
	js: flags.has('--js-only'),
	fonts: flags.has('--fonts-only'),
};

const hasOnly = only.css || only.js || only.fonts;

const shouldRun = (task) => (hasOnly ? only[task] : true);

const SELF_HOSTED_FONT_FILES = [
	'node_modules/vazirmatn/fonts/webfonts/Vazirmatn[wght].woff2',
	'node_modules/@fontsource-variable/space-grotesk/files/space-grotesk-latin-wght-normal.woff2',
	'node_modules/@fontsource-variable/space-grotesk/files/space-grotesk-latin-ext-wght-normal.woff2',
];

const RENAMES = new Map([
	['Vazirmatn[wght].woff2', 'Vazirmatn-Variable.woff2'],
	['space-grotesk-latin-wght-normal.woff2', 'SpaceGrotesk-Latin-Variable.woff2'],
	['space-grotesk-latin-ext-wght-normal.woff2', 'SpaceGrotesk-Latin-Ext-Variable.woff2'],
]);

/** Pretty 3-column log line. */
function log(label, message) {
	console.log(`  ${label.padEnd(9)} ${message}`);
}

function formatSize(bytes) {
	if (bytes < 1024) {
		return `${bytes} B`;
	}

	if (bytes < 1024 * 1024) {
		return `${(bytes / 1024).toFixed(1)} KB`;
	}

	return `${(bytes / 1024 / 1024).toFixed(2)} MB`;
}

function sizeOf(file) {
	return existsSync(file) ? formatSize(statSync(file).size) : '—';
}

/** Copy self-hosted fonts once, so the theme works without Node on the server. */
function buildFonts() {
	mkdirSync(PATHS.fontDir, { recursive: true });

	let copied = 0;

	for (const relative of SELF_HOSTED_FONT_FILES) {
		const source = path.join(ROOT, relative);

		if (!existsSync(source)) {
			log('fonts', `⚠ missing source: ${relative} (run: npm install)`);
			continue;
		}

		const target = path.join(PATHS.fontDir, RENAMES.get(path.basename(relative)) ?? path.basename(relative));

		if (!existsSync(target) || statSync(target).size !== statSync(source).size) {
			copyFileSync(source, target);
			copied += 1;
		}
	}

	const total = readdirSync(PATHS.fontDir).reduce(
		(sum, file) => sum + statSync(path.join(PATHS.fontDir, file)).size,
		0,
	);

	log('fonts', `${copied} updated · ${total} total in assets/fonts`);
}

/** Run the Tailwind CLI for one entry (spawned for accurate v4 diagnostics). */
function compileCss(entry) {
	if (!existsSync(PATHS.tailwindBin)) {
		throw new Error('Tailwind CLI not found — run `npm install` first.');
	}

	return new Promise((resolve, reject) => {
		const args = ['-i', entry.source, '-o', entry.output, '--minify'];

		if (watch) {
			args.push('--watch');
		}

		const child = spawn(PATHS.tailwindBin, args, { cwd: ROOT, stdio: ['ignore', 'pipe', 'pipe'] });

		let stderr = '';

		child.stdout.on('data', (chunk) => {
			const text = String(chunk).trim();
			if (text && watch) {
				log('css', text.split('\n').pop());
			}
		});

		child.stderr.on('data', (chunk) => {
			stderr += String(chunk);
		});

		child.on('error', reject);

		child.on('close', (code) => {
			if (watch) {
				log('css', `watching ${path.relative(ROOT, entry.source)}`);
				resolve('watching');
				return;
			}

			if (code !== 0) {
				reject(new Error(`Tailwind exited with code ${code}\n${stderr}`));
				return;
			}

			log('css', `${path.relative(ROOT, entry.output)} · ${sizeOf(entry.output)}`);
			resolve(entry.output);
		});
	});
}

/** Compile every CSS entry point. */
async function buildCss() {
	if (watch) {
		/* One watcher process per entry, all long-lived. */
		await Promise.all(PATHS.cssEntries.map((entry) => compileCss(entry)));
		return;
	}

	for (const entry of PATHS.cssEntries) {
		await compileCss(entry);
	}
}

/** Bundle each JS entry point. */
async function buildJs() {
	if (!existsSync(PATHS.jsSourceDir)) {
		log('js', 'no assets/js/src directory — skipped');
		return;
	}

	const entries = readdirSync(PATHS.jsSourceDir).filter((file) => file.endsWith('.js'));

	if (!entries.length) {
		log('js', 'no entry points found — skipped');
		return;
	}

	const options = {
		entryPoints: entries.map((file) => path.join(PATHS.jsSourceDir, file)),
		outdir: PATHS.jsOutputDir,
		entryNames: '[name].min',
		bundle: true,
		format: 'iife',
		target: ['es2020'],
		minify: !watch,
		sourcemap: false,
		legalComments: 'none',
		logLevel: 'silent',
	};

	if (watch) {
		const { context } = await import('esbuild');
		const ctx = await context(options);
		await ctx.watch();
		log('js', `watching ${entries.length} entry point(s)`);
		return;
	}

	await esbuild(options);

	for (const entry of entries) {
		const name = entry.replace(/\.js$/, '');
		log(
			'js',
			`assets/js/${name}.min.js · ${sizeOf(path.join(PATHS.jsOutputDir, `${name}.min.js`))}`,
		);
	}
}

async function main() {
	const started = Date.now();

	console.log('\n🔧 Erfan Sanat Pro — asset build\n');

	if (shouldRun('fonts')) {
		buildFonts();
	}

	if (shouldRun('js')) {
		await buildJs();
	}

	if (shouldRun('css')) {
		await buildCss();
	}

	if (!watch) {
		console.log(`\n✔ done in ${((Date.now() - started) / 1000).toFixed(2)}s`);
		console.log('  Reminder: commit the built assets — production has no Node.js.\n');
	}
}

main().catch((error) => {
	console.error('\n✖ build failed\n');
	console.error(error.message ?? error);
	process.exit(1);
});
