const { chromium } = require('playwright');
const path = require('path');

(async () => {
	const browser = await chromium.launch({ headless: true });
	const page = await browser.newPage();

	await page.goto('http://127.0.0.1:8081/wp-login.php');
	await page.fill('#user_login', 'admin');
	await page.fill('#user_pass', 'password123');
	await page.click('#wp-submit');
	await page.waitForURL('**/wp-admin/**');

	await page.goto('http://127.0.0.1:8081/wp-admin/post-new.php?post_type=acf-field-group');
	await page.click('.acf-btn.add-field, .add-field, [data-event="add-field"]');
	await page.waitForTimeout(1000);

	// Select repeaterkit_repeater
	await page.evaluate(() => {
		const select = document.querySelector('.acf-field-setting-type select');
		select.value = 'repeaterkit_repeater';
		window.jQuery(select).trigger('change');
	});

	await page.waitForTimeout(2000);

	// Check if .rpk-subfields-setting is rendered
	const hasSubfieldSetting = await page.$('.rpk-subfields-setting');
	console.log('Subfield builder setting found:', !!hasSubfieldSetting);

	const screenshotPath = path.resolve('docs/evidence/e2e/screenshots/rpk-settings-rendered.png');
	await page.screenshot({ path: screenshotPath, fullPage: true });
	console.log('Screenshot saved to:', screenshotPath);

	await browser.close();
})();
