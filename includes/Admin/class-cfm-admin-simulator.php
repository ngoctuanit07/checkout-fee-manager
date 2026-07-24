<?php
/**
 * Rule simulator AJAX.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Admin_Simulator
 */
class CFM_Admin_Simulator {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_cfm_simulate', array( $this, 'ajax_simulate' ) );
	}

	/**
	 * Run simulation.
	 */
	public function ajax_simulate() {
		check_ajax_referer( 'cfm_admin', 'nonce' );
		if ( ! CFM_Capabilities::can_simulate() ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$input = isset( $_POST['context'] ) ? wp_unslash( $_POST['context'] ) : array();
		// phpcs:enable
		if ( is_string( $input ) ) {
			$decoded = json_decode( $input, true );
			$input   = is_array( $decoded ) ? $decoded : array();
		}
		if ( ! is_array( $input ) ) {
			$input = array();
		}

		// Sanitize known keys.
		$clean = array();
		$float_keys = array( 'subtotal', 'total', 'shipping_total', 'tax_total', 'weight', 'lifetime_spend' );
		$int_keys   = array( 'quantity', 'order_count', 'user_id', 'shipping_zone' );
		$text_keys  = array( 'payment_method', 'shipping_method', 'billing_country', 'shipping_country', 'billing_state', 'shipping_state', 'billing_city', 'shipping_city', 'billing_postcode', 'shipping_postcode', 'user_email', 'currency', 'day_of_week', 'time_of_day', 'date' );

		foreach ( $float_keys as $k ) {
			if ( isset( $input[ $k ] ) ) {
				$clean[ $k ] = (float) $input[ $k ];
			}
		}
		foreach ( $int_keys as $k ) {
			if ( isset( $input[ $k ] ) ) {
				$clean[ $k ] = absint( $input[ $k ] );
			}
		}
		foreach ( $text_keys as $k ) {
			if ( isset( $input[ $k ] ) ) {
				$clean[ $k ] = sanitize_text_field( $input[ $k ] );
			}
		}
		if ( isset( $input['is_guest'] ) ) {
			$clean['is_guest'] = filter_var( $input['is_guest'], FILTER_VALIDATE_BOOLEAN );
		}
		if ( isset( $input['product_ids'] ) ) {
			$clean['product_ids'] = is_array( $input['product_ids'] )
				? array_map( 'absint', $input['product_ids'] )
				: array_filter( array_map( 'absint', explode( ',', $input['product_ids'] ) ) );
		}
		if ( isset( $input['product_categories'] ) ) {
			$clean['product_categories'] = is_array( $input['product_categories'] )
				? array_map( 'absint', $input['product_categories'] )
				: array_filter( array_map( 'absint', explode( ',', $input['product_categories'] ) ) );
		}
		if ( isset( $input['user_roles'] ) ) {
			$clean['user_roles'] = is_array( $input['user_roles'] )
				? array_map( 'sanitize_key', $input['user_roles'] )
				: array_filter( array_map( 'sanitize_key', explode( ',', $input['user_roles'] ) ) );
		}
		if ( isset( $input['coupons'] ) ) {
			$clean['coupons'] = is_array( $input['coupons'] )
				? array_map( 'sanitize_text_field', $input['coupons'] )
				: array_filter( array_map( 'sanitize_text_field', explode( ',', $input['coupons'] ) ) );
		}

		$context = CFM_Context::from_simulator( $clean );
		$matcher = new CFM_Rule_Matcher();
		$include_optional = ! empty( $input['include_optional'] ) || ! empty( $clean['include_optional'] );
		$result  = $matcher->match(
			$context,
			array(
				'include_optional'   => $include_optional,
				'force_all_optional' => $include_optional,
				'skip_schedule'      => ! empty( $input['skip_schedule'] ) || ! empty( $clean['skip_schedule'] ),
			)
		);

		$total = 0;
		$fees_out = array();
		foreach ( $result['fees'] as $fee ) {
			$total += (float) $fee['amount'];
			$fees_out[] = array(
				'rule_id'     => $fee['rule_id'],
				'name'        => $fee['name'],
				'amount'      => $fee['amount'],
				'amount_html' => wc_price( $fee['amount'] ),
				'fee_type'    => $fee['fee_type'],
				'calculation' => $fee['calculation'],
				'is_discount' => ! empty( $fee['is_discount'] ),
			);
		}

		wp_send_json_success(
			array(
				'fees'        => $fees_out,
				'waivers'     => $result['waivers'],
				'skipped'     => array_map(
					function ( $s ) {
						return array(
							'rule_id' => $s['rule_id'],
							'name'    => $s['name'],
							'reason'  => $s['reason'],
						);
					},
					array_slice( $result['skipped'], 0, 50 )
				),
				'total'       => $total,
				'total_html'  => wc_price( $total ),
				'progress'    => $matcher->get_progress( $context ),
			)
		);
	}
}
