const path = require('path');
const assert = require('assert');
const { BASE_URL_ACF, createAdminSession } = require('./e2e-helper');

(async () => {
	console.log('=== Starting E14: Mobile Viewport (375px) Responsive Test ===');
	const { browser, page } = await createAdminSession(BASE_URL_ACF, {
		viewport: { width: 375, height: 667 },
		isMobile: true,
		hasTouch: true,
		userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 16_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/16.5 Mobile/15E148 Safari/604.1'
	});

	// Navigate to post 23 (Features repeater)
	console.log('Navigating to post 23 in mobile viewport...');
	await page.goto(`${BASE_URL_ACF}/wp-admin/post.php?post=23&action=edit`);
	await page.waitForSelector('.rpk-repeater--table', { timeout: 10000 });

	const repeater = await page.$('.rpk-repeater--table');
	assert.ok(repeater, 'Expected table repeater to exist on post 23');

	// 1. Verify CSS media query applied (display: block on table/rows/cells)
	const isResponsive = await page.evaluate(() => {
		const td = document.querySelector('.rpk-repeater--table .rpk-table td');
		const row = document.querySelector('.rpk-repeater--table .rpk-row');
		const thead = document.querySelector('.rpk-repeater--table .rpk-table thead');
		if (!td || !row || !thead) return false;
		const tdStyle = window.getComputedStyle(td);
		const theadStyle = window.getComputedStyle(thead);
		return tdStyle.display === 'block' && theadStyle.display === 'none';
	});
	console.log('Mobile card layout CSS applied:', isResponsive);
	assert.ok(isResponsive, 'Expected responsive block layout to be active on 375px screen');

	// 2. Verify touch target sizes
	const actionBtnSize = await page.evaluate(() => {
		const btn = document.querySelector('.rpk-btn-action');
		if (!btn) return null;
		const rect = btn.getBoundingClientRect();
		return { width: rect.width, height: rect.height };
	});
	console.log('Action button dimensions on mobile:', actionBtnSize);
	assert.ok(actionBtnSize.width >= 32 && actionBtnSize.height >= 32, 'Touch target >= 32px');

	// 3. Test reorder button on mobile
	console.log('Testing Move Down action on mobile...');
	const rowCountBefore = (await page.$$('.rpk-repeater .rpk-row')).length;
	const firstRowTitleBefore = await page.$eval('.rpk-repeater .rpk-row:first-child input[type="text"]', el => el.value);
	console.log(`Initial first row title: "${firstRowTitleBefore}", total rows: ${rowCountBefore}`);

	await page.click('.rpk-repeater .rpk-row:first-child .rpk-action-move-down');
	await page.waitForTimeout(500);

	const secondRowTitleAfter = await page.$eval('.rpk-repeater .rpk-row:nth-child(2) input[type="text"]', el => el.value);
	console.log(`Title of row 2 after move down: "${secondRowTitleAfter}"`);
	assert.strictEqual(secondRowTitleAfter, firstRowTitleBefore, 'First row successfully moved to position 2');

	// 4. Test Add Row on mobile
	console.log('Testing Add Row on mobile...');
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	const rowCountAfterAdd = (await page.$$('.rpk-repeater .rpk-row')).length;
	console.log(`Row count after Add: ${rowCountAfterAdd}`);
	assert.strictEqual(rowCountAfterAdd, rowCountBefore + 1);

	// 5. Test Remove Row on mobile
	console.log('Testing Remove Row on mobile...');
	await page.click('.rpk-repeater .rpk-row:last-child .rpk-action-delete');
	await page.waitForTimeout(500);

	const rowCountAfterDelete = (await page.$$('.rpk-repeater .rpk-row')).length;
	console.log(`Row count after Delete: ${rowCountAfterDelete}`);
	assert.strictEqual(rowCountAfterDelete, rowCountBefore);

	// Screenshot mobile layout
	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e14-mobile-viewport.png'), fullPage: true });
	console.log('Screenshot saved to e14-mobile-viewport.png');

	console.log('\nE14 RESULT: PASS (Mobile 375px responsive card layout, touch targets, and actions verified)');

	await browser.close();
})();
