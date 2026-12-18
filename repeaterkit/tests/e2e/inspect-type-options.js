const { chromium } = require('playwright');

(async () => {
	const browser = await chromium.launch({ headless: true });
	const page = await browser.newPage();

	await page.goto('http://127.0.0.1:8081/wp-login.php');
	await page.fill('#user_login', 'admin');
	await page.fill('#user_pass', 'password123');
	await page.click('#wp-submit');
	await page.waitForURL('**/wp-admin/**');

	await page.goto('http://127.0.0.1:8081/wp-admin/post-new.php?post_type=acf-field-group');

	// Click Add Field
	await page.click('.acf-btn.add-field, .add-field, [data-event="add-field"]');
	await page.waitForTimeout(1000);

	// Find the type select
	const typeOptions = await page.$$eval('.acf-field-setting-type select option, select[name*="[type]"] option', opts => 
		opts.map(o => ({ value: o.value, text: o.text }))
	);

	console.log('Total type options found:', typeOptions.length);
	const rpkOption = typeOptions.find(o => o.value === 'repeaterkit_repeater');
	console.log('RepeaterKit option:', rpkOption);

	await browser.close();
})();
