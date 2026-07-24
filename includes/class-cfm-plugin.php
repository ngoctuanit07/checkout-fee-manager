<?php
/**
 * Main plugin orchestrator.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Plugin
 */
class CFM_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var CFM_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Rule repository.
	 *
	 * @var CFM_Rule_Repository
	 */
	public $rules;

	/**
	 * Fee applier.
	 *
	 * @var CFM_Fee_Applier
	 */
	public $applier;

	/**
	 * Settings cache.
	 *
	 * @var array
	 */
	private $settings = null;

	/**
	 * Get singleton.
	 *
	 * @return CFM_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Initialize plugin components.
	 */
	public function init() {
		CFM_Installer::maybe_upgrade();
		CFM_Installer::schedule_events();
		CFM_Capabilities::register();

		$this->rules   = new CFM_Rule_Repository();
		$this->applier = new CFM_Fee_Applier();

		// Frontend / cart fees.
		new CFM_Checkout();
		new CFM_Optional_Fees();
		new CFM_Messages();

		// Admin.
		if ( is_admin() ) {
			new CFM_Admin();
			new CFM_Admin_Rules();
			new CFM_Admin_Simulator();
			new CFM_Admin_Analytics();
			new CFM_Admin_Settings();
			new CFM_Admin_Import_Export();
			new CFM_Order_Admin();
		}

		// REST + webhooks.
		new CFM_REST_API();
		new CFM_Webhooks();

		// Compatibility.
		new CFM_HPOS();
		new CFM_Multilang();
		new CFM_Blocks();

		// Analytics / audit log retention (daily WP-Cron).
		add_action( 'cfm_cleanup_logs', array( 'CFM_Fee_Log', 'purge_old' ) );

		/**
		 * Fires after Checkout Fee Manager is fully initialized.
		 *
		 * @param CFM_Plugin $plugin Plugin instance.
		 */
		do_action( 'cfm_init', $this );
	}

	/**
	 * Get plugin settings.
	 *
	 * @param string|null $key     Optional setting key.
	 * @param mixed       $default Default value.
	 * @return mixed
	 */
	public function get_setting( $key = null, $default = null ) {
		if ( null === $this->settings ) {
			$defaults = array(
				'enable_fees'              => 'yes',
				'enable_optional_fees'     => 'yes',
				'enable_progress_bar'      => 'yes',
				'enable_tooltips'          => 'yes',
				'enable_smart_messages'    => 'yes',
				'enable_audit_log'         => 'yes',
				'enable_conflict_detection'=> 'yes',
				'fee_label_prefix'         => '',
				'show_fee_description'     => 'yes',
				'debug_mode'               => 'no',
				'delete_data_on_uninstall' => 'no',
				'webhook_url'              => '',
				'webhook_secret'           => '',
				'analytics_retention_days' => 365,
			);
			$saved           = get_option( 'cfm_settings', array() );
			$this->settings  = wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
		}

		if ( null === $key ) {
			return $this->settings;
		}

		return isset( $this->settings[ $key ] ) ? $this->settings[ $key ] : $default;
	}

	/**
	 * Update settings.
	 *
	 * @param array $settings Settings array.
	 */
	public function update_settings( $settings ) {
		$current        = $this->get_setting();
		$this->settings = wp_parse_args( $settings, $current );
		// Settings are small and needed on frontend checkout — keep autoload on.
		update_option( 'cfm_settings', $this->settings, true );
	}

	/**
	 * Whether fees are globally enabled.
	 *
	 * @return bool
	 */
	public function fees_enabled() {
		return 'yes' === $this->get_setting( 'enable_fees', 'yes' );
	}
}
