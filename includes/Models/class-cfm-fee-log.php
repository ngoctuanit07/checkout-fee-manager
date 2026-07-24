<?php
/**
 * Fee audit log & stats.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Fee_Log
 */
class CFM_Fee_Log {

	/**
	 * Log applied fee for an order.
	 *
	 * @param int   $order_id Order ID.
	 * @param array $fee      Fee data.
	 * @param array $context  Context snapshot.
	 * @return int|false Insert ID.
	 */
	public static function log( $order_id, array $fee, array $context = array() ) {
		if ( 'yes' !== cfm()->get_setting( 'enable_audit_log', 'yes' ) ) {
			return false;
		}

		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$inserted = $wpdb->insert(
			CFM_DB::logs_table(),
			array(
				'order_id'            => absint( $order_id ),
				'rule_id'             => isset( $fee['rule_id'] ) ? absint( $fee['rule_id'] ) : 0,
				'rule_name'           => isset( $fee['rule_name'] ) ? sanitize_text_field( $fee['rule_name'] ) : '',
				'fee_name'            => isset( $fee['name'] ) ? sanitize_text_field( $fee['name'] ) : '',
				'fee_amount'          => CFM_DB::decimal( isset( $fee['amount'] ) ? $fee['amount'] : 0 ),
				'calculation_detail'  => wp_json_encode( isset( $fee['calculation'] ) ? $fee['calculation'] : array() ),
				'conditions_matched'  => wp_json_encode( isset( $fee['matched_conditions'] ) ? $fee['matched_conditions'] : array() ),
				'context_snapshot'    => wp_json_encode( self::sanitize_context( $context ) ),
				'currency'            => isset( $context['currency'] ) ? sanitize_text_field( $context['currency'] ) : get_woocommerce_currency(),
				'payment_method'      => isset( $context['payment_method'] ) ? sanitize_text_field( $context['payment_method'] ) : '',
				'country'             => isset( $context['billing_country'] ) ? sanitize_text_field( $context['billing_country'] ) : '',
				'created_at'          => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		if ( $inserted ) {
			self::bump_stats( $fee, $context );
			return (int) $wpdb->insert_id;
		}
		return false;
	}

	/**
	 * Sanitize context for storage (strip large data).
	 *
	 * @param array $context Context.
	 * @return array
	 */
	private static function sanitize_context( array $context ) {
		$keep = array(
			'subtotal',
			'total',
			'shipping_total',
			'tax_total',
			'quantity',
			'weight',
			'payment_method',
			'shipping_method',
			'shipping_zone_id',
			'billing_country',
			'shipping_country',
			'billing_state',
			'shipping_state',
			'billing_city',
			'shipping_city',
			'billing_postcode',
			'shipping_postcode',
			'user_id',
			'user_roles',
			'is_guest',
			'currency',
			'coupons',
		);
		$out = array();
		foreach ( $keep as $key ) {
			if ( isset( $context[ $key ] ) ) {
				$out[ $key ] = $context[ $key ];
			}
		}
		return $out;
	}

	/**
	 * Increment daily stats.
	 *
	 * @param array $fee     Fee.
	 * @param array $context Context.
	 */
	private static function bump_stats( array $fee, array $context ) {
		global $wpdb;

		$date    = current_time( 'Y-m-d' );
		$rule_id = isset( $fee['rule_id'] ) ? absint( $fee['rule_id'] ) : 0;
		$pm      = isset( $context['payment_method'] ) ? sanitize_text_field( $context['payment_method'] ) : '';
		$country = isset( $context['billing_country'] ) ? sanitize_text_field( $context['billing_country'] ) : '';
		$curr    = isset( $context['currency'] ) ? sanitize_text_field( $context['currency'] ) : get_woocommerce_currency();
		$amount  = isset( $fee['amount'] ) ? (float) $fee['amount'] : 0;
		$type    = isset( $fee['fee_type'] ) ? sanitize_text_field( $fee['fee_type'] ) : '';

		$table = CFM_DB::stats_table();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$existing = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE stat_date = %s AND rule_id = %d AND payment_method = %s AND country = %s AND currency = %s",
				$date,
				$rule_id,
				$pm,
				$country,
				$curr
			)
		);

		if ( $existing ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					"UPDATE {$table} SET times_applied = times_applied + 1, total_amount = total_amount + %f WHERE id = %d",
					$amount,
					$existing
				)
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->insert(
				$table,
				array(
					'stat_date'       => $date,
					'rule_id'         => $rule_id,
					'fee_type'        => $type,
					'payment_method'  => $pm,
					'country'         => $country,
					'times_applied'   => 1,
					'total_amount'    => CFM_DB::decimal( $amount ),
					'currency'        => $curr,
				)
			);
		}
	}

	/**
	 * Get logs for order.
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
	public static function get_for_order( $order_id ) {
		global $wpdb;
		$table = CFM_DB::logs_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} WHERE order_id = %d ORDER BY id ASC", absint( $order_id ) ),
			ARRAY_A
		);
	}

	/**
	 * Analytics aggregates.
	 *
	 * @param string $from From date Y-m-d.
	 * @param string $to   To date Y-m-d.
	 * @return array
	 */
	public static function get_analytics( $from, $to ) {
		global $wpdb;
		$table = CFM_DB::stats_table();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$totals = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT SUM(total_amount) AS revenue, SUM(times_applied) AS applications FROM {$table} WHERE stat_date BETWEEN %s AND %s",
				$from,
				$to
			),
			ARRAY_A
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_rule = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT rule_id, SUM(total_amount) AS revenue, SUM(times_applied) AS applications FROM {$table} WHERE stat_date BETWEEN %s AND %s GROUP BY rule_id ORDER BY revenue DESC LIMIT 50",
				$from,
				$to
			),
			ARRAY_A
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_payment = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT payment_method, SUM(total_amount) AS revenue, SUM(times_applied) AS applications FROM {$table} WHERE stat_date BETWEEN %s AND %s GROUP BY payment_method ORDER BY revenue DESC",
				$from,
				$to
			),
			ARRAY_A
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_country = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT country, SUM(total_amount) AS revenue, SUM(times_applied) AS applications FROM {$table} WHERE stat_date BETWEEN %s AND %s GROUP BY country ORDER BY revenue DESC LIMIT 50",
				$from,
				$to
			),
			ARRAY_A
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$by_type = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT fee_type, SUM(total_amount) AS revenue, SUM(times_applied) AS applications FROM {$table} WHERE stat_date BETWEEN %s AND %s GROUP BY fee_type ORDER BY revenue DESC",
				$from,
				$to
			),
			ARRAY_A
		);

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$daily = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT stat_date, SUM(total_amount) AS revenue, SUM(times_applied) AS applications FROM {$table} WHERE stat_date BETWEEN %s AND %s GROUP BY stat_date ORDER BY stat_date ASC",
				$from,
				$to
			),
			ARRAY_A
		);

		$revenue      = isset( $totals['revenue'] ) ? (float) $totals['revenue'] : 0;
		$applications = isset( $totals['applications'] ) ? (int) $totals['applications'] : 0;

		return array(
			'total_revenue'      => $revenue,
			'total_applications' => $applications,
			'average_fee'        => $applications > 0 ? $revenue / $applications : 0,
			'by_rule'            => $by_rule ? $by_rule : array(),
			'by_payment'         => $by_payment ? $by_payment : array(),
			'by_country'         => $by_country ? $by_country : array(),
			'by_type'            => $by_type ? $by_type : array(),
			'daily'              => $daily ? $daily : array(),
		);
	}

	/**
	 * Recent logs.
	 *
	 * @param int $limit Limit.
	 * @return array
	 */
	public static function recent( $limit = 50 ) {
		global $wpdb;
		$table = CFM_DB::logs_table();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", absint( $limit ) ),
			ARRAY_A
		);
	}

	/**
	 * Purge logs and stats older than retention setting.
	 *
	 * @param int|null $days Retention days (null = from settings).
	 * @return array{logs:int,stats:int}
	 */
	public static function purge_old( $days = null ) {
		global $wpdb;

		if ( null === $days ) {
			$days = (int) cfm()->get_setting( 'analytics_retention_days', 365 );
		}
		$days = max( 30, absint( $days ) );
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( $days * DAY_IN_SECONDS ) );
		$cutoff_date = gmdate( 'Y-m-d', time() - ( $days * DAY_IN_SECONDS ) );

		$logs_table  = CFM_DB::logs_table();
		$stats_table = CFM_DB::stats_table();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$logs = (int) $wpdb->query(
			$wpdb->prepare( "DELETE FROM {$logs_table} WHERE created_at < %s", $cutoff )
		);
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$stats = (int) $wpdb->query(
			$wpdb->prepare( "DELETE FROM {$stats_table} WHERE stat_date < %s", $cutoff_date )
		);

		return array(
			'logs'  => $logs,
			'stats' => $stats,
		);
	}
}
