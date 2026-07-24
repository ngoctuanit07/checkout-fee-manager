<?php
/**
 * Admin: rule templates gallery.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

$templates = CFM_Templates::get_all();
?>
<div class="wrap cfm-wrap">
	<h1><?php esc_html_e( 'Fee Rule Templates', 'checkout-fee-manager' ); ?></h1>
	<p class="description"><?php esc_html_e( 'Install a preset as a disabled draft rule, then customize and enable it.', 'checkout-fee-manager' ); ?></p>

	<div class="cfm-templates-grid">
		<?php foreach ( $templates as $key => $tpl ) : ?>
			<div class="cfm-card cfm-template-card">
				<h2><?php echo esc_html( $tpl['name'] ); ?></h2>
				<p><?php echo esc_html( isset( $tpl['description'] ) ? $tpl['description'] : '' ); ?></p>
				<p>
					<span class="cfm-badge"><?php echo esc_html( isset( $tpl['fee_type'] ) ? $tpl['fee_type'] : 'fixed' ); ?></span>
					<?php if ( ! empty( $tpl['is_optional'] ) ) : ?>
						<span class="cfm-badge"><?php esc_html_e( 'Optional', 'checkout-fee-manager' ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $tpl['is_discount'] ) ) : ?>
						<span class="cfm-badge cfm-badge--green"><?php esc_html_e( 'Discount', 'checkout-fee-manager' ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $tpl['is_waiver'] ) ) : ?>
						<span class="cfm-badge cfm-badge--blue"><?php esc_html_e( 'Waiver', 'checkout-fee-manager' ); ?></span>
					<?php endif; ?>
				</p>
				<p>
					<strong>
						<?php
						if ( isset( $tpl['fee_type'] ) && 'percentage' === $tpl['fee_type'] ) {
							echo esc_html( $tpl['fee_amount'] . '%' );
						} else {
							echo wp_kses_post( wc_price( isset( $tpl['fee_amount'] ) ? $tpl['fee_amount'] : 0 ) );
						}
						?>
					</strong>
				</p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cfm_install_template&template=' . $key ), 'cfm_install_template' ) ); ?>">
						<?php esc_html_e( 'Install template', 'checkout-fee-manager' ); ?>
					</a>
				</p>
			</div>
		<?php endforeach; ?>
	</div>
</div>
