<?php
/**
 * Install / upgrade / deactivate routines.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Installer
 */
class CFM_Installer {

	/**
	 * Run on plugin activation.
	 */
	public static function activate() {
		self::create_tables();
		self::seed_templates();
		// Populate sample rules + analytics on first install (empty rules table only).
		CFM_Demo_Data::maybe_seed_on_activate();
		CFM_Capabilities::add_caps();
		self::schedule_events();
		update_option( 'cfm_db_version', CFM_DB_VERSION );
		update_option( 'cfm_version', CFM_VERSION );
		flush_rewrite_rules();
	}

	/**
	 * Run on deactivation.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
		wp_clear_scheduled_hook( 'cfm_cleanup_logs' );
	}

	/**
	 * Ensure daily cleanup cron is scheduled (idempotent).
	 */
	public static function schedule_events() {
		if ( ! wp_next_scheduled( 'cfm_cleanup_logs' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'cfm_cleanup_logs' );
		}
	}

	/**
	 * Maybe run DB upgrades.
	 */
	public static function maybe_upgrade() {
		$installed = get_option( 'cfm_db_version', '0' );
		if ( version_compare( $installed, CFM_DB_VERSION, '<' ) ) {
			self::create_tables();
			update_option( 'cfm_db_version', CFM_DB_VERSION );
		}
	}

	/**
	 * Create custom tables.
	 */
	public static function create_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$rules   = $wpdb->prefix . 'cfm_rules';
		$logs    = $wpdb->prefix . 'cfm_fee_logs';
		$stats   = $wpdb->prefix . 'cfm_fee_stats';

		$sql_rules = "CREATE TABLE {$rules} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(255) NOT NULL DEFAULT '',
			slug varchar(191) NOT NULL DEFAULT '',
			description text NULL,
			status varchar(20) NOT NULL DEFAULT 'enabled',
			fee_type varchar(50) NOT NULL DEFAULT 'fixed',
			fee_amount decimal(18,6) NOT NULL DEFAULT 0,
			fee_amount_type varchar(30) NOT NULL DEFAULT 'fixed',
			percentage_base varchar(50) NOT NULL DEFAULT 'subtotal',
			min_fee decimal(18,6) DEFAULT NULL,
			max_fee decimal(18,6) DEFAULT NULL,
			fee_cap decimal(18,6) DEFAULT NULL,
			taxable tinyint(1) NOT NULL DEFAULT 0,
			tax_class varchar(100) NOT NULL DEFAULT '',
			priority int(11) NOT NULL DEFAULT 10,
			conditions longtext NULL,
			condition_logic varchar(10) NOT NULL DEFAULT 'and',
			calculation_data longtext NULL,
			optional_data longtext NULL,
			schedule_data longtext NULL,
			visibility longtext NULL,
			messages longtext NULL,
			template_key varchar(100) NOT NULL DEFAULT '',
			is_optional tinyint(1) NOT NULL DEFAULT 0,
			is_waiver tinyint(1) NOT NULL DEFAULT 0,
			is_discount tinyint(1) NOT NULL DEFAULT 0,
			apply_mode varchar(30) NOT NULL DEFAULT 'add',
			meta longtext NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY status (status),
			KEY priority (priority),
			KEY fee_type (fee_type),
			KEY slug (slug)
		) {$charset};";

		$sql_logs = "CREATE TABLE {$logs} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			order_id bigint(20) unsigned NOT NULL DEFAULT 0,
			rule_id bigint(20) unsigned NOT NULL DEFAULT 0,
			rule_name varchar(255) NOT NULL DEFAULT '',
			fee_name varchar(255) NOT NULL DEFAULT '',
			fee_amount decimal(18,6) NOT NULL DEFAULT 0,
			calculation_detail longtext NULL,
			conditions_matched longtext NULL,
			context_snapshot longtext NULL,
			currency varchar(10) NOT NULL DEFAULT '',
			payment_method varchar(100) NOT NULL DEFAULT '',
			country varchar(10) NOT NULL DEFAULT '',
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY order_id (order_id),
			KEY rule_id (rule_id),
			KEY created_at (created_at)
		) {$charset};";

		$sql_stats = "CREATE TABLE {$stats} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			stat_date date NOT NULL,
			rule_id bigint(20) unsigned NOT NULL DEFAULT 0,
			fee_type varchar(50) NOT NULL DEFAULT '',
			payment_method varchar(100) NOT NULL DEFAULT '',
			country varchar(10) NOT NULL DEFAULT '',
			times_applied int(11) NOT NULL DEFAULT 0,
			total_amount decimal(18,6) NOT NULL DEFAULT 0,
			currency varchar(10) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			UNIQUE KEY day_rule_pay_country (stat_date, rule_id, payment_method, country, currency),
			KEY rule_id (rule_id),
			KEY stat_date (stat_date)
		) {$charset};";

		dbDelta( $sql_rules );
		dbDelta( $sql_logs );
		dbDelta( $sql_stats );
	}

	/**
	 * Seed default rule templates as option (not auto-enabled).
	 */
	public static function seed_templates() {
		if ( get_option( 'cfm_templates_seeded' ) ) {
			return;
		}

		$templates = CFM_Templates::get_all();
		update_option( 'cfm_rule_templates', $templates, false );
		update_option( 'cfm_templates_seeded', 1 );
	}
}
