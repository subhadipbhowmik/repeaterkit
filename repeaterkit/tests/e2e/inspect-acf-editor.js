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
	console.log('Navigated to ACF field group new post:', page.url());

	const titleSelector = 'input[name="post_title"], #title';
	const titleEl = await page.$(titleSelector);
	console.log('Title input found:', !!titleEl);

	const addFieldBtn = await page.$('.acf-btn[data-name="add-field"], .acf-btn.add-field, .add-field');
	console.log('Add Field button found:', !!addFieldBtn);

	const screenshotPath = path.resolve('docs/evidence/e2e/screenshots/acf-field-group-editor.png');
	await page.screenshot({ path: screenshotPath, fullPage: true });
	console.log('Screenshot saved to:', screenshotPath);

	await browser.close();
})();
