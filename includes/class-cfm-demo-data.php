<?php
/**
 * Demo / sample data seeder for Checkout Fee Manager.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Demo_Data
 */
class CFM_Demo_Data {

	const OPTION_SEEDED = 'cfm_demo_seeded';

	/**
	 * Demo rule definitions (realistic store scenarios).
	 *
	 * @return array[]
	 */
	public static function get_rules() {
		return array(
			array(
				'name'            => 'Handling Fee',
				'slug'            => 'demo-handling-fee',
				'description'     => 'Standard packaging and handling for every order. Waived when cart reaches the free threshold.',
				'status'          => 'enabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 4.99,
				'fee_amount_type' => 'fixed',
				'priority'        => 50,
				'taxable'         => 1,
				'conditions'      => array(),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip'     => 'Covers packaging materials and order preparation.',
					'description' => 'A small handling fee helps us prepare your order carefully.',
				),
				'visibility'      => array( 'checkout', 'cart', 'admin_order', 'email' ),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'Free Handling Over $100',
				'slug'            => 'demo-waive-handling',
				'description'     => 'Waives the Handling Fee when cart subtotal is $100 or more. Shows a progress bar toward free handling.',
				'status'          => 'enabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 0,
				'fee_amount_type' => 'fixed',
				'is_waiver'       => 1,
				'priority'        => 5,
				'conditions'      => array(
					array(
						'field'    => 'cart_subtotal',
						'operator' => 'gte',
						'value'    => 100,
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'Spend $100 or more and we cover handling for free.',
				),
				'meta'            => array(
					'is_demo'            => true,
					'waive_rule_slugs'    => array( 'demo-handling-fee' ),
					'progress_threshold' => 100,
					'progress_fee_name'  => 'Handling Fee',
				),
			),
			array(
				'name'            => 'Small Order Fee',
				'slug'            => 'demo-small-order-fee',
				'description'     => 'Applies when cart subtotal is under $35 to cover minimum fulfillment cost.',
				'status'          => 'enabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 3.5,
				'fee_amount_type' => 'fixed',
				'priority'        => 20,
				'conditions'      => array(
					array(
						'field'    => 'cart_subtotal',
						'operator' => 'lt',
						'value'    => 35,
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip'     => 'Orders under $35 include a small order fee.',
					'description' => 'Add more items to avoid the small order fee.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'COD Fee',
				'slug'            => 'demo-cod-fee',
				'description'     => 'Cash on Delivery processing fee.',
				'status'          => 'enabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 5,
				'fee_amount_type' => 'fixed',
				'priority'        => 10,
				'conditions'      => array(
					array(
						'field'    => 'payment_method',
						'operator' => 'equals',
						'value'    => 'cod',
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'Cash on Delivery has a fixed processing fee.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'PayPal Service Fee',
				'slug'            => 'demo-paypal-fee',
				'description'     => 'Percentage surcharge covering PayPal gateway fees (min $0.50, max $15).',
				'status'          => 'enabled',
				'fee_type'        => 'percentage',
				'fee_amount'      => 2.9,
				'fee_amount_type' => 'percentage',
				'percentage_base' => 'subtotal',
				'min_fee'         => 0.5,
				'max_fee'         => 15,
				'priority'        => 10,
				'conditions'      => array(
					array(
						'field'    => 'payment_method',
						'operator' => 'in',
						'value'    => array( 'paypal', 'ppcp-gateway', 'ppec_paypal' ),
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'A small service fee applies to PayPal payments.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'Bank Transfer Discount',
				'slug'            => 'demo-bank-discount',
				'description'     => '2% discount for direct bank transfer (BACS).',
				'status'          => 'enabled',
				'fee_type'        => 'percentage',
				'fee_amount'      => 2,
				'fee_amount_type' => 'percentage',
				'percentage_base' => 'subtotal',
				'is_discount'     => 1,
				'priority'        => 10,
				'conditions'      => array(
					array(
						'field'    => 'payment_method',
						'operator' => 'equals',
						'value'    => 'bacs',
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'Save 2% when paying by bank transfer.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'Express Shipping Handling',
				'slug'            => 'demo-express-shipping',
				'description'     => 'Extra handling when customer chooses express shipping.',
				'status'          => 'enabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 8,
				'fee_amount_type' => 'fixed',
				'priority'        => 15,
				'conditions'      => array(
					array(
						'field'    => 'shipping_method',
						'operator' => 'contains',
						'value'    => 'express',
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'Express shipping requires priority warehouse handling.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'International Shipping Surcharge',
				'slug'            => 'demo-international-surcharge',
				'description'     => 'Surcharge for shipping destinations outside the United States.',
				'status'          => 'enabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 12,
				'fee_amount_type' => 'fixed',
				'priority'        => 18,
				'conditions'      => array(
					array(
						'field'    => 'shipping_country',
						'operator' => 'not_equals',
						'value'    => 'US',
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'International orders include additional customs-ready packaging.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'Weekend Service Fee',
				'slug'            => 'demo-weekend-fee',
				'description'     => 'Extra service fee for orders placed on Saturday or Sunday.',
				'status'          => 'enabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 4,
				'fee_amount_type' => 'fixed',
				'priority'        => 30,
				'conditions'      => array(
					array(
						'field'    => 'day_of_week',
						'operator' => 'in',
						'value'    => array( '0', '6' ),
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'Weekend orders may take longer to process.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'Guest Checkout Fee',
				'slug'            => 'demo-guest-fee',
				'description'     => 'Small fee for guest checkouts (encourage account creation).',
				'status'          => 'disabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 2,
				'fee_amount_type' => 'fixed',
				'priority'        => 40,
				'conditions'      => array(
					array(
						'field'    => 'is_guest',
						'operator' => 'equals',
						'value'    => true,
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'Create an account to skip this fee next time.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'Heavy Item Fee',
				'slug'            => 'demo-heavy-item',
				'description'     => 'Applies when total cart weight exceeds 20 (store weight unit).',
				'status'          => 'enabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 15,
				'fee_amount_type' => 'fixed',
				'priority'        => 25,
				'conditions'      => array(
					array(
						'field'    => 'cart_weight',
						'operator' => 'gt',
						'value'    => 20,
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'Heavy shipments require special packaging and handling.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'Packing Fee (Per Item)',
				'slug'            => 'demo-packing-per-item',
				'description'     => 'Per-quantity packing fee for multi-item orders with 5+ units.',
				'status'          => 'enabled',
				'fee_type'        => 'per_quantity',
				'fee_amount'      => 0.75,
				'fee_amount_type' => 'fixed',
				'priority'        => 35,
				'conditions'      => array(
					array(
						'field'    => 'cart_quantity',
						'operator' => 'gte',
						'value'    => 5,
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => '$0.75 packing per unit when ordering 5 or more items.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'             => 'Volume Tier Fee',
				'slug'             => 'demo-volume-tiered',
				'description'      => 'Tiered service fee based on cart subtotal bands.',
				'status'           => 'enabled',
				'fee_type'         => 'tiered',
				'fee_amount'       => 0,
				'fee_amount_type'  => 'fixed',
				'priority'         => 45,
				'conditions'       => array(),
				'condition_logic'  => 'and',
				'calculation_data' => array(
					'tier_basis' => 'subtotal',
					'tiers'      => array(
						array(
							'min'    => 0,
							'max'    => 49.99,
							'amount' => 2,
							'type'   => 'fixed',
						),
						array(
							'min'    => 50,
							'max'    => 149.99,
							'amount' => 1,
							'type'   => 'percentage',
						),
						array(
							'min'    => 150,
							'max'    => '',
							'amount' => 0,
							'type'   => 'fixed',
						),
					),
				),
				'messages'         => array(
					'tooltip' => 'Service fee scales with order size; free above $150.',
				),
				'meta'             => array( 'is_demo' => true ),
			),
			array(
				'name'             => 'Weight Formula Fee',
				'slug'             => 'demo-weight-formula',
				'description'      => 'Formula example: weight × 0.35 + quantity × 0.25 (capped at $40).',
				'status'           => 'disabled',
				'fee_type'         => 'formula',
				'fee_amount'       => 0,
				'fee_amount_type'  => 'fixed',
				'fee_cap'          => 40,
				'priority'         => 55,
				'conditions'       => array(
					array(
						'field'    => 'cart_weight',
						'operator' => 'gt',
						'value'    => 0,
					),
				),
				'condition_logic'  => 'and',
				'calculation_data' => array(
					'formula' => 'weight * 0.35 + quantity * 0.25',
				),
				'messages'         => array(
					'tooltip' => 'Dynamic fee based on weight and item count.',
				),
				'meta'             => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'Rush Processing',
				'slug'            => 'demo-rush-processing',
				'description'     => 'Optional checkout add-on for priority processing.',
				'status'          => 'enabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 19.99,
				'fee_amount_type' => 'fixed',
				'priority'        => 12,
				'is_optional'     => 1,
				'optional_data'   => array(
					'ui_type'     => 'checkbox',
					'label'       => 'Rush Processing',
					'description' => 'Get your order prepared with priority handling (+$19.99).',
					'default'     => false,
					'group'       => 'processing',
					'group_label' => 'Processing options',
				),
				'conditions'      => array(),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'Optional priority warehouse processing.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'Gift Wrapping',
				'slug'            => 'demo-gift-wrapping',
				'description'     => 'Optional gift wrap add-on at checkout.',
				'status'          => 'enabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 6.5,
				'fee_amount_type' => 'fixed',
				'priority'        => 12,
				'is_optional'     => 1,
				'optional_data'   => array(
					'ui_type'     => 'checkbox',
					'label'       => 'Add Gift Wrapping',
					'description' => 'Beautifully wrap your order as a gift (+$6.50).',
					'default'     => false,
					'group'       => 'extras',
					'group_label' => 'Extras',
				),
				'conditions'      => array(),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'Optional gift wrapping service.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'Extended Warranty',
				'slug'            => 'demo-extended-warranty',
				'description'     => 'Optional percentage-based protection plan (3% of subtotal).',
				'status'          => 'enabled',
				'fee_type'        => 'percentage',
				'fee_amount'      => 3,
				'fee_amount_type' => 'percentage',
				'percentage_base' => 'subtotal',
				'min_fee'         => 5,
				'max_fee'         => 50,
				'priority'        => 14,
				'is_optional'     => 1,
				'optional_data'   => array(
					'ui_type'     => 'toggle',
					'label'       => 'Extended Warranty (3%)',
					'description' => 'Add 12-month extended protection (min $5, max $50).',
					'default'     => false,
					'group'       => 'extras',
					'group_label' => 'Extras',
				),
				'conditions'      => array(),
				'condition_logic' => 'and',
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'VIP Customer Discount',
				'slug'            => 'demo-vip-discount',
				'description'     => 'Fixed discount for customers with the shop_manager or wholesale role (demo roles).',
				'status'          => 'disabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 10,
				'fee_amount_type' => 'fixed',
				'is_discount'     => 1,
				'priority'        => 8,
				'conditions'      => array(
					array(
						'field'    => 'user_role',
						'operator' => 'in',
						'value'    => array( 'shop_manager', 'administrator' ),
					),
				),
				'condition_logic' => 'and',
				'messages'        => array(
					'tooltip' => 'Staff / VIP demo discount.',
				),
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'First Order Welcome Discount',
				'slug'            => 'demo-first-order-discount',
				'description'     => 'One-time $5 discount for a customer’s first order.',
				'status'          => 'disabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 5,
				'fee_amount_type' => 'fixed',
				'is_discount'     => 1,
				'priority'        => 9,
				'conditions'      => array(
					array(
						'field'    => 'is_first_order',
						'operator' => 'equals',
						'value'    => true,
					),
				),
				'condition_logic' => 'and',
				'meta'            => array( 'is_demo' => true ),
			),
			array(
				'name'            => 'Night Shift Surcharge',
				'slug'            => 'demo-night-surcharge',
				'description'     => 'Surcharge for orders between 22:00 and 06:00 (schedule window demo).',
				'status'          => 'disabled',
				'fee_type'        => 'fixed',
				'fee_amount'      => 3,
				'fee_amount_type' => 'fixed',
				'priority'        => 32,
				'schedule_data'   => array(
					'start_time' => '22:00',
					'end_time'   => '06:00',
				),
				'conditions'      => array(),
				'condition_logic' => 'and',
				'meta'            => array( 'is_demo' => true ),
			),
		);
	}

	/**
	 * Whether demo data has been seeded.
	 *
	 * @return bool
	 */
	public static function is_seeded() {
		return (bool) get_option( self::OPTION_SEEDED, false );
	}

	/**
	 * Seed demo rules (and optionally analytics) if missing.
	 *
	 * @param array $args {
	 *     @type bool $force            Re-create missing demo slugs even if option set.
	 *     @type bool $analytics        Seed sample logs/stats.
	 *     @type bool $only_if_empty    Only run when rules table has zero rows.
	 * }
	 * @return array{created:int,skipped:int,analytics:int,errors:string[]}
	 */
	public static function seed( $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'force'         => false,
				'analytics'     => true,
				'only_if_empty' => false,
			)
		);

		$repo = new CFM_Rule_Repository();

		if ( $args['only_if_empty'] && $repo->count() > 0 ) {
			return array(
				'created'   => 0,
				'skipped'   => 0,
				'analytics' => 0,
				'errors'    => array(),
			);
		}

		$created   = 0;
		$skipped   = 0;
		$errors    = array();
		$rule_map  = array(); // slug => id
		$definitions = self::get_rules();

		foreach ( $definitions as $def ) {
			$slug = isset( $def['slug'] ) ? $def['slug'] : sanitize_title( $def['name'] );
			$existing = $repo->find_by_slug( $slug );
			if ( $existing ) {
				$rule_map[ $slug ] = (int) $existing->id;
				++$skipped;
				continue;
			}

			$def['id'] = 0;
			if ( empty( $def['meta'] ) || ! is_array( $def['meta'] ) ) {
				$def['meta'] = array();
			}
			$def['meta']['is_demo'] = true;

			$result = $repo->save( $def );
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
				continue;
			}
			$rule_map[ $slug ] = (int) $result;
			++$created;
		}

		$analytics_rows = 0;
		if ( $args['analytics'] && ! empty( $rule_map ) ) {
			$analytics_rows = self::seed_analytics( $rule_map );
		}

		update_option( self::OPTION_SEEDED, 1, false );

		/**
		 * Fires after demo data is seeded.
		 *
		 * @param array $result Seed result.
		 */
		do_action(
			'cfm_demo_data_seeded',
			array(
				'created'   => $created,
				'skipped'   => $skipped,
				'analytics' => $analytics_rows,
				'errors'    => $errors,
				'rule_map'  => $rule_map,
			)
		);

		return array(
			'created'   => $created,
			'skipped'   => $skipped,
			'analytics' => $analytics_rows,
			'errors'    => $errors,
		);
	}

	/**
	 * Seed sample fee logs and daily stats for analytics screens.
	 *
	 * @param array $rule_map slug => id.
	 * @return int Number of log rows inserted.
	 */
	public static function seed_analytics( array $rule_map ) {
		global $wpdb;

		// Avoid duplicating demo analytics on re-run.
		if ( get_option( 'cfm_demo_analytics_seeded' ) ) {
			return 0;
		}

		$logs_table  = CFM_DB::logs_table();
		$stats_table = CFM_DB::stats_table();
		$currency    = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';

		$scenarios = array(
			array(
				'slug'           => 'demo-handling-fee',
				'amount'         => 4.99,
				'payment_method' => 'stripe',
				'country'        => 'US',
				'weight'         => 8,
			),
			array(
				'slug'           => 'demo-cod-fee',
				'amount'         => 5.0,
				'payment_method' => 'cod',
				'country'        => 'US',
				'weight'         => 3,
			),
			array(
				'slug'           => 'demo-paypal-fee',
				'amount'         => 2.9,
				'payment_method' => 'paypal',
				'country'        => 'US',
				'weight'         => 5,
			),
			array(
				'slug'           => 'demo-small-order-fee',
				'amount'         => 3.5,
				'payment_method' => 'cod',
				'country'        => 'CA',
				'weight'         => 4,
			),
			array(
				'slug'           => 'demo-bank-discount',
				'amount'         => -4.0,
				'payment_method' => 'bacs',
				'country'        => 'US',
				'weight'         => 2,
			),
			array(
				'slug'           => 'demo-international-surcharge',
				'amount'         => 12.0,
				'payment_method' => 'stripe',
				'country'        => 'GB',
				'weight'         => 3,
			),
			array(
				'slug'           => 'demo-gift-wrapping',
				'amount'         => 6.5,
				'payment_method' => 'stripe',
				'country'        => 'US',
				'weight'         => 2,
			),
			array(
				'slug'           => 'demo-rush-processing',
				'amount'         => 19.99,
				'payment_method' => 'paypal',
				'country'        => 'AU',
				'weight'         => 1,
			),
		);

		$inserted = 0;
		$days     = 14;

		for ( $d = $days - 1; $d >= 0; $d-- ) {
			$date = gmdate( 'Y-m-d', strtotime( "-{$d} days", current_time( 'timestamp' ) ) );
			// 2–5 log events per day across scenarios.
			$daily_count = 2 + ( $d % 4 );

			for ( $i = 0; $i < $daily_count; $i++ ) {
				$scenario = $scenarios[ ( $d + $i ) % count( $scenarios ) ];
				$slug     = $scenario['slug'];
				if ( empty( $rule_map[ $slug ] ) ) {
					continue;
				}

				$rule_id   = (int) $rule_map[ $slug ];
				$rule_name = self::rule_name_from_slug( $slug );
				// Slight amount variance for realism.
				$amount = round( (float) $scenario['amount'] * ( 0.9 + ( ( $d + $i ) % 5 ) * 0.05 ), 2 );
				if ( $scenario['amount'] < 0 ) {
					$amount = -abs( $amount );
				}

				$context = array(
					'subtotal'         => 40 + ( ( $d * 7 + $i * 13 ) % 160 ),
					'payment_method'   => $scenario['payment_method'],
					'billing_country'  => $scenario['country'],
					'shipping_country' => $scenario['country'],
					'currency'         => $currency,
					'is_guest'         => ( 0 === ( $d + $i ) % 3 ),
				);

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				$ok = $wpdb->insert(
					$logs_table,
					array(
						'order_id'           => 1000 + ( $d * 10 ) + $i,
						'rule_id'            => $rule_id,
						'rule_name'          => $rule_name,
						'fee_name'           => $rule_name,
						'fee_amount'         => $amount,
						'calculation_detail' => wp_json_encode( array( 'demo' => true, 'base' => $scenario['amount'] ) ),
						'conditions_matched' => wp_json_encode( array( 'demo' => true ) ),
						'context_snapshot'   => wp_json_encode( $context ),
						'currency'           => $currency,
						'payment_method'     => $scenario['payment_method'],
						'country'            => $scenario['country'],
						'created_at'         => $date . ' ' . sprintf( '%02d:%02d:00', 9 + ( $i * 2 ), ( $d * 7 + $i ) % 60 ),
					),
					array( '%d', '%d', '%s', '%s', '%f', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
				);

				if ( $ok ) {
					++$inserted;
					self::upsert_stat_row(
						$stats_table,
						$date,
						$rule_id,
						$scenario['payment_method'],
						$scenario['country'],
						$currency,
						$amount,
						$slug
					);
				}
			}
		}

		update_option( 'cfm_demo_analytics_seeded', 1, false );
		return $inserted;
	}

	/**
	 * Upsert a daily stats row.
	 *
	 * @param string $table Table.
	 * @param string $date Date Y-m-d.
	 * @param int    $rule_id Rule ID.
	 * @param string $pm Payment method.
	 * @param string $country Country.
	 * @param string $currency Currency.
	 * @param float  $amount Amount.
	 * @param string $slug Rule slug for fee_type label.
	 */
	private static function upsert_stat_row( $table, $date, $rule_id, $pm, $country, $currency, $amount, $slug ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, times_applied, total_amount FROM {$table} WHERE stat_date = %s AND rule_id = %d AND payment_method = %s AND country = %s AND currency = %s",
				$date,
				$rule_id,
				$pm,
				$country,
				$currency
			),
			ARRAY_A
		);

		$fee_type = 'fixed';
		if ( false !== strpos( $slug, 'paypal' ) || false !== strpos( $slug, 'bank' ) || false !== strpos( $slug, 'warranty' ) ) {
			$fee_type = 'percentage';
		} elseif ( false !== strpos( $slug, 'packing' ) ) {
			$fee_type = 'per_quantity';
		} elseif ( false !== strpos( $slug, 'tier' ) ) {
			$fee_type = 'tiered';
		}

		if ( $existing ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$table,
				array(
					'times_applied' => (int) $existing['times_applied'] + 1,
					'total_amount'  => (float) $existing['total_amount'] + (float) $amount,
				),
				array( 'id' => (int) $existing['id'] ),
				array( '%d', '%f' ),
				array( '%d' )
			);
			return;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$table,
			array(
				'stat_date'      => $date,
				'rule_id'        => $rule_id,
				'fee_type'       => $fee_type,
				'payment_method' => $pm,
				'country'        => $country,
				'times_applied'  => 1,
				'total_amount'   => $amount,
				'currency'       => $currency,
			),
			array( '%s', '%d', '%s', '%s', '%s', '%d', '%f', '%s' )
		);
	}

	/**
	 * Human label from demo slug.
	 *
	 * @param string $slug Slug.
	 * @return string
	 */
	private static function rule_name_from_slug( $slug ) {
		foreach ( self::get_rules() as $rule ) {
			if ( isset( $rule['slug'] ) && $rule['slug'] === $slug ) {
				return $rule['name'];
			}
		}
		return $slug;
	}

	/**
	 * Remove all demo rules and demo analytics.
	 *
	 * @return array{rules_deleted:int,logs_deleted:int,stats_deleted:int}
	 */
	public static function remove() {
		global $wpdb;

		$repo   = new CFM_Rule_Repository();
		$rules  = $repo->all();
		$deleted_rules = 0;
		$demo_ids      = array();

		foreach ( $rules as $rule ) {
			$meta = is_array( $rule->meta ) ? $rule->meta : array();
			$is_demo = ! empty( $meta['is_demo'] ) || ( is_string( $rule->slug ) && 0 === strpos( $rule->slug, 'demo-' ) );
			if ( ! $is_demo ) {
				continue;
			}
			if ( $repo->delete( (int) $rule->id ) ) {
				$demo_ids[] = (int) $rule->id;
				++$deleted_rules;
			}
		}

		$logs_deleted  = 0;
		$stats_deleted = 0;

		if ( $demo_ids ) {
			$ids_in = implode( ',', array_map( 'absint', $demo_ids ) );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$logs_deleted = (int) $wpdb->query( "DELETE FROM " . CFM_DB::logs_table() . " WHERE rule_id IN ({$ids_in})" );
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$stats_deleted = (int) $wpdb->query( "DELETE FROM " . CFM_DB::stats_table() . " WHERE rule_id IN ({$ids_in})" );
		}

		// Also drop orphaned demo logs marked in calculation_detail.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( "DELETE FROM " . CFM_DB::logs_table() . " WHERE calculation_detail LIKE '%\"demo\":true%'" );

		delete_option( self::OPTION_SEEDED );
		delete_option( 'cfm_demo_analytics_seeded' );

		/**
		 * Fires after demo data is removed.
		 *
		 * @param int $deleted_rules Count.
		 */
		do_action( 'cfm_demo_data_removed', $deleted_rules );

		return array(
			'rules_deleted' => $deleted_rules,
			'logs_deleted'  => $logs_deleted,
			'stats_deleted' => $stats_deleted,
		);
	}

	/**
	 * Seed on activation when the rules table is empty.
	 */
	public static function maybe_seed_on_activate() {
		self::seed(
			array(
				'only_if_empty' => true,
				'analytics'     => true,
			)
		);
	}
}
