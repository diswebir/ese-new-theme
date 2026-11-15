#!/usr/bin/env node
/** Extract static gettext calls from PHP ASTs without requiring WP-CLI. */
import { readdirSync, readFileSync, mkdirSync, writeFileSync } from 'node:fs';
import { join, relative } from 'node:path';
import PhpParser from 'php-parser';
const root = new URL('../', import.meta.url).pathname;
const parser = new PhpParser.Engine({ ast: { withPositions: true } });
const functions = new Set(['__', '_e', 'esc_html__', 'esc_html_e', 'esc_attr__', 'esc_attr_e', '_x', '_ex', 'esc_html_x', 'esc_attr_x', '_n', '_nx']);
const messages = new Map();
function visit(node, file) {
	if (!node || typeof node !== 'object') return;
	if (node.kind === 'call' && functions.has(node.what?.name)) {
		const args = node.arguments;
		const fn = node.what.name;
		const plural = ['_n', '_nx'].includes(fn) ? args[1]?.value : '';
		const context = ['_x', '_ex', 'esc_html_x', 'esc_attr_x'].includes(fn) ? args[1]?.value : fn === '_nx' ? args[3]?.value : '';
		if (args[0]?.kind === 'string' && args.at(-1)?.value === 'erfansanat-pro') {
			const key = JSON.stringify([context, args[0].value, plural]);
			if (!messages.has(key)) messages.set(key, { message: args[0].value, context, plural, refs: [] });
			messages.get(key).refs.push(`${file}:${node.loc?.start.line || 1}`);
		}
	}
	for (const [key, value] of Object.entries(node)) if (key !== 'loc') {
		if (Array.isArray(value)) value.forEach(item => visit(item, file));
		else if (value && typeof value === 'object') visit(value, file);
	}
}
function scan(dir) {
	for (const entry of readdirSync(dir, { withFileTypes: true })) {
		if (['.cache', 'node_modules', '.git', 'assets'].includes(entry.name)) continue;
		const path = join(dir, entry.name);
		if (entry.isDirectory()) scan(path);
		else if (path.endsWith('.php')) visit(parser.parseCode(readFileSync(path, 'utf8')), relative(root, path));
	}
}
scan(root);
const quote = value => JSON.stringify(value);
let output = '# Erfan Sanat Pro translation template.\n# Copyright (C) Erfan Sanat\n# This file is distributed under GPL-2.0-or-later.\nmsgid ""\nmsgstr ""\n"Project-Id-Version: erfansanat-pro 1.0.0\\n"\n"MIME-Version: 1.0\\n"\n"Content-Type: text/plain; charset=UTF-8\\n"\n"Content-Transfer-Encoding: 8bit\\n"\n"X-Domain: erfansanat-pro\\n"\n\n';
for (const item of [...messages.values()].sort((a, b) => a.message.localeCompare(b.message, 'fa'))) {
	output += `#: ${item.refs.join(' ')}\n`;
	if (/%(?:\d+\$)?[sdf]/.test(item.message)) output += '#, php-format\n';
	if (item.context) output += `msgctxt ${quote(item.context)}\n`;
	output += `msgid ${quote(item.message)}\n`;
	output += item.plural ? `msgid_plural ${quote(item.plural)}\nmsgstr[0] ""\nmsgstr[1] ""\n\n` : 'msgstr ""\n\n';
}
mkdirSync(join(root, 'languages'), { recursive: true });
writeFileSync(join(root, 'languages/erfansanat-pro.pot'), output.trimEnd() + '\n');
console.log(`Extracted ${messages.size} messages.`);
