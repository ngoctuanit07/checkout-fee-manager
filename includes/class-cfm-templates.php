<?php
/**
 * Preset rule templates.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Templates
 */
class CFM_Templates {

	/**
	 * All built-in templates.
	 *
	 * @return array
	 */
	public static function get_all() {
		return array(
			'cod_fee'           => array(
				'name'             => __( 'COD Fee', 'checkout-fee-manager' ),
				'description'      => __( 'Fixed fee for Cash on Delivery payments.', 'checkout-fee-manager' ),
				'fee_type'         => 'fixed',
				'fee_amount'       => 3,
				'fee_amount_type'  => 'fixed',
				'priority'         => 10,
				'conditions'       => array(
					array(
						'field'    => 'payment_method',
						'operator' => 'equals',
						'value'    => 'cod',
					),
				),
				'condition_logic'  => 'and',
			),
			'small_order_fee'   => array(
				'name'             => __( 'Small Order Fee', 'checkout-fee-manager' ),
				'description'      => __( 'Fee when cart subtotal is below threshold.', 'checkout-fee-manager' ),
				'fee_type'         => 'fixed',
				'fee_amount'       => 5,
				'fee_amount_type'  => 'fixed',
				'priority'         => 20,
				'conditions'       => array(
					array(
						'field'    => 'cart_subtotal',
						'operator' => 'lt',
						'value'    => 50,
					),
				),
				'condition_logic'  => 'and',
			),
			'payment_gateway'   => array(
				'name'             => __( 'Payment Gateway Percentage Fee', 'checkout-fee-manager' ),
				'description'      => __( 'Percentage surcharge for a payment method.', 'checkout-fee-manager' ),
				'fee_type'         => 'percentage',
				'fee_amount'       => 2.5,
				'fee_amount_type'  => 'percentage',
				'percentage_base'  => 'subtotal',
				'min_fee'          => 1,
				'max_fee'          => 25,
				'priority'         => 10,
				'conditions'       => array(
					array(
						'field'    => 'payment_method',
						'operator' => 'equals',
						'value'    => 'paypal',
					),
				),
				'condition_logic'  => 'and',
			),
			'handling_fee'      => array(
				'name'             => __( 'Handling Fee', 'checkout-fee-manager' ),
				'description'      => __( 'General fixed handling fee for all orders.', 'checkout-fee-manager' ),
				'fee_type'         => 'fixed',
				'fee_amount'       => 5,
				'fee_amount_type'  => 'fixed',
				'priority'         => 50,
				'conditions'       => array(),
				'condition_logic'  => 'and',
			),
			'weekend_fee'       => array(
				'name'             => __( 'Weekend Service Fee', 'checkout-fee-manager' ),
				'description'      => __( 'Extra fee for weekend orders.', 'checkout-fee-manager' ),
				'fee_type'         => 'fixed',
				'fee_amount'       => 5,
				'fee_amount_type'  => 'fixed',
				'priority'         => 30,
				'conditions'       => array(
					array(
						'field'    => 'day_of_week',
						'operator' => 'in',
						'value'    => array( '0', '6' ),
					),
				),
				'condition_logic'  => 'and',
			),
			'rush_order'        => array(
				'name'             => __( 'Rush Processing Fee', 'checkout-fee-manager' ),
				'description'      => __( 'Optional rush processing fee at checkout.', 'checkout-fee-manager' ),
				'fee_type'         => 'fixed',
				'fee_amount'       => 20,
				'fee_amount_type'  => 'fixed',
				'priority'         => 15,
				'is_optional'      => 1,
				'optional_data'    => array(
					'ui_type'      => 'checkbox',
					'label'        => __( 'Rush Processing', 'checkout-fee-manager' ),
					'description'  => __( 'Process this order with priority (+ fee).', 'checkout-fee-manager' ),
					'default'      => false,
					'group'        => 'processing',
				),
				'conditions'       => array(),
				'condition_logic'  => 'and',
			),
			'gift_wrapping'     => array(
				'name'             => __( 'Gift Wrapping', 'checkout-fee-manager' ),
				'description'      => __( 'Optional gift wrapping fee.', 'checkout-fee-manager' ),
				'fee_type'         => 'fixed',
				'fee_amount'       => 5,
				'fee_amount_type'  => 'fixed',
				'priority'         => 15,
				'is_optional'      => 1,
				'optional_data'    => array(
					'ui_type'      => 'checkbox',
					'label'        => __( 'Add Gift Wrapping', 'checkout-fee-manager' ),
					'description'  => __( 'Beautifully wrap your order as a gift.', 'checkout-fee-manager' ),
					'default'      => false,
					'group'        => 'extras',
				),
				'conditions'       => array(),
				'condition_logic'  => 'and',
			),
			'heavy_item'        => array(
				'name'             => __( 'Heavy Item Fee', 'checkout-fee-manager' ),
				'description'      => __( 'Fee when cart weight exceeds threshold.', 'checkout-fee-manager' ),
				'fee_type'         => 'fixed',
				'fee_amount'       => 25,
				'fee_amount_type'  => 'fixed',
				'priority'         => 25,
				'conditions'       => array(
					array(
						'field'    => 'cart_weight',
						'operator' => 'gt',
						'value'    => 50,
					),
				),
				'condition_logic'  => 'and',
			),
			'remote_area'       => array(
				'name'             => __( 'Remote Area Surcharge', 'checkout-fee-manager' ),
				'description'      => __( 'Surcharge for remote shipping zones.', 'checkout-fee-manager' ),
				'fee_type'         => 'fixed',
				'fee_amount'       => 15,
				'fee_amount_type'  => 'fixed',
				'priority'         => 20,
				'conditions'       => array(
					array(
						'field'    => 'shipping_zone',
						'operator' => 'equals',
						'value'    => '',
					),
				),
				'condition_logic'  => 'and',
			),
			'bank_discount'     => array(
				'name'             => __( 'Bank Transfer Discount', 'checkout-fee-manager' ),
				'description'      => __( 'Discount for bank transfer payments.', 'checkout-fee-manager' ),
				'fee_type'         => 'percentage',
				'fee_amount'       => 2,
				'fee_amount_type'  => 'percentage',
				'percentage_base'  => 'subtotal',
				'is_discount'      => 1,
				'priority'         => 10,
				'conditions'       => array(
					array(
						'field'    => 'payment_method',
						'operator' => 'equals',
						'value'    => 'bacs',
					),
				),
				'condition_logic'  => 'and',
			),
			'guest_fee'         => array(
				'name'             => __( 'Guest Checkout Fee', 'checkout-fee-manager' ),
				'description'      => __( 'Fee applied only to guest checkouts.', 'checkout-fee-manager' ),
				'fee_type'         => 'fixed',
				'fee_amount'       => 3,
				'fee_amount_type'  => 'fixed',
				'priority'         => 40,
				'conditions'       => array(
					array(
						'field'    => 'is_guest',
						'operator' => 'equals',
						'value'    => true,
					),
				),
				'condition_logic'  => 'and',
			),
			'free_threshold'    => array(
				'name'             => __( 'Waive Handling Over Threshold', 'checkout-fee-manager' ),
				'description'      => __( 'Waiver rule example for high-value carts.', 'checkout-fee-manager' ),
				'fee_type'         => 'fixed',
				'fee_amount'       => 0,
				'fee_amount_type'  => 'fixed',
				'is_waiver'        => 1,
				'priority'         => 5,
				'conditions'       => array(
					array(
						'field'    => 'cart_subtotal',
						'operator' => 'gte',
						'value'    => 200,
					),
				),
				'meta'             => array(
					'waive_rule_slugs' => array( 'handling-fee' ),
					'progress_threshold' => 200,
					'progress_fee_name'  => __( 'Handling Fee', 'checkout-fee-manager' ),
				),
				'condition_logic'  => 'and',
			),
		);
	}

	/**
	 * Get one template.
	 *
	 * @param string $key Template key.
	 * @return array|null
	 */
	public static function get( $key ) {
		$all = self::get_all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}
}
