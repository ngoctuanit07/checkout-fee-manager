<?php
/**
 * Admin: settings.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

$s = cfm()->get_setting();
?>
<div class="wrap cfm-wrap">
	<h1><?php esc_html_e( 'Checkout Fee Manager Settings', 'checkout-fee-manager' ); ?></h1>

	<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'checkout-fee-manager' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="cfm_save_settings" />
		<?php wp_nonce_field( 'cfm_save_settings' ); ?>

		<div class="cfm-card">
			<h2><?php esc_html_e( 'General', 'checkout-fee-manager' ); ?></h2>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Enable fees', 'checkout-fee-manager' ); ?></th>
					<td><label><input type="checkbox" name="enable_fees" value="1" <?php checked( $s['enable_fees'], 'yes' ); ?> /> <?php esc_html_e( 'Apply fee rules on cart/checkout', 'checkout-fee-manager' ); ?></label></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Optional fees', 'checkout-fee-manager' ); ?></th>
					<td><label><input type="checkbox" name="enable_optional_fees" value="1" <?php checked( $s['enable_optional_fees'], 'yes' ); ?> /> <?php esc_html_e( 'Show optional fee selectors at checkout', 'checkout-fee-manager' ); ?></label></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Progress bar', 'checkout-fee-manager' ); ?></th>
					<td><label><input type="checkbox" name="enable_progress_bar" value="1" <?php checked( $s['enable_progress_bar'], 'yes' ); ?> /> <?php esc_html_e( 'Show free-fee threshold progress bar', 'checkout-fee-manager' ); ?></label></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Tooltips', 'checkout-fee-manager' ); ?></th>
					<td><label><input type="checkbox" name="enable_tooltips" value="1" <?php checked( $s['enable_tooltips'], 'yes' ); ?> /> <?php esc_html_e( 'Show [?] tooltips next to fees', 'checkout-fee-manager' ); ?></label></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Smart messages', 'checkout-fee-manager' ); ?></th>
					<td><label><input type="checkbox" name="enable_smart_messages" value="1" <?php checked( $s['enable_smart_messages'], 'yes' ); ?> /> <?php esc_html_e( 'Show payment method fee comparison hints', 'checkout-fee-manager' ); ?></label></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Fee descriptions', 'checkout-fee-manager' ); ?></th>
					<td><label><input type="checkbox" name="show_fee_description" value="1" <?php checked( $s['show_fee_description'], 'yes' ); ?> /> <?php esc_html_e( 'Show fee descriptions under totals', 'checkout-fee-manager' ); ?></label></td>
				</tr>
				<tr>
					<th><label for="cfm-prefix"><?php esc_html_e( 'Fee label prefix', 'checkout-fee-manager' ); ?></label></th>
					<td><input type="text" name="fee_label_prefix" id="cfm-prefix" value="<?php echo esc_attr( $s['fee_label_prefix'] ); ?>" class="regular-text" /></td>
				</tr>
			</table>
		</div>

		<div class="cfm-card">
			<h2><?php esc_html_e( 'Admin & logging', 'checkout-fee-manager' ); ?></h2>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Audit log', 'checkout-fee-manager' ); ?></th>
					<td><label><input type="checkbox" name="enable_audit_log" value="1" <?php checked( $s['enable_audit_log'], 'yes' ); ?> /> <?php esc_html_e( 'Log applied fees per order & daily stats', 'checkout-fee-manager' ); ?></label></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Conflict detection', 'checkout-fee-manager' ); ?></th>
					<td><label><input type="checkbox" name="enable_conflict_detection" value="1" <?php checked( $s['enable_conflict_detection'], 'yes' ); ?> /> <?php esc_html_e( 'Warn about possible duplicate fee rules', 'checkout-fee-manager' ); ?></label></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Debug mode', 'checkout-fee-manager' ); ?></th>
					<td><label><input type="checkbox" name="debug_mode" value="1" <?php checked( $s['debug_mode'], 'yes' ); ?> /> <?php esc_html_e( 'Enable verbose logging (for support)', 'checkout-fee-manager' ); ?></label></td>
				</tr>
				<tr>
					<th><label for="cfm-retention"><?php esc_html_e( 'Analytics retention (days)', 'checkout-fee-manager' ); ?></label></th>
					<td><input type="number" name="analytics_retention_days" id="cfm-retention" value="<?php echo esc_attr( (string) $s['analytics_retention_days'] ); ?>" min="30" class="small-text" /></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Uninstall', 'checkout-fee-manager' ); ?></th>
					<td><label><input type="checkbox" name="delete_data_on_uninstall" value="1" <?php checked( $s['delete_data_on_uninstall'], 'yes' ); ?> /> <?php esc_html_e( 'Delete all plugin data when uninstalling', 'checkout-fee-manager' ); ?></label></td>
				</tr>
			</table>
		</div>

		<div class="cfm-card">
			<h2><?php esc_html_e( 'Webhooks', 'checkout-fee-manager' ); ?></h2>
			<table class="form-table">
				<tr>
					<th><label for="cfm-webhook-url"><?php esc_html_e( 'Webhook URL', 'checkout-fee-manager' ); ?></label></th>
					<td>
						<input type="url" class="large-text" name="webhook_url" id="cfm-webhook-url" value="<?php echo esc_attr( $s['webhook_url'] ); ?>" placeholder="https://" />
						<p class="description"><?php esc_html_e( 'Receives fee.applied, fee.removed, fee.rule_saved events as JSON POST.', 'checkout-fee-manager' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><label for="cfm-webhook-secret"><?php esc_html_e( 'Webhook secret', 'checkout-fee-manager' ); ?></label></th>
					<td>
						<input type="text" class="regular-text" name="webhook_secret" id="cfm-webhook-secret" value="<?php echo esc_attr( $s['webhook_secret'] ); ?>" />
						<p class="description"><?php esc_html_e( 'Used for X-CFM-Signature HMAC-SHA256 header.', 'checkout-fee-manager' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<div class="cfm-card">
			<h2><?php esc_html_e( 'Developer', 'checkout-fee-manager' ); ?></h2>
			<p><?php esc_html_e( 'REST namespace:', 'checkout-fee-manager' ); ?> <code><?php echo esc_html( rest_url( 'cfm/v1/' ) ); ?></code></p>
			<p><?php esc_html_e( 'Hooks:', 'checkout-fee-manager' ); ?> <code>jacklabs_checkout_fee_before_apply</code>, <code>jacklabs_checkout_fee_after_apply</code>, <code>jacklabs_checkout_fee_rule_matched</code>, <code>cfm_*</code></p>
		</div>

		<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'checkout-fee-manager' ); ?></button></p>
	</form>

	<div class="cfm-card" style="margin-top:24px;">
		<h2><?php esc_html_e( 'Demo data', 'checkout-fee-manager' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Load a ready-made set of fee rules (COD, PayPal, handling + waiver, optional rush/gift wrap, tiered fees, discounts, and more) plus sample analytics for the last 14 days. Safe for staging — demo rules use demo-* slugs and can be removed in one click.', 'checkout-fee-manager' ); ?>
		</p>
		<?php if ( CFM_Demo_Data::is_seeded() ) : ?>
			<p><span class="cfm-badge"><?php esc_html_e( 'Demo data is installed', 'checkout-fee-manager' ); ?></span></p>
		<?php endif; ?>
		<p>
			<a class="button button-secondary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cfm_load_demo_data' ), 'cfm_load_demo_data' ) ); ?>">
				<?php esc_html_e( 'Load demo data', 'checkout-fee-manager' ); ?>
			</a>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cfm_remove_demo_data' ), 'cfm_remove_demo_data' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Remove all demo fee rules and sample analytics?', 'checkout-fee-manager' ) ); ?>');">
				<?php esc_html_e( 'Remove demo data', 'checkout-fee-manager' ); ?>
			</a>
		</p>
	</div>
</div>
