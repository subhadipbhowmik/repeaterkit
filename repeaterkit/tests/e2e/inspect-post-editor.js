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
	await page.waitForTimeout(2000);

	// Close welcome guide dialog if present in Gutenberg
	const welcomeClose = await page.$('.components-modal__header button[aria-label="Close"], button[aria-label="Close dialog"]');
	if (welcomeClose) {
		console.log('Closing Block Editor welcome guide...');
		await welcomeClose.click();
		await page.waitForTimeout(500);
	}

	const hasRepeater = await page.$('.rpk-repeater');
	console.log('Repeater container .rpk-repeater found on post-new:', !!hasRepeater);

	const screenshotPath = path.resolve('docs/evidence/e2e/screenshots/post-editor-rendered.png');
	await page.screenshot({ path: screenshotPath, fullPage: true });
	console.log('Screenshot saved to:', screenshotPath);

	await browser.close();
})();
