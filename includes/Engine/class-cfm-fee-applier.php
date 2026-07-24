<?php
/**
 * Apply matched fees to WooCommerce cart / orders.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Fee_Applier
 */
class CFM_Fee_Applier {

	/**
	 * Matcher.
	 *
	 * @var CFM_Rule_Matcher
	 */
	private $matcher;

	/**
	 * Last match result (for messages / debug).
	 *
	 * @var array|null
	 */
	private $last_result = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->matcher = new CFM_Rule_Matcher();
	}

	/**
	 * Get matcher.
	 *
	 * @return CFM_Rule_Matcher
	 */
	public function matcher() {
		return $this->matcher;
	}

	/**
	 * Last evaluation result.
	 *
	 * @return array|null
	 */
	public function get_last_result() {
		return $this->last_result;
	}

	/**
	 * Hook: woocommerce_cart_calculate_fees
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public function apply_to_cart( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}
		if ( ! cfm()->fees_enabled() ) {
			return;
		}
		if ( ! $cart || $cart->is_empty() ) {
			return;
		}

		// Prevent recursive fee calculation loops.
		static $running = false;
		if ( $running ) {
			return;
		}
		$running = true;

		try {
			/**
			 * Fires before checkout fees are applied.
			 *
			 * @param WC_Cart $cart Cart.
			 */
			do_action( 'jacklabs_checkout_fee_before_apply', $cart );
			do_action( 'cfm_before_apply_fees', $cart );

			$context = CFM_Context::from_cart();
			$result  = $this->matcher->match( $context );
			$this->last_result = $result;

			foreach ( $result['fees'] as $fee ) {
				if ( ! empty( $fee['visibility'] ) && is_array( $fee['visibility'] ) ) {
					// Cart vs checkout visibility is soft; still apply to cart totals always when enabled for either.
					$vis = $fee['visibility'];
					if ( ! in_array( 'checkout', $vis, true ) && ! in_array( 'cart', $vis, true ) ) {
						continue;
					}
				}

				$taxable   = ! empty( $fee['taxable'] );
				$tax_class = ! empty( $fee['tax_class'] ) ? $fee['tax_class'] : '';
				// Prefer classic add_fee for widest WC compatibility; set id via fees_api when available.
				$amount = (float) $fee['amount'];
				if ( method_exists( $cart, 'fees_api' ) ) {
					$cart->fees_api()->add_fee(
						array(
							'id'        => 'cfm_' . $fee['rule_id'],
							'name'      => $fee['name'],
							'amount'    => $amount,
							'taxable'   => $taxable,
							'tax_class' => $tax_class ? $tax_class : '',
						)
					);
				} else {
					$cart->add_fee( $fee['name'], $amount, $taxable, $tax_class ? $tax_class : '' );
				}
			}

			// Store result in session for messages / blocks.
			if ( WC()->session ) {
				WC()->session->set( 'cfm_last_fees', $result['fees'] );
				WC()->session->set( 'cfm_last_messages', $result['messages'] );
				$progress = $this->matcher->get_progress( $context );
				WC()->session->set( 'cfm_progress', $progress );
			}

			/**
			 * Fires after checkout fees are applied.
			 *
			 * @param WC_Cart $cart   Cart.
			 * @param array   $result Match result.
			 */
			do_action( 'jacklabs_checkout_fee_after_apply', $cart, $result );
			do_action( 'cfm_after_apply_fees', $cart, $result );

		} finally {
			$running = false;
		}
	}

	/**
	 * Persist fee history on order creation.
	 *
	 * @param int      $order_id Order ID.
	 * @param array    $data     Posted data.
	 * @param WC_Order $order    Order.
	 */
	public function persist_order_fees( $order_id, $posted_data = array(), $order = null ) {
		if ( ! $order ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $order ) {
			return;
		}

		$fees_meta = array();
		$context   = array();

		if ( WC()->session ) {
			$session_fees = WC()->session->get( 'cfm_last_fees', array() );
			if ( is_array( $session_fees ) ) {
				$fees_meta = $session_fees;
			}
		}

		// Fallback: parse order fees with cfm_ prefix.
		if ( empty( $fees_meta ) ) {
			foreach ( $order->get_fees() as $item ) {
				$name = $item->get_name();
				$fees_meta[] = array(
					'rule_id'   => 0,
					'name'      => $name,
					'amount'    => (float) $item->get_total(),
					'rule_name' => $name,
				);
			}
		}

		$context = array(
			'currency'         => $order->get_currency(),
			'payment_method'   => $order->get_payment_method(),
			'billing_country'  => $order->get_billing_country(),
			'shipping_country' => $order->get_shipping_country(),
			'subtotal'         => (float) $order->get_subtotal(),
		);

		$order->update_meta_data( '_cfm_applied_fees', $fees_meta );
		$order->save();

		foreach ( $fees_meta as $fee ) {
			CFM_Fee_Log::log( $order_id, $fee, $context );
		}

		/**
		 * Webhook: fee.applied
		 *
		 * @param int   $order_id Order ID.
		 * @param array $fees_meta Fees.
		 */
		do_action( 'cfm_fee_applied', $order_id, $fees_meta );
	}

	/**
	 * Recalculate and apply fees to an existing admin order.
	 *
	 * @param WC_Order $order Order.
	 * @return array Applied fees.
	 */
	public function apply_to_order( WC_Order $order ) {
		// Build pseudo context from order.
		$items    = $order->get_items();
		$quantity = 0;
		$weight   = 0;
		$product_ids = array();
		$categories  = array();

		foreach ( $items as $item ) {
			$quantity += $item->get_quantity();
			$product   = $item->get_product();
			if ( $product ) {
				$product_ids[] = $product->get_id();
				if ( $product->get_parent_id() ) {
					$product_ids[] = $product->get_parent_id();
				}
				$weight += (float) $product->get_weight() * $item->get_quantity();
				$cats = wc_get_product_term_ids( $product->get_parent_id() ? $product->get_parent_id() : $product->get_id(), 'product_cat' );
				$categories = array_merge( $categories, $cats );
			}
		}

		$user_id = $order->get_user_id();
		$roles   = array();
		if ( $user_id ) {
			$user = get_userdata( $user_id );
			if ( $user ) {
				$roles = (array) $user->roles;
			}
		}

		$input = array(
			'subtotal'           => (float) $order->get_subtotal(),
			'total'              => (float) $order->get_total(),
			'shipping_total'     => (float) $order->get_shipping_total(),
			'tax_total'          => (float) $order->get_total_tax(),
			'products_total'     => (float) $order->get_subtotal(),
			'quantity'           => $quantity,
			'weight'             => $weight,
			'payment_method'     => $order->get_payment_method(),
			'shipping_method'    => '',
			'billing_country'    => $order->get_billing_country(),
			'shipping_country'   => $order->get_shipping_country(),
			'billing_state'      => $order->get_billing_state(),
			'shipping_state'     => $order->get_shipping_state(),
			'billing_city'       => $order->get_billing_city(),
			'shipping_city'      => $order->get_shipping_city(),
			'billing_postcode'   => $order->get_billing_postcode(),
			'shipping_postcode'  => $order->get_shipping_postcode(),
			'product_ids'        => array_unique( $product_ids ),
			'product_categories' => array_unique( $categories ),
			'user_id'            => $user_id,
			'user_roles'         => $roles,
			'is_guest'           => $user_id ? false : true,
			'currency'           => $order->get_currency(),
			'coupons'            => $order->get_coupon_codes(),
			'has_coupon'         => count( $order->get_coupon_codes() ) > 0,
		);

		$shipping_methods = $order->get_shipping_methods();
		if ( $shipping_methods ) {
			$first = reset( $shipping_methods );
			$input['shipping_method'] = $first->get_method_id() . ':' . $first->get_instance_id();
		}

		$context = CFM_Context::from_simulator( $input );
		$result  = $this->matcher->match( $context, array( 'include_optional' => false ) );

		// Remove previous CFM fees.
		foreach ( $order->get_fees() as $item_id => $item ) {
			$meta_rule = $item->get_meta( '_cfm_rule_id', true );
			if ( $meta_rule || 0 === strpos( $item->get_name(), 'cfm_' ) ) {
				$order->remove_item( $item_id );
			} else {
				// Also remove by stored meta name list.
				$applied = $order->get_meta( '_cfm_applied_fees' );
				if ( is_array( $applied ) ) {
					foreach ( $applied as $af ) {
						if ( isset( $af['name'] ) && $af['name'] === $item->get_name() ) {
							$order->remove_item( $item_id );
							break;
						}
					}
				}
			}
		}

		foreach ( $result['fees'] as $fee ) {
			$item = new WC_Order_Item_Fee();
			$item->set_name( $fee['name'] );
			$item->set_amount( $fee['amount'] );
			$item->set_total( $fee['amount'] );
			$item->set_tax_status( ! empty( $fee['taxable'] ) ? 'taxable' : 'none' );
			if ( ! empty( $fee['tax_class'] ) ) {
				$item->set_tax_class( $fee['tax_class'] );
			}
			$item->add_meta_data( '_cfm_rule_id', $fee['rule_id'], true );
			$order->add_item( $item );
		}

		$order->update_meta_data( '_cfm_applied_fees', $result['fees'] );
		$order->calculate_totals( false );
		$order->save();

		return $result['fees'];
	}
}
