<?php
/**
 * Admin: rule editor with visual condition builder.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended
$rule_id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0;
// phpcs:enable

$rule = $rule_id ? cfm()->rules->find( $rule_id ) : new CFM_Rule(
	array(
		'name'        => '',
		'status'      => 'enabled',
		'fee_type'    => 'fixed',
		'fee_amount'  => 0,
		'priority'    => 10,
		'visibility'  => array( 'checkout', 'cart', 'admin_order', 'email' ),
	)
);

if ( $rule_id && ! $rule ) {
	echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'Rule not found.', 'checkout-fee-manager' ) . '</p></div></div>';
	return;
}

$fee_types   = CFM_Schema::fee_types();
$pct_bases   = CFM_Schema::percentage_bases();
$vis_targets = CFM_Schema::visibility_targets();
$opt_types   = CFM_Schema::optional_ui_types();
$tax_classes = WC_Tax::get_tax_classes();
array_unshift( $tax_classes, '' );

$conditions_json = wp_json_encode( $rule->get_conditions() ? $rule->get_conditions() : array() );
$calc_json       = wp_json_encode( $rule->calculation_data ? $rule->calculation_data : array() );
$optional_json   = wp_json_encode( $rule->optional_data ? $rule->optional_data : array() );
$schedule        = is_array( $rule->schedule_data ) ? $rule->schedule_data : array();
$messages        = is_array( $rule->messages ) ? $rule->messages : array();
$meta            = is_array( $rule->meta ) ? $rule->meta : array();
$visibility      = is_array( $rule->visibility ) ? $rule->visibility : array();
?>
<div class="wrap cfm-wrap cfm-rule-edit">
	<h1><?php echo $rule_id ? esc_html__( 'Edit Fee Rule', 'checkout-fee-manager' ) : esc_html__( 'Add Fee Rule', 'checkout-fee-manager' ); ?></h1>

	<?php if ( ! empty( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Rule saved.', 'checkout-fee-manager' ); ?></p></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-error"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['error'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="cfm-rule-form">
		<input type="hidden" name="action" value="cfm_save_rule" />
		<input type="hidden" name="rule_id" value="<?php echo esc_attr( (string) $rule_id ); ?>" />
		<input type="hidden" name="conditions_json" id="cfm-conditions-json" value="<?php echo esc_attr( $conditions_json ); ?>" />
		<input type="hidden" name="calculation_data_json" id="cfm-calculation-json" value="<?php echo esc_attr( $calc_json ); ?>" />
		<input type="hidden" name="optional_data_json" id="cfm-optional-json" value="<?php echo esc_attr( $optional_json ); ?>" />
		<?php wp_nonce_field( 'cfm_save_rule' ); ?>

		<div class="cfm-edit-layout">
			<div class="cfm-edit-main">
				<div class="cfm-card">
					<h2><?php esc_html_e( 'General', 'checkout-fee-manager' ); ?></h2>
					<table class="form-table">
						<tr>
							<th><label for="cfm-name"><?php esc_html_e( 'Fee name', 'checkout-fee-manager' ); ?></label></th>
							<td><input type="text" class="regular-text" name="name" id="cfm-name" value="<?php echo esc_attr( $rule->name ); ?>" required /></td>
						</tr>
						<tr>
							<th><label for="cfm-slug"><?php esc_html_e( 'Slug', 'checkout-fee-manager' ); ?></label></th>
							<td><input type="text" class="regular-text" name="slug" id="cfm-slug" value="<?php echo esc_attr( $rule->slug ); ?>" placeholder="<?php esc_attr_e( 'auto from name', 'checkout-fee-manager' ); ?>" /></td>
						</tr>
						<tr>
							<th><label for="cfm-description"><?php esc_html_e( 'Description', 'checkout-fee-manager' ); ?></label></th>
							<td><textarea name="description" id="cfm-description" class="large-text" rows="3"><?php echo esc_textarea( $rule->description ); ?></textarea></td>
						</tr>
						<tr>
							<th><label for="cfm-priority"><?php esc_html_e( 'Priority', 'checkout-fee-manager' ); ?></label></th>
							<td>
								<input type="number" name="priority" id="cfm-priority" value="<?php echo esc_attr( (string) $rule->priority ); ?>" min="0" step="1" />
								<p class="description"><?php esc_html_e( 'Lower numbers run first.', 'checkout-fee-manager' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

				<div class="cfm-card">
					<h2><?php esc_html_e( 'Fee calculation', 'checkout-fee-manager' ); ?></h2>
					<table class="form-table">
						<tr>
							<th><label for="cfm-fee-type"><?php esc_html_e( 'Calculation type', 'checkout-fee-manager' ); ?></label></th>
							<td>
								<select name="fee_type" id="cfm-fee-type">
									<?php foreach ( $fee_types as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $rule->fee_type, $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th><label for="cfm-fee-amount"><?php esc_html_e( 'Amount / Percentage', 'checkout-fee-manager' ); ?></label></th>
							<td><input type="number" step="0.0001" min="0" name="fee_amount" id="cfm-fee-amount" value="<?php echo esc_attr( (string) $rule->fee_amount ); ?>" /></td>
						</tr>
						<tr class="cfm-row-percentage">
							<th><label for="cfm-percentage-base"><?php esc_html_e( 'Percentage base', 'checkout-fee-manager' ); ?></label></th>
							<td>
								<select name="percentage_base" id="cfm-percentage-base">
									<?php foreach ( $pct_bases as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $rule->percentage_base, $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Min / Max / Cap', 'checkout-fee-manager' ); ?></th>
							<td>
								<label><?php esc_html_e( 'Min', 'checkout-fee-manager' ); ?> <input type="number" step="0.01" name="min_fee" value="<?php echo esc_attr( null !== $rule->min_fee ? (string) $rule->min_fee : '' ); ?>" class="small-text" /></label>
								<label><?php esc_html_e( 'Max', 'checkout-fee-manager' ); ?> <input type="number" step="0.01" name="max_fee" value="<?php echo esc_attr( null !== $rule->max_fee ? (string) $rule->max_fee : '' ); ?>" class="small-text" /></label>
								<label><?php esc_html_e( 'Cap', 'checkout-fee-manager' ); ?> <input type="number" step="0.01" name="fee_cap" value="<?php echo esc_attr( null !== $rule->fee_cap ? (string) $rule->fee_cap : '' ); ?>" class="small-text" /></label>
							</td>
						</tr>
						<tr class="cfm-row-every-n">
							<th><label for="cfm-every-n"><?php esc_html_e( 'Every N items', 'checkout-fee-manager' ); ?></label></th>
							<td>
								<input type="number" name="every_n" id="cfm-every-n" min="0" value="<?php echo esc_attr( isset( $rule->calculation_data['every_n'] ) ? (string) $rule->calculation_data['every_n'] : '' ); ?>" />
								<p class="description"><?php esc_html_e( 'For per-quantity fees: charge once per N items (e.g. every 10 items).', 'checkout-fee-manager' ); ?></p>
							</td>
						</tr>
						<tr class="cfm-row-apply-per">
							<th><label for="cfm-apply-per"><?php esc_html_e( 'Apply per', 'checkout-fee-manager' ); ?></label></th>
							<td>
								<select name="apply_per" id="cfm-apply-per">
									<option value="quantity" <?php selected( isset( $rule->calculation_data['apply_per'] ) ? $rule->calculation_data['apply_per'] : 'quantity', 'quantity' ); ?>><?php esc_html_e( 'Per quantity', 'checkout-fee-manager' ); ?></option>
									<option value="once" <?php selected( isset( $rule->calculation_data['apply_per'] ) ? $rule->calculation_data['apply_per'] : '', 'once' ); ?>><?php esc_html_e( 'Once per product/line', 'checkout-fee-manager' ); ?></option>
									<option value="item" <?php selected( isset( $rule->calculation_data['apply_per'] ) ? $rule->calculation_data['apply_per'] : '', 'item' ); ?>><?php esc_html_e( 'Per item (category mode)', 'checkout-fee-manager' ); ?></option>
									<option value="category" <?php selected( isset( $rule->calculation_data['apply_per'] ) ? $rule->calculation_data['apply_per'] : '', 'category' ); ?>><?php esc_html_e( 'Once per category', 'checkout-fee-manager' ); ?></option>
								</select>
							</td>
						</tr>
						<tr class="cfm-row-product-ids">
							<th><label for="cfm-product-ids"><?php esc_html_e( 'Product IDs', 'checkout-fee-manager' ); ?></label></th>
							<td>
								<input type="text" class="regular-text" name="product_ids" id="cfm-product-ids" value="<?php echo esc_attr( isset( $rule->calculation_data['product_ids'] ) ? implode( ',', (array) $rule->calculation_data['product_ids'] ) : '' ); ?>" />
								<p class="description"><?php esc_html_e( 'Comma-separated. Leave empty to match all products in cart for per-product fees.', 'checkout-fee-manager' ); ?></p>
							</td>
						</tr>
						<tr class="cfm-row-category-ids">
							<th><label for="cfm-category-ids"><?php esc_html_e( 'Category IDs', 'checkout-fee-manager' ); ?></label></th>
							<td>
								<input type="text" class="regular-text" name="category_ids" id="cfm-category-ids" value="<?php echo esc_attr( isset( $rule->calculation_data['category_ids'] ) ? implode( ',', (array) $rule->calculation_data['category_ids'] ) : '' ); ?>" />
							</td>
						</tr>
						<tr class="cfm-row-formula">
							<th><label for="cfm-formula"><?php esc_html_e( 'Formula', 'checkout-fee-manager' ); ?></label></th>
							<td>
								<input type="text" class="large-text code" name="formula" id="cfm-formula" value="<?php echo esc_attr( isset( $rule->calculation_data['formula'] ) ? $rule->calculation_data['formula'] : '' ); ?>" placeholder="weight * 0.5 + quantity * 1.2" />
								<p class="description"><?php esc_html_e( 'Variables: subtotal, total, shipping, tax, quantity, weight, products, items. Operators: + - * / % ( )', 'checkout-fee-manager' ); ?></p>
							</td>
						</tr>
						<tr class="cfm-row-tiered">
							<th><?php esc_html_e( 'Tiers', 'checkout-fee-manager' ); ?></th>
							<td>
								<label><?php esc_html_e( 'Tier basis', 'checkout-fee-manager' ); ?>
									<select name="tier_basis">
										<?php
										$bases = array(
											'subtotal' => __( 'Subtotal', 'checkout-fee-manager' ),
											'total'    => __( 'Total', 'checkout-fee-manager' ),
											'quantity' => __( 'Quantity', 'checkout-fee-manager' ),
											'weight'   => __( 'Weight', 'checkout-fee-manager' ),
										);
										$tb = isset( $rule->calculation_data['tier_basis'] ) ? $rule->calculation_data['tier_basis'] : 'subtotal';
										foreach ( $bases as $k => $l ) {
											printf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $tb, $k, false ), esc_html( $l ) );
										}
										?>
									</select>
								</label>
								<div id="cfm-tiers" class="cfm-tiers">
									<?php
									$tiers = isset( $rule->calculation_data['tiers'] ) && is_array( $rule->calculation_data['tiers'] ) ? $rule->calculation_data['tiers'] : array(
										array( 'min' => 0, 'max' => 100, 'amount' => 10, 'type' => 'fixed' ),
									);
									foreach ( $tiers as $tier ) :
										?>
										<div class="cfm-tier-row">
											<input type="number" step="0.01" name="tier_min[]" value="<?php echo esc_attr( isset( $tier['min'] ) ? $tier['min'] : 0 ); ?>" placeholder="Min" />
											<input type="number" step="0.01" name="tier_max[]" value="<?php echo esc_attr( isset( $tier['max'] ) ? $tier['max'] : '' ); ?>" placeholder="Max" />
											<input type="number" step="0.01" name="tier_amount[]" value="<?php echo esc_attr( isset( $tier['amount'] ) ? $tier['amount'] : 0 ); ?>" placeholder="Fee" />
											<select name="tier_type[]">
												<option value="fixed" <?php selected( isset( $tier['type'] ) ? $tier['type'] : 'fixed', 'fixed' ); ?>><?php esc_html_e( 'Fixed', 'checkout-fee-manager' ); ?></option>
												<option value="percentage" <?php selected( isset( $tier['type'] ) ? $tier['type'] : '', 'percentage' ); ?>><?php esc_html_e( '%', 'checkout-fee-manager' ); ?></option>
											</select>
											<button type="button" class="button cfm-remove-tier">&times;</button>
										</div>
									<?php endforeach; ?>
								</div>
								<button type="button" class="button" id="cfm-add-tier"><?php esc_html_e( 'Add tier', 'checkout-fee-manager' ); ?></button>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Tax', 'checkout-fee-manager' ); ?></th>
							<td>
								<label><input type="checkbox" name="taxable" value="1" <?php checked( $rule->is_taxable() ); ?> /> <?php esc_html_e( 'Taxable', 'checkout-fee-manager' ); ?></label>
								<select name="tax_class">
									<option value=""><?php esc_html_e( 'Standard', 'checkout-fee-manager' ); ?></option>
									<?php foreach ( $tax_classes as $class ) : ?>
										<?php if ( '' === $class ) { continue; } ?>
										<option value="<?php echo esc_attr( sanitize_title( $class ) ); ?>" <?php selected( $rule->tax_class, sanitize_title( $class ) ); ?>><?php echo esc_html( $class ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Mode flags', 'checkout-fee-manager' ); ?></th>
							<td>
								<label><input type="checkbox" name="is_discount" value="1" <?php checked( $rule->is_discount() ); ?> /> <?php esc_html_e( 'Discount (negative fee)', 'checkout-fee-manager' ); ?></label><br />
								<label><input type="checkbox" name="is_waiver" value="1" id="cfm-is-waiver" <?php checked( $rule->is_waiver() ); ?> /> <?php esc_html_e( 'Waiver rule (removes other fees)', 'checkout-fee-manager' ); ?></label><br />
								<label><input type="checkbox" name="is_optional" value="1" id="cfm-is-optional" <?php checked( $rule->is_optional() ); ?> /> <?php esc_html_e( 'Optional (customer selects at checkout)', 'checkout-fee-manager' ); ?></label>
							</td>
						</tr>
					</table>
				</div>

				<div class="cfm-card cfm-waiver-panel" style="<?php echo $rule->is_waiver() ? '' : 'display:none;'; ?>">
					<h2><?php esc_html_e( 'Waiver settings', 'checkout-fee-manager' ); ?></h2>
					<table class="form-table">
						<tr>
							<th><?php esc_html_e( 'Waive rule slugs', 'checkout-fee-manager' ); ?></th>
							<td>
								<input type="text" class="regular-text" name="waive_rule_slugs" value="<?php echo esc_attr( isset( $meta['waive_rule_slugs'] ) ? implode( ',', (array) $meta['waive_rule_slugs'] ) : '' ); ?>" />
								<p class="description"><?php esc_html_e( 'Comma-separated rule slugs to remove when this waiver matches.', 'checkout-fee-manager' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Waive rule IDs', 'checkout-fee-manager' ); ?></th>
							<td><input type="text" class="regular-text" name="waive_rule_ids" value="<?php echo esc_attr( isset( $meta['waive_rule_ids'] ) ? implode( ',', (array) $meta['waive_rule_ids'] ) : '' ); ?>" /></td>
						</tr>
						<tr>
							<th></th>
							<td><label><input type="checkbox" name="waive_all" value="1" <?php checked( ! empty( $meta['waive_all'] ) ); ?> /> <?php esc_html_e( 'Waive all other fees', 'checkout-fee-manager' ); ?></label></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Progress threshold', 'checkout-fee-manager' ); ?></th>
							<td>
								<input type="number" step="0.01" name="progress_threshold" value="<?php echo esc_attr( isset( $meta['progress_threshold'] ) ? (string) $meta['progress_threshold'] : '' ); ?>" />
								<input type="text" name="progress_fee_name" value="<?php echo esc_attr( isset( $meta['progress_fee_name'] ) ? $meta['progress_fee_name'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Fee name in progress bar', 'checkout-fee-manager' ); ?>" />
							</td>
						</tr>
					</table>
				</div>

				<div class="cfm-card cfm-optional-panel" style="<?php echo $rule->is_optional() ? '' : 'display:none;'; ?>">
					<h2><?php esc_html_e( 'Optional fee UI', 'checkout-fee-manager' ); ?></h2>
					<table class="form-table">
						<tr>
							<th><label for="cfm-opt-ui"><?php esc_html_e( 'UI type', 'checkout-fee-manager' ); ?></label></th>
							<td>
								<select name="optional_ui_type" id="cfm-opt-ui">
									<?php
									$ui = isset( $rule->optional_data['ui_type'] ) ? $rule->optional_data['ui_type'] : 'checkbox';
									foreach ( $opt_types as $k => $l ) {
										printf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $ui, $k, false ), esc_html( $l ) );
									}
									?>
								</select>
							</td>
						</tr>
						<tr>
							<th><label for="cfm-opt-label"><?php esc_html_e( 'Checkout label', 'checkout-fee-manager' ); ?></label></th>
							<td><input type="text" class="regular-text" name="optional_label" id="cfm-opt-label" value="<?php echo esc_attr( isset( $rule->optional_data['label'] ) ? $rule->optional_data['label'] : '' ); ?>" /></td>
						</tr>
						<tr>
							<th><label for="cfm-opt-group"><?php esc_html_e( 'Group key', 'checkout-fee-manager' ); ?></label></th>
							<td>
								<input type="text" class="regular-text" name="optional_group" id="cfm-opt-group" value="<?php echo esc_attr( isset( $rule->optional_data['group'] ) ? $rule->optional_data['group'] : '' ); ?>" />
								<p class="description"><?php esc_html_e( 'Radio/select options that share a group key appear as one control.', 'checkout-fee-manager' ); ?></p>
							</td>
						</tr>
						<tr>
							<th></th>
							<td><label><input type="checkbox" name="optional_default" value="1" <?php checked( ! empty( $rule->optional_data['default'] ) ); ?> /> <?php esc_html_e( 'Selected by default', 'checkout-fee-manager' ); ?></label></td>
						</tr>
					</table>
				</div>

				<div class="cfm-card">
					<h2><?php esc_html_e( 'Visual rule builder', 'checkout-fee-manager' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Leave conditions empty to always match (subject to schedule & optional selection).', 'checkout-fee-manager' ); ?></p>
					<p>
						<label><?php esc_html_e( 'Top-level logic', 'checkout-fee-manager' ); ?>
							<select name="condition_logic" id="cfm-condition-logic">
								<option value="and" <?php selected( $rule->condition_logic, 'and' ); ?>><?php esc_html_e( 'Match ALL (AND)', 'checkout-fee-manager' ); ?></option>
								<option value="or" <?php selected( $rule->condition_logic, 'or' ); ?>><?php esc_html_e( 'Match ANY (OR)', 'checkout-fee-manager' ); ?></option>
							</select>
						</label>
					</p>
					<div class="cfm-builder">
						<div class="cfm-builder__if"><strong><?php esc_html_e( 'IF', 'checkout-fee-manager' ); ?></strong></div>
						<div id="cfm-conditions" class="cfm-conditions"></div>
						<p>
							<button type="button" class="button" id="cfm-add-condition"><?php esc_html_e( 'Add condition', 'checkout-fee-manager' ); ?></button>
							<button type="button" class="button" id="cfm-add-group"><?php esc_html_e( 'Add AND/OR group', 'checkout-fee-manager' ); ?></button>
						</p>
						<div class="cfm-builder__then">
							<strong><?php esc_html_e( 'THEN', 'checkout-fee-manager' ); ?></strong>
							<span id="cfm-then-summary" class="cfm-then-summary"></span>
						</div>
					</div>
				</div>

				<div class="cfm-card">
					<h2><?php esc_html_e( 'Schedule', 'checkout-fee-manager' ); ?></h2>
					<table class="form-table">
						<tr>
							<th><?php esc_html_e( 'Date range', 'checkout-fee-manager' ); ?></th>
							<td>
								<input type="date" name="schedule_start_date" value="<?php echo esc_attr( isset( $schedule['start_date'] ) ? $schedule['start_date'] : '' ); ?>" />
								–
								<input type="date" name="schedule_end_date" value="<?php echo esc_attr( isset( $schedule['end_date'] ) ? $schedule['end_date'] : '' ); ?>" />
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Time window', 'checkout-fee-manager' ); ?></th>
							<td>
								<input type="time" name="schedule_start_time" value="<?php echo esc_attr( isset( $schedule['start_time'] ) ? $schedule['start_time'] : '' ); ?>" />
								–
								<input type="time" name="schedule_end_time" value="<?php echo esc_attr( isset( $schedule['end_time'] ) ? $schedule['end_time'] : '' ); ?>" />
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Days of week', 'checkout-fee-manager' ); ?></th>
							<td>
								<?php
								$days = array(
									'0' => __( 'Sun', 'checkout-fee-manager' ),
									'1' => __( 'Mon', 'checkout-fee-manager' ),
									'2' => __( 'Tue', 'checkout-fee-manager' ),
									'3' => __( 'Wed', 'checkout-fee-manager' ),
									'4' => __( 'Thu', 'checkout-fee-manager' ),
									'5' => __( 'Fri', 'checkout-fee-manager' ),
									'6' => __( 'Sat', 'checkout-fee-manager' ),
								);
								$selected_days = isset( $schedule['days'] ) ? (array) $schedule['days'] : array();
								foreach ( $days as $d => $label ) :
									?>
									<label style="margin-right:8px;"><input type="checkbox" name="schedule_days[]" value="<?php echo esc_attr( $d ); ?>" <?php checked( in_array( (string) $d, array_map( 'strval', $selected_days ), true ) ); ?> /> <?php echo esc_html( $label ); ?></label>
								<?php endforeach; ?>
							</td>
						</tr>
					</table>
				</div>

				<div class="cfm-card">
					<h2><?php esc_html_e( 'Messages & visibility', 'checkout-fee-manager' ); ?></h2>
					<table class="form-table">
						<tr>
							<th><label for="cfm-msg-checkout"><?php esc_html_e( 'Checkout message', 'checkout-fee-manager' ); ?></label></th>
							<td><textarea name="message_checkout" id="cfm-msg-checkout" class="large-text" rows="2"><?php echo esc_textarea( isset( $messages['checkout'] ) ? $messages['checkout'] : '' ); ?></textarea></td>
						</tr>
						<tr>
							<th><label for="cfm-msg-tooltip"><?php esc_html_e( 'Tooltip', 'checkout-fee-manager' ); ?></label></th>
							<td><input type="text" class="large-text" name="message_tooltip" id="cfm-msg-tooltip" value="<?php echo esc_attr( isset( $messages['tooltip'] ) ? $messages['tooltip'] : '' ); ?>" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Show on', 'checkout-fee-manager' ); ?></th>
							<td>
								<?php foreach ( $vis_targets as $k => $l ) : ?>
									<label style="margin-right:12px;"><input type="checkbox" name="visibility[]" value="<?php echo esc_attr( $k ); ?>" <?php checked( in_array( $k, $visibility, true ) ); ?> /> <?php echo esc_html( $l ); ?></label>
								<?php endforeach; ?>
							</td>
						</tr>
					</table>
				</div>
			</div>

			<div class="cfm-edit-side">
				<div class="cfm-card">
					<h2><?php esc_html_e( 'Publish', 'checkout-fee-manager' ); ?></h2>
					<p>
						<label for="cfm-status"><?php esc_html_e( 'Status', 'checkout-fee-manager' ); ?></label><br />
						<select name="status" id="cfm-status" class="widefat">
							<option value="enabled" <?php selected( $rule->status, 'enabled' ); ?>><?php esc_html_e( 'Enabled', 'checkout-fee-manager' ); ?></option>
							<option value="disabled" <?php selected( $rule->status, 'disabled' ); ?>><?php esc_html_e( 'Disabled', 'checkout-fee-manager' ); ?></option>
						</select>
					</p>
					<p>
						<button type="submit" class="button button-primary button-large" style="width:100%;"><?php esc_html_e( 'Save rule', 'checkout-fee-manager' ); ?></button>
					</p>
					<?php if ( $rule_id ) : ?>
						<p>
							<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cfm_duplicate_rule&rule_id=' . $rule_id ), 'cfm_duplicate_rule' ) ); ?>"><?php esc_html_e( 'Duplicate', 'checkout-fee-manager' ); ?></a>
							<a class="button" style="color:#b32d2e;" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cfm_delete_rule&rule_id=' . $rule_id ), 'cfm_delete_rule' ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete this fee rule?', 'checkout-fee-manager' ) ); ?>');"><?php esc_html_e( 'Delete', 'checkout-fee-manager' ); ?></a>
						</p>
					<?php endif; ?>
					<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=cfm-rules' ) ); ?>">&larr; <?php esc_html_e( 'Back to rules', 'checkout-fee-manager' ); ?></a></p>
				</div>
				<div class="cfm-card">
					<h2><?php esc_html_e( 'Quick tips', 'checkout-fee-manager' ); ?></h2>
					<ul class="cfm-tips">
						<li><?php esc_html_e( 'Payment method fees are among the most useful rules — set Payment Method = COD and a fixed fee.', 'checkout-fee-manager' ); ?></li>
						<li><?php esc_html_e( 'Use Min/Max on percentage payment surcharges to protect small and large orders.', 'checkout-fee-manager' ); ?></li>
						<li><?php esc_html_e( 'Waiver + progress threshold powers the “spend more to remove fee” bar.', 'checkout-fee-manager' ); ?></li>
						<li><?php esc_html_e( 'Test complex rules in the Simulator before enabling.', 'checkout-fee-manager' ); ?></li>
					</ul>
				</div>
			</div>
		</div>
	</form>
</div>
