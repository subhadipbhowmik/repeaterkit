const { BASE_URL_SCF, createAdminSession } = require('./e2e-helper');

(async () => {
	const { browser, page } = await createAdminSession(BASE_URL_SCF);
	await page.goto(`${BASE_URL_SCF}/wp-admin/post-new.php?post_type=page`);
	console.log('Page URL:', page.url());
	console.log('Page title:', await page.title());

	const hasRepeater = await page.$('.rpk-repeater');
	const hasGutenberg = await page.$('.block-editor-page, .edit-post-layout');
	const hasPostDiv = await page.$('#post');
	console.log('hasRepeater:', !!hasRepeater);
	console.log('hasGutenberg:', !!hasGutenberg);
	console.log('hasPostDiv:', !!hasPostDiv);

	const metaBoxes = await page.evaluate(() => {
		return Array.from(document.querySelectorAll('.postbox')).map(el => ({
			id: el.id,
			title: el.querySelector('h2') ? el.querySelector('h2').textContent.trim() : ''
		}));
	});
	console.log('Meta boxes found:', metaBoxes);

	await page.screenshot({ path: 'docs/evidence/e2e/screenshots/scf-debug-page.png', fullPage: true });
	await browser.close();
})();
