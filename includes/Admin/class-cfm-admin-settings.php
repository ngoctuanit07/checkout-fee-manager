<?php
/**
 * Plugin settings handler.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Admin_Settings
 */
class CFM_Admin_Settings {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_post_cfm_save_settings', array( $this, 'handle_save' ) );
	}

	/**
	 * Save settings.
	 */
	public function handle_save() {
		if ( ! CFM_Capabilities::can_manage() ) {
			wp_die( esc_html__( 'Permission denied.', 'checkout-fee-manager' ) );
		}
		check_admin_referer( 'cfm_save_settings' );

		$bool_keys = array(
			'enable_fees',
			'enable_optional_fees',
			'enable_progress_bar',
			'enable_tooltips',
			'enable_smart_messages',
			'enable_audit_log',
			'enable_conflict_detection',
			'show_fee_description',
			'debug_mode',
			'delete_data_on_uninstall',
		);

		$settings = cfm()->get_setting();
		foreach ( $bool_keys as $key ) {
			$settings[ $key ] = isset( $_POST[ $key ] ) ? 'yes' : 'no'; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}

		$settings['fee_label_prefix'] = isset( $_POST['fee_label_prefix'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			? sanitize_text_field( wp_unslash( $_POST['fee_label_prefix'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			: '';

		$settings['webhook_url'] = isset( $_POST['webhook_url'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			? esc_url_raw( wp_unslash( $_POST['webhook_url'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			: '';

		$settings['webhook_secret'] = isset( $_POST['webhook_secret'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			? sanitize_text_field( wp_unslash( $_POST['webhook_secret'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			: '';

		$settings['analytics_retention_days'] = isset( $_POST['analytics_retention_days'] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			? max( 30, absint( $_POST['analytics_retention_days'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
			: 365;

		// Normalize webhook URL at save time (http/https only).
		if ( ! empty( $settings['webhook_url'] ) ) {
			$settings['webhook_url'] = esc_url_raw( $settings['webhook_url'], array( 'http', 'https' ) );
		}

		cfm()->update_settings( $settings );

		wp_safe_redirect( admin_url( 'admin.php?page=cfm-settings&updated=1' ) );
		exit;
	}
}
