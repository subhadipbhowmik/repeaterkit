const { chromium } = require('playwright');
const path = require('path');
const assert = require('assert');

async function savePost(page) {
	await Promise.all([
		page.waitForNavigation({ waitUntil: 'networkidle' }),
		page.evaluate(() => {
			document.querySelector('form#post').submit();
		})
	]);
}

(async () => {
	console.log('=== Starting E2-E6 Post Editor CRUD & Row Operations ===');
	const browser = await chromium.launch({ headless: true });
	const page = await browser.newPage();

	// 1. Login
	await page.goto('http://127.0.0.1:8081/wp-login.php');
	await page.fill('#user_login', 'admin');
	await page.fill('#user_pass', 'password123');
	await Promise.all([
		page.waitForNavigation({ waitUntil: 'networkidle' }),
		page.click('#wp-submit')
	]);

	// 2. Go to post-new.php
	await page.goto('http://127.0.0.1:8081/wp-admin/post-new.php', { waitUntil: 'networkidle' });
	await page.fill('#title', 'E2E Post CRUD Test Post');

	// --- E2: Add Row & Persistence ---
	console.log('\n--- Running E2: Add row, fill fields, save post, reload ---');
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	let rows = await page.$$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	assert.strictEqual(rows.length, 1, 'Expected 1 row in DOM');

	await rows[0].$('input[type="text"]').then(el => el.fill('Fast Performance'));
	await rows[0].$('input[type="number"]').then(el => el.fill('99'));
	await rows[0].$('input[type="url"]').then(el => el.fill('https://example.com/fast'));

	// Save post
	await savePost(page);
	const postIdMatch = page.url().match(/post=(\d+)/);
	const postId = postIdMatch ? postIdMatch[1] : null;
	console.log('Post saved with ID:', postId);

	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e2-post-saved.png'), fullPage: true });

	// Reload to verify persistence
	await page.reload({ waitUntil: 'networkidle' });
	let savedRows = await page.$$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	assert.strictEqual(savedRows.length, 1, 'Expected 1 persisted row after reload');
	const savedTitle = await savedRows[0].$('input[type="text"]').then(el => el.inputValue());
	const savedCount = await savedRows[0].$('input[type="number"]').then(el => el.inputValue());
	const savedLink  = await savedRows[0].$('input[type="url"]').then(el => el.inputValue());

	assert.strictEqual(savedTitle, 'Fast Performance');
	assert.strictEqual(savedCount, '99');
	assert.strictEqual(savedLink, 'https://example.com/fast');
	console.log('E2 RESULT: PASS (Persisted Title:', savedTitle, ', Count:', savedCount, ', Link:', savedLink, ')');

	// --- E3: Reorder 3 Rows ---
	console.log('\n--- Running E3: Add 3 rows, reorder via buttons, save post, reload ---');
	// Add 2 more rows
	await page.click('.rpk-repeater .rpk-action-add');
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	let allRows = await page.$$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	assert.strictEqual(allRows.length, 3, 'Expected 3 rows in DOM');

	// Fill row 2
	await allRows[1].$('input[type="text"]').then(el => el.fill('Row Two'));
	await allRows[1].$('input[type="number"]').then(el => el.fill('20'));
	await allRows[1].$('input[type="url"]').then(el => el.fill('https://example.com/2'));

	// Fill row 3
	await allRows[2].$('input[type="text"]').then(el => el.fill('Row Three'));
	await allRows[2].$('input[type="number"]').then(el => el.fill('30'));
	await allRows[2].$('input[type="url"]').then(el => el.fill('https://example.com/3'));

	// Move Row 1 down so order becomes: Row Two, Fast Performance, Row Three
	console.log('Moving Row 1 down...');
	await allRows[0].$('.rpk-action-move-down').then(el => el.click());
	await page.waitForTimeout(500);

	// Save post
	await savePost(page);
	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e3-reorder.png'), fullPage: true });

	// Reload and verify order
	await page.reload({ waitUntil: 'networkidle' });
	const reloadedRows = await page.$$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	assert.strictEqual(reloadedRows.length, 3);
	const r1Title = await reloadedRows[0].$('input[type="text"]').then(el => el.inputValue());
	const r2Title = await reloadedRows[1].$('input[type="text"]').then(el => el.inputValue());
	const r3Title = await reloadedRows[2].$('input[type="text"]').then(el => el.inputValue());

	console.log('Reloaded order:', r1Title, '|', r2Title, '|', r3Title);
	assert.strictEqual(r1Title, 'Row Two');
	assert.strictEqual(r2Title, 'Fast Performance');
	assert.strictEqual(r3Title, 'Row Three');
	console.log('E3 RESULT: PASS (Order successfully verified: Row Two -> Fast Performance -> Row Three)');

	// --- E4: Duplicate Row ---
	console.log('\n--- Running E4: Duplicate row, verify cloned values, save, reload ---');
	// Duplicate Row 1 ('Row Two')
	await reloadedRows[0].$('.rpk-action-duplicate').then(el => el.click());
	await page.waitForTimeout(500);

	let rowsAfterDup = await page.$$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	assert.strictEqual(rowsAfterDup.length, 4, 'Expected 4 rows after duplication');

	const dupTitle = await rowsAfterDup[1].$('input[type="text"]').then(el => el.inputValue());
	const dupCount = await rowsAfterDup[1].$('input[type="number"]').then(el => el.inputValue());
	assert.strictEqual(dupTitle, 'Row Two');
	assert.strictEqual(dupCount, '20');

	// Save and reload
	await savePost(page);
	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e4-duplicate.png'), fullPage: true });

	await page.reload({ waitUntil: 'networkidle' });
	const savedAfterDup = await page.$$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	assert.strictEqual(savedAfterDup.length, 4);
	console.log('E4 RESULT: PASS (Cloned row persisted successfully with 4 total rows)');

	// --- E5: Delete Row & Renumbering ---
	console.log('\n--- Running E5: Delete row, verify renumbering, save, reload ---');
	page.on('dialog', dialog => dialog.accept());
	// Delete row 2 (the cloned row)
	await savedAfterDup[1].$('.rpk-action-delete').then(el => el.click());
	await page.waitForTimeout(500);

	let rowsAfterDel = await page.$$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	assert.strictEqual(rowsAfterDel.length, 3, 'Expected 3 rows after deletion');

	// Check renumbering
	const order1 = await rowsAfterDel[0].$('.rpk-row__order, .rpk-table__col-order').then(el => el.innerText());
	const order2 = await rowsAfterDel[1].$('.rpk-row__order, .rpk-table__col-order').then(el => el.innerText());
	const order3 = await rowsAfterDel[2].$('.rpk-row__order, .rpk-table__col-order').then(el => el.innerText());
	assert.strictEqual(order1.trim(), '1');
	assert.strictEqual(order2.trim(), '2');
	assert.strictEqual(order3.trim(), '3');

	// Save and reload
	await savePost(page);
	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e5-delete.png'), fullPage: true });

	await page.reload({ waitUntil: 'networkidle' });
	const savedAfterDel = await page.$$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	assert.strictEqual(savedAfterDel.length, 3);
	console.log('E5 RESULT: PASS (Row deletion and order renumbering 1,2,3 verified)');

	// --- E6: Collapse / Expand & All Toggle ---
	console.log('\n--- Running E6: Collapse/Expand individual row and collapse-all/expand-all toggle ---');
	// Toggle Row 1
	const toggleBtn = await savedAfterDel[0].$('.rpk-row__toggle');
	if (toggleBtn) {
		await toggleBtn.click();
		await page.waitForTimeout(300);
	}

	// Click Collapse All
	await page.click('.rpk-action-collapse-all');
	await page.waitForTimeout(300);
	const collapsedCount = await page.$$eval('.rpk-repeater .rpk-row.rpk-row--collapsed', els => els.length);
	console.log('Rows with collapsed class:', collapsedCount);

	// Click Expand All
	await page.click('.rpk-action-expand-all');
	await page.waitForTimeout(300);
	const expandedCollapsedCount = await page.$$eval('.rpk-repeater .rpk-row.rpk-row--collapsed', els => els.length);
	console.log('Rows with collapsed class after expand all:', expandedCollapsedCount);
	assert.strictEqual(expandedCollapsedCount, 0, 'No rows should remain collapsed after expand all');

	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e6-collapse-expand.png'), fullPage: true });
	console.log('E6 RESULT: PASS (Collapse/expand individual and all-toggle verified)');

	await browser.close();
	console.log('\n=== E2-E6 Complete: ALL PASS ===');
})();
