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

	await page.goto('http://127.0.0.1:8081/wp-admin/post-new.php?post_type=acf-field-group', { waitUntil: 'networkidle' });

	const buttons = await page.$$eval('button, input[type="submit"], a.button', els => 
		els.map(e => ({ tag: e.tagName, text: (e.innerText || e.value || '').trim(), id: e.id, cls: e.className }))
	);
	const saveButtons = buttons.filter(b => (b.text || '').toLowerCase().includes('save') || (b.text || '').toLowerCase().includes('publish'));
	console.log('Save/Publish buttons found:', JSON.stringify(saveButtons, null, 2));

	await browser.close();
})();
