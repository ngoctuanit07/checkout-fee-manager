<?php
/**
 * Order admin fee tools.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Order_Admin
 */
class CFM_Order_Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'meta_boxes' ) );
		add_action( 'woocommerce_process_shop_order_meta', array( $this, 'save_order_meta' ), 50, 2 );
		add_action( 'admin_post_cfm_recalculate_order_fees', array( $this, 'recalculate' ) );
		// HPOS order screen.
		add_action( 'add_meta_boxes_woocommerce_page_wc-orders', array( $this, 'meta_boxes_hpos' ) );
	}

	/**
	 * Classic meta boxes.
	 */
	public function meta_boxes() {
		add_meta_box(
			'cfm-order-fees',
			__( 'Checkout Fee Manager', 'checkout-fee-manager' ),
			array( $this, 'render_meta_box' ),
			'shop_order',
			'side',
			'default'
		);
	}

	/**
	 * HPOS meta boxes.
	 */
	public function meta_boxes_hpos() {
		add_meta_box(
			'cfm-order-fees',
			__( 'Checkout Fee Manager', 'checkout-fee-manager' ),
			array( $this, 'render_meta_box_hpos' ),
			'woocommerce_page_wc-orders',
			'side',
			'default'
		);
	}

	/**
	 * Render for classic order.
	 *
	 * @param WP_Post $post Post.
	 */
	public function render_meta_box( $post ) {
		$order = wc_get_order( $post->ID );
		$this->render_box( $order );
	}

	/**
	 * Render for HPOS.
	 *
	 * @param WC_Order $order Order.
	 */
	public function render_meta_box_hpos( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$this->render_box( $order );
	}

	/**
	 * Shared meta box UI.
	 *
	 * @param WC_Order|false $order Order.
	 */
	private function render_box( $order ) {
		if ( ! $order ) {
			echo '<p>' . esc_html__( 'Order not found.', 'checkout-fee-manager' ) . '</p>';
			return;
		}

		$applied = $order->get_meta( '_cfm_applied_fees' );
		$logs    = CFM_Fee_Log::get_for_order( $order->get_id() );

		echo '<div class="cfm-order-fees-box">';
		if ( is_array( $applied ) && $applied ) {
			echo '<p><strong>' . esc_html__( 'Applied fees', 'checkout-fee-manager' ) . '</strong></p><ul>';
			foreach ( $applied as $fee ) {
				$name = isset( $fee['name'] ) ? $fee['name'] : '';
				$amt  = isset( $fee['amount'] ) ? $fee['amount'] : 0;
				$rid  = isset( $fee['rule_id'] ) ? $fee['rule_id'] : 0;
				echo '<li>' . esc_html( $name ) . ': ' . wp_kses_post( wc_price( $amt, array( 'currency' => $order->get_currency() ) ) );
				if ( $rid ) {
					echo ' <small>(#' . esc_html( (string) $rid ) . ')</small>';
				}
				echo '</li>';
			}
			echo '</ul>';
		} else {
			echo '<p>' . esc_html__( 'No CFM fee history on this order.', 'checkout-fee-manager' ) . '</p>';
		}

		if ( $logs ) {
			echo '<p><strong>' . esc_html__( 'Audit log', 'checkout-fee-manager' ) . '</strong></p><ul class="cfm-audit-mini">';
			foreach ( $logs as $log ) {
				echo '<li>' . esc_html( $log['fee_name'] ) . ' — ' . wp_kses_post( wc_price( $log['fee_amount'] ) ) . '<br><small>' . esc_html( $log['created_at'] ) . '</small></li>';
			}
			echo '</ul>';
		}

		$url = wp_nonce_url(
			admin_url( 'admin-post.php?action=cfm_recalculate_order_fees&order_id=' . $order->get_id() ),
			'cfm_recalculate_order_fees_' . $order->get_id()
		);
		echo '<p><a class="button button-secondary" href="' . esc_url( $url ) . '">' . esc_html__( 'Recalculate fee rules', 'checkout-fee-manager' ) . '</a></p>';
		echo '<p class="description">' . esc_html__( 'Removes previous CFM fees and re-applies matching rules based on this order.', 'checkout-fee-manager' ) . '</p>';
		echo '</div>';
	}

	/**
	 * Recalculate handler.
	 */
	public function recalculate() {
		if ( ! CFM_Capabilities::can_manage() ) {
			wp_die( esc_html__( 'Permission denied.', 'checkout-fee-manager' ) );
		}
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		check_admin_referer( 'cfm_recalculate_order_fees_' . $order_id );

		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			wp_die( esc_html__( 'Order not found.', 'checkout-fee-manager' ) );
		}

		cfm()->applier->apply_to_order( $order );

		$redirect = $order->get_edit_order_url();
		wp_safe_redirect( add_query_arg( 'cfm_recalculated', '1', $redirect ) );
		exit;
	}

	/**
	 * Placeholder for process meta (custom fee add could go here).
	 *
	 * @param int      $order_id Order ID.
	 * @param WP_Post  $post     Post.
	 */
	public function save_order_meta( $order_id, $post ) {
		// Reserved for future manual fee fields on order save.
	}
}
