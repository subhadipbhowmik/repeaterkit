const { BASE_URL_ACF, createAdminSession } = require('./e2e-helper');

(async () => {
	const { browser, page } = await createAdminSession(BASE_URL_ACF);
	await page.goto(`${BASE_URL_ACF}/wp-admin/post-new.php?post_type=page`);
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	const info = await page.evaluate(() => {
		const field = document.querySelector('.rpk-repeater [data-type="color_picker"]');
		if (!field) return 'No color_picker field found';
		const inputs = Array.from(field.querySelectorAll('input')).map(i => ({
			type: i.type,
			name: i.name,
			className: i.className,
			value: i.value,
			visible: i.offsetParent !== null
		}));
		return { outerHTML: field.outerHTML, inputs };
	});

	console.log('Color info:', JSON.stringify(info, null, 2));
	await browser.close();
})();
