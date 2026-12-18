const { BASE_URL_ACF, createAdminSession } = require('./e2e-helper');

(async () => {
	const { browser, page } = await createAdminSession(BASE_URL_ACF);
	await page.goto(`${BASE_URL_ACF}/wp-admin/post-new.php?post_type=rpk_val_test`);
	await page.fill('#title', 'E2E Validation and Limits Post');

	// Add 1 row
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(500);

	// Log all network requests
	page.on('request', req => {
		if (req.url().includes('admin-ajax')) {
			console.log('AJAX request:', req.url(), req.postData());
		}
	});
	page.on('response', async res => {
		if (res.url().includes('admin-ajax')) {
			try {
				const body = await res.text();
				console.log('AJAX response:', body);
			} catch (e) {}
		}
	});

	// Trigger submit via jQuery
	console.log('Triggering submit via jQuery...');
	await page.evaluate(() => {
		window.jQuery('form#post').trigger('submit');
	});

	await page.waitForTimeout(3000);

	const noticeHtml = await page.evaluate(() => {
		const errors = Array.from(document.querySelectorAll('.acf-notice, .acf-error, .notice-error, .acf-error-message')).map(el => el.outerHTML);
		return errors;
	});
	console.log('Notices found:', noticeHtml);

	await browser.close();
})();
