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

test('Escape invalidates an in-flight live search even when transport ignores abort', async () => {
	const page = dom('<form data-es-live-search><input type="search"><div data-es-live-results hidden></div></form>');
	page.window.erfansanatCatalog = { url: '/ajax', nonce: 'test' };
	let resolve;
	page.window.fetch = () => new Promise(done => { resolve = done; });
	page.window.eval(script('catalog'));
	const input = page.window.document.querySelector('input'); input.value = 'نور'; input.dispatchEvent(new page.window.Event('input'));
	await new Promise(done => setTimeout(done, 320));
	input.dispatchEvent(new page.window.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
	resolve({ ok: true, json: async () => ({ success: true, data: [{ title: 'Late response', url: 'https://example.com/' }] }) });
	await tick();
	assert.equal(page.window.document.querySelector('[data-es-live-results]').hidden, true);
	assert.equal(input.hasAttribute('aria-busy'), false);
	page.window.close();
});

test('an old catalogue response cannot overwrite the newest results', async () => {
	const page = dom('<section data-es-catalog="projects"><form action="/projects/" data-es-filters></form><p data-es-status></p><div data-es-catalog-results></div></section>');
	page.window.erfansanatCatalog = { url: '/ajax', nonce: 'test' };
	const pending = [];
	page.window.fetch = () => new Promise(resolve => pending.push(resolve));
	page.window.eval(script('catalog'));
	const form = page.window.document.querySelector('form');
	for (let i = 0; i < 2; i++) form.dispatchEvent(new page.window.Event('submit', { cancelable: true }));
	const response = text => ({ ok: true, json: async () => ({ success: true, data: { html: `<article>${text}</article>`, pages: 1 } }) });
	pending[1](response('Newest')); await tick(); pending[0](response('Old')); await tick();
	assert.equal(page.window.document.querySelector('article').textContent, 'Newest');
	assert.equal(page.window.location.pathname, '/projects/');
	page.window.close();
});

test('mobile drawer releases scroll lock and inert background when resized to desktop', async () => {
	const page = dom('<header><button data-es-menu-toggle>Menu</button></header><main id="main"></main><div data-es-drawer hidden><button data-es-menu-close>Close</button></div>');
	let mediaChange;
	page.window.matchMedia = () => ({ addEventListener: (event, callback) => { mediaChange = callback; } });
	Object.defineProperty(page.window.HTMLElement.prototype, 'offsetParent', { get() { return page.window.document.body; } });
	page.window.eval(script('theme')); await tick();
	page.window.document.querySelector('[data-es-menu-toggle]').click();
	assert.equal(page.window.document.documentElement.style.overflow, 'hidden');
	assert.equal(page.window.document.querySelector('main').inert, true);
	mediaChange({ matches: true });
	assert.equal(page.window.document.querySelector('[data-es-drawer]').hidden, true);
	assert.equal(page.window.document.documentElement.style.overflow, '');
	assert.equal(page.window.document.querySelector('main').inert, false);
	page.window.close();
});

test('reference history tabs work with RTL keyboard controls without wheel interception', () => {
	const page = dom('<section data-history-stage><div role="tablist"><button data-home2-history-btn="0"><span>۱۳۸۰</span></button><button data-home2-history-btn="1"><span>۱۳۹۲</span></button></div><div data-home2-history-panel="0"></div><div data-home2-history-panel="1" class="hidden"></div><span data-history-step-label></span></section>');
	page.window.eval(script('reference'));
	const buttons = page.window.document.querySelectorAll('button');
	buttons[0].dispatchEvent(new page.window.KeyboardEvent('keydown', { key: 'ArrowLeft', bubbles: true }));
	assert.equal(buttons[1].getAttribute('aria-selected'), 'true');
	assert.equal(page.window.document.querySelector('[data-home2-history-panel="0"]').hidden, true);
	assert.equal(page.window.document.querySelector('[data-home2-history-panel="1"]').hidden, false);
	assert.match(page.window.document.querySelector('[data-history-step-label]').textContent, /۱۳۹۲/);
	page.window.close();
});
