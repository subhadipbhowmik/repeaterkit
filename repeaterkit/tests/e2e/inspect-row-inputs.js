const { chromium } = require('playwright');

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
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	const inputs = await page.$$eval('.rpk-repeater .rpk-row[data-rpk-row="1"] input, .rpk-repeater .rpk-row[data-rpk-row="1"] textarea', els => 
		els.map(e => ({ tag: e.tagName, name: e.name, type: e.type, cls: e.className }))
	);
	console.log('Inputs inside new row:', JSON.stringify(inputs, null, 2));

	await browser.close();
})();
