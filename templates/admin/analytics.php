<?php
/**
 * Admin: fee analytics dashboard.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

$from = isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : gmdate( 'Y-m-d', strtotime( '-30 days' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$to   = isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : gmdate( 'Y-m-d' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$data = CFM_Fee_Log::get_analytics( $from, $to );
$recent = CFM_Fee_Log::recent( 25 );
?>
<div class="wrap cfm-wrap">
	<h1><?php esc_html_e( 'Fee Analytics', 'checkout-fee-manager' ); ?></h1>

	<form method="get" class="cfm-analytics-filters">
		<input type="hidden" name="page" value="cfm-analytics" />
		<label><?php esc_html_e( 'From', 'checkout-fee-manager' ); ?> <input type="date" name="from" value="<?php echo esc_attr( $from ); ?>" /></label>
		<label><?php esc_html_e( 'To', 'checkout-fee-manager' ); ?> <input type="date" name="to" value="<?php echo esc_attr( $to ); ?>" /></label>
		<button class="button"><?php esc_html_e( 'Filter', 'checkout-fee-manager' ); ?></button>
	</form>

	<div class="cfm-stats-grid">
		<div class="cfm-stat-card">
			<span class="cfm-stat-card__label"><?php esc_html_e( 'Total fees collected', 'checkout-fee-manager' ); ?></span>
			<span class="cfm-stat-card__value"><?php echo wp_kses_post( wc_price( $data['total_revenue'] ) ); ?></span>
		</div>
		<div class="cfm-stat-card">
			<span class="cfm-stat-card__label"><?php esc_html_e( 'Times applied', 'checkout-fee-manager' ); ?></span>
			<span class="cfm-stat-card__value"><?php echo esc_html( number_format_i18n( $data['total_applications'] ) ); ?></span>
		</div>
		<div class="cfm-stat-card">
			<span class="cfm-stat-card__label"><?php esc_html_e( 'Average fee', 'checkout-fee-manager' ); ?></span>
			<span class="cfm-stat-card__value"><?php echo wp_kses_post( wc_price( $data['average_fee'] ) ); ?></span>
		</div>
	</div>

	<div class="cfm-edit-layout" style="margin-top:20px;">
		<div class="cfm-edit-main">
			<div class="cfm-card">
				<h2><?php esc_html_e( 'Fees by rule', 'checkout-fee-manager' ); ?></h2>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Rule', 'checkout-fee-manager' ); ?></th><th><?php esc_html_e( 'Applications', 'checkout-fee-manager' ); ?></th><th><?php esc_html_e( 'Revenue', 'checkout-fee-manager' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $data['by_rule'] ) ) : ?>
							<tr><td colspan="3"><?php esc_html_e( 'No data in this range.', 'checkout-fee-manager' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $data['by_rule'] as $row ) : ?>
								<?php
								$rule = cfm()->rules->find( (int) $row['rule_id'] );
								$name = $rule ? $rule->name : ( '#' . $row['rule_id'] );
								?>
								<tr>
									<td><?php echo esc_html( $name ); ?></td>
									<td><?php echo esc_html( (string) $row['applications'] ); ?></td>
									<td><?php echo wp_kses_post( wc_price( $row['revenue'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="cfm-card">
				<h2><?php esc_html_e( 'Fees by payment method', 'checkout-fee-manager' ); ?></h2>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Payment', 'checkout-fee-manager' ); ?></th><th><?php esc_html_e( 'Applications', 'checkout-fee-manager' ); ?></th><th><?php esc_html_e( 'Revenue', 'checkout-fee-manager' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $data['by_payment'] ) ) : ?>
							<tr><td colspan="3"><?php esc_html_e( 'No data.', 'checkout-fee-manager' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $data['by_payment'] as $row ) : ?>
								<tr>
									<td><?php echo esc_html( $row['payment_method'] ? $row['payment_method'] : '—' ); ?></td>
									<td><?php echo esc_html( (string) $row['applications'] ); ?></td>
									<td><?php echo wp_kses_post( wc_price( $row['revenue'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="cfm-card">
				<h2><?php esc_html_e( 'Fees by country', 'checkout-fee-manager' ); ?></h2>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Country', 'checkout-fee-manager' ); ?></th><th><?php esc_html_e( 'Applications', 'checkout-fee-manager' ); ?></th><th><?php esc_html_e( 'Revenue', 'checkout-fee-manager' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $data['by_country'] ) ) : ?>
							<tr><td colspan="3"><?php esc_html_e( 'No data.', 'checkout-fee-manager' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $data['by_country'] as $row ) : ?>
								<tr>
									<td><?php echo esc_html( $row['country'] ? $row['country'] : '—' ); ?></td>
									<td><?php echo esc_html( (string) $row['applications'] ); ?></td>
									<td><?php echo wp_kses_post( wc_price( $row['revenue'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="cfm-edit-side" style="flex:1;">
			<div class="cfm-card">
				<h2><?php esc_html_e( 'Daily revenue', 'checkout-fee-manager' ); ?></h2>
				<table class="widefat striped">
					<thead><tr><th><?php esc_html_e( 'Date', 'checkout-fee-manager' ); ?></th><th><?php esc_html_e( 'Revenue', 'checkout-fee-manager' ); ?></th></tr></thead>
					<tbody>
						<?php if ( empty( $data['daily'] ) ) : ?>
							<tr><td colspan="2"><?php esc_html_e( 'No data.', 'checkout-fee-manager' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $data['daily'] as $row ) : ?>
								<tr>
									<td><?php echo esc_html( $row['stat_date'] ); ?></td>
									<td><?php echo wp_kses_post( wc_price( $row['revenue'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<div class="cfm-card">
				<h2><?php esc_html_e( 'Recent fee log', 'checkout-fee-manager' ); ?></h2>
				<ul class="cfm-recent-logs">
					<?php if ( empty( $recent ) ) : ?>
						<li><?php esc_html_e( 'No log entries yet.', 'checkout-fee-manager' ); ?></li>
					<?php else : ?>
						<?php foreach ( $recent as $log ) : ?>
							<li>
								<strong>#<?php echo esc_html( (string) $log['order_id'] ); ?></strong>
								<?php echo esc_html( $log['fee_name'] ); ?>
								— <?php echo wp_kses_post( wc_price( $log['fee_amount'] ) ); ?>
								<br /><small><?php echo esc_html( $log['created_at'] ); ?></small>
							</li>
						<?php endforeach; ?>
					<?php endif; ?>
				</ul>
			</div>
		</div>
	</div>
</div>
