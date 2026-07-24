<?php
/**
 * Admin: rules list.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended
$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
// phpcs:enable

$rules = cfm()->rules->all(
	array(
		'status'  => $status,
		'search'  => $search,
		'orderby' => 'priority',
		'order'   => 'ASC',
	)
);

$counts = array(
	'all'      => cfm()->rules->count(),
	'enabled'  => cfm()->rules->count( array( 'status' => 'enabled' ) ),
	'disabled' => cfm()->rules->count( array( 'status' => 'disabled' ) ),
);
?>
<div class="wrap cfm-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Checkout Fee Rules', 'checkout-fee-manager' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=cfm-rule-edit' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add Rule', 'checkout-fee-manager' ); ?></a>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=cfm-templates' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Templates', 'checkout-fee-manager' ); ?></a>
	<?php
	$demo_load_url = wp_nonce_url( admin_url( 'admin-post.php?action=cfm_load_demo_data' ), 'cfm_load_demo_data' );
	$demo_remove_url = wp_nonce_url( admin_url( 'admin-post.php?action=cfm_remove_demo_data' ), 'cfm_remove_demo_data' );
	?>
	<a href="<?php echo esc_url( $demo_load_url ); ?>" class="page-title-action"><?php esc_html_e( 'Load demo data', 'checkout-fee-manager' ); ?></a>
	<?php if ( CFM_Demo_Data::is_seeded() ) : ?>
		<a href="<?php echo esc_url( $demo_remove_url ); ?>" class="page-title-action" onclick="return confirm('<?php echo esc_js( __( 'Remove all demo fee rules and sample analytics?', 'checkout-fee-manager' ) ); ?>');"><?php esc_html_e( 'Remove demo data', 'checkout-fee-manager' ); ?></a>
	<?php endif; ?>
	<hr class="wp-header-end" />

	<?php if ( ! empty( $_GET['deleted'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rule deleted.', 'checkout-fee-manager' ); ?></p></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['bulk'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Bulk action completed.', 'checkout-fee-manager' ); ?></p></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['demo_loaded'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				printf(
					/* translators: 1: created count, 2: skipped count, 3: analytics rows */
					esc_html__( 'Demo data loaded: %1$d rules created, %2$d already existed, %3$d sample analytics events.', 'checkout-fee-manager' ),
					isset( $_GET['demo_created'] ) ? absint( $_GET['demo_created'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					isset( $_GET['demo_skipped'] ) ? absint( $_GET['demo_skipped'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended
					isset( $_GET['demo_analytics'] ) ? absint( $_GET['demo_analytics'] ) : 0 // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				);
				?>
			</p>
		</div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['demo_removed'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible">
			<p>
				<?php
				printf(
					/* translators: %d: number of rules deleted */
					esc_html__( 'Demo data removed (%d demo rules deleted).', 'checkout-fee-manager' ),
					isset( $_GET['demo_rules_deleted'] ) ? absint( $_GET['demo_rules_deleted'] ) : 0 // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				);
				?>
			</p>
		</div>
	<?php endif; ?>

	<ul class="subsubsub">
		<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=cfm-rules' ) ); ?>" class="<?php echo ! $status ? 'current' : ''; ?>"><?php esc_html_e( 'All', 'checkout-fee-manager' ); ?> <span class="count">(<?php echo esc_html( (string) $counts['all'] ); ?>)</span></a> |</li>
		<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=cfm-rules&status=enabled' ) ); ?>" class="<?php echo 'enabled' === $status ? 'current' : ''; ?>"><?php esc_html_e( 'Enabled', 'checkout-fee-manager' ); ?> <span class="count">(<?php echo esc_html( (string) $counts['enabled'] ); ?>)</span></a> |</li>
		<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=cfm-rules&status=disabled' ) ); ?>" class="<?php echo 'disabled' === $status ? 'current' : ''; ?>"><?php esc_html_e( 'Disabled', 'checkout-fee-manager' ); ?> <span class="count">(<?php echo esc_html( (string) $counts['disabled'] ); ?>)</span></a></li>
	</ul>

	<form method="get" class="cfm-search-form">
		<input type="hidden" name="page" value="cfm-rules" />
		<?php if ( $status ) : ?>
			<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>" />
		<?php endif; ?>
		<p class="search-box">
			<label class="screen-reader-text" for="cfm-rule-search"><?php esc_html_e( 'Search rules', 'checkout-fee-manager' ); ?></label>
			<input type="search" id="cfm-rule-search" name="s" value="<?php echo esc_attr( $search ); ?>" />
			<button class="button"><?php esc_html_e( 'Search', 'checkout-fee-manager' ); ?></button>
		</p>
	</form>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="cfm_bulk_rules" />
		<?php wp_nonce_field( 'cfm_bulk_rules' ); ?>

		<div class="tablenav top">
			<div class="alignleft actions bulkactions">
				<select name="bulk_action">
					<option value=""><?php esc_html_e( 'Bulk actions', 'checkout-fee-manager' ); ?></option>
					<option value="enable"><?php esc_html_e( 'Enable', 'checkout-fee-manager' ); ?></option>
					<option value="disable"><?php esc_html_e( 'Disable', 'checkout-fee-manager' ); ?></option>
					<option value="delete"><?php esc_html_e( 'Delete', 'checkout-fee-manager' ); ?></option>
				</select>
				<button class="button"><?php esc_html_e( 'Apply', 'checkout-fee-manager' ); ?></button>
			</div>
		</div>

		<table class="wp-list-table widefat fixed striped table-view-list cfm-rules-table">
			<thead>
				<tr>
					<td class="manage-column column-cb check-column"><input type="checkbox" id="cfm-select-all" /></td>
					<th><?php esc_html_e( 'Name', 'checkout-fee-manager' ); ?></th>
					<th><?php esc_html_e( 'Type', 'checkout-fee-manager' ); ?></th>
					<th><?php esc_html_e( 'Amount', 'checkout-fee-manager' ); ?></th>
					<th><?php esc_html_e( 'Priority', 'checkout-fee-manager' ); ?></th>
					<th><?php esc_html_e( 'Flags', 'checkout-fee-manager' ); ?></th>
					<th><?php esc_html_e( 'Status', 'checkout-fee-manager' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php if ( empty( $rules ) ) : ?>
					<tr>
						<td colspan="7">
							<p><?php esc_html_e( 'No fee rules yet. Create one, install a template, or load demo data to explore the plugin.', 'checkout-fee-manager' ); ?></p>
							<p>
								<a class="button button-primary" href="<?php echo esc_url( $demo_load_url ); ?>"><?php esc_html_e( 'Load demo data', 'checkout-fee-manager' ); ?></a>
								<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=cfm-templates' ) ); ?>"><?php esc_html_e( 'Browse templates', 'checkout-fee-manager' ); ?></a>
							</p>
						</td>
					</tr>
				<?php else : ?>
					<?php
					$fee_types = CFM_Schema::fee_types();
					foreach ( $rules as $rule ) :
						$edit_url = admin_url( 'admin.php?page=cfm-rule-edit&rule_id=' . $rule->id );
						$del_url  = wp_nonce_url( admin_url( 'admin-post.php?action=cfm_delete_rule&rule_id=' . $rule->id ), 'cfm_delete_rule' );
						$dup_url  = wp_nonce_url( admin_url( 'admin-post.php?action=cfm_duplicate_rule&rule_id=' . $rule->id ), 'cfm_duplicate_rule' );
						$tog_url  = wp_nonce_url( admin_url( 'admin-post.php?action=cfm_toggle_rule&rule_id=' . $rule->id ), 'cfm_toggle_rule' );
						?>
						<tr>
							<th scope="row" class="check-column"><input type="checkbox" name="rule_ids[]" value="<?php echo esc_attr( $rule->id ); ?>" /></th>
							<td>
								<strong><a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $rule->name ); ?></a></strong>
								<div class="row-actions">
									<span class="edit"><a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'checkout-fee-manager' ); ?></a> | </span>
									<span class="duplicate"><a href="<?php echo esc_url( $dup_url ); ?>"><?php esc_html_e( 'Duplicate', 'checkout-fee-manager' ); ?></a> | </span>
									<span class="toggle"><a href="<?php echo esc_url( $tog_url ); ?>"><?php echo 'enabled' === $rule->status ? esc_html__( 'Disable', 'checkout-fee-manager' ) : esc_html__( 'Enable', 'checkout-fee-manager' ); ?></a> | </span>
									<span class="trash"><a href="<?php echo esc_url( $del_url ); ?>" class="cfm-delete-link" style="color:#b32d2e;"><?php esc_html_e( 'Delete', 'checkout-fee-manager' ); ?></a></span>
								</div>
								<?php if ( $rule->description ) : ?>
									<p class="description"><?php echo esc_html( wp_trim_words( $rule->description, 18 ) ); ?></p>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( isset( $fee_types[ $rule->fee_type ] ) ? $fee_types[ $rule->fee_type ] : $rule->fee_type ); ?></td>
							<td>
								<?php
								if ( 'percentage' === $rule->fee_type ) {
									echo esc_html( $rule->fee_amount . '%' );
								} else {
									echo wp_kses_post( wc_price( $rule->fee_amount ) );
								}
								?>
							</td>
							<td><?php echo esc_html( (string) $rule->priority ); ?></td>
							<td>
								<?php if ( $rule->is_optional() ) : ?><span class="cfm-badge"><?php esc_html_e( 'Optional', 'checkout-fee-manager' ); ?></span><?php endif; ?>
								<?php if ( $rule->is_discount() ) : ?><span class="cfm-badge cfm-badge--green"><?php esc_html_e( 'Discount', 'checkout-fee-manager' ); ?></span><?php endif; ?>
								<?php if ( $rule->is_waiver() ) : ?><span class="cfm-badge cfm-badge--blue"><?php esc_html_e( 'Waiver', 'checkout-fee-manager' ); ?></span><?php endif; ?>
								<?php if ( $rule->is_taxable() ) : ?><span class="cfm-badge"><?php esc_html_e( 'Taxable', 'checkout-fee-manager' ); ?></span><?php endif; ?>
							</td>
							<td>
								<span class="cfm-status cfm-status--<?php echo esc_attr( $rule->status ); ?>">
									<?php echo 'enabled' === $rule->status ? esc_html__( 'Enabled', 'checkout-fee-manager' ) : esc_html__( 'Disabled', 'checkout-fee-manager' ); ?>
								</span>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
			</tbody>
		</table>
	</form>
</div>
