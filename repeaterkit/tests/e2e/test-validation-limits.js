const path = require('path');
const assert = require('assert');
const { BASE_URL_ACF, createAdminSession, saveClassicPost } = require('./e2e-helper');

(async () => {
	console.log('=== Starting E11 & E12: AJAX Validation & Max Rows Enforcement ===');
	const { browser, page } = await createAdminSession(BASE_URL_ACF);

	// 1. Navigate to new rpk_val_test post
	console.log('Navigating to post-new.php?post_type=rpk_val_test...');
	await page.goto(`${BASE_URL_ACF}/wp-admin/post-new.php?post_type=rpk_val_test`);
	await page.fill('#title', 'E2E Validation and Limits Post');

	const repeater = await page.$('.rpk-repeater');
	assert.ok(repeater, 'Expected validation repeater to be rendered');

	const minAttr = await repeater.getAttribute('data-min');
	const maxAttr = await repeater.getAttribute('data-max');
	console.log(`Repeater attributes: min=${minAttr}, max=${maxAttr}`);
	assert.strictEqual(minAttr, '2');
	assert.strictEqual(maxAttr, '3');

	// --- E11: AJAX Validation Test ---
	console.log('\n--- Running E11: AJAX Validation ---');

	// Step 1: Add only 1 row (violates min: 2)
	console.log('Adding 1 row (min is 2)...');
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	let rows = await page.$$('.rpk-repeater .rpk-row');
	assert.strictEqual(rows.length, 1, 'Row 1 added');
	const row1Title = await rows[0].$('input[name*="[field_sf_req_title]"]');
	await row1Title.fill('Row 1 Valid Title');

	// Trigger form submit to run ACF AJAX validation
	console.log('Triggering form submission with only 1 row...');
	await page.evaluate(() => {
		window.jQuery('form#post').trigger('submit');
	});

	// Wait for ACF error banner to appear
	await page.waitForSelector('.acf-notice.-error, .acf-error-message', { timeout: 10000 });
	await page.waitForTimeout(1000);

	// Screenshot AJAX validation error state
	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e11-ajax-validation.png'), fullPage: true });

	const noticesAfterMin = await page.evaluate(() => {
		return Array.from(document.querySelectorAll('.acf-notice.-error, .acf-error-message')).map(el => el.textContent.trim());
	});
	console.log('Validation notices for min rows:', noticesAfterMin);
	const hasMinError = noticesAfterMin.some(n => n.includes('requires at least 2 rows'));
	assert.ok(hasMinError, 'Expected "requires at least 2 rows" validation error message');
	console.log('Min rows validation error successfully displayed via AJAX!');

	// Step 2: Add 2nd row with blank required field
	console.log('\nAdding 2nd row with blank required title (violates required subfield)...');
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	// Remove previous notice banner so we can see new one
	await page.evaluate(() => {
		window.jQuery('.acf-notice.-error').remove();
		window.jQuery('form#post').trigger('submit');
	});

	await page.waitForSelector('.acf-notice.-error, .acf-error-message', { timeout: 10000 });
	await page.waitForTimeout(1000);

	const noticesAfterReq = await page.evaluate(() => {
		return Array.from(document.querySelectorAll('.acf-notice.-error, .acf-error-message')).map(el => el.textContent.trim());
	});
	console.log('Validation notices for required field:', noticesAfterReq);
	const hasReqError = noticesAfterReq.some(n => n.includes('Required Title is required') || n.includes('requires attention'));
	assert.ok(hasReqError, 'Expected required subfield error message');
	console.log('Required subfield validation error successfully displayed via AJAX!');

	console.log('\nE11 RESULT: PASS (ACF AJAX validation intercepts, displays errors, blocks save)');

	// --- E12: Max Rows Enforcement Test ---
	console.log('\n--- Running E12: Max Rows Enforcement ---');

	// Fill Row 2 required title
	rows = await page.$$('.rpk-repeater .rpk-row');
	assert.strictEqual(rows.length, 2, 'Expected 2 rows');
	const row2Title = await rows[1].$('input[name*="[field_sf_req_title]"]');
	await row2Title.fill('Row 2 Valid Title');

	// Add Row 3 (this reaches max: 3)
	console.log('Adding Row 3 (reaches max of 3)...');
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	rows = await page.$$('.rpk-repeater .rpk-row');
	assert.strictEqual(rows.length, 3, 'Row 3 added');
	const row3Title = await rows[2].$('input[name*="[field_sf_req_title]"]');
	await row3Title.fill('Row 3 Valid Title');

	// Verify counter text
	const counterText = await page.$eval('.rpk-repeater .rpk-counter, .rpk-repeater .rpk-row-counter', el => el.textContent.trim());
	console.log('Row counter text:', counterText);
	assert.strictEqual(counterText, '3 of 3 rows');

	// Verify + Add Row button disabled attribute
	const isAddDisabled = await page.$eval('.rpk-repeater .rpk-action-add', el => el.hasAttribute('disabled'));
	console.log('+ Add Row button disabled attribute:', isAddDisabled);
	assert.strictEqual(isAddDisabled, true);

	// Verify clicking Add Row is blocked
	await page.click('.rpk-repeater .rpk-action-add', { force: true });
	await page.waitForTimeout(300);
	const rowsAfterAddAttempt = await page.$$('.rpk-repeater .rpk-row');
	console.log('Row count after clicking disabled Add button:', rowsAfterAddAttempt.length);
	assert.strictEqual(rowsAfterAddAttempt.length, 3);

	// Screenshot max rows enforcement
	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e12-max-rows.png'), fullPage: true });

	// Save the post with 3 rows
	console.log('Saving post with 3 rows...');
	await saveClassicPost(page);

	// Reload to verify persistence
	console.log('Reloading to verify persistence of max rows...');
	await page.reload({ waitUntil: 'load' });

	const reloadedRows = await page.$$('.rpk-repeater .rpk-row');
	console.log('Persisted row count after reload:', reloadedRows.length);
	assert.strictEqual(reloadedRows.length, 3);

	const reloadedCounter = await page.$eval('.rpk-repeater .rpk-counter, .rpk-repeater .rpk-row-counter', el => el.textContent.trim());
	assert.strictEqual(reloadedCounter, '3 of 3 rows');

	console.log('\nE12 RESULT: PASS (Max rows enforced at UI, counter updated, button disabled, persisted cleanly)');

	await browser.close();
})();
