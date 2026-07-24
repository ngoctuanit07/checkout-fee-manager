<?php
/**
 * Admin: rule simulator.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

$gateways = array();
if ( WC()->payment_gateways() ) {
	foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gw ) {
		$gateways[ $id ] = $gw->get_title();
	}
}
$countries = WC()->countries->get_countries();
?>
<div class="wrap cfm-wrap">
	<h1><?php esc_html_e( 'Fee Rule Simulator', 'checkout-fee-manager' ); ?></h1>
	<p class="description"><?php esc_html_e( 'Enter a hypothetical checkout context and see which rules match and how fees are calculated — without placing an order.', 'checkout-fee-manager' ); ?></p>

	<div class="cfm-edit-layout">
		<div class="cfm-edit-main">
			<div class="cfm-card">
				<form id="cfm-simulator-form">
					<table class="form-table">
						<tr>
							<th><?php esc_html_e( 'Subtotal', 'checkout-fee-manager' ); ?></th>
							<td><input type="number" step="0.01" name="subtotal" value="100" class="regular-text" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Quantity', 'checkout-fee-manager' ); ?></th>
							<td><input type="number" name="quantity" value="2" class="small-text" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Weight', 'checkout-fee-manager' ); ?></th>
							<td><input type="number" step="0.01" name="weight" value="1" class="small-text" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Shipping total', 'checkout-fee-manager' ); ?></th>
							<td><input type="number" step="0.01" name="shipping_total" value="10" class="regular-text" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Payment method', 'checkout-fee-manager' ); ?></th>
							<td>
								<select name="payment_method">
									<option value=""><?php esc_html_e( '— Any / none —', 'checkout-fee-manager' ); ?></option>
									<?php foreach ( $gateways as $id => $title ) : ?>
										<option value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $title . ' (' . $id . ')' ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Shipping method', 'checkout-fee-manager' ); ?></th>
							<td><input type="text" name="shipping_method" class="regular-text" placeholder="flat_rate:1" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Shipping zone ID', 'checkout-fee-manager' ); ?></th>
							<td><input type="number" name="shipping_zone" class="small-text" value="0" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Billing country', 'checkout-fee-manager' ); ?></th>
							<td>
								<select name="billing_country">
									<option value=""><?php esc_html_e( '—', 'checkout-fee-manager' ); ?></option>
									<?php foreach ( $countries as $code => $name ) : ?>
										<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Shipping country', 'checkout-fee-manager' ); ?></th>
							<td>
								<select name="shipping_country">
									<option value=""><?php esc_html_e( '—', 'checkout-fee-manager' ); ?></option>
									<?php foreach ( $countries as $code => $name ) : ?>
										<option value="<?php echo esc_attr( $code ); ?>"><?php echo esc_html( $name ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'State', 'checkout-fee-manager' ); ?></th>
							<td><input type="text" name="billing_state" class="regular-text" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Postcode', 'checkout-fee-manager' ); ?></th>
							<td><input type="text" name="billing_postcode" class="regular-text" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Product IDs', 'checkout-fee-manager' ); ?></th>
							<td><input type="text" name="product_ids" class="regular-text" placeholder="12,34" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Category IDs', 'checkout-fee-manager' ); ?></th>
							<td><input type="text" name="product_categories" class="regular-text" placeholder="15,22" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'User roles', 'checkout-fee-manager' ); ?></th>
							<td><input type="text" name="user_roles" class="regular-text" placeholder="customer,wholesale" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Coupons', 'checkout-fee-manager' ); ?></th>
							<td><input type="text" name="coupons" class="regular-text" placeholder="SAVE10" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Guest?', 'checkout-fee-manager' ); ?></th>
							<td><label><input type="checkbox" name="is_guest" value="1" checked /> <?php esc_html_e( 'Is guest', 'checkout-fee-manager' ); ?></label></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Order count', 'checkout-fee-manager' ); ?></th>
							<td><input type="number" name="order_count" value="0" class="small-text" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Lifetime spend', 'checkout-fee-manager' ); ?></th>
							<td><input type="number" step="0.01" name="lifetime_spend" value="0" class="regular-text" /></td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Options', 'checkout-fee-manager' ); ?></th>
							<td>
								<label><input type="checkbox" name="include_optional" value="1" /> <?php esc_html_e( 'Include optional fees (as if all selected)', 'checkout-fee-manager' ); ?></label><br />
								<label><input type="checkbox" name="skip_schedule" value="1" /> <?php esc_html_e( 'Ignore schedule windows', 'checkout-fee-manager' ); ?></label>
							</td>
						</tr>
					</table>
					<p><button type="submit" class="button button-primary button-large"><?php esc_html_e( 'Run simulation', 'checkout-fee-manager' ); ?></button></p>
				</form>
			</div>
		</div>
		<div class="cfm-edit-side" style="flex:1.2;">
			<div class="cfm-card">
				<h2><?php esc_html_e( 'Results', 'checkout-fee-manager' ); ?></h2>
				<div id="cfm-sim-results">
					<p class="description"><?php esc_html_e( 'Run a simulation to see matched rules.', 'checkout-fee-manager' ); ?></p>
				</div>
			</div>
		</div>
	</div>
</div>
