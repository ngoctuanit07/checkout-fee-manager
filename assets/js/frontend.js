/**
 * Checkout Fee Manager — Frontend (classic checkout)
 */
(function ($) {
	'use strict';

	if (typeof cfmFrontend === 'undefined') {
		return;
	}

	function triggerCheckoutUpdate() {
		// Classic checkout: update order review when optional fees change.
		if ($('form.checkout').length) {
			$(document.body).trigger('update_checkout');
		} else if ($('body').hasClass('woocommerce-cart')) {
			// Soft cart update.
			$('[name="update_cart"]').prop('disabled', false).trigger('click');
		}
	}

	function collectOptional() {
		var data = {};
		$('.cfm-optional-input').each(function () {
			var $el = $(this);
			var name = $el.attr('name');
			if (!name) {
				return;
			}
			if ($el.is(':checkbox')) {
				if ($el.is(':checked')) {
					data[name] = $el.val() || '1';
				}
			} else if ($el.is(':radio')) {
				if ($el.is(':checked')) {
					data[name] = $el.val();
				}
			} else {
				data[name] = $el.val();
			}
		});
		return data;
	}

	$(document).on('change', '.cfm-optional-input', function () {
		// Also push via AJAX for reliability (session), then refresh checkout.
		$.post(cfmFrontend.ajaxUrl, {
			action: 'cfm_update_optional_fees',
			nonce: cfmFrontend.nonce,
			fees: collectOptional(),
			cfm_optional_present: 1,
		}).always(function () {
			triggerCheckoutUpdate();
		});
	});

	// Payment method change already triggers update_checkout in WC; ensure fees refresh.
	$(document.body).on('payment_method_selected updated_checkout', function () {
		// Tooltips: refresh titles from server-rendered markup.
	});

	// Simple tooltip for fee tip spans without jQuery UI.
	$(document).on('mouseenter focus', '.cfm-fee-tip', function () {
		var tip = $(this).attr('data-tip') || $(this).attr('title');
		if (!tip) {
			return;
		}
		// Rely on native title; optionally enhance later.
	});
})(jQuery);
