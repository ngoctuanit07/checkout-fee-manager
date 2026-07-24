<?php
/**
 * HPOS / custom order tables compatibility helpers.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_HPOS
 */
class CFM_HPOS {

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Meta is stored via WC_Order::update_meta_data which is HPOS-safe.
		// Ensure order fee items remain accessible.
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'hide_internal_meta' ), 10, 2 );
	}

	/**
	 * Hide internal CFM meta from customer-facing item meta.
	 *
	 * @param array         $formatted Formatted meta.
	 * @param WC_Order_Item $item      Item.
	 * @return array
	 */
	public function hide_internal_meta( $formatted, $item ) {
		foreach ( $formatted as $key => $meta ) {
			if ( isset( $meta->key ) && 0 === strpos( $meta->key, '_cfm_' ) ) {
				unset( $formatted[ $key ] );
			}
		}
		return $formatted;
	}
}
