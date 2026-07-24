<?php
/**
 * Checkout / cart evaluation context.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Context
 *
 * Builds a normalized snapshot of cart/customer/checkout state for condition matching.
 */
class CFM_Context {

	/**
	 * Context data.
	 *
	 * @var array
	 */
	protected $data = array();

	/**
	 * Constructor from array.
	 *
	 * @param array $data Data.
	 */
	public function __construct( array $data = array() ) {
		$this->data = $data;
	}

	/**
	 * Build context from live WooCommerce cart / session / customer.
	 *
	 * @param array $overrides Optional overrides (simulator / admin).
	 * @return CFM_Context
	 */
	public static function from_cart( array $overrides = array() ) {
		$cart = WC()->cart;
		$customer = WC()->customer;

		$subtotal = $cart ? (float) $cart->get_subtotal() : 0;
		// Exclude fees from total when evaluating to avoid circularity.
		$total          = $cart ? (float) $cart->get_total( 'edit' ) : 0;
		$shipping_total = $cart ? (float) $cart->get_shipping_total() : 0;
		$tax_total      = $cart ? (float) $cart->get_total_tax() : 0;
		$quantity       = $cart ? (int) $cart->get_cart_contents_count() : 0;
		$weight         = $cart ? (float) $cart->get_cart_contents_weight() : 0;

		$products   = array();
		$categories = array();
		$tags       = array();
		$variations = array();
		$types      = array();
		$weights    = array();
		$lengths    = array();
		$widths     = array();
		$heights    = array();
		$volumes    = array();
		$classes    = array();
		$stocks     = array();
		$virtual    = false;
		$downloadable = false;

		if ( $cart ) {
			foreach ( $cart->get_cart() as $item ) {
				$product = isset( $item['data'] ) ? $item['data'] : null;
				if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
					continue;
				}
				$pid = $product->get_id();
				$parent = $product->get_parent_id() ? $product->get_parent_id() : $pid;
				$products[] = $parent;
				$products[] = $pid;
				if ( $product->is_type( 'variation' ) ) {
					$variations[] = $pid;
				}
				$types[] = $product->get_type();
				if ( $product->get_weight() ) {
					$weights[] = (float) $product->get_weight();
				}
				$l = (float) $product->get_length();
				$w = (float) $product->get_width();
				$h = (float) $product->get_height();
				if ( $l ) {
					$lengths[] = $l;
				}
				if ( $w ) {
					$widths[] = $w;
				}
				if ( $h ) {
					$heights[] = $h;
				}
				if ( $l && $w && $h ) {
					$volumes[] = $l * $w * $h;
				}
				$sc = $product->get_shipping_class();
				if ( $sc ) {
					$classes[] = $sc;
				}
				$stocks[] = $product->get_stock_status();
				if ( $product->is_virtual() ) {
					$virtual = true;
				}
				if ( $product->is_downloadable() ) {
					$downloadable = true;
				}

				$terms = wc_get_product_term_ids( $parent, 'product_cat' );
				$categories = array_merge( $categories, $terms );
				$tag_ids = wc_get_product_term_ids( $parent, 'product_tag' );
				$tags = array_merge( $tags, $tag_ids );
			}
		}

		$payment_method = '';
		if ( WC()->session ) {
			$payment_method = WC()->session->get( 'chosen_payment_method', '' );
		}
		if ( empty( $payment_method ) && isset( $_POST['payment_method'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$payment_method = sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		$shipping_method = '';
		$chosen_methods  = WC()->session ? WC()->session->get( 'chosen_shipping_methods', array() ) : array();
		if ( ! empty( $chosen_methods[0] ) ) {
			$shipping_method = $chosen_methods[0];
		}

		$shipping_zone_id = 0;
		if ( $customer && class_exists( 'WC_Shipping_Zones' ) ) {
			$package = array(
				'destination' => array(
					'country'  => $customer->get_shipping_country(),
					'state'    => $customer->get_shipping_state(),
					'postcode' => $customer->get_shipping_postcode(),
				),
			);
			$zone = WC_Shipping_Zones::get_zone_matching_package( $package );
			if ( $zone ) {
				$shipping_zone_id = $zone->get_id();
			}
		}

		$user_id    = get_current_user_id();
		$user_roles = array();
		$user_email = '';
		if ( $user_id ) {
			$user = get_userdata( $user_id );
			if ( $user ) {
				$user_roles = (array) $user->roles;
				$user_email = $user->user_email;
			}
		} elseif ( $customer ) {
			$user_email = $customer->get_billing_email();
		}

		$order_count    = 0;
		$lifetime_spend = 0.0;
		$is_first_order = true;
		if ( $user_id ) {
			$order_count    = (int) wc_get_customer_order_count( $user_id );
			$lifetime_spend = (float) wc_get_customer_total_spent( $user_id );
			$is_first_order = $order_count < 1;
		}

		$coupons = $cart ? $cart->get_applied_coupons() : array();

		// Optional fee selections from session.
		$optional_selected = array();
		if ( WC()->session ) {
			$optional_selected = WC()->session->get( 'cfm_optional_fees', array() );
			if ( ! is_array( $optional_selected ) ) {
				$optional_selected = array();
			}
		}

		// Custom checkout fields from POST/session.
		$checkout_fields = array();
		if ( ! empty( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			foreach ( $_POST as $key => $value ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				if ( is_string( $value ) || is_numeric( $value ) ) {
					$checkout_fields[ sanitize_key( $key ) ] = sanitize_text_field( wp_unslash( $value ) );
				}
			}
		}

		$data = array(
			'subtotal'           => $subtotal,
			'total'              => $total,
			'shipping_total'     => $shipping_total,
			'tax_total'          => $tax_total,
			'products_total'     => $subtotal,
			'quantity'           => $quantity,
			'weight'             => $weight,
			'payment_method'     => $payment_method,
			'shipping_method'    => $shipping_method,
			'shipping_zone_id'   => $shipping_zone_id,
			'shipping_zone'      => (string) $shipping_zone_id,
			'shipping_class'     => array_values( array_unique( $classes ) ),
			'billing_country'    => $customer ? $customer->get_billing_country() : '',
			'shipping_country'   => $customer ? $customer->get_shipping_country() : '',
			'billing_state'      => $customer ? $customer->get_billing_state() : '',
			'shipping_state'     => $customer ? $customer->get_shipping_state() : '',
			'billing_city'       => $customer ? $customer->get_billing_city() : '',
			'shipping_city'      => $customer ? $customer->get_shipping_city() : '',
			'billing_postcode'   => $customer ? $customer->get_billing_postcode() : '',
			'shipping_postcode'  => $customer ? $customer->get_shipping_postcode() : '',
			'product_ids'        => array_values( array_unique( array_map( 'intval', $products ) ) ),
			'product_categories' => array_values( array_unique( array_map( 'intval', $categories ) ) ),
			'product_tags'       => array_values( array_unique( array_map( 'intval', $tags ) ) ),
			'product_variations' => array_values( array_unique( array_map( 'intval', $variations ) ) ),
			'product_types'      => array_values( array_unique( $types ) ),
			'product_weights'    => $weights,
			'product_lengths'    => $lengths,
			'product_widths'     => $widths,
			'product_heights'    => $heights,
			'product_volumes'    => $volumes,
			'stock_statuses'     => array_values( array_unique( $stocks ) ),
			'is_virtual'         => $virtual,
			'is_downloadable'    => $downloadable,
			'user_id'            => $user_id,
			'user_roles'         => $user_roles,
			'user_email'         => $user_email,
			'is_guest'           => $user_id ? false : true,
			'is_first_order'     => $is_first_order,
			'order_count'        => $order_count,
			'lifetime_spend'     => $lifetime_spend,
			'coupons'            => array_map( 'strtolower', (array) $coupons ),
			'has_coupon'         => ! empty( $coupons ),
			'day_of_week'        => (string) wp_date( 'w' ),
			'time_of_day'        => wp_date( 'H:i' ),
			'date'               => wp_date( 'Y-m-d' ),
			'currency'           => get_woocommerce_currency(),
			'optional_selected'  => $optional_selected,
			'checkout_fields'    => $checkout_fields,
			'cart_items'         => $cart ? $cart->get_cart() : array(),
		);

		$data = array_merge( $data, $overrides );

		/**
		 * Filter checkout fee evaluation context.
		 *
		 * @param array $data Context data.
		 */
		$data = apply_filters( 'cfm_evaluation_context', $data );

		return new self( $data );
	}

	/**
	 * Build from simulator input (no cart required).
	 *
	 * @param array $input Input.
	 * @return CFM_Context
	 */
	public static function from_simulator( array $input ) {
		$defaults = array(
			'subtotal'           => 0,
			'total'              => 0,
			'shipping_total'     => 0,
			'tax_total'          => 0,
			'products_total'     => 0,
			'quantity'           => 0,
			'weight'             => 0,
			'payment_method'     => '',
			'shipping_method'    => '',
			'shipping_zone_id'   => 0,
			'shipping_zone'      => '0',
			'shipping_class'     => array(),
			'billing_country'    => '',
			'shipping_country'   => '',
			'billing_state'      => '',
			'shipping_state'     => '',
			'billing_city'       => '',
			'shipping_city'      => '',
			'billing_postcode'   => '',
			'shipping_postcode'  => '',
			'product_ids'        => array(),
			'product_categories' => array(),
			'product_tags'       => array(),
			'product_variations' => array(),
			'product_types'      => array(),
			'product_weights'    => array(),
			'product_lengths'    => array(),
			'product_widths'     => array(),
			'product_heights'    => array(),
			'product_volumes'    => array(),
			'stock_statuses'     => array(),
			'is_virtual'         => false,
			'is_downloadable'    => false,
			'user_id'            => 0,
			'user_roles'         => array(),
			'user_email'         => '',
			'is_guest'           => true,
			'is_first_order'     => true,
			'order_count'        => 0,
			'lifetime_spend'     => 0,
			'coupons'            => array(),
			'has_coupon'         => false,
			'day_of_week'        => (string) wp_date( 'w' ),
			'time_of_day'        => wp_date( 'H:i' ),
			'date'               => wp_date( 'Y-m-d' ),
			'currency'           => get_woocommerce_currency(),
			'optional_selected'  => array(),
			'checkout_fields'    => array(),
			'cart_items'         => array(),
		);

		// Normalize arrays from comma-separated strings.
		foreach ( array( 'product_ids', 'product_categories', 'product_tags', 'user_roles', 'coupons' ) as $arr_key ) {
			if ( isset( $input[ $arr_key ] ) && is_string( $input[ $arr_key ] ) ) {
				$input[ $arr_key ] = array_filter( array_map( 'trim', explode( ',', $input[ $arr_key ] ) ) );
			}
		}
		if ( isset( $input['coupons'] ) && is_array( $input['coupons'] ) ) {
			$input['coupons']    = array_map( 'strtolower', $input['coupons'] );
			$input['has_coupon'] = ! empty( $input['coupons'] );
		}
		if ( isset( $input['is_guest'] ) ) {
			$input['is_guest'] = filter_var( $input['is_guest'], FILTER_VALIDATE_BOOLEAN );
		}
		if ( isset( $input['shipping_zone'] ) ) {
			$input['shipping_zone_id'] = $input['shipping_zone'];
		}
		if ( ! isset( $input['total'] ) && isset( $input['subtotal'] ) ) {
			$input['total'] = $input['subtotal'];
		}
		if ( ! isset( $input['products_total'] ) && isset( $input['subtotal'] ) ) {
			$input['products_total'] = $input['subtotal'];
		}

		$data = array_merge( $defaults, $input );
		return new self( $data );
	}

	/**
	 * Get value.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		return array_key_exists( $key, $this->data ) ? $this->data[ $key ] : $default;
	}

	/**
	 * All data.
	 *
	 * @return array
	 */
	public function all() {
		return $this->data;
	}

	/**
	 * Set value.
	 *
	 * @param string $key   Key.
	 * @param mixed  $value Value.
	 */
	public function set( $key, $value ) {
		$this->data[ $key ] = $value;
	}
}
