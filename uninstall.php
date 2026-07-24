<?php
/**
 * Uninstall cleanup.
 *
 * @package CheckoutFeeManager
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$settings = get_option( 'cfm_settings', array() );
$delete   = isset( $settings['delete_data_on_uninstall'] ) && 'yes' === $settings['delete_data_on_uninstall'];

if ( ! $delete ) {
	return;
}

global $wpdb;

$tables = array(
	$wpdb->prefix . 'cfm_rules',
	$wpdb->prefix . 'cfm_fee_logs',
	$wpdb->prefix . 'cfm_fee_stats',
);

foreach ( $tables as $table ) {
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" );
}

$options = array(
	'cfm_settings',
	'cfm_db_version',
	'cfm_version',
	'cfm_templates_seeded',
	'cfm_rule_templates',
	'cfm_demo_seeded',
	'cfm_demo_analytics_seeded',
);

foreach ( $options as $option ) {
	delete_option( $option );
}

// Capabilities.
$roles = array( 'administrator', 'shop_manager' );
$caps  = array( 'cfm_manage_fees', 'cfm_view_analytics', 'cfm_simulate_fees' );
foreach ( $roles as $role_name ) {
	$role = get_role( $role_name );
	if ( $role ) {
		foreach ( $caps as $cap ) {
			$role->remove_cap( $cap );
		}
	}
}
