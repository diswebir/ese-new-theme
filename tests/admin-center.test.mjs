import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { JSDOM } from 'jsdom';
const script = readFileSync('assets/js/admin-center.js', 'utf8');
test('admin registry provides over 80 connected controls without duplicate reference keys', () => {
  const registry = readFileSync('inc/Admin/ReferenceFields.php', 'utf8');
  const keys = [...registry.matchAll(/^'(ref_[^']+)' => array\(/gm)].map((m) => m[1]);
  assert.ok(keys.length > 80);
  assert.equal(new Set(keys).size, keys.length);
  const templates = ['header.php', 'footer.php', ...['about','address','catalogue','clients','contact','factory','footer','hero','history','project-types','services','standards','support'].map((p) => `template-parts/reference/${p}.php`)];
  const sources = templates.map((p) => readFileSync(p, 'utf8')).join('\n');
  for (const key of keys) assert.ok(sources.includes(`('${key}')`), `${key} must be consumed`);
  for (const match of sources.matchAll(/Settings::(?:get|asset|link)\('(ref_[^']+)'\)/g)) assert.ok(keys.includes(match[1]), `${match[1]} must be registered`);
});
test('settings search, keyboard-friendly order and reset work without submitting', () => {
  const dom = new JSDOM(`<div class="es-center"><input data-es-settings-search><div data-es-setting><label>کارخانه</label><textarea id="text">old</textarea><button data-es-default="text" data-value='"original"'>reset</button></div><div data-es-setting><label>مقالات</label><ol data-es-order><li><input value="a"><button data-move="1">down</button></li><li><input value="b"><button data-move="-1">up</button></li></ol></div></div>`, { runScripts: 'outside-only' });
  dom.window.eval(script);
  const doc = dom.window.document;
  const search = doc.querySelector('input'); search.value = 'کارخانه'; search.dispatchEvent(new dom.window.Event('input'));
  assert.equal(doc.querySelectorAll('[data-es-setting]')[0].hidden, false);
  assert.equal(doc.querySelectorAll('[data-es-setting]')[1].hidden, true);
  doc.querySelector('[data-es-default]').click(); assert.equal(doc.querySelector('textarea').value, 'original');
  search.value = ''; search.dispatchEvent(new dom.window.Event('input'));
  doc.querySelector('[data-move="1"]').click(); assert.equal(doc.querySelector('li input').value, 'b');
  dom.window.close();
});
