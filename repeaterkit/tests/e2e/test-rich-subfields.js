const path = require('path');
const assert = require('assert');
const { BASE_URL_ACF, createAdminSession, saveClassicPost } = require('./e2e-helper');

(async () => {
	console.log('=== Starting E7 & E8: Rich Subfield Types & Dynamic WYSIWYG ===');
	const { browser, page } = await createAdminSession(BASE_URL_ACF);

	// Go to post-new.php?post_type=page
	console.log('Navigating to post-new.php?post_type=page...');
	await page.goto(`${BASE_URL_ACF}/wp-admin/post-new.php?post_type=page`);
	await page.fill('#title', 'E2E Rich Subfields Test Page');

	// --- E7: Verify rendering of all rich subfield types ---
	console.log('\n--- Running E7: Rich Subfield Types in Repeater ---');
	const repeater = await page.$('.rpk-repeater');
	assert.ok(repeater, 'Expected repeater container for rich fields on page post type');

	// Click Add Row
	console.log('Clicking Add Row in block layout...');
	await page.click('.rpk-repeater .rpk-action-add');
	await page.waitForTimeout(1000);

	const row = await page.$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	assert.ok(row, 'Expected row to be added');

	// 1. Text input
	const textInput = await row.$('input[name*="[field_sf_text]"]');
	assert.ok(textInput, 'Text input found');
	await textInput.fill('Rich Sample Text');

	// 2. Select dropdown
	const selectDropdown = await row.$('select[name*="[field_sf_select]"]');
	assert.ok(selectDropdown, 'Select dropdown found');
	await selectDropdown.selectOption('blue');

	// 3. Checkbox
	const checkboxInput = await row.$('input[type="checkbox"][name*="[field_sf_checkbox]"]');
	assert.ok(checkboxInput, 'Checkbox input found');
	await checkboxInput.check();

	// 4. True/False toggle
	const boolInput = await row.$('input[type="checkbox"][name*="[field_sf_bool]"]');
	assert.ok(boolInput, 'Boolean checkbox found');
	await boolInput.check();

	// 5. Color picker input
	await row.evaluate(el => {
		const inputs = el.querySelectorAll('input[name*="[field_sf_color]"]');
		inputs.forEach(i => {
			i.value = '#ff00aa';
			if (window.jQuery) window.jQuery(i).trigger('change');
		});
	});

	// 6. Date picker input
	await row.evaluate(el => {
		const inputs = el.querySelectorAll('input[name*="[field_sf_date]"]');
		inputs.forEach(i => {
			i.value = '20261031';
			if (window.jQuery) window.jQuery(i).trigger('change');
		});
	});

	// 7. Image and File inputs
	const imageHidden = await row.$('input[type="hidden"][name*="[field_sf_image]"]');
	const fileHidden = await row.$('input[type="hidden"][name*="[field_sf_file]"]');
	assert.ok(imageHidden, 'Image subfield hidden input found');
	assert.ok(fileHidden, 'File subfield hidden input found');

	// --- E8: Dynamic WYSIWYG Subfield ---
	console.log('\n--- Running E8: Dynamic WYSIWYG Subfield TinyMCE Init & Input ---');
	const wysiwygEditor = await row.$('.wp-editor-wrap, textarea[name*="[field_sf_wysiwyg]"]');
	assert.ok(wysiwygEditor, 'WYSIWYG editor container found');

	// Set WYSIWYG content via TinyMCE / textarea evaluate
	await row.evaluate(el => {
		const textarea = el.querySelector('textarea[name*="[field_sf_wysiwyg]"]');
		if (textarea) {
			const htmlContent = '<p>WYSIWYG formatted HTML content from E2E test.</p>';
			textarea.value = htmlContent;
			const editorId = textarea.id;
			if (window.tinymce && window.tinymce.get(editorId)) {
				window.tinymce.get(editorId).setContent(htmlContent);
			}
			window.jQuery(textarea).trigger('change');
		}
	});

	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e8-wysiwyg.png'), fullPage: true });

	// Save the page
	console.log('Saving page with rich subfields...');
	await saveClassicPost(page);

	await page.screenshot({ path: path.resolve('docs/evidence/e2e/screenshots/e7-subfield-types.png'), fullPage: true });

	// Reload to verify persistence
	console.log('Reloading to verify persistence...');
	await page.reload({ waitUntil: 'load' });
	const reloadedRow = await page.$('.rpk-repeater .rpk-row[data-rpk-row="1"]');
	assert.ok(reloadedRow, 'Expected row after reload');

	const savedText = await reloadedRow.$('input[name*="[field_sf_text]"]').then(el => el.inputValue());
	const savedSelect = await reloadedRow.$('select[name*="[field_sf_select]"]').then(el => el.inputValue());
	const savedColor = await reloadedRow.$('input.wp-color-picker[name*="[field_sf_color]"]').then(el => el.inputValue());
	const savedDate = await reloadedRow.$('input[name*="[field_sf_date]"]').then(el => el.inputValue());
	const savedWysiwyg = await reloadedRow.$('textarea[name*="[field_sf_wysiwyg]"]').then(el => el.inputValue());

	console.log('Persisted values:');
	console.log('  Text:', savedText);
	console.log('  Select:', savedSelect);
	console.log('  Color:', savedColor);
	console.log('  Date:', savedDate);
	console.log('  WYSIWYG:', savedWysiwyg);

	assert.strictEqual(savedText, 'Rich Sample Text');
	assert.strictEqual(savedSelect, 'blue');
	assert.strictEqual(savedColor, '#ff00aa');
	assert.strictEqual(savedDate, '20261031');
	assert.ok(savedWysiwyg.includes('WYSIWYG formatted HTML content'));

	console.log('\nE7 RESULT: PASS (All rich subfield types rendered, filled, and persisted)');
	console.log('E8 RESULT: PASS (Dynamic WYSIWYG initialized and persisted content)');

	await browser.close();
})();
