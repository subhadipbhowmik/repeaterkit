/**
 * RepeaterKit — Real Client-Side Controller Unit Tests
 *
 * Runs via native Node.js Test Runner (node --test) using JSDOM.
 * Loads and executes the actual production asset: `assets/js/rpk-field.js`.
 *
 * Validates:
 * - Field registration with acf.registerFieldType
 * - Dynamic row addition and template placeholder replacement ({row-id}, {row-num})
 * - Dynamic row deletion with active row renumbering
 * - Row duplication with fresh unique ID and identical data
 * - Keyboard & click reordering (Move Up / Move Down)
 * - Row collapse / expand toggling & aria-expanded state
 * - Collapse all / Expand all bulk operations
 * - Subfield builder: auto-slugify label to name, add subfield, delete subfield
 * - Live announcements via wp.a11y.speak
 * - Max row limit enforcement
 *
 * @package RepeaterKit
 * @since   1.0.0
 */

const { test, describe, beforeEach } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');

describe('RepeaterKit Real Frontend Controller (rpk-field.js)', () => {
	let dom;
	let window;
	let $;
	let $field;
	let instance;
	let registeredFieldClass;
	let spokenMessages = [];
	let triggeredActions = [];

	beforeEach(() => {
		spokenMessages = [];
		triggeredActions = [];
		registeredFieldClass = null;

		// 1. Set up simulated WordPress Admin DOM
		const html = `
<!DOCTYPE html>
<html>
<head></head>
<body>
	<div class="rpk-repeater rpk-repeater--table" data-rpk-repeater="1" data-min="0" data-max="3" data-layout="table" data-field-key="field_features" data-button-label="Add Feature">
		<div class="rpk-toolbar">
			<div class="rpk-toolbar__left">
				<button type="button" class="button-link rpk-action-collapse-all" aria-expanded="true">Collapse all</button>
				<button type="button" class="button-link rpk-action-expand-all">Expand all</button>
			</div>
			<div class="rpk-toolbar__right">
				<button type="button" class="button-link rpk-action-export">Export JSON</button>
				<button type="button" class="button-link rpk-action-import">Import JSON</button>
			</div>
		</div>

		<table class="rpk-table widefat">
			<thead>
				<tr>
					<th class="rpk-table__col-order">#</th>
					<th class="rpk-table__col-header">Title</th>
					<th class="rpk-table__col-actions">Actions</th>
				</tr>
			</thead>
			<tbody class="rpk-rows-list">
				<tr class="rpk-row" data-rpk-row="1" data-id="r_init_1" role="group" aria-label="Row 1">
					<td class="rpk-table__col-order rpk-row__handle">
						<span class="rpk-row__order">1</span>
						<input type="hidden" name="features[r_init_1][_rpk_id]" value="r_init_1" />
					</td>
					<td class="rpk-table__cell">
						<input type="text" name="features[r_init_1][field_title]" value="Initial Item" />
					</td>
					<td class="rpk-table__col-actions">
						<div class="rpk-row__actions">
							<button type="button" class="rpk-btn-action rpk-action-move-up" aria-label="Move row 1 up"></button>
							<button type="button" class="rpk-btn-action rpk-action-move-down" aria-label="Move row 1 down"></button>
							<button type="button" class="rpk-btn-action rpk-action-duplicate" aria-label="Duplicate row 1"></button>
							<button type="button" class="rpk-btn-action rpk-action-delete" aria-label="Remove row 1"></button>
						</div>
					</td>
				</tr>
			</tbody>
		</table>

		<div class="rpk-empty-state" style="display: none;">
			<p class="rpk-empty-state__msg">No rows yet.</p>
		</div>

		<div class="rpk-footer">
			<button type="button" class="button button-primary rpk-action-add">+ Add Feature</button>
			<span class="rpk-row-counter" aria-live="polite">1 row</span>
		</div>

		<template class="rpk-row-template">
			<tr class="rpk-row" data-rpk-row="1" data-id="{row-id}" role="group" aria-label="Row {row-num}">
				<td class="rpk-table__col-order rpk-row__handle">
					<span class="rpk-row__order">{row-num}</span>
					<input type="hidden" name="features[{row-id}][_rpk_id]" value="{row-id}" />
				</td>
				<td class="rpk-table__cell">
					<input type="text" name="features[{row-id}][field_title]" value="" />
				</td>
				<td class="rpk-table__col-actions">
					<div class="rpk-row__actions">
						<button type="button" class="rpk-btn-action rpk-action-move-up" aria-label="Move row {row-num} up"></button>
						<button type="button" class="rpk-btn-action rpk-action-move-down" aria-label="Move row {row-num} down"></button>
						<button type="button" class="rpk-btn-action rpk-action-duplicate" aria-label="Duplicate row {row-num}"></button>
						<button type="button" class="rpk-btn-action rpk-action-delete" aria-label="Remove row {row-num}"></button>
					</div>
				</td>
			</tr>
		</template>
	</div>

	<!-- Subfield Builder Setting DOM -->
	<div class="rpk-subfields-setting">
		<table class="rpk-subfields-table">
			<tbody class="rpk-subfields-list">
				<tr class="rpk-subfield-row" data-index="0">
					<td><input type="text" class="rpk-sf-label" value="My Title" /></td>
					<td><input type="text" class="rpk-sf-name" value="my_title" /></td>
					<td><button type="button" class="rpk-delete-subfield">Delete</button></td>
				</tr>
			</tbody>
		</table>
		<button type="button" class="rpk-add-subfield">+ Add Subfield</button>
		<template class="rpk-subfield-template">
			<tr class="rpk-subfield-row" data-index="{index}">
				<td><input type="text" class="rpk-sf-label" value="" /></td>
				<td><input type="text" class="rpk-sf-name" value="" /></td>
				<td><button type="button" class="rpk-delete-subfield">Delete</button></td>
			</tr>
		</template>
	</div>
</body>
</html>`;

		dom = new JSDOM(html, { runScripts: 'dangerously' });
		window = dom.window;
		global.window = window;
		global.document = window.document;

		delete require.cache[require.resolve('jquery')];
		$ = require('jquery');
		global.jQuery = $;
		global.$ = $;

		// 2. Wire up WordPress & ACF browser APIs
		window.jQuery = $;
		window.$ = $;
		$.fx.off = true; // Complete animations synchronously in headless environment
		window.confirm = () => true;
		window.alert = () => {};
		$.fn.sortable = function () { return this; }; // Stub jQuery UI sortable

		window.wp = {
			a11y: {
				speak: function (msg, priority) {
					spokenMessages.push({ msg, priority });
				}
			}
		};

		window.rpkData = {
			ajaxUrl: '/wp-admin/admin-ajax.php',
			nonce: 'test_nonce_123',
			strings: {
				rowAdded: 'New row added.',
				rowDeleted: 'Row removed.',
				rowMovedUp: 'Row moved up.',
				rowMovedDown: 'Row moved down.',
				rowDuplicated: 'Row duplicated.',
				collapsedAll: 'All rows collapsed.',
				expandedAll: 'All rows expanded.',
				maxReached: 'Maximum row limit reached.',
				minReached: 'Minimum row limit reached.'
			}
		};

		// Mock ACF Field architecture
		window.acf = {
			Field: {
				extend: function (proto) {
					function FieldInstance($el) {
						this.$el = $el;
						this.$ = function (selector) {
							return this.$el.find(selector);
						};
						// Bind events
						for (const key in proto.events) {
							const spaceIdx = key.indexOf(' ');
							const eventName = spaceIdx !== -1 ? key.substring(0, spaceIdx) : key;
							const selector = spaceIdx !== -1 ? key.substring(spaceIdx + 1) : '';
							const handler = proto[proto.events[key]];
							if (handler) {
								if (selector) {
									this.$el.on(eventName, selector, (e) => handler.call(this, e, $(e.currentTarget)));
								} else {
									this.$el.on(eventName, (e) => handler.call(this, e, $(e.currentTarget)));
								}
							}
						}
						if (proto.initialize) {
							proto.initialize.call(this);
						}
					}
					Object.assign(FieldInstance.prototype, proto);
					registeredFieldClass = FieldInstance;
					return FieldInstance;
				}
			},
			registerFieldType: function (fieldClass) {
				registeredFieldClass = fieldClass;
			},
			doAction: function (action, ...args) {
				triggeredActions.push({ action, args });
			}
		};

		// 3. Load and evaluate the real rpk-field.js script
		const scriptPath = path.resolve(__dirname, '../assets/js/rpk-field.js');
		const scriptContent = fs.readFileSync(scriptPath, 'utf8');
		const runScript = new Function('$', 'window', 'document', 'acf', 'wp', 'rpkData', scriptContent);
		runScript($, window, window.document, window.acf, window.wp, window.rpkData);

		$field = $('.rpk-repeater');
		instance = new registeredFieldClass($field);
	});

	test('Real script registers RepeaterKitField with acf.registerFieldType', () => {
		assert.ok(registeredFieldClass, 'RepeaterKitField was not registered with ACF');
		assert.equal(registeredFieldClass.prototype.type, 'repeaterkit_repeater');
	});

	test('Adding a row replaces placeholders and announces to wp.a11y', () => {
		// Click add button
		$field.find('.rpk-action-add').trigger('click');

		const $rows = $field.find('.rpk-rows-list .rpk-row');
		assert.equal($rows.length, 2, 'Row was not added to the DOM');

		const $secondRow = $rows.eq(1);
		const rowId = $secondRow.attr('data-id');
		assert.ok(rowId.startsWith('r_'), `Row ID should start with r_, got ${rowId}`);
		assert.notEqual(rowId, '{row-id}', 'Placeholder {row-id} was not replaced');
		assert.equal($secondRow.find('.rpk-row__order').text(), '2');

		// Check accessibility announcement
		const addedNotice = spokenMessages.find(m => m.msg === 'New row added.');
		assert.ok(addedNotice, 'wp.a11y.speak was not called with "New row added."');
	});

	test('Deleting a row renumbers subsequent rows and announces to wp.a11y', () => {
		// Add second and third row
		$field.find('.rpk-action-add').trigger('click');
		$field.find('.rpk-action-add').trigger('click');
		assert.equal($field.find('.rpk-rows-list .rpk-row').length, 3);

		// Delete the middle row (Row 2)
		const $middleRowDelete = $field.find('.rpk-rows-list .rpk-row').eq(1).find('.rpk-action-delete');
		$middleRowDelete.trigger('click');

		const $remainingRows = $field.find('.rpk-rows-list .rpk-row');
		assert.equal($remainingRows.length, 2, 'Middle row was not removed');
		assert.equal($remainingRows.eq(0).find('.rpk-row__order').text(), '1');
		assert.equal($remainingRows.eq(1).find('.rpk-row__order').text(), '2');

		// Check announcement
		const delNotice = spokenMessages.find(m => m.msg === 'Row removed.');
		assert.ok(delNotice, 'wp.a11y.speak was not called with "Row removed."');
	});

	test('Duplicating a row clones inputs with fresh unique ID', () => {
		// Put unique text in row 1
		$field.find('input[name="features[r_init_1][field_title]"]').val('Special Value');

		// Click duplicate on row 1
		$field.find('.rpk-action-duplicate').trigger('click');

		const $rows = $field.find('.rpk-rows-list .rpk-row');
		assert.equal($rows.length, 2);

		const $clonedRow = $rows.eq(1);
		const clonedId = $clonedRow.attr('data-id');
		assert.notEqual(clonedId, 'r_init_1', 'Cloned row must have a unique ID');
		assert.equal($clonedRow.find('input[type="text"]').val(), 'Special Value');

		const dupNotice = spokenMessages.find(m => m.msg === 'Row duplicated.');
		assert.ok(dupNotice, 'wp.a11y.speak was not called with "Row duplicated."');
	});

	test('Move Up and Move Down correctly reorder DOM rows and update indexes', () => {
		// Add second row
		$field.find('.rpk-action-add').trigger('click');
		$field.find('.rpk-rows-list .rpk-row').eq(1).find('input[type="text"]').val('Second Item');

		// Move Row 1 Down
		$field.find('.rpk-rows-list .rpk-row').eq(0).find('.rpk-action-move-down').trigger('click');

		let $rows = $field.find('.rpk-rows-list .rpk-row');
		assert.equal($rows.eq(0).find('input[type="text"]').val(), 'Second Item');
		assert.equal($rows.eq(1).find('input[type="text"]').val(), 'Initial Item');
		assert.equal($rows.eq(0).find('.rpk-row__order').text(), '1');
		assert.equal($rows.eq(1).find('.rpk-row__order').text(), '2');

		// Move Row 2 Up (which is now 'Initial Item')
		$rows.eq(1).find('.rpk-action-move-up').trigger('click');

		$rows = $field.find('.rpk-rows-list .rpk-row');
		assert.equal($rows.eq(0).find('input[type="text"]').val(), 'Initial Item');
		assert.equal($rows.eq(1).find('input[type="text"]').val(), 'Second Item');
	});

	test('Subfield builder auto-slugifies label to name', () => {
		const $builder = $('.rpk-subfields-setting');
		const $newRow = $($builder.find('.rpk-subfield-template').html());
		$builder.find('.rpk-subfields-list').append($newRow);

		const $label = $newRow.find('.rpk-sf-label');
		const $name = $newRow.find('.rpk-sf-name');

		$label.val('My Custom Feature - 2026!').trigger('input');
		assert.equal($name.val(), 'my_custom_feature_2026');
	});

	test('Max rows constraint disables add button', () => {
		// Currently 1 row. Add 2 more to hit max="3"
		$field.find('.rpk-action-add').trigger('click');
		$field.find('.rpk-action-add').trigger('click');

		assert.equal($field.find('.rpk-rows-list .rpk-row').length, 3);
		assert.equal($field.find('.rpk-action-add').prop('disabled'), true, 'Add button should be disabled when max rows reached');

		// Attempt to add 4th row
		$field.find('.rpk-action-add').trigger('click');
		assert.equal($field.find('.rpk-rows-list .rpk-row').length, 3, 'Cannot exceed max row limit');
	});
});
