import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, existsSync, readdirSync } from 'node:fs';
import { join } from 'node:path';
const root = new URL('../', import.meta.url).pathname;
const read = path => readFileSync(join(root, path), 'utf8');
const walk = path => readdirSync(path, { withFileTypes: true }).flatMap(item => {
	if (['.cache', 'node_modules', '.git'].includes(item.name)) return [];
	const file = join(path, item.name);
	return item.isDirectory() ? walk(file) : [file];
});

test('all referenced frozen key constants exist', () => {
	const keys = new Set([...read('inc/Meta/Keys.php').matchAll(/public const (\w+)/g)].map(match => match[1]));
	for (const file of walk(root).filter(path => path.endsWith('.php'))) {
		for (const match of readFileSync(file, 'utf8').matchAll(/Keys::([A-Z][A-Z_0-9]+)/g)) assert.ok(keys.has(match[1]), `${file}: ${match[1]}`);
	}
});
test('protected legacy spellings remain unchanged and FSE artifacts stay absent', () => {
	for (const key of ['foure-image', 'galerry_produ', 'usage_countr', 'vaule_of_variable', 'english_titl', 'zireonvan', 'before-sale-c']) assert.ok(read('inc/Meta/Keys.php').includes(`'${key}'`));
	assert.equal(existsSync(join(root, 'theme.json')), false);
	assert.equal(walk(root).some(path => /\/(templates|parts)\/.*\.html$/.test(path)), false);
});
test('every bootstrap module maps to an existing PSR-4 class', () => {
	for (const match of read('inc/Bootstrap.php').matchAll(/\b((?:Core|CPT|Meta|Woo|Search)\\\w+)::class/g)) assert.ok(existsSync(join(root, 'inc', match[1].replaceAll('\\', '/') + '.php')), match[1]);
});
