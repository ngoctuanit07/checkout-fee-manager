/**
 * Lightweight helper for Blocks checkout optional fees / progress.
 * Core fee application runs server-side via cart fees + Store API.
 */
(function () {
	'use strict';

	if (typeof cfmBlocks === 'undefined') {
		return;
	}

	/**
	 * Fetch CFM cart extension data and inject optional UI if a mount point exists.
	 * Themes/plugins can add <div id="cfm-blocks-optional-root"></div> near checkout.
	 */
	function refreshBlocksUi() {
		var root = document.getElementById('cfm-blocks-optional-root');
		var progressRoot = document.getElementById('cfm-blocks-progress-root');
		if (!root && !progressRoot) {
			return;
		}

		fetch(cfmBlocks.restUrl + 'fees', {
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': cfmBlocks.nonce,
			},
		})
			.then(function (r) {
				return r.json();
			})
			.then(function (data) {
				if (progressRoot && data.progress) {
					var pct = Math.min(100, Math.max(0, parseFloat(data.progress.percent) || 0));
					// Build DOM safely — never assign untrusted HTML via innerHTML.
					progressRoot.textContent = '';
					var wrap = document.createElement('div');
					wrap.className = 'cfm-progress';
					var bar = document.createElement('div');
					bar.className = 'cfm-progress__bar';
					var fill = document.createElement('div');
					fill.className = 'cfm-progress__fill';
					fill.style.width = pct + '%';
					bar.appendChild(fill);
					wrap.appendChild(bar);
					var msg = document.createElement('p');
					msg.className = 'cfm-progress__message';
					// Message may contain trusted price markup from the REST response; strip tags for safety.
					msg.textContent = (data.progress.message || '').replace(/<[^>]*>/g, '');
					wrap.appendChild(msg);
					progressRoot.appendChild(wrap);
				}
			})
			.catch(function () {
				/* silent */
			});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', refreshBlocksUi);
	} else {
		refreshBlocksUi();
	}

	// Re-check after cart updates (Store API events bubble as custom events in some setups).
	document.body &&
		document.body.addEventListener('wc-blocks_added_to_cart', refreshBlocksUi);
})();
