import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { JSDOM } from 'jsdom';

const script = name => readFileSync(new URL(`../assets/js/${name}.js`, import.meta.url), 'utf8');
const dom = html => new JSDOM(html, { url: 'https://example.com/', runScripts: 'outside-only' });
const tick = () => new Promise(resolve => setTimeout(resolve, 0));

test('swatches update the canonical select, dispatch a bubbling change, and expose selection', () => {
	const page = dom('<form><td><select name="attribute_finish"><option value="">Choose</option><option value="black">Black</option><option value="gold" disabled>Gold</option></select><div data-es-swatches><button type="button" data-es-option="black">Black</button><button type="button" data-es-option="gold">Gold</button></div></td></form>'.replace('<td>', '<div>').replace('</td>', '</div>'));
	page.window.eval(script('purchasing'));
	const select = page.window.document.querySelector('select');
	const buttons = page.window.document.querySelectorAll('button');
	let changes = 0;
	select.form.addEventListener('change', () => changes++);
	buttons[0].click();
	assert.equal(select.value, 'black');
	assert.equal(changes, 1);
	assert.equal(buttons[0].getAttribute('aria-pressed'), 'true');
	assert.equal(buttons[1].disabled, true);
	page.window.close();
});

test('live search renders server titles as text, never executable markup', async () => {
	const page = dom('<form data-es-live-search><input type="search"><div data-es-live-results hidden></div></form>');
	page.window.erfansanatCatalog = { url: '/wp-admin/admin-ajax.php', nonce: 'test', empty: 'No results' };
	page.window.fetch = async () => ({ ok: true, json: async () => ({ success: true, data: [{ title: '<img src=x onerror=alert(1)>', url: 'https://example.com/product/' }] }) });
	page.window.eval(script('catalog'));
	const input = page.window.document.querySelector('input');
	input.value = 'light';
	input.dispatchEvent(new page.window.Event('input'));
	await new Promise(resolve => setTimeout(resolve, 340));
	const results = page.window.document.querySelector('[data-es-live-results]');
	assert.equal(results.hidden, false);
	assert.equal(results.querySelector('img'), null);
	assert.equal(results.querySelector('a').textContent, '<img src=x onerror=alert(1)>');
	input.dispatchEvent(new page.window.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
	assert.equal(results.hidden, true);
	page.window.close();
});

test('project filters send nonce, whitelisted facet names and paginate without reloading', async () => {
	const page = dom('<section data-es-catalog="projects"><form data-es-filters><select name="filter_city"><option value="9" selected>City</option></select></form><p data-es-status></p><div data-es-catalog-results></div></section>');
	page.window.erfansanatCatalog = { url: '/wp-admin/admin-ajax.php', nonce: 'test', loading: 'Loading' };
	const calls = [];
	page.window.fetch = async (url, options) => {
		calls.push(Object.fromEntries(options.body));
		return { ok: true, json: async () => ({ success: true, data: { html: '<article>Project</article>', pages: 3 } }) };
	};
	page.window.eval(script('catalog'));
	page.window.document.querySelector('form').dispatchEvent(new page.window.Event('submit', { cancelable: true }));
	await tick();
	assert.equal(calls[0].nonce, 'test');
	assert.equal(calls[0].filter_city, '9');
	assert.equal(calls[0].type, 'projects');
	assert.equal(calls[0].page, '1');
	assert.equal(page.window.document.querySelector('[data-es-catalog-results]').hasAttribute('aria-busy'), false);
	page.window.document.querySelector('[data-es-catalog-results] button').click();
	await tick();
	assert.equal(calls[1].page, '2');
	page.window.close();
});

test('a failed filter request keeps existing content and reports a retryable error', async () => {
	const page = dom('<section data-es-catalog="projects"><form data-es-filters></form><p data-es-status></p><div data-es-catalog-results>Existing projects</div></section>');
	page.window.erfansanatCatalog = { url: '/ajax', nonce: 'test', error: 'Please retry' };
	page.window.fetch = async () => ({ ok: false });
	page.window.eval(script('catalog'));
	page.window.document.querySelector('form').dispatchEvent(new page.window.Event('submit', { cancelable: true }));
	await tick();
	assert.equal(page.window.document.querySelector('[data-es-catalog-results]').textContent, 'Existing projects');
	assert.equal(page.window.document.querySelector('[data-es-status]').textContent, 'Please retry');
	page.window.close();
});
