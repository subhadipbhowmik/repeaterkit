const { chromium } = require('playwright');
const path = require('path');
const assert = require('assert');

(async () => {
	console.log('=== Starting E13: Frontend Template Rendering ===');
	const browser = await chromium.launch({ headless: true });
	const page = await browser.newPage();

	const frontendUrl = 'http://127.0.0.1:8081/?p=23';
	console.log('Navigating to frontend post URL:', frontendUrl);
	await page.goto(frontendUrl, { waitUntil: 'networkidle' });

	const renderedOutput = await page.$('.rpk-e2e-rendered-output');
	assert.ok(renderedOutput, 'Expected .rpk-e2e-rendered-output container on frontend page');

	const items = await page.$$eval('.rpk-e2e-rendered-output li.rpk-e2e-item', els => 
		els.map(e => e.innerText.trim())
	);
	console.log('Rendered frontend items count:', items.length);
	console.log('Rendered items:\n', items.join('\n'));

	assert.strictEqual(items.length, 3, 'Expected 3 items rendered on frontend');
	assert.ok(items[0].includes('Row Two (20)'), 'Item 0 should contain Row Two (20)');
	assert.ok(items[1].includes('Fast Performance (99)'), 'Item 1 should contain Fast Performance (99)');
	assert.ok(items[2].includes('Row Three (30)'), 'Item 2 should contain Row Three (30)');

	const screenshotPath = path.resolve('docs/evidence/e2e/screenshots/e13-frontend-render.png');
	await page.screenshot({ path: screenshotPath, fullPage: true });
	console.log('Screenshot saved to:', screenshotPath);

	await browser.close();
	console.log('E13 TEST RESULT: PASS');
})();
