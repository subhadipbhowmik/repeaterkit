const { chromium } = require('playwright');
const path = require('path');

(async () => {
	const browser = await chromium.launch({ headless: true });
	const page = await browser.newPage();

	console.log('Logging in to site-acf...');
	await page.goto('http://127.0.0.1:8081/wp-login.php');
	await page.fill('#user_login', 'admin');
	await page.fill('#user_pass', 'password123');
	await Promise.all([
		page.waitForNavigation({ waitUntil: 'networkidle' }),
		page.click('#wp-submit')
	]);

	console.log('Navigating to ACF Field Group Editor...');
	await page.goto('http://127.0.0.1:8081/wp-admin/post-new.php?post_type=acf-field-group', { waitUntil: 'networkidle' });

	// Set title
	await page.fill('input[name="post_title"], #title', 'E2E Test Features Group');

	// Click Add Field
	console.log('Adding field...');
	await page.click('.acf-btn.add-field, .add-field, [data-event="add-field"]');
	await page.waitForTimeout(500);

	// Fill label and name
	await page.fill('.acf-field-setting-label input[type="text"]', 'Test Features');
	await page.fill('.acf-field-setting-name input[type="text"]', 'test_features');

	// Select repeaterkit_repeater
	console.log('Selecting repeaterkit_repeater type...');
	await page.evaluate(() => {
		const select = document.querySelector('.acf-field-setting-type select');
		select.value = 'repeaterkit_repeater';
		window.jQuery(select).trigger('change');
	});
	await page.waitForTimeout(1500);

	// Add 3 subfields
	console.log('Adding 3 subfields...');
	await page.click('.rpk-add-subfield');
	await page.click('.rpk-add-subfield');
	await page.click('.rpk-add-subfield');

	const rows = await page.$$('.rpk-subfield-row');
	console.log('Subfield rows created:', rows.length);

	// Fill subfield 1: text
	await rows[0].$('.rpk-sf-label').then(el => el.fill('Feature Title'));
	await rows[0].$('.rpk-sf-name').then(el => el.fill('feature_title'));
	await rows[0].$('.rpk-sf-type').then(el => el.selectOption('text'));

	// Fill subfield 2: number
	await rows[1].$('.rpk-sf-label').then(el => el.fill('Feature Count'));
	await rows[1].$('.rpk-sf-name').then(el => el.fill('feature_count'));
	await rows[1].$('.rpk-sf-type').then(el => el.selectOption('number'));

	// Fill subfield 3: url
	await rows[2].$('.rpk-sf-label').then(el => el.fill('Feature Link'));
	await rows[2].$('.rpk-sf-name').then(el => el.fill('feature_link'));
	await rows[2].$('.rpk-sf-type').then(el => el.selectOption('url'));

	console.log('Saving field group with button.acf-btn.acf-publish...');
	await Promise.all([
		page.waitForNavigation({ waitUntil: 'networkidle' }).catch(() => {}),
		page.click('button.acf-btn.acf-publish')
	]);

	await page.waitForTimeout(2000);
	console.log('Post-save URL:', page.url());

	const screenshotPath = path.resolve('docs/evidence/e2e/screenshots/e1-field-group-saved.png');
	await page.screenshot({ path: screenshotPath, fullPage: true });
	console.log('Screenshot saved to:', screenshotPath);

	// Reload to verify persistence
	console.log('Reloading page to verify persistence...');
	await page.reload({ waitUntil: 'networkidle' });
	await page.waitForTimeout(2000);

	const reloadedRows = await page.$$('.rpk-subfield-row');
	console.log('Subfield rows after reload:', reloadedRows.length);

	if (reloadedRows.length >= 3) {
		const val1 = await reloadedRows[0].$('.rpk-sf-name').then(el => el.inputValue());
		const val2 = await reloadedRows[1].$('.rpk-sf-name').then(el => el.inputValue());
		const val3 = await reloadedRows[2].$('.rpk-sf-name').then(el => el.inputValue());
		console.log('Reloaded names:', val1, val2, val3);

		if (val1 === 'feature_title' && val2 === 'feature_count' && val3 === 'feature_link') {
			console.log('E1 TEST RESULT: PASS');
		} else {
			console.log('E1 TEST RESULT: FAIL - Field names mismatch');
		}
	} else {
		console.log('E1 TEST RESULT: FAIL - Subfields not persisted');
	}

	await browser.close();
})();
