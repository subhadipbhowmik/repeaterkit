const { chromium } = require('playwright');

const BASE_URL_ACF = 'http://127.0.0.1:8081';
const BASE_URL_SCF = 'http://127.0.0.1:8082';
const ADMIN_USER = 'admin';
const ADMIN_PASS = 'password123';

async function createAdminSession(baseUrl = BASE_URL_ACF, contextOptions = {}) {
	const browser = await chromium.launch({ headless: true });
	const context = await browser.newContext(contextOptions);
	const page = await context.newPage();

	await page.goto(`${baseUrl}/wp-login.php`);
	await page.fill('#user_login', ADMIN_USER);
	await page.fill('#user_pass', ADMIN_PASS);
	await page.click('#wp-submit');
	await page.waitForURL('**/wp-admin/**');

	return { browser, context, page };
}

async function saveClassicPost(page) {
	await Promise.all([
		page.waitForNavigation({ waitUntil: 'load' }),
		page.evaluate(() => {
			document.querySelector('form#post').submit();
		})
	]);
}

module.exports = {
	BASE_URL_ACF,
	BASE_URL_SCF,
	ADMIN_USER,
	ADMIN_PASS,
	createAdminSession,
	saveClassicPost
};
