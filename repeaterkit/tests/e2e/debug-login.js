const { chromium } = require('playwright');
const path = require('path');

(async () => {
	const browser = await chromium.launch({ headless: true });
	const page = await browser.newPage();
	await page.goto('http://127.0.0.1:8081/wp-login.php');

	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/login-page.png') });

	await page.fill('#user_login', 'admin');
	await page.fill('#user_pass', 'password123');
	await Promise.all([
		page.waitForNavigation({ waitUntil: 'networkidle' }).catch(e => console.log('nav error:', e.message)),
		page.click('#wp-submit')
	]);

	console.log('Current URL after submit:', page.url());
	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/after-login.png') });

	await browser.close();
})();
