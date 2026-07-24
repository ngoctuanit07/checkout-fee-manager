/**
 * Checkout Fee Manager — Admin rule builder + simulator
 */
(function ($) {
	'use strict';

	if (typeof cfmAdmin === 'undefined') {
		return;
	}

	var fields = cfmAdmin.fields || {};
	var operators = cfmAdmin.operators || {};
	var i18n = cfmAdmin.i18n || {};

	/* -------------------------------------------------------------------------- */
	/* Condition builder                                                          */
	/* -------------------------------------------------------------------------- */

	function opOptions(fieldKey, selected) {
		var field = fields[fieldKey] || {};
		var ops = field.ops || Object.keys(operators);
		var html = '';
		ops.forEach(function (op) {
			html +=
				'<option value="' +
				op +
				'"' +
				(op === selected ? ' selected' : '') +
				'>' +
				(operators[op] || op) +
				'</option>';
		});
		return html;
	}

	function fieldOptions(selected) {
		var html = '';
		Object.keys(fields).forEach(function (key) {
			html +=
				'<option value="' +
				key +
				'"' +
				(key === selected ? ' selected' : '') +
				'>' +
				(fields[key].label || key) +
				'</option>';
		});
		return html;
	}

	function valueInput(fieldKey, value, value2, operator) {
		var field = fields[fieldKey] || { type: 'text' };
		var html = '';
		value = value == null ? '' : value;
		value2 = value2 == null ? '' : value2;

		if (field.type === 'boolean') {
			html =
				'<select class="cfm-cond-value">' +
				'<option value="1"' +
				(String(value) === '1' || value === true ? ' selected' : '') +
				'>Yes</option>' +
				'<option value="0"' +
				(String(value) === '0' || value === false ? ' selected' : '') +
				'>No</option>' +
				'</select>';
			return html;
		}

		if (field.source === 'payment_gateways' && cfmAdmin.gateways) {
			html = '<select class="cfm-cond-value">';
			Object.keys(cfmAdmin.gateways).forEach(function (id) {
				html +=
					'<option value="' +
					id +
					'"' +
					(String(value) === String(id) ? ' selected' : '') +
					'>' +
					cfmAdmin.gateways[id] +
					' (' +
					id +
					')</option>';
			});
			html += '</select>';
			return html;
		}

		if (field.source === 'shipping_zones' && cfmAdmin.zones) {
			html = '<select class="cfm-cond-value">';
			Object.keys(cfmAdmin.zones).forEach(function (id) {
				html +=
					'<option value="' +
					id +
					'"' +
					(String(value) === String(id) ? ' selected' : '') +
					'>' +
					cfmAdmin.zones[id] +
					'</option>';
			});
			html += '</select>';
			return html;
		}

		if (field.type === 'role' && cfmAdmin.roles) {
			html = '<select class="cfm-cond-value">';
			Object.keys(cfmAdmin.roles).forEach(function (id) {
				html +=
					'<option value="' +
					id +
					'"' +
					(String(value) === String(id) ? ' selected' : '') +
					'>' +
					cfmAdmin.roles[id] +
					'</option>';
			});
			html += '</select>';
			return html;
		}

		if (field.options) {
			html = '<select class="cfm-cond-value">';
			Object.keys(field.options).forEach(function (id) {
				html +=
					'<option value="' +
					id +
					'"' +
					(String(value) === String(id) ? ' selected' : '') +
					'>' +
					field.options[id] +
					'</option>';
			});
			html += '</select>';
			return html;
		}

		if (field.type === 'checkout_field') {
			html =
				'<input type="text" class="cfm-cond-key" placeholder="field_key" value="' +
				escapeAttr(value && value.key ? value.key : '') +
				'" />' +
				'<input type="text" class="cfm-cond-value" placeholder="value" value="' +
				escapeAttr(typeof value === 'object' ? value.value || '' : value) +
				'" />';
			return html;
		}

		var displayVal = Array.isArray(value) ? value.join(',') : value;
		html =
			'<input type="' +
			(field.type === 'number' || field.type === 'date' || field.type === 'time' ? field.type : 'text') +
			'" class="cfm-cond-value" value="' +
			escapeAttr(displayVal) +
			'" />';

		if (operator === 'between') {
			html +=
				'<span>–</span><input type="' +
				(field.type === 'number' || field.type === 'date' || field.type === 'time' ? field.type : 'text') +
				'" class="cfm-cond-value2" value="' +
				escapeAttr(value2) +
				'" />';
		}

		return html;
	}

	function escapeAttr(s) {
		return String(s)
			.replace(/&/g, '&amp;')
			.replace(/"/g, '&quot;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;');
	}

	function buildConditionRow(data) {
		data = data || { field: 'payment_method', operator: 'equals', value: '' };
		var $row = $(
			'<div class="cfm-condition-row" data-type="condition">' +
				'<select class="cfm-cond-field">' +
				fieldOptions(data.field) +
				'</select>' +
				'<select class="cfm-cond-op">' +
				opOptions(data.field, data.operator) +
				'</select>' +
				'<span class="cfm-cond-value-wrap"></span>' +
				'<button type="button" class="button-link-delete cfm-remove-cond">' +
				(i18n.remove || 'Remove') +
				'</button>' +
				'</div>'
		);
		$row.find('.cfm-cond-value-wrap').html(valueInput(data.field, data.value, data.value2, data.operator));
		if (data.field === 'checkout_field' && data.key) {
			$row.find('.cfm-cond-key').val(data.key);
		}
		return $row;
	}

	function buildGroup(data) {
		data = data || { logic: 'and', conditions: [] };
		var $group = $(
			'<div class="cfm-condition-group" data-type="group">' +
				'<div class="cfm-condition-group__header">' +
				'<label>' +
				(i18n.and || 'AND') +
				' / ' +
				(i18n.or || 'OR') +
				' ' +
				'<select class="cfm-group-logic">' +
				'<option value="and"' +
				(data.logic === 'and' ? ' selected' : '') +
				'>AND</option>' +
				'<option value="or"' +
				(data.logic === 'or' ? ' selected' : '') +
				'>OR</option>' +
				'</select></label>' +
				'<span>' +
				'<button type="button" class="button button-small cfm-group-add-cond">' +
				(i18n.addCondition || 'Add condition') +
				'</button> ' +
				'<button type="button" class="button-link-delete cfm-remove-cond">' +
				(i18n.remove || 'Remove') +
				'</button></span>' +
				'</div>' +
				'<div class="cfm-condition-group__body"></div>' +
				'</div>'
		);
		var $body = $group.find('.cfm-condition-group__body');
		(data.conditions || []).forEach(function (c) {
			if (c.conditions) {
				$body.append(buildGroup(c));
			} else {
				$body.append(buildConditionRow(c));
			}
		});
		if (!(data.conditions || []).length) {
			$body.append(buildConditionRow());
		}
		return $group;
	}

	function serializeNode($el) {
		if ($el.data('type') === 'group') {
			var g = { logic: $el.find('> .cfm-condition-group__header .cfm-group-logic').val() || 'and', conditions: [] };
			$el.find('> .cfm-condition-group__body > .cfm-condition-row, > .cfm-condition-group__body > .cfm-condition-group').each(function () {
				g.conditions.push(serializeNode($(this)));
			});
			return g;
		}
		var field = $el.find('.cfm-cond-field').val();
		var op = $el.find('.cfm-cond-op').val();
		var val = $el.find('.cfm-cond-value').val();
		var val2 = $el.find('.cfm-cond-value2').val();
		var item = { field: field, operator: op, value: val };
		if (val2 !== undefined && $el.find('.cfm-cond-value2').length) {
			item.value2 = val2;
		}
		if (field === 'checkout_field') {
			item.key = $el.find('.cfm-cond-key').val() || '';
		}
		// Split list operators.
		if ((op === 'in' || op === 'not_in') && typeof val === 'string' && val.indexOf(',') !== -1) {
			item.value = val.split(',').map(function (s) {
				return s.trim();
			});
		}
		return item;
	}

	function serializeConditions() {
		var out = [];
		$('#cfm-conditions > .cfm-condition-row, #cfm-conditions > .cfm-condition-group').each(function () {
			out.push(serializeNode($(this)));
		});
		return out;
	}

	function loadConditions(list) {
		var $box = $('#cfm-conditions');
		if (!$box.length) {
			return;
		}
		$box.empty();
		if (!list || !list.length) {
			return;
		}
		list.forEach(function (item) {
			if (item && item.conditions) {
				$box.append(buildGroup(item));
			} else {
				$box.append(buildConditionRow(item));
			}
		});
	}

	function updateThenSummary() {
		var type = $('#cfm-fee-type').val();
		var amount = $('#cfm-fee-amount').val() || '0';
		var name = $('#cfm-name').val() || 'Fee';
		var text = name + ' — ';
		if (type === 'percentage') {
			text += amount + '% of ' + ($('#cfm-percentage-base').val() || 'subtotal');
		} else if (type === 'formula') {
			text += 'formula: ' + ($('#cfm-formula').val() || '…');
		} else {
			text += (cfmAdmin.currency || '') + amount + ' (' + type + ')';
		}
		if ($('#cfm-is-discount').is(':checked') || $('input[name="is_discount"]').is(':checked')) {
			text = 'Discount: ' + text;
		}
		$('#cfm-then-summary').text(text);
	}

	function toggleCalcRows() {
		var type = $('#cfm-fee-type').val();
		$('.cfm-row-percentage').toggle(type === 'percentage');
		$('.cfm-row-formula').toggle(type === 'formula');
		$('.cfm-row-tiered').toggle(type === 'tiered');
		$('.cfm-row-every-n').toggle(type === 'per_quantity');
		$('.cfm-row-product-ids').toggle(type === 'per_product');
		$('.cfm-row-category-ids').toggle(type === 'per_category');
		$('.cfm-row-apply-per').toggle(type === 'per_product' || type === 'per_category');
		updateThenSummary();
	}

	function packOptionalJson() {
		var data = {
			ui_type: $('#cfm-opt-ui').val() || 'checkbox',
			label: $('#cfm-opt-label').val() || '',
			group: $('#cfm-opt-group').val() || '',
			default: $('input[name="optional_default"]').is(':checked'),
			description: $('#cfm-description').val() || '',
		};
		$('#cfm-optional-json').val(JSON.stringify(data));
	}

	function initBuilder() {
		if (!$('#cfm-conditions').length) {
			return;
		}

		var existing = [];
		try {
			existing = JSON.parse($('#cfm-conditions-json').val() || '[]');
		} catch (e) {
			existing = [];
		}
		loadConditions(existing);

		$('#cfm-add-condition').on('click', function () {
			$('#cfm-conditions').append(buildConditionRow());
		});

		$('#cfm-add-group').on('click', function () {
			$('#cfm-conditions').append(buildGroup({ logic: 'and', conditions: [{}] }));
		});

		$(document).on('click', '.cfm-remove-cond', function () {
			$(this).closest('.cfm-condition-row, .cfm-condition-group').remove();
		});

		$(document).on('click', '.cfm-group-add-cond', function () {
			$(this).closest('.cfm-condition-group').find('> .cfm-condition-group__body').append(buildConditionRow());
		});

		$(document).on('change', '.cfm-cond-field', function () {
			var $row = $(this).closest('.cfm-condition-row');
			var field = $(this).val();
			var op = $row.find('.cfm-cond-op').val();
			$row.find('.cfm-cond-op').html(opOptions(field, op));
			op = $row.find('.cfm-cond-op').val();
			$row.find('.cfm-cond-value-wrap').html(valueInput(field, '', '', op));
		});

		$(document).on('change', '.cfm-cond-op', function () {
			var $row = $(this).closest('.cfm-condition-row');
			var field = $row.find('.cfm-cond-field').val();
			var op = $(this).val();
			var val = $row.find('.cfm-cond-value').val();
			$row.find('.cfm-cond-value-wrap').html(valueInput(field, val, '', op));
		});

		$('#cfm-fee-type, #cfm-fee-amount, #cfm-name, #cfm-percentage-base, #cfm-formula').on('change keyup', updateThenSummary);
		$('#cfm-fee-type').on('change', toggleCalcRows);
		toggleCalcRows();

		$('#cfm-is-waiver').on('change', function () {
			$('.cfm-waiver-panel').toggle($(this).is(':checked'));
		});
		$('#cfm-is-optional').on('change', function () {
			$('.cfm-optional-panel').toggle($(this).is(':checked'));
		});

		$('#cfm-add-tier').on('click', function () {
			$('#cfm-tiers').append(
				'<div class="cfm-tier-row">' +
					'<input type="number" step="0.01" name="tier_min[]" placeholder="Min" />' +
					'<input type="number" step="0.01" name="tier_max[]" placeholder="Max" />' +
					'<input type="number" step="0.01" name="tier_amount[]" placeholder="Fee" />' +
					'<select name="tier_type[]"><option value="fixed">Fixed</option><option value="percentage">%</option></select>' +
					'<button type="button" class="button cfm-remove-tier">&times;</button>' +
					'</div>'
			);
		});
		$(document).on('click', '.cfm-remove-tier', function () {
			$(this).closest('.cfm-tier-row').remove();
		});

		$('#cfm-rule-form').on('submit', function () {
			$('#cfm-conditions-json').val(JSON.stringify(serializeConditions()));
			packOptionalJson();
			// Keep calculation_data_json as base; PHP also reads form fields for tiers/formula.
			try {
				var calc = JSON.parse($('#cfm-calculation-json').val() || '{}');
				if ($('#cfm-formula').val()) {
					calc.formula = $('#cfm-formula').val();
				}
				if ($('#cfm-every-n').val()) {
					calc.every_n = parseInt($('#cfm-every-n').val(), 10);
				}
				$('#cfm-calculation-json').val(JSON.stringify(calc));
			} catch (e) {
				/* ignore */
			}
		});

		$('.cfm-delete-link').on('click', function (e) {
			if (!window.confirm(i18n.confirmDelete || 'Delete?')) {
				e.preventDefault();
			}
		});

		$('#cfm-select-all').on('change', function () {
			$('input[name="rule_ids[]"]').prop('checked', $(this).is(':checked'));
		});
	}

	/* -------------------------------------------------------------------------- */
	/* Simulator                                                                  */
	/* -------------------------------------------------------------------------- */

	function initSimulator() {
		var $form = $('#cfm-simulator-form');
		if (!$form.length) {
			return;
		}

		$form.on('submit', function (e) {
			e.preventDefault();
			var context = {};
			$form.serializeArray().forEach(function (item) {
				if (item.name === 'is_guest' || item.name === 'include_optional' || item.name === 'skip_schedule') {
					context[item.name] = true;
				} else {
					context[item.name] = item.value;
				}
			});
			// Unchecked checkboxes.
			if (!$form.find('[name="is_guest"]').is(':checked')) {
				context.is_guest = false;
			}
			if (!$form.find('[name="include_optional"]').is(':checked')) {
				context.include_optional = false;
			} else {
				// Mark all optional as selected for sim: engine needs selected keys; include_optional alone skips "not selected".
				// Simulator backend uses include_optional flag differently — we pass selected via optional all selected by setting include and empty selected won't apply.
				// Use include_optional to mean "pretend selected" — handled server-side if we force selected from available.
			}

			var $results = $('#cfm-sim-results');
			$results.html('<p>Running…</p>');

			$.post(cfmAdmin.ajaxUrl, {
				action: 'cfm_simulate',
				nonce: cfmAdmin.nonce,
				context: context,
			})
				.done(function (res) {
					if (!res.success) {
						$results.html('<p class="notice notice-error">Simulation failed.</p>');
						return;
					}
					var d = res.data;
					var html = '';
					if (!d.fees || !d.fees.length) {
						html += '<p><em>No fees matched.</em></p>';
					} else {
						html += '<ul class="cfm-sim-fee-list">';
						d.fees.forEach(function (fee) {
							html +=
								'<li><span class="amount">' +
								fee.amount_html +
								'</span><strong>' +
								$('<div>').text(fee.name).html() +
								'</strong>' +
								'<br><small>#' +
								fee.rule_id +
								' · ' +
								fee.fee_type +
								'</small>';
							if (fee.calculation) {
								html +=
									'<br><small><code>' +
									$('<div>').text(JSON.stringify(fee.calculation)).html() +
									'</code></small>';
							}
							html += '</li>';
						});
						html += '</ul>';
						html += '<div class="cfm-sim-total">Total fees: ' + d.total_html + '</div>';
					}
					if (d.waivers && d.waivers.length) {
						html += '<p><strong>Waivers matched:</strong> ' + d.waivers.length + '</p>';
					}
					if (d.progress) {
						html +=
							'<div class="cfm-progress" style="margin-top:12px;"><div class="cfm-progress__bar"><div class="cfm-progress__fill" style="width:' +
							Math.min(100, d.progress.percent) +
							'%;height:10px;background:#2271b1;"></div></div><p>' +
							d.progress.message +
							'</p></div>';
					}
					if (d.skipped && d.skipped.length) {
						html += '<div class="cfm-sim-skipped"><strong>Skipped (sample):</strong><ul>';
						d.skipped.slice(0, 15).forEach(function (s) {
							html +=
								'<li>' +
								$('<div>').text(s.name + ' — ' + s.reason).html() +
								'</li>';
						});
						html += '</ul></div>';
					}
					$results.html(html);
				})
				.fail(function () {
					$results.html('<p class="notice notice-error">Request failed.</p>');
				});
		});
	}

	$(function () {
		initBuilder();
		initSimulator();
	});
})(jQuery);
