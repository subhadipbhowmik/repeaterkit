const { chromium } = require('playwright');
const path = require('path');

(async () => {
	const browser = await chromium.launch({ headless: true });
	const page = await browser.newPage();

	await page.goto('http://127.0.0.1:8081/wp-login.php');
	await page.fill('#user_login', 'admin');
	await page.fill('#user_pass', 'password123');
	await Promise.all([
		page.waitForNavigation({ waitUntil: 'networkidle' }),
		page.click('#wp-submit')
	]);

	await page.goto('http://127.0.0.1:8081/wp-admin/post-new.php', { waitUntil: 'networkidle' });
	console.log('Opened post-new. URL:', page.url());

	await page.fill('#title', 'Test Publish Post');

	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	const row = await page.$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	console.log('Row found:', !!row);

	await row.$('input[type="text"]').then(el => el.fill('Fast Performance'));
	await row.$('input[type="number"]').then(el => el.fill('99'));
	await row.$('input[type="url"]').then(el => el.fill('https://example.com/fast'));

	console.log('Clicking #publish...');
	await page.click('#publish');

	await page.waitForTimeout(4000);
	console.log('URL after clicking #publish:', page.url());

	const notices = await page.$$eval('.notice, .error, #message', els => els.map(e => e.innerText));
	console.log('Notices on page:', notices);

	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/debug-publish.png'), fullPage: true });

	await browser.close();
})();
