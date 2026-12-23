/**
 * RepeaterKit - Frontend & Admin Field Controller
 *
 * Registers the ACF field model for 'repeaterkit_repeater'.
 * Fully adheres to WCAG 2.2 AA accessibility, wp.a11y announcements,
 * dynamic subfield initialization via acf.doAction('append'), and TinyMCE remounting.
 *
 * @package RepeaterKit
 * @since   1.0.0
 */

(function ($, undefined) {
	'use strict';

	// Bail if ACF is not available.
	if (typeof acf === 'undefined') {
		return;
	}

	/**
	 * RepeaterKit Field Model
	 */
	var RepeaterKitField = acf.Field.extend({
		type: 'repeaterkit_repeater',

		events: {
			'click .rpk-action-add': 'onAddRow',
			'click .rpk-action-delete': 'onDeleteRow',
			'click .rpk-action-duplicate': 'onDuplicateRow',
			'click .rpk-action-move-up': 'onMoveUp',
			'click .rpk-action-move-down': 'onMoveDown',
			'click .rpk-row__toggle': 'onToggleRow',
			'click .rpk-action-collapse-all': 'onCollapseAll',
			'click .rpk-action-expand-all': 'onExpandAll',
			'click .rpk-action-export': 'onExportJSON',
			'click .rpk-action-import': 'onImportJSON',
			'click .rpk-action-export-csv': 'onExportCSV',
			'click .rpk-action-import-csv': 'onImportCSV',
			'input .rpk-search-rows': 'onSearchRows',
			'click .rpk-page-prev': 'onPrevPage',
			'click .rpk-page-next': 'onNextPage',
			'change input, select, textarea': 'onInputChange'
		},

		$control: function () {
			return this.$el.hasClass('rpk-repeater') ? this.$el : this.$('.rpk-repeater');
		},

		$rowsList: function () {
			return this.$('.rpk-rows-list');
		},

		$rows: function () {
			return this.$rowsList().children('[data-rpk-row="1"]');
		},

		$template: function () {
			return this.$('.rpk-row-template');
		},

		$emptyState: function () {
			return this.$('.rpk-empty-state');
		},

		$addButton: function () {
			return this.$('.rpk-action-add');
		},

		$counter: function () {
			return this.$('.rpk-row-counter');
		},

		/**
		 * Field initialization on load.
		 */
		initialize: function () {
			var self = this;
			this.currentPage = 1;
			this.searchQuery = '';
			this.setupSortable();
			this.updateRowIndexes();
			this.$rows().each(function () {
				self.evaluateConditionalLogic($(this));
			});
			this.applyPaginationAndFilter();
		},

		/**
		 * Configure drag and drop reordering using jQuery UI Sortable.
		 */
		setupSortable: function () {
			var self = this;
			var $list = this.$rowsList();

			if ($list.hasClass('ui-sortable')) {
				$list.sortable('destroy');
			}

			$list.sortable({
				items: '> [data-rpk-row="1"]',
				handle: '.rpk-row__handle, .rpk-table__col-order',
				axis: 'y',
				placeholder: 'rpk-sortable-placeholder',
				tolerance: 'pointer',
				forcePlaceholderSize: true,
				start: function (event, ui) {
					acf.doAction('unmount', ui.item);
					ui.item.addClass('rpk-row--moving');
				},
				stop: function (event, ui) {
					ui.item.removeClass('rpk-row--moving');
					acf.doAction('remount', ui.item);
					self.updateRowIndexes();
					if (window.wp && wp.a11y) {
						wp.a11y.speak(self.getString('rowMovedUp'));
					}
				}
			});
		},

		/**
		 * Add row event handler.
		 */
		onAddRow: function (e) {
			e.preventDefault();
			var max = parseInt(this.$control().data('max'), 10) || 0;
			var currentCount = this.$rows().length;

			if (max > 0 && currentCount >= max) {
				if (window.wp && wp.a11y) {
					wp.a11y.speak(this.getString('maxReached'));
				}
				return;
			}

			this.addRow();
		},

		/**
		 * Insert a new blank row from template.
		 */
		addRow: function () {
			var templateHtml = this.$template().html();
			if (!templateHtml) {
				return;
			}

			var newId = 'r_' + Math.random().toString(36).substring(2, 10);
			var nextNum = this.$rows().length + 1;

			// Replace template placeholders
			var renderedHtml = templateHtml
				.replace(/{row-id}/g, newId)
				.replace(/{row-num}/g, nextNum);

			var $newRow = $(renderedHtml);

			// Append to list
			this.$rowsList().append($newRow);

			// Initialize ACF field instances inside the new row
			acf.doAction('append', $newRow);

			// Refresh UI state and accessible labels
			this.updateRowIndexes();
			this.evaluateConditionalLogic($clone);
			this.applyPaginationAndFilter();
			this.evaluateConditionalLogic($newRow);
			var perPage = parseInt(this.$control().data('rows-per-page'), 10) || 10;
			if (parseInt(this.$control().data('pagination'), 10) === 1) {
				this.currentPage = Math.max(1, Math.ceil(this.$rows().length / perPage));
			}
			this.applyPaginationAndFilter();

			// Focus the first operable input inside the new row
			var $firstInput = $newRow.find('input:visible, select:visible, textarea:visible').first();
			if ($firstInput.length) {
				$firstInput.focus();
			}

			// Screen reader announcement
			if (window.wp && wp.a11y) {
				wp.a11y.speak(this.getString('rowAdded'));
			}
		},

		/**
		 * Delete row event handler.
		 */
		onDeleteRow: function (e) {
			e.preventDefault();
			var $row = $(e.target).closest('[data-rpk-row="1"]');
			var min = parseInt(this.$control().data('min'), 10) || 0;
			var currentCount = this.$rows().length;

			if (min > 0 && currentCount <= min) {
				alert(this.getString('minReached'));
				return;
			}

			// Confirm only if row has values
			if (this.hasRowContent($row)) {
				if (!confirm(this.getString('deleteConfirm'))) {
					return;
				}
			}

			this.removeRow($row);
		},

		/**
		 * Remove a specific row element.
		 */
		removeRow: function ($row) {
			var self = this;
			var $nextRow = $row.next('[data-rpk-row="1"]');
			var $prevRow = $row.prev('[data-rpk-row="1"]');

			acf.doAction('unmount', $row);

			var animateMethod = $row.is('tr') ? 'fadeOut' : 'slideUp';
			$row[animateMethod](150, function () {
				$row.remove();
				self.updateRowIndexes();

				// Shift keyboard focus gracefully
				if ($nextRow.length) {
					$nextRow.find('.rpk-row__toggle, .rpk-action-delete').first().focus();
				} else if ($prevRow.length) {
					$prevRow.find('.rpk-row__toggle, .rpk-action-delete').first().focus();
				} else {
					self.$addButton().focus();
				}

				if (window.wp && wp.a11y) {
					wp.a11y.speak(self.getString('rowDeleted'));
				}
			});
		},

		/**
		 * Duplicate row event handler.
		 */
		onDuplicateRow: function (e) {
			e.preventDefault();
			var max = parseInt(this.$control().data('max'), 10) || 0;
			var currentCount = this.$rows().length;

			if (max > 0 && currentCount >= max) {
				alert(this.getString('maxReached'));
				return;
			}

			var $row = $(e.target).closest('[data-rpk-row="1"]');
			var oldId = $row.data('id');
			var newId = 'r_' + Math.random().toString(36).substring(2, 10);

			var $clone = $row.clone();
			$clone.attr('data-id', newId);
			$clone.data('id', newId);

			// Preserve user-selected <select> and <textarea> values across jQuery clone().
			var $origSelects = $row.find('select');
			$clone.find('select').each(function (i) {
				if ($origSelects.eq(i).length) {
					$(this).val($origSelects.eq(i).val());
				}
			});
			var $origTextareas = $row.find('textarea');
			$clone.find('textarea').each(function (i) {
				if ($origTextareas.eq(i).length) {
					$(this).val($origTextareas.eq(i).val());
				}
			});

			// Replace all old ID occurrences in cloned names and attributes
			$clone.find('[name*="' + oldId + '"]').each(function () {
				var oldName = $(this).attr('name');
				var newName = oldName.replace('[' + oldId + ']', '[' + newId + ']');
				$(this).attr('name', newName);
			});

			$clone.find('[id*="' + oldId + '"]').each(function () {
				var oldElemId = $(this).attr('id');
				var newElemId = oldElemId.replace(oldId, newId);
				$(this).attr('id', newElemId);
			});

			$clone.find('input[type="hidden"][name$="[_rpk_id]"]').val(newId);

			$row.after($clone);

			// Inform ACF of duplication
			acf.doAction('duplicate', $row, $clone);
			acf.doAction('append', $clone);

			this.updateRowIndexes();
			this.evaluateConditionalLogic($clone);
			this.applyPaginationAndFilter();

			if (window.wp && wp.a11y) {
				wp.a11y.speak(this.getString('rowDuplicated'));
			}
		},

		/**
		 * Move row up via keyboard/button.
		 */
		onMoveUp: function (e) {
			e.preventDefault();
			var $btn = $(e.currentTarget);
			var $row = $btn.closest('[data-rpk-row="1"]');
			var $prev = $row.prev('[data-rpk-row="1"]');

			if (!$prev.length) {
				return;
			}

			acf.doAction('unmount', $row);
			$row.insertBefore($prev);
			acf.doAction('remount', $row);

			this.updateRowIndexes();
			this.evaluateConditionalLogic($row);
			this.applyPaginationAndFilter();
			$btn.focus();

			if (window.wp && wp.a11y) {
				wp.a11y.speak(this.getString('rowMovedUp'));
			}
		},

		/**
		 * Move row down via keyboard/button.
		 */
		onMoveDown: function (e) {
			e.preventDefault();
			var $btn = $(e.currentTarget);
			var $row = $btn.closest('[data-rpk-row="1"]');
			var $next = $row.next('[data-rpk-row="1"]');

			if (!$next.length) {
				return;
			}

			acf.doAction('unmount', $row);
			$row.insertAfter($next);
			acf.doAction('remount', $row);

			this.updateRowIndexes();
			this.evaluateConditionalLogic($row);
			this.applyPaginationAndFilter();
			$btn.focus();

			if (window.wp && wp.a11y) {
				wp.a11y.speak(this.getString('rowMovedDown'));
			}
		},

		/**
		 * Toggle single row collapse / expand.
		 */
		onToggleRow: function (e) {
			e.preventDefault();
			var $toggle = $(e.currentTarget);
			var $row = $toggle.closest('[data-rpk-row="1"]');
			var isCollapsed = $row.hasClass('rpk-row--collapsed');

			if (isCollapsed) {
				$row.removeClass('rpk-row--collapsed');
				$toggle.attr('aria-expanded', 'true');
			} else {
				$row.addClass('rpk-row--collapsed');
				$toggle.attr('aria-expanded', 'false');
			}
		},

		/**
		 * Collapse all rows.
		 */
		onCollapseAll: function (e) {
			e.preventDefault();
			this.$rows().addClass('rpk-row--collapsed');
			this.$rows().find('.rpk-row__toggle').attr('aria-expanded', 'false');
			if (window.wp && wp.a11y) {
				wp.a11y.speak(this.getString('collapsedAll'));
			}
		},

		/**
		 * Expand all rows.
		 */
		onExpandAll: function (e) {
			e.preventDefault();
			this.$rows().removeClass('rpk-row--collapsed');
			this.$rows().find('.rpk-row__toggle').attr('aria-expanded', 'true');
			if (window.wp && wp.a11y) {
				wp.a11y.speak(this.getString('expandedAll'));
			}
		},

		/**
		 * Update collapsed header summaries on input change.
		 */
		onInputChange: function (e) {
			var $input = $(e.target);
			var $row = $input.closest('[data-rpk-row="1"]');
			if ($row.length) {
				this.evaluateConditionalLogic($row);
			}
			var summaryFieldName = this.$control().data('collapsed-field');

			if (summaryFieldName) {
				var $summaryField = $row.find('[data-name="' + summaryFieldName + '"] input, [data-name="' + summaryFieldName + '"] textarea').first();
				if ($summaryField.length) {
					var val = $summaryField.val();
					var preview = val ? (val.length > 30 ? val.substring(0, 30) + '...' : val) : '';
					$row.find('.rpk-row__summary').text(preview);
				}
			}
		},

		/**
		 * Evaluate per-row subfield conditional logic.
		 */
		evaluateConditionalLogic: function ($row) {
			$row.find('[data-rpk-cl-field]').each(function () {
				var $targetField = $(this);
				var sourceName = $targetField.attr('data-rpk-cl-field');
				var op = $targetField.attr('data-rpk-cl-op') || '==';
				var expected = $targetField.attr('data-rpk-cl-val') || '';

				var $sourceWrap = $row.find('[data-name="' + sourceName + '"]');
				if (!$sourceWrap.length) {
					return;
				}

				var actualVal = '';
				var $checkbox = $sourceWrap.find('input[type="checkbox"]');
				var $radio = $sourceWrap.find('input[type="radio"]:checked');
				if ($radio.length) {
					actualVal = $radio.val() || '';
				} else if ($checkbox.length === 1) {
					actualVal = $checkbox.is(':checked') ? ($checkbox.val() || '1') : '';
				} else if ($checkbox.length > 1) {
					actualVal = $checkbox.filter(':checked').map(function () { return $(this).val(); }).get().join(',');
				} else {
					actualVal = $sourceWrap.find('input:not([type="hidden"]), select, textarea').first().val() || '';
				}

				var strVal = String(actualVal).trim();
				var show = true;
				if (op === '==') {
					show = (strVal === String(expected).trim());
				} else if (op === '!=') {
					show = (strVal !== String(expected).trim());
				} else if (op === 'empty') {
					show = (strVal === '');
				} else if (op === '!empty') {
					show = (strVal !== '');
				}

				$targetField.toggle(show);
			});
		},

		onSearchRows: function (e) {
			this.searchQuery = String($(e.currentTarget).val() || '').toLowerCase().trim();
			this.currentPage = 1;
			this.applyPaginationAndFilter();
		},

		onPrevPage: function (e) {
			e.preventDefault();
			if (this.currentPage > 1) {
				this.currentPage--;
				this.applyPaginationAndFilter();
			}
		},

		onNextPage: function (e) {
			e.preventDefault();
			this.currentPage++;
			this.applyPaginationAndFilter();
		},

		applyPaginationAndFilter: function () {
			if (parseInt(this.$control().data('pagination'), 10) !== 1) {
				return;
			}
			var perPage = parseInt(this.$control().data('rows-per-page'), 10) || 10;
			var query = this.searchQuery || '';
			var $rows = this.$rows();
			var matched = [];

			$rows.each(function () {
				var $r = $(this);
				if (!query) {
					matched.push($r);
					return;
				}
				var text = '';
				$r.find('input:not([type="hidden"]), textarea, select option:selected').each(function () {
					text += ' ' + ($(this).val() || $(this).text() || '');
				});
				if (text.toLowerCase().indexOf(query) !== -1) {
					matched.push($r);
				} else {
					$r.hide();
				}
			});

			var totalPages = Math.max(1, Math.ceil(matched.length / perPage));
			if (this.currentPage > totalPages) {
				this.currentPage = totalPages;
			}
			var start = (this.currentPage - 1) * perPage;
			var end = start + perPage;

			for (var i = 0; i < matched.length; i++) {
				if (i >= start && i < end) {
					matched[i].show();
				} else {
					matched[i].hide();
				}
			}

			var $pag = this.$('.rpk-pagination');
			if (matched.length > perPage || totalPages > 1) {
				$pag.show();
				$pag.find('.rpk-page-info').text(this.currentPage + ' / ' + totalPages);
				$pag.find('.rpk-page-prev').prop('disabled', this.currentPage <= 1);
				$pag.find('.rpk-page-next').prop('disabled', this.currentPage >= totalPages);
			} else {
				$pag.hide();
			}
		},

		/**
		 * Renumber row labels and update counter/state.
		 */
		updateRowIndexes: function () {
			var self = this;
			var $rows = this.$rows();
			var count = $rows.length;
			var max = parseInt(this.$control().data('max'), 10) || 0;

			$rows.each(function (index) {
				var orderNum = index + 1;
				var $row = $(this);
				$row.find('.rpk-row__order').text(orderNum);
				$row.attr('aria-label', 'Row ' + orderNum);
				$row.find('.rpk-action-move-up').attr('aria-label', 'Move row ' + orderNum + ' up');
				$row.find('.rpk-action-move-down').attr('aria-label', 'Move row ' + orderNum + ' down');
				$row.find('.rpk-action-duplicate').attr('aria-label', 'Duplicate row ' + orderNum);
				$row.find('.rpk-action-delete').attr('aria-label', 'Remove row ' + orderNum);

				// Ensure every input in table layout has an accessible label (WCAG 2.2 SC 4.1.2)
				$row.find('.rpk-table__cell').each(function () {
					var $cell = $(this);
					var colName = $cell.data('name');
					var $input = $cell.find('input:not([type="hidden"]), select, textarea');
					if ($input.length) {
						var $th = $cell.closest('table').find('th:eq(' + $cell.index() + ')');
						var colLabel = $th.length ? $th.text().replace('*', '').trim() : colName;
						var accessibleLabel = colLabel + ' (Row ' + orderNum + ')';
						$input.attr('aria-label', accessibleLabel);
					}
				});
			});

			// Show or hide empty state
			if (count === 0) {
				this.$emptyState().show();
			} else {
				this.$emptyState().hide();
			}

			// Update row counter text
			if (max > 0) {
				this.$counter().text(count + ' of ' + max + ' rows');
				if (count >= max) {
					this.$addButton().attr('disabled', 'disabled');
				} else {
					this.$addButton().removeAttr('disabled');
				}
			} else {
				this.$counter().text(count + (count === 1 ? ' row' : ' rows'));
				this.$addButton().removeAttr('disabled');
			}
		},

		/**
		 * Test if a row contains any non-empty user value.
		 */
		hasRowContent: function ($row) {
			var hasContent = false;
			$row.find('input[type="text"], input[type="number"], input[type="email"], input[type="url"], textarea').each(function () {
				if ($(this).val() && $(this).val().trim() !== '') {
					hasContent = true;
					return false;
				}
			});
			return hasContent;
		},

		/**
		 * Open an accessible inline modal for Export / Import (replaces prompt/alert).
		 */
		openTransferModal: function (opts) {
			var $prevFocus = $(document.activeElement);
			$('.rpk-modal-backdrop').remove();

			var $backdrop = $('<div class="rpk-modal-backdrop" role="presentation">');
			var $dialog = $('<div class="rpk-modal" role="dialog" aria-modal="true" aria-labelledby="rpk-modal-title">');
			var $header = $('<div class="rpk-modal__header">');
			$header.append($('<h2 id="rpk-modal-title" class="rpk-modal__title">').text(opts.title || 'Data Transfer'));
			var $closeBtn = $('<button type="button" class="rpk-modal__close" aria-label="Close modal">&times;</button>');
			$header.append($closeBtn);

			var $body = $('<div class="rpk-modal__body">');
			var $textarea = $('<textarea rows="10" class="rpk-modal__textarea">').val(opts.value || '');
			if (opts.readOnly) {
				$textarea.prop('readonly', true);
			}
			if (opts.placeholder) {
				$textarea.attr('placeholder', opts.placeholder);
			}
			var $status = $('<p class="rpk-modal__status" aria-live="polite">');
			$body.append($textarea, $status);

			var $footer = $('<div class="rpk-modal__footer">');
			var $cancelBtn = $('<button type="button" class="button button-secondary">Close</button>');
			$footer.append($cancelBtn);

			if (opts.readOnly) {
				var $copyBtn = $('<button type="button" class="button button-secondary">Copy</button>');
				var $dlBtn = $('<button type="button" class="button button-primary">Download File</button>');
				$copyBtn.on('click', function () {
					if (navigator.clipboard) {
						navigator.clipboard.writeText($textarea.val()).then(function () {
							$status.removeClass('rpk-modal__status--error').text('Copied to clipboard.');
						});
					}
				});
				$dlBtn.on('click', function () {
					var blob = new Blob([$textarea.val()], { type: opts.mime || 'application/json;charset=utf-8;' });
					var url = URL.createObjectURL(blob);
					var a = document.createElement('a');
					a.href = url;
					a.download = opts.filename || 'repeaterkit.json';
					document.body.appendChild(a);
					a.click();
					document.body.removeChild(a);
					URL.revokeObjectURL(url);
				});
				$footer.append($copyBtn, $dlBtn);
			} else {
				var $importBtn = $('<button type="button" class="button button-primary">Import Rows</button>');
				$importBtn.on('click', function () {
					var val = $textarea.val();
					if (!val || !val.trim()) {
						$status.addClass('rpk-modal__status--error').text('Please paste valid data before importing.');
						return;
					}
					$importBtn.prop('disabled', true);
					opts.onSubmit(val, $status, function () {
						closeModal();
					}, function () {
						$importBtn.prop('disabled', false);
					});
				});
				$footer.append($importBtn);
			}

			$dialog.append($header, $body, $footer);
			$backdrop.append($dialog);
			$('body').append($backdrop);

			function onKeyDown(ev) {
				if (ev.key === 'Escape') {
					closeModal();
				}
			}
			function closeModal() {
				$(document).off('keydown.rpkModal', onKeyDown);
				$backdrop.remove();
				if ($prevFocus && $prevFocus.length) {
					$prevFocus.focus();
				}
			}

			$closeBtn.on('click', closeModal);
			$cancelBtn.on('click', closeModal);
			$backdrop.on('click', function (ev) {
				if (ev.target === $backdrop[0]) {
					closeModal();
				}
			});
			$(document).on('keydown.rpkModal', onKeyDown);
			$textarea.focus();
		},

		/**
		 * Export rows as JSON (RPK-D-002).
		 */
		onExportJSON: function (e) {
			e.preventDefault();
			var self = this;
			var fieldKey = this.$control().data('field-key');
			var postId = $('#post_ID').val() || 0;

			$.ajax({
				url: window.repeaterkitData ? repeaterkitData.ajaxUrl : ajaxurl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'repeaterkit_export_rows',
					nonce: window.repeaterkitData ? repeaterkitData.nonce : '',
					field_key: fieldKey,
					post_id: postId
				},
				success: function (res) {
					if (res.success && res.data && res.data.rows) {
						var jsonString = JSON.stringify(res.data.rows, null, 2);
						self.openTransferModal({
							title: 'Export JSON',
							readOnly: true,
							value: jsonString,
							mime: 'application/json;charset=utf-8;',
							filename: (res.data.field || 'repeaterkit') + '.json'
						});
					}
				}
			});
		},

		/**
		 * Import rows from JSON (RPK-D-002).
		 */
		onImportJSON: function (e) {
			e.preventDefault();
			var self = this;
			var fieldKey = this.$control().data('field-key');
			var postId = $('#post_ID').val() || 0;

			this.openTransferModal({
				title: 'Import JSON',
				readOnly: false,
				placeholder: this.getString('importPrompt'),
				onSubmit: function (jsonInput, $status, done, reenable) {
					$.ajax({
						url: window.repeaterkitData ? repeaterkitData.ajaxUrl : ajaxurl,
						type: 'POST',
						dataType: 'json',
						data: {
							action: 'repeaterkit_import_rows',
							nonce: window.repeaterkitData ? repeaterkitData.nonce : '',
							field_key: fieldKey,
							post_id: postId,
							json_data: jsonInput
						},
						success: function (res) {
							if (res.success) {
								$status.removeClass('rpk-modal__status--error').text(self.getString('importSuccess'));
								window.location.reload();
							} else {
								$status.addClass('rpk-modal__status--error').text((res.data && res.data.message) || self.getString('importError'));
								reenable();
							}
						},
						error: function () {
							$status.addClass('rpk-modal__status--error').text(self.getString('importError'));
							reenable();
						}
					});
				}
			});
		},

		/**
		 * Export rows as CSV.
		 */
		onExportCSV: function (e) {
			e.preventDefault();
			var self = this;
			var fieldKey = this.$control().data('field-key');
			var postId = $('#post_ID').val() || 0;

			$.ajax({
				url: window.repeaterkitData ? repeaterkitData.ajaxUrl : ajaxurl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'repeaterkit_export_csv',
					nonce: window.repeaterkitData ? repeaterkitData.nonce : '',
					field_key: fieldKey,
					post_id: postId
				},
				success: function (res) {
					if (res.success && res.data && typeof res.data.csv === 'string') {
						self.openTransferModal({
							title: 'Export CSV',
							readOnly: true,
							value: res.data.csv,
							mime: 'text/csv;charset=utf-8;',
							filename: (res.data.field || 'repeaterkit') + '.csv'
						});
					}
				}
			});
		},

		/**
		 * Import rows from CSV.
		 */
		onImportCSV: function (e) {
			e.preventDefault();
			var self = this;
			var fieldKey = this.$control().data('field-key');
			var postId = $('#post_ID').val() || 0;

			this.openTransferModal({
				title: 'Import CSV',
				readOnly: false,
				placeholder: 'Paste CSV row data (first line must be subfield names)...',
				onSubmit: function (csvInput, $status, done, reenable) {
					$.ajax({
						url: window.repeaterkitData ? repeaterkitData.ajaxUrl : ajaxurl,
						type: 'POST',
						dataType: 'json',
						data: {
							action: 'repeaterkit_import_csv',
							nonce: window.repeaterkitData ? repeaterkitData.nonce : '',
							field_key: fieldKey,
							post_id: postId,
							csv_data: csvInput
						},
						success: function (res) {
							if (res.success) {
								$status.removeClass('rpk-modal__status--error').text(self.getString('importSuccess'));
								window.location.reload();
							} else {
								$status.addClass('rpk-modal__status--error').text((res.data && res.data.message) ? res.data.message : self.getString('importError'));
								reenable();
							}
						},
						error: function () {
							$status.addClass('rpk-modal__status--error').text(self.getString('importError'));
							reenable();
						}
					});
				}
			});
		},

		/**
		 * Helper to get localized translation string.
		 */
		getString: function (key) {
			if (window.repeaterkitData && repeaterkitData.strings && repeaterkitData.strings[key]) {
				return repeaterkitData.strings[key];
			}
			return key;
		}
	});

	// Register field model with ACF
	acf.registerFieldType(RepeaterKitField);

	/**
	 * Subfield Builder Controller (for ACF Field Group Editor)
	 */
	function reindexSubfields($wrap) {
		var $list = $wrap.find('.rpk-subfields-list');
		var $rows = $list.children('.rpk-subfield-row');

		$rows.each(function (idx) {
			var $row = $(this);
			var $optRow = $row.next('.rpk-subfield-options-row');

			$row.attr('data-index', idx);
			$row.find('.rpk-sf-order').text(idx + 1);

			$row.find('[name*="[sub_fields]"]').each(function () {
				var name = $(this).attr('name');
				$(this).attr('name', name.replace(/\[sub_fields\]\[[^\]]+\]/, '[sub_fields][' + idx + ']'));
			});

			if ($optRow.length) {
				$optRow.attr('data-index', idx);
				$optRow.find('[name*="[sub_fields]"]').each(function () {
					var name = $(this).attr('name');
					$(this).attr('name', name.replace(/\[sub_fields\]\[[^\]]+\]/, '[sub_fields][' + idx + ']'));
				});
			}
		});

		$wrap.find('.rpk-subfields-empty').toggle($rows.length === 0);
		syncCollapsedChoices($wrap);
	}

	function syncCollapsedChoices($wrap) {
		var $settings = $wrap.closest('.acf-field-settings');
		var $collapsedSelect = $settings.find('select[name$="[collapsed]"]');
		if (!$collapsedSelect.length) {
			return;
		}

		var currentVal = $collapsedSelect.val();
		var firstOptText = $collapsedSelect.find('option:first').text() || 'Default (None)';
		$collapsedSelect.empty().append($('<option>', { value: '', text: firstOptText }));

		$wrap.find('.rpk-subfields-list > .rpk-subfield-row').each(function () {
			var sfName = $(this).find('.rpk-sf-name').val().trim();
			var sfLabel = $(this).find('.rpk-sf-label').val().trim() || sfName;
			if (sfName) {
				$collapsedSelect.append($('<option>', { value: sfName, text: sfLabel }));
			}
		});

		if (currentVal && $collapsedSelect.find('option[value="' + currentVal + '"]').length) {
			$collapsedSelect.val(currentVal);
		}
		syncConditionalFieldChoices($wrap);
	}

	function syncConditionalFieldChoices($wrap) {
		var subfields = [];
		$wrap.find('.rpk-subfields-list > .rpk-subfield-row').each(function () {
			var sfName = $(this).find('.rpk-sf-name').val().trim();
			var sfLabel = $(this).find('.rpk-sf-label').val().trim() || sfName;
			if (sfName) {
				subfields.push({ name: sfName, label: sfLabel });
			}
		});

		$wrap.find('.rpk-subfield-options-row').each(function () {
			var $optRow = $(this);
			var $ownRow = $optRow.prev('.rpk-subfield-row');
			var ownName = $ownRow.find('.rpk-sf-name').val().trim();
			var $select = $optRow.find('.rpk-sf-cl-field');
			var selectedVal = $select.val() || $select.attr('data-selected') || '';

			$select.empty().append($('<option>', { value: '', text: '-- Select Subfield --' }));
			subfields.forEach(function (sf) {
				if (sf.name !== ownName) {
					$select.append($('<option>', { value: sf.name, text: sf.label + ' (' + sf.name + ')' }));
				}
			});
			if (selectedVal) {
				$select.val(selectedVal);
			}
		});
	}

	function buildGeneratedCode($wrap) {
		var $settings = $wrap.closest('.acf-field-settings');
		var fieldName = $settings.find('input.field-name').val() || 'my_repeater';
		fieldName = fieldName.trim() || 'my_repeater';

		var lines = [];
		lines.push('<!-- Shortcode (No-Code): -->');
		lines.push('[repeaterkit field="' + fieldName + '" layout="accordion"]');
		lines.push('');
		lines.push('<!-- PHP Template Loop: -->');
		lines.push('<?php if ( repeaterkit_have_rows( \'' + fieldName + '\' ) ) : ?>');
		lines.push('    <div class="repeaterkit-list">');
		lines.push('        <?php while ( repeaterkit_have_rows( \'' + fieldName + '\' ) ) : repeaterkit_the_row(); ?>');
		lines.push('            <div class="repeaterkit-item">');

		$wrap.find('.rpk-subfields-list > .rpk-subfield-row').each(function () {
			var sfName = $(this).find('.rpk-sf-name').val().trim();
			var sfType = $(this).find('.rpk-sf-type').val() || 'text';
			if (!sfName) {
				return;
			}
			if (sfType === 'url' || sfType === 'oembed') {
				lines.push('                <a href="<?php repeaterkit_the_sub_field( \'' + sfName + '\', \'url\' ); ?>">Link</a>');
			} else if (sfType === 'wysiwyg') {
				lines.push('                <div><?php repeaterkit_the_sub_field( \'' + sfName + '\', \'wysiwyg\' ); ?></div>');
			} else if (sfType === 'image') {
				lines.push('                <?php $img = repeaterkit_get_sub_field( \'' + sfName + '\' ); ?>');
				lines.push('                <?php if ( is_array( $img ) && ! empty( $img[\'ID\'] ) ) { echo wp_get_attachment_image( (int) $img[\'ID\'], \'medium\' ); } ?>');
			} else {
				lines.push('                <p><?php repeaterkit_the_sub_field( \'' + sfName + '\' ); ?></p>');
			}
		});

		lines.push('            </div>');
		lines.push('        <?php endwhile; ?>');
		lines.push('    </div>');
		lines.push('<?php endif; ?>');
		return lines.join('\n');
	}

	function updateSubfieldOptionVisibility($row, type) {
		var $optRow = $row.next('.rpk-subfield-options-row');
		if (!$optRow.length) {
			return;
		}

		var hasDefault = ['text', 'textarea', 'number', 'range', 'email', 'url', 'select', 'checkbox', 'radio', 'button_group', 'wysiwyg', 'color_picker'].indexOf(type) !== -1;
		var hasPlaceholder = ['text', 'textarea', 'number', 'email', 'url', 'password'].indexOf(type) !== -1;
		var hasMaxlength = ['text', 'textarea'].indexOf(type) !== -1;
		var hasTextarea = (type === 'textarea');
		var hasNumber = ['number', 'range'].indexOf(type) !== -1;
		var hasChoices = ['select', 'checkbox', 'radio', 'button_group'].indexOf(type) !== -1;
		var hasChoiceLay = ['checkbox', 'radio', 'button_group'].indexOf(type) !== -1;
		var hasMedia = ['image', 'file'].indexOf(type) !== -1;
		var hasImage = (type === 'image');
		var hasWysiwyg = (type === 'wysiwyg');
		var hasOembed = (type === 'oembed');
		var hasTrueFalse = (type === 'true_false');
		var hasPickerFmt = ['date_picker', 'date_time_picker', 'time_picker'].indexOf(type) !== -1;
		var hasWeekStart = ['date_picker', 'date_time_picker'].indexOf(type) !== -1;
		var hasColor = (type === 'color_picker');

		var rules = [
			['.rpk-sf-opt--default', hasDefault],
			['.rpk-sf-opt--placeholder', hasPlaceholder],
			['.rpk-sf-opt--maxlength', hasMaxlength],
			['.rpk-sf-opt--textarea', hasTextarea],
			['.rpk-sf-opt--number-bounds', hasNumber],
			['.rpk-sf-opt--choices', hasChoices],
			['.rpk-sf-opt--choice-return', hasChoices],
			['.rpk-sf-opt--choice-layout', hasChoiceLay],
			['.rpk-sf-opt--select-flags', type === 'select'],
			['.rpk-sf-opt--media', hasMedia],
			['.rpk-sf-opt--image', hasImage],
			['.rpk-sf-opt--wysiwyg', hasWysiwyg],
			['.rpk-sf-opt--oembed', hasOembed],
			['.rpk-sf-opt--true-false', hasTrueFalse],
			['.rpk-sf-opt--picker-fmt', hasPickerFmt],
			['.rpk-sf-opt--week-start', hasWeekStart],
			['.rpk-sf-opt--color', hasColor]
		];

		rules.forEach(function (pair) {
			var $block = $optRow.find(pair[0]);
			$block.toggle(pair[1]);
			$block.find('input, select, textarea').prop('disabled', !pair[1]);
		});

		if (hasChoices && !$optRow.find('.rpk-sf-opt-choices').val().trim()) {
			$optRow.show();
			$row.find('.rpk-toggle-subfield-options').attr('aria-expanded', 'true');
		}
	}

	function initSubfieldsSortable($container) {
		var $lists = ($container && $container.length)
			? $container.find('.rpk-subfields-list')
			: $('.rpk-subfields-list');

		$lists.each(function () {
			var $list = $(this);
			if ($list.hasClass('ui-sortable')) {
				return;
			}
			$list.sortable({
				items: '> .rpk-subfield-row',
				handle: '.rpk-col-handle',
				axis: 'y',
				tolerance: 'pointer',
				start: function (e, ui) {
					// Detach paired options row temporarily so it moves cleanly with its parent row
					var $optRow = ui.item.next('.rpk-subfield-options-row');
					if ($optRow.length) {
						$optRow.hide();
						ui.item.data('rpkOptRow', $optRow.detach());
					}
					ui.item.find('.rpk-toggle-subfield-options').attr('aria-expanded', 'false');
				},
				stop: function (e, ui) {
					var $optRow = ui.item.data('rpkOptRow');
					if ($optRow && $optRow.length) {
						ui.item.after($optRow);
						ui.item.removeData('rpkOptRow');
					}
					reindexSubfields($list.closest('.rpk-subfields-setting'));
				}
			});
		});
	}

	$(document).ready(function () {
		initSubfieldsSortable();
		$('.rpk-subfields-list > .rpk-subfield-row').each(function () {
			updateSubfieldOptionVisibility($(this), $(this).find('.rpk-sf-type').val() || 'text');
		});
	});

	acf.addAction('append', function ($el) {
		initSubfieldsSortable($el);
	});

	$(document).on('mouseenter', '.rpk-subfields-list', function () {
		if (!$(this).hasClass('ui-sortable')) {
			initSubfieldsSortable($(this).closest('.rpk-subfields-setting'));
		}
	});

	$(document).on('click', '.rpk-add-subfield', function (e) {
		e.preventDefault();
		var $wrap = $(this).closest('.rpk-subfields-setting');
		var $list = $wrap.find('.rpk-subfields-list');
		var $template = $wrap.find('.rpk-subfield-template');
		var nextIdx = $list.children('.rpk-subfield-row').length;
		var randId = Math.random().toString(36).substring(2, 8);

		var html = $template.html()
			.replace(/{index}/g, nextIdx)
			.replace(/{id}/g, randId);

		var $inserted = $(html);
		$list.append($inserted);
		reindexSubfields($wrap);
		initSubfieldsSortable($wrap);

		$inserted.filter('.rpk-subfield-row').find('.rpk-sf-label').focus();
	});

	$(document).on('click', '.rpk-duplicate-subfield', function (e) {
		e.preventDefault();
		var $wrap = $(this).closest('.rpk-subfields-setting');
		var $row = $(this).closest('.rpk-subfield-row');
		var $optRow = $row.next('.rpk-subfield-options-row');
		var randId = Math.random().toString(36).substring(2, 8);

		var $rowClone = $row.clone();
		$rowClone.find('.rpk-sf-key').val('field_rpk_' + randId);
		$rowClone.find('.rpk-sf-type').val($row.find('.rpk-sf-type').val());
		var origName = $rowClone.find('.rpk-sf-name').val();
		if (origName) {
			$rowClone.find('.rpk-sf-name').val(origName + '_copy').data('manual', true);
		}

		var $optClone = $optRow.length ? $optRow.clone() : $();
		if ($optClone.length) {
			$optClone.find('textarea').val($optRow.find('textarea').val());
			$optClone.find('select').val($optRow.find('select').val());
		}

		var $anchor = $optRow.length ? $optRow : $row;
		$anchor.after($optClone).after($rowClone);
		reindexSubfields($wrap);
	});

	$(document).on('click', '.rpk-delete-subfield', function (e) {
		e.preventDefault();
		var $wrap = $(this).closest('.rpk-subfields-setting');
		var $row = $(this).closest('.rpk-subfield-row');
		var $optRow = $row.next('.rpk-subfield-options-row');
		if ($optRow.length) {
			$optRow.remove();
		}
		$row.remove();
		reindexSubfields($wrap);
	});

	$(document).on('click', '.rpk-toggle-subfield-options', function (e) {
		e.preventDefault();
		var $btn = $(this);
		var $row = $btn.closest('.rpk-subfield-row');
		var $optRow = $row.next('.rpk-subfield-options-row');
		if ($optRow.length) {
			var isVisible = $optRow.is(':visible');
			$optRow.toggle(!isVisible);
			$btn.attr('aria-expanded', isVisible ? 'false' : 'true');
		}
	});

	$(document).on('change', '.rpk-sf-type', function () {
		var $row = $(this).closest('.rpk-subfield-row');
		var type = $(this).val();
		$row.attr('data-type', type);
		updateSubfieldOptionVisibility($row, type);
	});

	// Auto-slugify subfield label into subfield name
	$(document).on('input', '.rpk-sf-label', function () {
		var $row = $(this).closest('.rpk-subfield-row');
		var $name = $row.find('.rpk-sf-name');
		if (typeof $name.data('auto') === 'undefined') {
			$name.data('auto', !$name.val().trim());
		}
		if ($name.data('auto')) {
			var slug = $(this).val().toLowerCase().replace(/[^a-z0-9_]+/g, '_').replace(/^_+|_+$/g, '');
			$name.val(slug);
		}
		syncCollapsedChoices($row.closest('.rpk-subfields-setting'));
	});

	$(document).on('input', '.rpk-sf-name', function () {
		$(this).data('auto', false);
		syncCollapsedChoices($(this).closest('.rpk-subfields-setting'));
	});

	$(document).on('change', '.rpk-sf-cl-enable', function () {
		var $opt = $(this).closest('.rpk-sf-opt--conditional');
		$opt.find('.rpk-sf-cl-rules').toggle($(this).is(':checked'));
		if ($(this).is(':checked')) {
			syncConditionalFieldChoices($(this).closest('.rpk-subfields-setting'));
		}
	});

	$(document).on('click', '.rpk-toggle-code-drawer', function (e) {
		e.preventDefault();
		var $btn = $(this);
		var $wrap = $btn.closest('.rpk-subfields-table-wrap');
		var $drawer = $wrap.find('.rpk-code-drawer');
		var isVisible = $drawer.is(':visible');
		if (!isVisible) {
			$drawer.find('.rpk-code-output').val(buildGeneratedCode($wrap.closest('.rpk-subfields-setting')));
		}
		$drawer.toggle(!isVisible);
		$btn.attr('aria-expanded', isVisible ? 'false' : 'true');
	});

	$(document).on('click', '.rpk-copy-code', function (e) {
		e.preventDefault();
		var $btn = $(this);
		var text = $btn.closest('.rpk-code-drawer').find('.rpk-code-output').val();
		if (navigator.clipboard && text) {
			navigator.clipboard.writeText(text).then(function () {
				var orig = $btn.text();
				$btn.text('Copied!');
				setTimeout(function () { $btn.text(orig); }, 1500);
			});
		}
	});

})(jQuery);
