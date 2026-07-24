<?php
/**
 * Schema constants and field definitions for rule builder.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Schema
 */
class CFM_Schema {

	/**
	 * Supported fee calculation types.
	 *
	 * @return array
	 */
	public static function fee_types() {
		return array(
			'fixed'        => __( 'Fixed amount', 'checkout-fee-manager' ),
			'percentage'   => __( 'Percentage', 'checkout-fee-manager' ),
			'per_item'     => __( 'Per item (line)', 'checkout-fee-manager' ),
			'per_quantity' => __( 'Per quantity unit', 'checkout-fee-manager' ),
			'per_weight'   => __( 'Per weight unit', 'checkout-fee-manager' ),
			'per_product'  => __( 'Per matching product', 'checkout-fee-manager' ),
			'per_category' => __( 'Per matching category', 'checkout-fee-manager' ),
			'tiered'       => __( 'Tiered', 'checkout-fee-manager' ),
			'formula'      => __( 'Formula-based', 'checkout-fee-manager' ),
		);
	}

	/**
	 * Percentage bases.
	 *
	 * @return array
	 */
	public static function percentage_bases() {
		return array(
			'subtotal'  => __( 'Cart subtotal', 'checkout-fee-manager' ),
			'total'     => __( 'Cart total', 'checkout-fee-manager' ),
			'shipping'  => __( 'Shipping total', 'checkout-fee-manager' ),
			'tax'       => __( 'Tax total', 'checkout-fee-manager' ),
			'products'  => __( 'Products only', 'checkout-fee-manager' ),
		);
	}

	/**
	 * Condition field definitions for the visual rule builder.
	 *
	 * @return array
	 */
	public static function condition_fields() {
		return array(
			'payment_method'     => array(
				'label'   => __( 'Payment Method', 'checkout-fee-manager' ),
				'type'    => 'select',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in' ),
				'source'  => 'payment_gateways',
			),
			'shipping_method'    => array(
				'label'   => __( 'Shipping Method', 'checkout-fee-manager' ),
				'type'    => 'text',
				'ops'     => array( 'equals', 'not_equals', 'contains', 'in', 'not_in' ),
			),
			'shipping_zone'      => array(
				'label'   => __( 'Shipping Zone', 'checkout-fee-manager' ),
				'type'    => 'select',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in' ),
				'source'  => 'shipping_zones',
			),
			'shipping_class'     => array(
				'label'   => __( 'Shipping Class', 'checkout-fee-manager' ),
				'type'    => 'text',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in' ),
			),
			'billing_country'    => array(
				'label'   => __( 'Billing Country', 'checkout-fee-manager' ),
				'type'    => 'country',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in' ),
			),
			'shipping_country'   => array(
				'label'   => __( 'Shipping Country', 'checkout-fee-manager' ),
				'type'    => 'country',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in' ),
			),
			'billing_state'      => array(
				'label'   => __( 'Billing State', 'checkout-fee-manager' ),
				'type'    => 'text',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in' ),
			),
			'shipping_state'     => array(
				'label'   => __( 'Shipping State', 'checkout-fee-manager' ),
				'type'    => 'text',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in' ),
			),
			'billing_city'       => array(
				'label'   => __( 'Billing City', 'checkout-fee-manager' ),
				'type'    => 'text',
				'ops'     => array( 'equals', 'not_equals', 'contains' ),
			),
			'shipping_city'      => array(
				'label'   => __( 'Shipping City', 'checkout-fee-manager' ),
				'type'    => 'text',
				'ops'     => array( 'equals', 'not_equals', 'contains' ),
			),
			'billing_postcode'   => array(
				'label'   => __( 'Billing Postcode', 'checkout-fee-manager' ),
				'type'    => 'text',
				'ops'     => array( 'equals', 'not_equals', 'in', 'between', 'starts_with' ),
			),
			'shipping_postcode'  => array(
				'label'   => __( 'Shipping Postcode', 'checkout-fee-manager' ),
				'type'    => 'text',
				'ops'     => array( 'equals', 'not_equals', 'in', 'between', 'starts_with' ),
			),
			'cart_subtotal'      => array(
				'label'   => __( 'Cart Subtotal', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'equals', 'not_equals', 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'cart_total'         => array(
				'label'   => __( 'Cart Total', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'equals', 'not_equals', 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'cart_quantity'      => array(
				'label'   => __( 'Cart Quantity', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'equals', 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'cart_weight'        => array(
				'label'   => __( 'Cart Weight', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'equals', 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'product_id'         => array(
				'label'   => __( 'Product ID', 'checkout-fee-manager' ),
				'type'    => 'product',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in' ),
			),
			'product_category'   => array(
				'label'   => __( 'Product Category', 'checkout-fee-manager' ),
				'type'    => 'category',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in' ),
			),
			'product_tag'        => array(
				'label'   => __( 'Product Tag', 'checkout-fee-manager' ),
				'type'    => 'tag',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in' ),
			),
			'product_variation'  => array(
				'label'   => __( 'Product Variation ID', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'equals', 'in', 'not_in' ),
			),
			'product_weight'     => array(
				'label'   => __( 'Product Weight (any item)', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'product_length'     => array(
				'label'   => __( 'Product Length (any item)', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'product_width'      => array(
				'label'   => __( 'Product Width (any item)', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'product_height'     => array(
				'label'   => __( 'Product Height (any item)', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'product_volume'     => array(
				'label'   => __( 'Product Volume (any item)', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'product_type'       => array(
				'label'   => __( 'Product Type', 'checkout-fee-manager' ),
				'type'    => 'select',
				'ops'     => array( 'equals', 'in', 'not_in' ),
				'options' => array(
					'simple'       => 'Simple',
					'variable'     => 'Variable',
					'grouped'      => 'Grouped',
					'external'     => 'External',
					'subscription' => 'Subscription',
					'booking'      => 'Booking',
				),
			),
			'stock_status'       => array(
				'label'   => __( 'Stock Status', 'checkout-fee-manager' ),
				'type'    => 'select',
				'ops'     => array( 'equals', 'in' ),
				'options' => array(
					'instock'     => __( 'In stock', 'checkout-fee-manager' ),
					'outofstock'  => __( 'Out of stock', 'checkout-fee-manager' ),
					'onbackorder' => __( 'On backorder', 'checkout-fee-manager' ),
				),
			),
			'user_role'          => array(
				'label'   => __( 'User Role', 'checkout-fee-manager' ),
				'type'    => 'role',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in' ),
			),
			'user_id'            => array(
				'label'   => __( 'Customer User ID', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'equals', 'in', 'not_in' ),
			),
			'user_email'         => array(
				'label'   => __( 'Customer Email', 'checkout-fee-manager' ),
				'type'    => 'text',
				'ops'     => array( 'equals', 'not_equals', 'contains', 'in' ),
			),
			'is_guest'           => array(
				'label'   => __( 'Is Guest', 'checkout-fee-manager' ),
				'type'    => 'boolean',
				'ops'     => array( 'equals' ),
			),
			'is_first_order'     => array(
				'label'   => __( 'First Order', 'checkout-fee-manager' ),
				'type'    => 'boolean',
				'ops'     => array( 'equals' ),
			),
			'order_count'        => array(
				'label'   => __( 'Completed Order Count', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'equals', 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'lifetime_spend'     => array(
				'label'   => __( 'Customer Lifetime Spend', 'checkout-fee-manager' ),
				'type'    => 'number',
				'ops'     => array( 'equals', 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'coupon'             => array(
				'label'   => __( 'Coupon Code', 'checkout-fee-manager' ),
				'type'    => 'text',
				'ops'     => array( 'equals', 'not_equals', 'in', 'not_in', 'contains' ),
			),
			'has_coupon'         => array(
				'label'   => __( 'Has Any Coupon', 'checkout-fee-manager' ),
				'type'    => 'boolean',
				'ops'     => array( 'equals' ),
			),
			'day_of_week'        => array(
				'label'   => __( 'Day of Week', 'checkout-fee-manager' ),
				'type'    => 'select',
				'ops'     => array( 'equals', 'in', 'not_in' ),
				'options' => array(
					'0' => __( 'Sunday', 'checkout-fee-manager' ),
					'1' => __( 'Monday', 'checkout-fee-manager' ),
					'2' => __( 'Tuesday', 'checkout-fee-manager' ),
					'3' => __( 'Wednesday', 'checkout-fee-manager' ),
					'4' => __( 'Thursday', 'checkout-fee-manager' ),
					'5' => __( 'Friday', 'checkout-fee-manager' ),
					'6' => __( 'Saturday', 'checkout-fee-manager' ),
				),
			),
			'time_of_day'        => array(
				'label'   => __( 'Time of Day (HH:MM)', 'checkout-fee-manager' ),
				'type'    => 'time',
				'ops'     => array( 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'date'               => array(
				'label'   => __( 'Date', 'checkout-fee-manager' ),
				'type'    => 'date',
				'ops'     => array( 'equals', 'gt', 'gte', 'lt', 'lte', 'between' ),
			),
			'is_virtual'         => array(
				'label'   => __( 'Cart has virtual product', 'checkout-fee-manager' ),
				'type'    => 'boolean',
				'ops'     => array( 'equals' ),
			),
			'is_downloadable'    => array(
				'label'   => __( 'Cart has downloadable product', 'checkout-fee-manager' ),
				'type'    => 'boolean',
				'ops'     => array( 'equals' ),
			),
			'checkout_field'     => array(
				'label'   => __( 'Checkout Field', 'checkout-fee-manager' ),
				'type'    => 'checkout_field',
				'ops'     => array( 'equals', 'not_equals', 'contains', 'empty', 'not_empty' ),
			),
			'currency'           => array(
				'label'   => __( 'Currency', 'checkout-fee-manager' ),
				'type'    => 'text',
				'ops'     => array( 'equals', 'not_equals', 'in' ),
			),
		);
	}

	/**
	 * Operator labels.
	 *
	 * @return array
	 */
	public static function operators() {
		return array(
			'equals'      => __( 'Equals', 'checkout-fee-manager' ),
			'not_equals'  => __( 'Not equals', 'checkout-fee-manager' ),
			'gt'          => __( 'Greater than', 'checkout-fee-manager' ),
			'gte'         => __( 'Greater than or equal', 'checkout-fee-manager' ),
			'lt'          => __( 'Less than', 'checkout-fee-manager' ),
			'lte'         => __( 'Less than or equal', 'checkout-fee-manager' ),
			'between'     => __( 'Between', 'checkout-fee-manager' ),
			'in'          => __( 'In list', 'checkout-fee-manager' ),
			'not_in'      => __( 'Not in list', 'checkout-fee-manager' ),
			'contains'    => __( 'Contains', 'checkout-fee-manager' ),
			'starts_with' => __( 'Starts with', 'checkout-fee-manager' ),
			'empty'       => __( 'Is empty', 'checkout-fee-manager' ),
			'not_empty'   => __( 'Is not empty', 'checkout-fee-manager' ),
		);
	}

	/**
	 * Visibility targets.
	 *
	 * @return array
	 */
	public static function visibility_targets() {
		return array(
			'checkout'    => __( 'Frontend Checkout', 'checkout-fee-manager' ),
			'cart'        => __( 'Cart', 'checkout-fee-manager' ),
			'admin_order' => __( 'Admin Order', 'checkout-fee-manager' ),
			'email'       => __( 'Order Email', 'checkout-fee-manager' ),
			'invoice'     => __( 'PDF Invoice', 'checkout-fee-manager' ),
		);
	}

	/**
	 * Optional fee UI types.
	 *
	 * @return array
	 */
	public static function optional_ui_types() {
		return array(
			'checkbox' => __( 'Checkbox', 'checkout-fee-manager' ),
			'radio'    => __( 'Radio buttons', 'checkout-fee-manager' ),
			'select'   => __( 'Dropdown select', 'checkout-fee-manager' ),
			'toggle'   => __( 'Toggle', 'checkout-fee-manager' ),
		);
	}
}
