<?php
/**
 * Dynamic checkout messaging helpers.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Messages
 */
class CFM_Messages {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_before_checkout_form', array( $this, 'maybe_show_notices' ), 20 );
	}

	/**
	 * Surface session messages as WC notices once.
	 */
	public function maybe_show_notices() {
		if ( ! WC()->session ) {
			return;
		}
		$messages = WC()->session->get( 'cfm_last_messages', array() );
		if ( empty( $messages ) || ! is_array( $messages ) ) {
			return;
		}
		// Avoid duplicate with inline render — only if message type is wc_notice.
		foreach ( $messages as $msg ) {
			if ( empty( $msg['text'] ) ) {
				continue;
			}
			if ( empty( $msg['wc_notice'] ) ) {
				continue;
			}
			$type = isset( $msg['type'] ) ? sanitize_key( $msg['type'] ) : 'notice';
			if ( ! in_array( $type, array( 'success', 'error', 'notice' ), true ) ) {
				$type = 'notice';
			}
			// Strip tags before WC notice storage (WC may re-escape on display).
			wc_add_notice( wp_strip_all_tags( $msg['text'] ), $type );
		}
	}
}
