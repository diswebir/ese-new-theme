/** Read-only Chromium comparison and interaction checks against two supplied URLs. */
import { chromium } from 'playwright-core';
import assert from 'node:assert/strict';
import { mkdirSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
const themeURL = process.env.ERFANSANAT_THEME_URL;
const referenceURL = process.env.ERFANSANAT_REFERENCE_URL;
if (!themeURL || !referenceURL) throw new Error('Set ERFANSANAT_THEME_URL and ERFANSANAT_REFERENCE_URL. Use a local/staging WordPress, not production.');
const output = process.env.ERFANSANAT_AUDIT_OUTPUT || '.cache/visual-audit';
mkdirSync(output, { recursive: true });
const browser = await chromium.launch({
	executablePath: process.env.CHROMIUM_EXECUTABLE_PATH || undefined,
	args: JSON.parse(process.env.ERFANSANAT_CHROMIUM_ARGS || '["--no-sandbox","--disable-dev-shm-usage"]'),
	headless: true,
});
const metrics = [];
try {
	for (const width of [1440, 390]) {
		const page = await browser.newPage({ viewport: { width, height: 1000 }, reducedMotion: 'reduce' });
		const errors = [];
		page.on('pageerror', error => errors.push(error.message));
		for (const [name, url] of [['reference', referenceURL], ['theme', themeURL]]) {
			await page.goto(url, { waitUntil: 'networkidle' });
			await page.evaluate(() => document.querySelectorAll('video').forEach(video => { video.pause(); video.removeAttribute('src'); video.load(); }));
			await page.screenshot({ path: join(output, `${name}-${width}.png`) });
			const sizes = await page.evaluate(() => ({
				overflow: document.documentElement.scrollWidth > innerWidth,
				header: document.querySelector('header').getBoundingClientRect().height,
				hero: document.querySelector('section').getBoundingClientRect().height,
				h1: getComputedStyle(document.querySelector('h1')).fontSize,
			}));
			metrics.push({ name, width, ...sizes });
			assert.equal(sizes.overflow, false, `${name} overflows horizontally at ${width}px`);
		}
		assert.deepEqual(errors, [], 'Browser runtime errors');
	}
	const page = await browser.newPage({ viewport: { width: 390, height: 1000 }, reducedMotion: 'reduce' });
	await page.goto(themeURL, { waitUntil: 'networkidle' });
	await page.locator('[data-es-menu-toggle]').click();
	assert.equal(await page.locator('[data-es-drawer]').evaluate(element => element.hidden), false);
	assert.equal(await page.locator('main').evaluate(element => element.inert), true);
	await page.keyboard.press('Escape');
	assert.equal(await page.locator('[data-es-drawer]').evaluate(element => element.hidden), true);
	assert.equal(await page.locator('[data-es-menu-toggle]').evaluate(element => element === document.activeElement), true);
	await page.locator('[data-es-menu-toggle]').click();
	await page.setViewportSize({ width: 1440, height: 1000 });
	await page.waitForFunction(() => document.querySelector('[data-es-drawer]').hidden);
	assert.equal(await page.evaluate(() => document.documentElement.style.overflow), '');
	await page.locator('[data-home1-scene-btn="1"]').click();
	assert.equal(await page.locator('[data-home1-scene-btn="1"]').getAttribute('aria-selected'), 'true');
	assert.equal((await page.locator('[data-home1-scene-link]').getAttribute('href')).includes('.html'), false);
	await page.locator('[data-home2-history-btn="1"]').click();
	assert.equal(await page.locator('[data-home2-history-panel="1"]').evaluate(element => element.hidden), false);
	assert.equal(await page.locator('[data-home2-history-panel="0"]').evaluate(element => element.hidden), true);
	await page.locator('[data-service-row]').nth(1).click();
	assert.equal(await page.locator('[data-service-row]').nth(1).getAttribute('aria-expanded'), 'true');
	const duplicates = await page.evaluate(() => {
		const ids = [...document.querySelectorAll('[id]')].map(element => element.id);
		return ids.filter((id, index) => ids.indexOf(id) !== index);
	});
	assert.deepEqual(duplicates, [], 'Duplicate DOM IDs');
	writeFileSync(join(output, 'metrics.json'), JSON.stringify(metrics, null, 2) + '\n');
	console.log(JSON.stringify(metrics, null, 2));
	console.log('PASS: real browser layout and homepage interactions. This is not a full-site pixel-diff or WooCommerce checkout test.');
} finally { await browser.close(); }
