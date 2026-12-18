const { BASE_URL_ACF, createAdminSession } = require('./e2e-helper');

(async () => {
	const { browser, page } = await createAdminSession(BASE_URL_ACF);
	await page.goto(`${BASE_URL_ACF}/wp-admin/post-new.php?post_type=page`);
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(1000);

	const row = await page.$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	const inputs = await row.$$eval('input, select, textarea', els => els.map(e => ({ name: e.name, type: e.type, cls: e.className, val: e.value })));
	console.log('Row inputs on page:', JSON.stringify(inputs, null, 2));

	await browser.close();
})();
