<?php
/**
 * Database helpers.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_DB
 */
class CFM_DB {

	/**
	 * Rules table name.
	 *
	 * @return string
	 */
	public static function rules_table() {
		global $wpdb;
		return $wpdb->prefix . 'cfm_rules';
	}

	/**
	 * Fee logs table name.
	 *
	 * @return string
	 */
	public static function logs_table() {
		global $wpdb;
		return $wpdb->prefix . 'cfm_fee_logs';
	}

	/**
	 * Stats table name.
	 *
	 * @return string
	 */
	public static function stats_table() {
		global $wpdb;
		return $wpdb->prefix . 'cfm_fee_stats';
	}

	/**
	 * Sanitize decimal.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function decimal( $value ) {
		return wc_format_decimal( $value, 6 );
	}
}
