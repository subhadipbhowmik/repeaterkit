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

	await page.fill('#title', 'Real Submit Test Post');

	// Add row
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	const row = await page.$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	await row.$('input[type="text"]').then(el => el.fill('Value A'));
	await row.$('input[type="number"]').then(el => el.fill('42'));
	await row.$('input[type="url"]').then(el => el.fill('https://example.com/a'));

	console.log('Submitting form via page.evaluate...');
	await Promise.all([
		page.waitForNavigation({ waitUntil: 'networkidle' }),
		page.evaluate(() => {
			document.querySelector('form#post').submit();
		})
	]);

	console.log('After submit URL:', page.url());

	// Check postmeta for this post
	const match = page.url().match(/post=(\d+)/);
	console.log('Post ID in URL:', match ? match[1] : 'NONE');

	const persistedRows = await page.$$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	console.log('Persisted rows on edit screen:', persistedRows.length);

	if (persistedRows.length > 0) {
		const val1 = await persistedRows[0].$('input[type="text"]').then(el => el.inputValue());
		const val2 = await persistedRows[0].$('input[type="number"]').then(el => el.inputValue());
		const val3 = await persistedRows[0].$('input[type="url"]').then(el => el.inputValue());
		console.log('Persisted values:', val1, val2, val3);
	}

	await browser.close();
})();
