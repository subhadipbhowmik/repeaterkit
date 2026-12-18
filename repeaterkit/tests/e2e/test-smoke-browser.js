const { chromium } = require('playwright');
const path = require('path');

(async () => {
	console.log('Launching browser...');
	const browser = await chromium.launch({ headless: true });
	const page = await browser.newPage();

	console.log('Navigating to login...');
	await page.goto('http://127.0.0.1:8081/wp-login.php');

	await page.fill('#user_login', 'admin');
	await page.fill('#user_pass', 'password123');
	await page.click('#wp-submit');

	await page.waitForURL('**/wp-admin/**');
	console.log('Logged in successfully. URL:', page.url());

	const screenshotPath = path.resolve('docs/evidence/e2e/screenshots/smoke-login.png');
	await page.screenshot({ path: screenshotPath });
	console.log('Saved screenshot to:', screenshotPath);

	await browser.close();
	console.log('Browser test complete.');
})();
