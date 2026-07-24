<?php
/**
 * Admin: import / export.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap cfm-wrap">
	<h1><?php esc_html_e( 'Import / Export Fee Rules', 'checkout-fee-manager' ); ?></h1>

	<?php if ( isset( $_GET['created'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success"><p>
			<?php
			printf(
				/* translators: 1: created 2: updated */
				esc_html__( 'Import finished. Created: %1$s, Updated: %2$s.', 'checkout-fee-manager' ),
				esc_html( (string) absint( $_GET['created'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				esc_html( (string) absint( isset( $_GET['updated'] ) ? $_GET['updated'] : 0 ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			);
			?>
		</p></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-error"><p>
			<?php
			$err = sanitize_key( wp_unslash( $_GET['error'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 'size' === $err ) {
				esc_html_e( 'Import failed. File is missing, not a valid upload, or larger than 2 MB.', 'checkout-fee-manager' );
			} elseif ( 'type' === $err ) {
				esc_html_e( 'Import failed. Only .json and .csv files are allowed.', 'checkout-fee-manager' );
			} elseif ( 'nofile' === $err ) {
				esc_html_e( 'Import failed. Please choose a file to upload.', 'checkout-fee-manager' );
			} else {
				esc_html_e( 'Import failed. Check the file format (JSON or CSV).', 'checkout-fee-manager' );
			}
			?>
		</p></div>
	<?php endif; ?>

	<div class="cfm-edit-layout">
		<div class="cfm-edit-main">
			<div class="cfm-card">
				<h2><?php esc_html_e( 'Export', 'checkout-fee-manager' ); ?></h2>
				<p><?php esc_html_e( 'Download all fee rules for backup or agency migration.', 'checkout-fee-manager' ); ?></p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cfm_export_rules&format=json' ), 'cfm_export_rules' ) ); ?>"><?php esc_html_e( 'Export JSON', 'checkout-fee-manager' ); ?></a>
					<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cfm_export_rules&format=csv' ), 'cfm_export_rules' ) ); ?>"><?php esc_html_e( 'Export CSV', 'checkout-fee-manager' ); ?></a>
				</p>
			</div>

			<div class="cfm-card">
				<h2><?php esc_html_e( 'Import', 'checkout-fee-manager' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
					<input type="hidden" name="action" value="cfm_import_rules" />
					<?php wp_nonce_field( 'cfm_import_rules' ); ?>
					<p>
						<input type="file" name="import_file" accept=".json,.csv,application/json,text/csv" required />
					</p>
					<p>
						<label><input type="checkbox" name="overwrite" value="1" /> <?php esc_html_e( 'Overwrite existing rules with the same slug', 'checkout-fee-manager' ); ?></label>
					</p>
					<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Import rules', 'checkout-fee-manager' ); ?></button></p>
				</form>
			</div>
		</div>
	</div>
</div>
