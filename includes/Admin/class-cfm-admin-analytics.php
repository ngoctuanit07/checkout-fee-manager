<?php
/**
 * Analytics helpers (page uses CFM_Fee_Log directly).
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Admin_Analytics
 */
class CFM_Admin_Analytics {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_ajax_cfm_analytics_data', array( $this, 'ajax_data' ) );
	}

	/**
	 * AJAX analytics payload.
	 */
	public function ajax_data() {
		check_ajax_referer( 'cfm_admin', 'nonce' );
		if ( ! CFM_Capabilities::can_view_analytics() ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}

		$from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : gmdate( 'Y-m-d', strtotime( '-30 days' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$to   = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : gmdate( 'Y-m-d' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ) {
			$from = gmdate( 'Y-m-d', strtotime( '-30 days' ) );
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ) {
			$to = gmdate( 'Y-m-d' );
		}

		$data = CFM_Fee_Log::get_analytics( $from, $to );

		// Batch-load rule names (avoid N+1 find() queries).
		$rule_names = array();
		if ( ! empty( $data['by_rule'] ) ) {
			$ids = array_unique( array_map( 'absint', wp_list_pluck( $data['by_rule'], 'rule_id' ) ) );
			foreach ( $ids as $rid ) {
				if ( ! $rid ) {
					continue;
				}
				$rule = cfm()->rules->find( $rid );
				$rule_names[ $rid ] = $rule ? $rule->name : ( '#' . $rid );
			}
		}

		foreach ( $data['by_rule'] as &$row ) {
			$rid = (int) $row['rule_id'];
			$row['rule_name']    = isset( $rule_names[ $rid ] ) ? $rule_names[ $rid ] : ( '#' . $rid );
			$row['revenue_html'] = wc_price( $row['revenue'] );
		}
		unset( $row );

		$data['total_revenue_html'] = wc_price( $data['total_revenue'] );
		$data['average_fee_html']   = wc_price( $data['average_fee'] );

		wp_send_json_success( $data );
	}
}
