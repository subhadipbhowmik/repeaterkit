const fs = require('fs');
const path = require('path');
const assert = require('assert');
const { chromium } = require('playwright');
const { BASE_URL_ACF } = require('../e2e/e2e-helper');

(async () => {
	console.log('=== Starting Real HTTP-Level Security Verification ===');
	const logEntries = [];
	function log(msg) {
		console.log(msg);
		logEntries.push(msg);
	}

	const browser = await chromium.launch({ headless: true });
	const context = await browser.newContext();
	const page = await context.newPage();

	// 1. Unauthenticated / Logged Out HTTP Requests
	log('\n--- 1. Unauthenticated HTTP Requests ---');
	const unauthExport = await context.request.post(`${BASE_URL_ACF}/wp-admin/admin-ajax.php`, {
		form: { action: 'rpk_export_rows', post_id: 23, field_key: 'field_6ae317180e03a' }
	});
	log(`Unauthenticated export HTTP status: ${unauthExport.status()}`);
	log(`Unauthenticated export response body: ${await unauthExport.text()}`);
	assert.ok(unauthExport.status() === 400 || (await unauthExport.text()) === '0' || (await unauthExport.text()) === '-1');

	// 2. Log in as Administrator to obtain valid session and nonce
	log('\n--- 2. Authenticating as Administrator ---');
	await page.goto(`${BASE_URL_ACF}/wp-login.php`);
	await page.fill('#user_login', 'admin');
	await page.fill('#user_pass', 'password123');
	await page.click('#wp-submit');
	await page.waitForURL('**/wp-admin/**');

	// Extract localized nonce from post edit screen
	await page.goto(`${BASE_URL_ACF}/wp-admin/post.php?post=23&action=edit`);
	const validNonce = await page.evaluate(() => {
		return window.rpkData ? window.rpkData.nonce : '';
	});
	log(`Extracted valid admin nonce: ${validNonce}`);
	assert.ok(validNonce, 'Expected valid nonce from rpkData');

	// 3. Invalid Nonce with Admin Session
	log('\n--- 3. Invalid Nonce with Authenticated Admin Session ---');
	const invalidNonceRes = await page.evaluate(async (url) => {
		const form = new URLSearchParams();
		form.append('action', 'rpk_export_rows');
		form.append('post_id', '23');
		form.append('field_key', 'field_6ae317180e03a');
		form.append('nonce', 'tampered_bogus_nonce');
		const res = await fetch(url, { method: 'POST', body: form });
		return { status: res.status, body: await res.text() };
	}, `${BASE_URL_ACF}/wp-admin/admin-ajax.php`);
	log(`Invalid nonce HTTP status: ${invalidNonceRes.status}`);
	log(`Invalid nonce response body: ${invalidNonceRes.body}`);
	assert.ok(invalidNonceRes.status === 403 || invalidNonceRes.body === '-1');

	// 4. Valid Admin Export
	log('\n--- 4. Valid Admin Export Request ---');
	const validExportRes = await page.evaluate(async ({ url, nonce }) => {
		const form = new URLSearchParams();
		form.append('action', 'rpk_export_rows');
		form.append('post_id', '23');
		form.append('field_key', 'field_6ae317180e03a');
		form.append('nonce', nonce);
		const res = await fetch(url, { method: 'POST', body: form });
		return { status: res.status, body: await res.json() };
	}, { url: `${BASE_URL_ACF}/wp-admin/admin-ajax.php`, nonce: validNonce });
	log(`Valid export HTTP status: ${validExportRes.status}`);
	log(`Valid export response: ${JSON.stringify(validExportRes.body)}`);
	assert.strictEqual(validExportRes.status, 200);
	assert.strictEqual(validExportRes.body.success, true);
	assert.ok(validExportRes.body.data.rows.length >= 1);

	// 5. Oversized Payload Import (> 500 KB)
	log('\n--- 5. Oversized Payload Import (> 500 KB) ---');
	const oversizedData = 'a'.repeat(520000);
	const oversizedRes = await page.evaluate(async ({ url, nonce, data }) => {
		const form = new URLSearchParams();
		form.append('action', 'rpk_import_rows');
		form.append('post_id', '23');
		form.append('field_key', 'field_6ae317180e03a');
		form.append('nonce', nonce);
		form.append('json_data', data);
		const res = await fetch(url, { method: 'POST', body: form });
		return { status: res.status, body: await res.json() };
	}, { url: `${BASE_URL_ACF}/wp-admin/admin-ajax.php`, nonce: validNonce, data: oversizedData });
	log(`Oversized import HTTP status: ${oversizedRes.status}`);
	log(`Oversized import response: ${JSON.stringify(oversizedRes.body)}`);
	assert.strictEqual(oversizedRes.status, 413);
	assert.strictEqual(oversizedRes.body.success, false);
	assert.strictEqual(oversizedRes.body.data.message, 'Payload exceeds 500 KB limit.');

	// 6. Malformed JSON Import
	log('\n--- 6. Malformed JSON Import ---');
	const malformedRes = await page.evaluate(async ({ url, nonce }) => {
		const form = new URLSearchParams();
		form.append('action', 'rpk_import_rows');
		form.append('post_id', '23');
		form.append('field_key', 'field_6ae317180e03a');
		form.append('nonce', nonce);
		form.append('json_data', '{unclosed_broken_json');
		const res = await fetch(url, { method: 'POST', body: form });
		return { status: res.status, body: await res.json() };
	}, { url: `${BASE_URL_ACF}/wp-admin/admin-ajax.php`, nonce: validNonce });
	log(`Malformed JSON import HTTP status: ${malformedRes.status}`);
	log(`Malformed JSON import response: ${JSON.stringify(malformedRes.body)}`);
	assert.strictEqual(malformedRes.status, 400);
	assert.strictEqual(malformedRes.body.success, false);
	assert.strictEqual(malformedRes.body.data.message, 'Invalid JSON syntax.');

	// 7. Unknown Subfields in Import
	log('\n--- 7. Unknown Subfields in Import ---');
	const unknownSubfieldsJson = JSON.stringify([
		{
			feature_title: 'Legit Feature Title',
			malicious_injected_column: 'evil_data',
			__proto__: { injected: true }
		}
	]);
	const unknownSubfieldsRes = await page.evaluate(async ({ url, nonce, data }) => {
		const form = new URLSearchParams();
		form.append('action', 'rpk_import_rows');
		form.append('post_id', '23');
		form.append('field_key', 'field_6ae317180e03a');
		form.append('nonce', nonce);
		form.append('json_data', data);
		const res = await fetch(url, { method: 'POST', body: form });
		return { status: res.status, body: await res.json() };
	}, { url: `${BASE_URL_ACF}/wp-admin/admin-ajax.php`, nonce: validNonce, data: unknownSubfieldsJson });
	log(`Unknown subfields import response: ${JSON.stringify(unknownSubfieldsRes.body)}`);
	assert.strictEqual(unknownSubfieldsRes.status, 200);
	assert.strictEqual(unknownSubfieldsRes.body.success, true);
	const importedRow = unknownSubfieldsRes.body.data.rows[0];
	assert.strictEqual(importedRow.feature_title, 'Legit Feature Title');
	assert.strictEqual(typeof importedRow.malicious_injected_column, 'undefined');
	log('RESULT: Unknown injected columns discarded successfully from imported row!');

	log('\n=== ALL REAL HTTP SECURITY ASSERTIONS PASSED ===');

	const destFile = path.resolve(__dirname, '../../docs/evidence/security/http-endpoints.txt');
	fs.mkdirSync(path.dirname(destFile), { recursive: true });
	fs.writeFileSync(destFile, logEntries.join('\n'), 'utf8');
	console.log('Saved log to:', destFile);

	await browser.close();
})();
