const path = require('path');
const assert = require('assert');
const { BASE_URL_SCF, createAdminSession, saveClassicPost } = require('./e2e-helper');

(async () => {
	console.log('=== Starting E15: Secure Custom Fields (SCF) Parity Test Suite ===');
	console.log('Target URL:', BASE_URL_SCF);

	const { browser, page } = await createAdminSession(BASE_URL_SCF);

	// 1. Verify SCF Field Group Editor and RepeaterKit registration
	console.log('\n--- Test SCF-1: Field Group List in SCF ---');
	await page.goto(`${BASE_URL_SCF}/wp-admin/edit.php?post_type=acf-field-group`);
	await page.waitForSelector('#the-list', { timeout: 10000 });
	const listTitle = await page.title();
	console.log('SCF Field Group screen title:', listTitle);
	assert.ok(listTitle.includes('Field Groups') || listTitle.includes('Custom Fields'));

	// 2. Post Editor CRUD on SCF with Rich Subfields
	console.log('\n--- Test SCF-2: Post Editor CRUD & Rich Subfields on SCF ---');
	await page.goto(`${BASE_URL_SCF}/wp-admin/post-new.php?post_type=page`);
	await page.fill('#title', 'SCF Parity Test Page');

	const repeater = await page.$('.rpk-repeater');
	assert.ok(repeater, 'Expected repeater container to render inside SCF post editor');

	// Add Row 1
	console.log('Adding Row 1 in SCF...');
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	let rows = await page.$$('.rpk-repeater .rpk-row');
	assert.strictEqual(rows.length, 1, 'Row 1 added on SCF');

	// Fill Row 1 fields
	await rows[0].$('input[name*="[field_sf_text]"]').then(el => el.fill('SCF Text Alpha'));
	await rows[0].$('select[name*="[field_sf_select]"]').then(el => el.selectOption('red'));
	await rows[0].$('input[type="checkbox"][name*="[field_sf_checkbox]"]').then(el => el.check());
	await rows[0].$('input[type="checkbox"][name*="[field_sf_bool]"]').then(el => el.check());

	await rows[0].evaluate(el => {
		const colors = el.querySelectorAll('input[name*="[field_sf_color]"]');
		colors.forEach(c => { c.value = '#00aa55'; });
		const dates = el.querySelectorAll('input[name*="[field_sf_date]"]');
		dates.forEach(d => { d.value = '20261225'; });
		const textarea = el.querySelector('textarea[name*="[field_sf_wysiwyg]"]');
		if (textarea) {
			textarea.value = '<p>SCF Parity Rich Editor Content</p>';
		}
	});

	// Add Row 2
	console.log('Adding Row 2 in SCF...');
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	rows = await page.$$('.rpk-repeater .rpk-row');
	assert.strictEqual(rows.length, 2, 'Row 2 added on SCF');

	await rows[1].$('input[name*="[field_sf_text]"]').then(el => el.fill('SCF Text Beta'));
	await rows[1].$('select[name*="[field_sf_select]"]').then(el => el.selectOption('blue'));

	// Test Move Up (Reorder)
	console.log('Reordering: moving Row 2 Up on SCF...');
	await page.click('.rpk-repeater .rpk-row:last-child .rpk-action-move-up');
	await page.waitForTimeout(500);

	const firstRowTextAfterMove = await page.$eval('.rpk-repeater .rpk-row:first-child input[name*="[field_sf_text]"]', el => el.value);
	console.log('First row text after move up on SCF:', firstRowTextAfterMove);
	assert.strictEqual(firstRowTextAfterMove, 'SCF Text Beta', 'Row 2 moved up to index 1 on SCF');

	// Test Duplication
	console.log('Duplicating Row 1 on SCF...');
	await page.click('.rpk-repeater .rpk-row:first-child .rpk-action-duplicate');
	await page.waitForTimeout(500);

	rows = await page.$$('.rpk-repeater .rpk-row');
	assert.strictEqual(rows.length, 3, 'Duplicated row created 3rd row on SCF');

	// Test Deletion
	console.log('Deleting duplicate row on SCF...');
	page.on('dialog', async dialog => {
		await dialog.accept();
	});
	await page.click('.rpk-repeater .rpk-row:nth-child(2) .rpk-action-delete');
	await page.waitForTimeout(500);

	rows = await page.$$('.rpk-repeater .rpk-row');
	assert.strictEqual(rows.length, 2, 'Deleted row restored count to 2 on SCF');

	// Test Collapse / Expand
	console.log('Testing Collapse All and Expand All on SCF...');
	await page.click('.rpk-repeater .rpk-action-collapse-all');
	await page.waitForTimeout(300);
	const allCollapsed = await page.evaluate(() => {
		const items = document.querySelectorAll('.rpk-repeater .rpk-row');
		return Array.from(items).every(el => el.classList.contains('rpk-row--collapsed'));
	});
	assert.ok(allCollapsed, 'All rows collapsed on SCF');

	await page.click('.rpk-repeater .rpk-action-expand-all');
	await page.waitForTimeout(300);
	const noneCollapsed = await page.evaluate(() => {
		const items = document.querySelectorAll('.rpk-repeater .rpk-row');
		return Array.from(items).every(el => !el.classList.contains('rpk-row--collapsed'));
	});
	assert.ok(noneCollapsed, 'All rows expanded on SCF');

	// Save Post on SCF
	console.log('Saving post on SCF...');
	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e15-scf-parity.png'), fullPage: true });
	await saveClassicPost(page);

	// Reload and verify persistence
	console.log('Reloading post on SCF to verify persistence...');
	await page.reload({ waitUntil: 'load' });

	rows = await page.$$('.rpk-repeater .rpk-row');
	assert.strictEqual(rows.length, 2, '2 rows persisted on SCF after reload');

	const savedRow1Text = await rows[0].$('input[name*="[field_sf_text]"]').then(el => el.inputValue());
	const savedRow2Text = await rows[1].$('input[name*="[field_sf_text]"]').then(el => el.inputValue());
	const savedRow2Color = await rows[1].$('input.wp-color-picker[name*="[field_sf_color]"]').then(el => el.inputValue());
	const savedRow2Date = await rows[1].$('input[name*="[field_sf_date]"]').then(el => el.inputValue());
	const savedRow2Wysiwyg = await rows[1].$('textarea[name*="[field_sf_wysiwyg]"]').then(el => el.inputValue());

	console.log('Persisted values on SCF:');
	console.log('  Row 1 Text:', savedRow1Text);
	console.log('  Row 2 Text:', savedRow2Text);
	console.log('  Row 2 Color:', savedRow2Color);
	console.log('  Row 2 Date:', savedRow2Date);
	console.log('  Row 2 WYSIWYG:', savedRow2Wysiwyg);

	assert.strictEqual(savedRow1Text, 'SCF Text Beta');
	assert.strictEqual(savedRow2Text, 'SCF Text Alpha');
	assert.strictEqual(savedRow2Color, '#00aa55');
	assert.strictEqual(savedRow2Date, '20261225');
	assert.ok(savedRow2Wysiwyg.includes('SCF Parity Rich Editor Content'));

	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e15-scf-post-saved.png'), fullPage: true });

	// 3. Test Validation and Limits on SCF
	console.log('\n--- Test SCF-3: AJAX Validation & Limits on SCF ---');
	await page.goto(`${BASE_URL_SCF}/wp-admin/post-new.php?post_type=rpk_val_test`);
	await page.fill('#title', 'SCF Validation Parity Post');

	// Add 1 row (violates min: 2)
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	rows = await page.$$('.rpk-repeater .rpk-row');
	await rows[0].$('input[name*="[field_sf_req_title]"]').then(el => el.fill('SCF Row 1'));

	// Trigger submit to run AJAX validation
	console.log('Triggering form submit on SCF with only 1 row...');
	await page.evaluate(() => {
		window.jQuery('form#post').trigger('submit');
	});

	await page.waitForSelector('.acf-notice.-error, .acf-error-message', { timeout: 10000 });
	await page.waitForTimeout(1000);

	const scfNotices = await page.evaluate(() => {
		return Array.from(document.querySelectorAll('.acf-notice.-error, .acf-error-message')).map(el => el.textContent.trim());
	});
	console.log('SCF validation notices for min rows:', scfNotices);
	const scfHasMinError = scfNotices.some(n => n.includes('requires at least 2 rows'));
	assert.ok(scfHasMinError, 'Expected "requires at least 2 rows" error on SCF');

	console.log('\nE15 RESULT: PASS (Full behavioral parity on Secure Custom Fields 6.9.7: field type loading, CRUD, rich subfields, reordering, duplication, deletion, collapse/expand, persistence, and AJAX validation)');

	await browser.close();
})();
