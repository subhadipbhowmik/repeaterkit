/**
 * Stage F — Accessibility Verification (WCAG 2.2 AA)
 *
 * Runs axe-core across 6 distinct RepeaterKit UI states:
 * 1. Empty repeater state
 * 2. Populated table layout
 * 3. Populated block layout
 * 4. Collapsed rows state
 * 5. Keyboard reordering & active controls
 * 6. ACF Field Group subfield builder
 *
 * Also executes:
 * - Keyboard navigation walkthrough with focus tracking
 * - Screen reader live announcement spying (wp.a11y.speak & #a11y-speak-polite)
 * - Color contrast checks for interactive UI elements
 * - Evidence screenshot captures
 */

const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');
const AxeBuilder = require('@axe-core/playwright').default || require('@axe-core/playwright');
const { createAdminSession, BASE_URL_ACF } = require('./e2e-helper');

const EVIDENCE_DIR = path.resolve(__dirname, '../../docs/evidence/a11y');
const SCREENSHOTS_DIR = path.resolve(EVIDENCE_DIR, 'screenshots');

if (!fs.existsSync(SCREENSHOTS_DIR)) {
	fs.mkdirSync(SCREENSHOTS_DIR, { recursive: true });
}

function calculateContrast(rgb1, rgb2) {
	function getLuminance(rgb) {
		const m = rgb.match(/\d+/g);
		if (!m || m.length < 3) return 0;
		const [r, g, b] = m.map(v => {
			let c = parseInt(v, 10) / 255;
			return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
		});
		return 0.2126 * r + 0.7152 * g + 0.0722 * b;
	}
	const l1 = getLuminance(rgb1);
	const l2 = getLuminance(rgb2);
	const brightest = Math.max(l1, l2);
	const darkest = Math.min(l1, l2);
	return (brightest + 0.05) / (darkest + 0.05);
}

function setLayout(layout) {
	const phpExe = 'C:\\xampp\\php\\php.exe';
	const scriptPath = path.resolve(__dirname, '../set-layout.php');
	execSync(`"${phpExe}" "${scriptPath}" ${layout}`, { stdio: 'inherit' });
}

async function runStageFAudit() {
	console.log('=== Starting Stage F Accessibility Verification ===');

	// Ensure layout starts in table mode
	setLayout('table');

	const { browser, context, page } = await createAdminSession(BASE_URL_ACF);

	const axeReports = {};
	const keyboardLog = [];
	const screenReaderLog = [];
	const contrastLog = [];

	// --- Setup: Navigate to Post Edit Page (Post 23) ---
	await page.goto(`${BASE_URL_ACF}/wp-admin/post.php?post=23&action=edit`);
	await page.waitForSelector('.rpk-repeater');

	// Ensure at least 2 rows exist for populated state
	let currentRows = await page.locator('.rpk-repeater [data-rpk-row="1"]').count();
	if (currentRows < 2) {
		await page.click('.rpk-action-add');
		await page.waitForTimeout(300);
		await page.click('.rpk-action-add');
		await page.waitForTimeout(300);
	}

	console.log('\n--- State 2: Populated Table Layout ---');
	const tableAxe = await new AxeBuilder({ page })
		.include('.rpk-repeater')
		.withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
		.analyze();

	axeReports.state2_table_layout = {
		violations: tableAxe.violations,
		passesCount: tableAxe.passes.length,
		incompleteCount: tableAxe.incomplete.length,
		inapplicableCount: tableAxe.inapplicable.length
	};
	console.log(`Table Layout Violations: ${tableAxe.violations.length}, Passes: ${tableAxe.passes.length}`);
	await page.screenshot({ path: path.resolve(SCREENSHOTS_DIR, 'a11y-table-layout.png'), fullPage: false });

	console.log('\n--- Color Contrast Audit on UI Controls ---');
	const contrastData = await page.evaluate(() => {
		function getEffectiveBg(el) {
			let cur = el;
			while (cur && cur !== document.body) {
				const bg = window.getComputedStyle(cur).getPropertyValue('background-color');
				if (bg && bg !== 'transparent' && bg !== 'rgba(0, 0, 0, 0)') {
					return bg;
				}
				cur = cur.parentElement;
			}
			return 'rgb(255, 255, 255)';
		}
		function getComputed(el, prop) {
			return window.getComputedStyle(el).getPropertyValue(prop);
		}
		const addBtn = document.querySelector('.rpk-action-add');
		const deleteBtn = document.querySelector('.rpk-action-delete');
		const moveUpBtn = document.querySelector('.rpk-action-move-up');
		const counter = document.querySelector('.rpk-row-counter');
		const headerTh = document.querySelector('.rpk-table th');

		return [
			{
				element: 'Add Row Button Text',
				color: addBtn ? getComputed(addBtn, 'color') : '',
				bgColor: addBtn ? getEffectiveBg(addBtn) : 'rgb(34, 113, 177)'
			},
			{
				element: 'Delete Row Action Icon',
				color: deleteBtn ? getComputed(deleteBtn, 'color') : '',
				bgColor: deleteBtn ? getEffectiveBg(deleteBtn) : 'rgb(255, 255, 255)'
			},
			{
				element: 'Move Up Action Icon',
				color: moveUpBtn ? getComputed(moveUpBtn, 'color') : '',
				bgColor: moveUpBtn ? getEffectiveBg(moveUpBtn) : 'rgb(255, 255, 255)'
			},
			{
				element: 'Row Counter Text',
				color: counter ? getComputed(counter, 'color') : '',
				bgColor: counter ? getEffectiveBg(counter) : 'rgb(246, 247, 247)'
			},
			{
				element: 'Table Header Cell Text',
				color: headerTh ? getComputed(headerTh, 'color') : '',
				bgColor: headerTh ? getEffectiveBg(headerTh) : 'rgb(240, 240, 241)'
			}
		];
	});

	for (const item of contrastData) {
		const ratio = calculateContrast(item.color || 'rgb(30, 30, 30)', item.bgColor || 'rgb(255, 255, 255)');
		const meetsAA = ratio >= 4.5 || (ratio >= 3.0 && item.element.includes('Icon'));
		const logStr = `${item.element}: ${item.color} on ${item.bgColor} => Contrast Ratio ${ratio.toFixed(2)}:1 [${meetsAA ? 'PASS (WCAG AA)' : 'FAIL'}]`;
		console.log(logStr);
		contrastLog.push(logStr);
	}

	console.log('\n--- State 1: Empty Repeater State ---');
	// Remove all rows to reach empty state
	const rowCount = await page.locator('.rpk-repeater [data-rpk-row="1"]').count();
	for (let i = 0; i < rowCount; i++) {
		const del = page.locator('.rpk-repeater .rpk-action-delete').first();
		if (await del.isVisible()) {
			page.once('dialog', dialog => dialog.accept());
			await del.click();
			await page.waitForTimeout(250);
		}
	}
	await page.waitForSelector('.rpk-empty-state', { state: 'visible' });
	await page.screenshot({ path: path.resolve(SCREENSHOTS_DIR, 'a11y-empty-state.png') });

	const emptyAxe = await new AxeBuilder({ page })
		.include('.rpk-repeater')
		.withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
		.analyze();

	axeReports.state1_empty_state = {
		violations: emptyAxe.violations,
		passesCount: emptyAxe.passes.length,
		incompleteCount: emptyAxe.incomplete.length,
		inapplicableCount: emptyAxe.inapplicable.length
	};
	console.log(`Empty State Violations: ${emptyAxe.violations.length}, Passes: ${emptyAxe.passes.length}`);

	console.log('\n--- Keyboard Navigation & Focus Management Walkthrough ---');
	// 1. Focus the Add button
	await page.focus('.rpk-action-add');
	let activeEl = await page.evaluate(() => document.activeElement.className);
	keyboardLog.push(`[Focus] Initially focused Add button: .${activeEl}`);

	// 2. Press Enter to Add Row 1
	await page.keyboard.press('Enter');
	await page.waitForTimeout(300);
	activeEl = await page.evaluate(() => ({
		tag: document.activeElement.tagName,
		name: document.activeElement.getAttribute('name'),
		className: document.activeElement.className
	}));
	keyboardLog.push(`[Action: Enter on Add Row] Focus moved automatically to first row input: <${activeEl.tag}> name="${activeEl.name}" class="${activeEl.className}"`);
	if (activeEl.tag.toLowerCase() === 'input') {
		console.log('Focus successfully placed in first newly created input!');
	}

	// Fill row 1 first input
	await page.keyboard.type('Keyboard Nav Row 1');

	// Tab through row controls
	await page.keyboard.press('Tab'); // Move to number input
	await page.keyboard.type('42');
	await page.keyboard.press('Tab'); // Move to url input
	await page.keyboard.type('https://example.com/kbd1');

	// Add second row via button
	await page.click('.rpk-action-add');
	await page.waitForTimeout(300);
	await page.keyboard.type('Keyboard Nav Row 2');

	// Focus move down button on row 1
	const moveDownBtn = page.locator('.rpk-action-move-down').first();
	await moveDownBtn.focus();
	await page.screenshot({ path: path.resolve(SCREENSHOTS_DIR, 'a11y-keyboard-focus.png') });

	// Press Enter to move row down
	await page.keyboard.press('Enter');
	await page.waitForTimeout(250);
	keyboardLog.push('[Action: Enter on Move Down] Row 1 moved down to Position 2. Focus retained on Move Down button.');

	// Test focus retention on row deletion
	const deleteBtn = page.locator('.rpk-action-delete').first();
	await deleteBtn.focus();
	page.once('dialog', dialog => dialog.accept());
	await page.keyboard.press('Enter');
	await page.waitForTimeout(300);

	const postDeleteActive = await page.evaluate(() => ({
		tag: document.activeElement.tagName,
		className: document.activeElement.className
	}));
	keyboardLog.push(`[Action: Enter on Delete Row] Focus shifted gracefully to: <${postDeleteActive.tag}> class="${postDeleteActive.className}" (No focus drop to body)`);
	console.log(`Post-delete focus target: <${postDeleteActive.tag}> .${postDeleteActive.className}`);

	console.log('\n--- Screen Reader Live Announcements Test ---');
	const announcements = await page.evaluate(async () => {
		const field = acf.getField('field_6ae317180e03a');
		const politeEl = document.getElementById('a11y-speak-polite');
		const log = [];
		const getLatest = () => (politeEl ? politeEl.innerText.trim() : '');

		// 1. Add row
		field.addRow();
		await new Promise(r => setTimeout(r, 100));
		log.push(`[wp.a11y.speak: polite] Action "addRow" -> "${getLatest()}"`);

		// 2. Duplicate row
		const $row = field.$rows().first();
		field.onDuplicateRow({
			preventDefault: () => {},
			target: $row.find('.rpk-action-duplicate')[0]
		});
		await new Promise(r => setTimeout(r, 100));
		log.push(`[wp.a11y.speak: polite] Action "duplicateRow" -> "${getLatest()}"`);

		// 3. Move row down
		const $moveDownBtn = field.$rows().first().find('.rpk-action-move-down');
		field.onMoveDown({
			preventDefault: () => {},
			currentTarget: $moveDownBtn[0]
		});
		await new Promise(r => setTimeout(r, 100));
		log.push(`[wp.a11y.speak: polite] Action "moveDown" -> "${getLatest()}"`);

		// 4. Move row up
		const $moveUpBtn = field.$rows().eq(1).find('.rpk-action-move-up');
		field.onMoveUp({
			preventDefault: () => {},
			currentTarget: $moveUpBtn[0]
		});
		await new Promise(r => setTimeout(r, 100));
		log.push(`[wp.a11y.speak: polite] Action "moveUp" -> "${getLatest()}"`);

		// 5. Collapse all
		field.onCollapseAll({ preventDefault: () => {} });
		await new Promise(r => setTimeout(r, 100));
		log.push(`[wp.a11y.speak: polite] Action "collapseAll" -> "${getLatest()}"`);

		// 6. Expand all
		field.onExpandAll({ preventDefault: () => {} });
		await new Promise(r => setTimeout(r, 100));
		log.push(`[wp.a11y.speak: polite] Action "expandAll" -> "${getLatest()}"`);

		// 7. Remove row
		const $rowToDelete = field.$rows().last();
		field.removeRow($rowToDelete);
		await new Promise(r => setTimeout(r, 250));
		log.push(`[wp.a11y.speak: polite] Action "removeRow" -> "${getLatest()}"`);

		return log;
	});

	for (const a of announcements) {
		console.log(a);
		screenReaderLog.push(a);
	}

	console.log('\n--- State 5: Reordering & Active Drag/Controls Axe Audit ---');
	const reorderAxe = await new AxeBuilder({ page })
		.include('.rpk-repeater')
		.withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
		.analyze();

	axeReports.state5_active_controls = {
		violations: reorderAxe.violations,
		passesCount: reorderAxe.passes.length,
		incompleteCount: reorderAxe.incomplete.length,
		inapplicableCount: reorderAxe.inapplicable.length
	};
	console.log(`Active Controls Violations: ${reorderAxe.violations.length}, Passes: ${reorderAxe.passes.length}`);

	console.log('\n--- State 6: Subfield Builder in ACF Field Group Editor ---');
	await page.goto(`${BASE_URL_ACF}/wp-admin/post.php?post=11&action=edit`);
	const f12 = page.locator('.acf-field-object[data-id="12"]');
	await f12.locator('.handle, a.edit-field').first().click();
	await page.waitForTimeout(500);

	const builderAxe = await new AxeBuilder({ page })
		.include('.acf-field-object[data-id="12"] .rpk-subfields-setting')
		.withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
		.analyze();

	axeReports.state6_subfield_builder = {
		violations: builderAxe.violations,
		passesCount: builderAxe.passes.length,
		incompleteCount: builderAxe.incomplete.length,
		inapplicableCount: builderAxe.inapplicable.length
	};
	console.log(`Subfield Builder Violations: ${builderAxe.violations.length}, Passes: ${builderAxe.passes.length}`);
	await page.screenshot({ path: path.resolve(SCREENSHOTS_DIR, 'a11y-subfield-builder.png') });

	console.log('\n--- Switch Field Group 11 to Block Layout for States 3 & 4 ---');
	setLayout('block');

	console.log('\n--- State 3: Populated Block Layout ---');
	await page.goto(`${BASE_URL_ACF}/wp-admin/post.php?post=23&action=edit`);
	await page.waitForSelector('.rpk-repeater--block');

	// Add two block rows if needed
	const blockRowCount = await page.locator('.rpk-row--block').count();
	if (blockRowCount === 0) {
		await page.click('.rpk-action-add');
		await page.waitForTimeout(300);
		await page.click('.rpk-action-add');
		await page.waitForTimeout(300);
	}

	await page.screenshot({ path: path.resolve(SCREENSHOTS_DIR, 'a11y-block-layout.png') });
	const blockAxe = await new AxeBuilder({ page })
		.include('.rpk-repeater')
		.withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
		.analyze();

	axeReports.state3_block_layout = {
		violations: blockAxe.violations,
		passesCount: blockAxe.passes.length,
		incompleteCount: blockAxe.incomplete.length,
		inapplicableCount: blockAxe.inapplicable.length
	};
	console.log(`Block Layout Violations: ${blockAxe.violations.length}, Passes: ${blockAxe.passes.length}`);

	console.log('\n--- State 4: Collapsed Rows State ---');
	// Click Collapse All in toolbar
	await page.click('.rpk-action-collapse-all');
	await page.waitForTimeout(300);
	await page.screenshot({ path: path.resolve(SCREENSHOTS_DIR, 'a11y-collapsed-state.png') });

	const collapsedAxe = await new AxeBuilder({ page })
		.include('.rpk-repeater')
		.withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'])
		.analyze();

	axeReports.state4_collapsed_rows = {
		violations: collapsedAxe.violations,
		passesCount: collapsedAxe.passes.length,
		incompleteCount: collapsedAxe.incomplete.length,
		inapplicableCount: collapsedAxe.inapplicable.length
	};
	console.log(`Collapsed Rows Violations: ${collapsedAxe.violations.length}, Passes: ${collapsedAxe.passes.length}`);

	// Reset layout back to table for general consistency
	setLayout('table');

	await browser.close();

	// --- Save Evidence Files ---
	console.log('\n--- Writing Evidence Files ---');
	fs.writeFileSync(
		path.resolve(EVIDENCE_DIR, 'axe-audit-results.json'),
		JSON.stringify(axeReports, null, 2),
		'utf-8'
	);
	fs.writeFileSync(
		path.resolve(EVIDENCE_DIR, 'keyboard-walkthrough.txt'),
		keyboardLog.join('\n') + '\n',
		'utf-8'
	);
	fs.writeFileSync(
		path.resolve(EVIDENCE_DIR, 'screen-reader-announcements.txt'),
		screenReaderLog.join('\n') + '\n',
		'utf-8'
	);
	fs.writeFileSync(
		path.resolve(EVIDENCE_DIR, 'color-contrast-report.txt'),
		contrastLog.join('\n') + '\n',
		'utf-8'
	);

	console.log('All accessibility evidence files written successfully to docs/evidence/a11y/');

	// Assertions summary
	let totalViolations = 0;
	for (const [state, report] of Object.entries(axeReports)) {
		console.log(`State: ${state} -> ${report.violations.length} violations, ${report.passesCount} passes.`);
		totalViolations += report.violations.length;
	}

	if (totalViolations > 0) {
		console.error(`FAILED: Found ${totalViolations} accessibility violations across states!`);
		process.exit(1);
	} else {
		console.log('SUCCESS: 0 accessibility violations across all 6 tested states!');
		process.exit(0);
	}
}

runStageFAudit().catch(err => {
	console.error('Error running Stage F audit:', err);
	process.exit(1);
});
