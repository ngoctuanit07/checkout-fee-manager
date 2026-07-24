<?php
/**
 * Frontend cart/checkout fee integration.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Checkout
 */
class CFM_Checkout {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'calculate_fees' ), 20 );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'on_order_processed' ), 20, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'on_store_api_order' ), 20 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'woocommerce_cart_totals_fee_html', array( $this, 'fee_html' ), 10, 2 );
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'smart_payment_messages' ), 5 );
		add_action( 'woocommerce_before_cart_totals', array( $this, 'render_progress_bar' ), 5 );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'render_progress_bar_checkout' ), 5 );
		add_action( 'woocommerce_cart_totals_before_order_total', array( $this, 'fee_descriptions' ) );
		add_action( 'woocommerce_review_order_before_order_total', array( $this, 'fee_descriptions' ) );
	}

	/**
	 * Apply fees to cart.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public function calculate_fees( $cart ) {
		cfm()->applier->apply_to_cart( $cart );
	}

	/**
	 * Classic checkout order processed.
	 *
	 * @param int      $order_id Order ID.
	 * @param array    $data     Data.
	 * @param WC_Order $order    Order.
	 */
	public function on_order_processed( $order_id, $data, $order ) {
		cfm()->applier->persist_order_fees( $order_id, $data, $order );
	}

	/**
	 * Blocks / Store API order processed.
	 *
	 * @param WC_Order $order Order.
	 */
	public function on_store_api_order( $order ) {
		if ( $order instanceof WC_Order ) {
			cfm()->applier->persist_order_fees( $order->get_id(), array(), $order );
		}
	}

	/**
	 * Enqueue frontend assets.
	 */
	public function enqueue_assets() {
		if ( ! is_cart() && ! is_checkout() ) {
			return;
		}

		wp_enqueue_style(
			'cfm-frontend',
			CFM_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			CFM_VERSION
		);

		wp_enqueue_script(
			'cfm-frontend',
			CFM_PLUGIN_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			CFM_VERSION,
			true
		);

		wp_localize_script(
			'cfm-frontend',
			'cfmFrontend',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'restUrl' => esc_url_raw( rest_url( 'cfm/v1/' ) ),
				'nonce'   => wp_create_nonce( 'cfm_frontend' ),
				'i18n'    => array(
					'updating' => __( 'Updating fees…', 'checkout-fee-manager' ),
				),
			)
		);
	}

	/**
	 * Enhance fee HTML with tooltip.
	 *
	 * @param string $fee_html Fee HTML.
	 * @param object $fee      Fee object.
	 * @return string
	 */
	public function fee_html( $fee_html, $fee ) {
		if ( 'yes' !== cfm()->get_setting( 'enable_tooltips', 'yes' ) ) {
			return $fee_html;
		}

		$fees = WC()->session ? WC()->session->get( 'cfm_last_fees', array() ) : array();
		if ( ! is_array( $fees ) ) {
			return $fee_html;
		}

		foreach ( $fees as $f ) {
			if ( isset( $f['name'] ) && $f['name'] === $fee->name && ! empty( $f['tooltip'] ) ) {
				$tip = esc_attr( wp_strip_all_tags( $f['tooltip'] ) );
				$fee_html .= ' <span class="cfm-fee-tip" title="' . $tip . '" data-tip="' . $tip . '">[?]</span>';
				break;
			}
		}

		return $fee_html;
	}

	/**
	 * Smart messages about payment method fees.
	 */
	public function smart_payment_messages() {
		if ( 'yes' !== cfm()->get_setting( 'enable_smart_messages', 'yes' ) ) {
			return;
		}
		if ( ! WC()->session ) {
			return;
		}
		$messages = WC()->session->get( 'cfm_last_messages', array() );
		if ( empty( $messages ) || ! is_array( $messages ) ) {
			// Generate payment comparison if no custom messages.
			$this->render_payment_fee_hints();
			return;
		}
		echo '<div class="cfm-checkout-messages">';
		foreach ( $messages as $msg ) {
			$text = isset( $msg['text'] ) ? $msg['text'] : '';
			if ( ! $text ) {
				continue;
			}
			echo '<p class="cfm-message cfm-message--notice">' . wp_kses_post( $text ) . '</p>';
		}
		echo '</div>';
		$this->render_payment_fee_hints();
	}

	/**
	 * Show fee differences across payment gateways.
	 */
	private function render_payment_fee_hints() {
		if ( ! WC()->payment_gateways() ) {
			return;
		}
		$gateways = WC()->payment_gateways()->get_available_payment_gateways();
		if ( count( $gateways ) < 2 ) {
			return;
		}

		// Skip expensive multi-gateway matching when no enabled rule uses payment_method.
		if ( ! $this->has_payment_method_rules() ) {
			return;
		}

		// Request-level cache (checkout can render multiple regions).
		static $hints_cache = null;
		if ( null !== $hints_cache ) {
			$hints = $hints_cache;
		} else {
			$hints   = array();
			$matcher = cfm()->applier->matcher();
			// Build base context once; override payment method only.
			$base = CFM_Context::from_cart()->all();

			foreach ( $gateways as $id => $gateway ) {
				$ctx          = new CFM_Context( array_merge( $base, array( 'payment_method' => $id ) ) );
				$res          = $matcher->match( $ctx, array( 'include_optional' => true ) );
				$payment_fees = 0;
				foreach ( $res['fees'] as $fee ) {
					$payment_fees += (float) $fee['amount'];
				}
				$hints[ $id ] = array(
					'title' => $gateway->get_title(),
					'total' => $payment_fees,
				);
			}
			$hints_cache = $hints;
		}

		// Only show if there is variance.
		$amounts = array_column( $hints, 'total' );
		if ( count( array_unique( array_map( 'strval', $amounts ) ) ) < 2 ) {
			return;
		}

		echo '<div class="cfm-payment-fee-hints">';
		echo '<p class="cfm-payment-fee-hints__title"><strong>' . esc_html__( 'Fee by payment method', 'checkout-fee-manager' ) . '</strong></p>';
		echo '<ul>';
		foreach ( $hints as $id => $h ) {
			$label = $h['total'] == 0 // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
				? esc_html__( 'No extra fee', 'checkout-fee-manager' )
				: wp_kses_post( wc_price( $h['total'] ) );
			echo '<li data-method="' . esc_attr( $id ) . '">';
			echo esc_html( $h['title'] ) . ': <span class="cfm-hint-amount">' . $label . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * Whether any enabled rule conditions reference payment_method.
	 *
	 * @return bool
	 */
	private function has_payment_method_rules() {
		static $cached = null;
		if ( null !== $cached ) {
			return $cached;
		}
		$cached = false;
		foreach ( cfm()->rules->get_enabled() as $rule ) {
			if ( $this->conditions_reference_field( $rule->get_conditions(), 'payment_method' ) ) {
				$cached = true;
				break;
			}
		}
		return $cached;
	}

	/**
	 * Recursively check if conditions reference a field.
	 *
	 * @param array  $conditions Conditions tree.
	 * @param string $field      Field key.
	 * @return bool
	 */
	private function conditions_reference_field( array $conditions, $field ) {
		foreach ( $conditions as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			if ( isset( $c['field'] ) && $field === $c['field'] ) {
				return true;
			}
			if ( ! empty( $c['conditions'] ) && is_array( $c['conditions'] ) && $this->conditions_reference_field( $c['conditions'], $field ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Progress bar on cart.
	 */
	public function render_progress_bar() {
		$this->output_progress();
	}

	/**
	 * Progress bar on checkout.
	 */
	public function render_progress_bar_checkout() {
		$this->output_progress();
	}

	/**
	 * Output progress bar HTML.
	 */
	private function output_progress() {
		if ( 'yes' !== cfm()->get_setting( 'enable_progress_bar', 'yes' ) ) {
			return;
		}
		if ( ! WC()->session ) {
			return;
		}
		$progress = WC()->session->get( 'cfm_progress' );
		if ( empty( $progress ) || ! is_array( $progress ) ) {
			// Try live.
			$context  = CFM_Context::from_cart();
			$progress = cfm()->applier->matcher()->get_progress( $context );
		}
		if ( empty( $progress ) ) {
			return;
		}

		$percent = isset( $progress['percent'] ) ? (float) $progress['percent'] : 0;
		$message = isset( $progress['message'] ) ? $progress['message'] : '';
		?>
		<div class="cfm-progress" role="status">
			<div class="cfm-progress__bar">
				<div class="cfm-progress__fill" style="width:<?php echo esc_attr( min( 100, $percent ) ); ?>%;"></div>
			</div>
			<p class="cfm-progress__message"><?php echo wp_kses_post( $message ); ?></p>
		</div>
		<?php
	}

	/**
	 * Fee descriptions under totals.
	 */
	public function fee_descriptions() {
		if ( 'yes' !== cfm()->get_setting( 'show_fee_description', 'yes' ) ) {
			return;
		}
		if ( ! WC()->session ) {
			return;
		}
		$fees = WC()->session->get( 'cfm_last_fees', array() );
		if ( empty( $fees ) || ! is_array( $fees ) ) {
			return;
		}
		$has = false;
		foreach ( $fees as $f ) {
			if ( ! empty( $f['description'] ) ) {
				$has = true;
				break;
			}
		}
		if ( ! $has ) {
			return;
		}
		echo '<tr class="cfm-fee-descriptions"><td colspan="2"><ul class="cfm-fee-desc-list">';
		foreach ( $fees as $f ) {
			if ( empty( $f['description'] ) ) {
				continue;
			}
			echo '<li><strong>' . esc_html( $f['name'] ) . ':</strong> ' . esc_html( $f['description'] ) . '</li>';
		}
		echo '</ul></td></tr>';
	}
}
