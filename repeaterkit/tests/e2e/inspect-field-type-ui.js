const { chromium } = require('playwright');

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

	const settingTypeHtml = await page.$eval('.acf-field-setting-type', el => el.outerHTML);
	console.log('Setting type HTML preview:\n', settingTypeHtml.substring(0, 500));

	await browser.close();
})();
