<?php
/**
 * WooCommerce Cart & Checkout Blocks integration.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Blocks
 */
class CFM_Blocks {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_blocks_loaded', array( $this, 'on_blocks_loaded' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_blocks_script' ), 20 );
		// Store API cart extensions for optional fee selection.
		add_action( 'woocommerce_store_api_cart_update_customer_from_request', array( $this, 'maybe_read_extensions' ), 10, 2 );
	}

	/**
	 * Register Store API integration when blocks package is present.
	 */
	public function on_blocks_loaded() {
		if ( function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			woocommerce_store_api_register_endpoint_data(
				array(
					'endpoint'        => 'cart',
					'namespace'       => 'checkout-fee-manager',
					'data_callback'   => array( $this, 'cart_data' ),
					'schema_callback' => array( $this, 'cart_schema' ),
					'schema_type'     => ARRAY_A,
				)
			);
		}

		// Extend checkout schema for optional fees if available.
		if ( function_exists( 'woocommerce_store_api_register_update_callback' ) ) {
			woocommerce_store_api_register_update_callback(
				array(
					'namespace' => 'checkout-fee-manager',
					'callback'  => array( $this, 'store_api_update' ),
				)
			);
		}
	}

	/**
	 * Cart extension data.
	 *
	 * @return array
	 */
	public function cart_data() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return array(
				'fees'            => array(),
				'optional'        => array(),
				'progress'        => null,
				'messages'        => array(),
				'selected'        => array(),
			);
		}

		$context  = CFM_Context::from_cart();
		$matcher  = cfm()->applier->matcher();
		$result   = $matcher->match( $context );
		$optional = $matcher->get_available_optional( $context );
		$progress = $matcher->get_progress( $context );
		$selected = WC()->session ? WC()->session->get( 'cfm_optional_fees', array() ) : array();

		$fees = array();
		foreach ( $result['fees'] as $fee ) {
			$fees[] = array(
				'rule_id'     => $fee['rule_id'],
				'name'        => $fee['name'],
				'amount'      => $fee['amount'],
				'description' => isset( $fee['description'] ) ? $fee['description'] : '',
				'tooltip'     => isset( $fee['tooltip'] ) ? $fee['tooltip'] : '',
			);
		}

		return array(
			'fees'     => $fees,
			'optional' => $optional,
			'progress' => $progress,
			'messages' => $result['messages'],
			'selected' => is_array( $selected ) ? $selected : array(),
		);
	}

	/**
	 * Schema for cart extension.
	 *
	 * @return array
	 */
	public function cart_schema() {
		return array(
			'fees'     => array(
				'description' => __( 'Applied checkout fees', 'checkout-fee-manager' ),
				'type'        => 'array',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'optional' => array(
				'description' => __( 'Available optional fees', 'checkout-fee-manager' ),
				'type'        => 'array',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'progress' => array(
				'description' => __( 'Fee waiver progress', 'checkout-fee-manager' ),
				'type'        => array( 'object', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'messages' => array(
				'description' => __( 'Checkout fee messages', 'checkout-fee-manager' ),
				'type'        => 'array',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'selected' => array(
				'description' => __( 'Selected optional fees', 'checkout-fee-manager' ),
				'type'        => 'object',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
		);
	}

	/**
	 * Store API update callback for optional fee selection.
	 *
	 * @param array $data Data.
	 */
	public function store_api_update( $data ) {
		if ( empty( $data['selected'] ) || ! is_array( $data['selected'] ) ) {
			if ( isset( $data['selected'] ) && is_array( $data['selected'] ) ) {
				// Empty clear.
				if ( WC()->session ) {
					WC()->session->set( 'cfm_optional_fees', array() );
				}
			}
			return;
		}
		$selected = array();
		foreach ( $data['selected'] as $k => $v ) {
			$selected[ sanitize_key( $k ) ] = sanitize_text_field( (string) $v );
		}
		if ( WC()->session ) {
			WC()->session->set( 'cfm_optional_fees', $selected );
		}
	}

	/**
	 * Maybe read extensions from request (fallback).
	 *
	 * @param WC_Customer     $customer Customer.
	 * @param WP_REST_Request $request  Request.
	 */
	public function maybe_read_extensions( $customer, $request ) {
		$ext = $request->get_param( 'extensions' );
		if ( empty( $ext['checkout-fee-manager']['selected'] ) || ! is_array( $ext['checkout-fee-manager']['selected'] ) ) {
			return;
		}
		$selected = array();
		foreach ( $ext['checkout-fee-manager']['selected'] as $k => $v ) {
			$selected[ sanitize_key( $k ) ] = sanitize_text_field( (string) $v );
		}
		if ( WC()->session ) {
			WC()->session->set( 'cfm_optional_fees', $selected );
		}
	}

	/**
	 * Enqueue lightweight blocks frontend helper.
	 */
	public function enqueue_blocks_script() {
		if ( ! has_block( 'woocommerce/checkout' ) && ! has_block( 'woocommerce/cart' ) && ! is_checkout() && ! is_cart() ) {
			return;
		}

		// Fees are applied server-side via cart_calculate_fees which Store API already uses.
		// This script syncs optional fee UI if a classic shortcode hybrid is present and
		// exposes progress bar data from Store API extension when available.
		wp_enqueue_script(
			'cfm-blocks',
			CFM_PLUGIN_URL . 'assets/js/blocks-integration.js',
			array( 'jquery' ),
			CFM_VERSION,
			true
		);

		wp_localize_script(
			'cfm-blocks',
			'cfmBlocks',
			array(
				'restUrl' => esc_url_raw( rest_url( 'cfm/v1/' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
			)
		);
	}
}
