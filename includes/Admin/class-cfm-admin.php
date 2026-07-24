<?php
/**
 * Admin menu and assets.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Admin
 */
class CFM_Admin {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'plugin_action_links_' . CFM_PLUGIN_BASENAME, array( $this, 'action_links' ) );
		add_action( 'admin_notices', array( $this, 'conflict_notices' ) );
	}

	/**
	 * Register WooCommerce submenu pages.
	 */
	public function register_menu() {
		$cap = 'manage_woocommerce';

		add_menu_page(
			__( 'Checkout Fees', 'checkout-fee-manager' ),
			__( 'Checkout Fees', 'checkout-fee-manager' ),
			$cap,
			'cfm-rules',
			array( $this, 'render_rules_page' ),
			'dashicons-money-alt',
			56
		);

		add_submenu_page(
			'cfm-rules',
			__( 'Fee Rules', 'checkout-fee-manager' ),
			__( 'Fee Rules', 'checkout-fee-manager' ),
			$cap,
			'cfm-rules',
			array( $this, 'render_rules_page' )
		);

		add_submenu_page(
			'cfm-rules',
			__( 'Add Rule', 'checkout-fee-manager' ),
			__( 'Add Rule', 'checkout-fee-manager' ),
			$cap,
			'cfm-rule-edit',
			array( $this, 'render_rule_edit_page' )
		);

		add_submenu_page(
			'cfm-rules',
			__( 'Rule Simulator', 'checkout-fee-manager' ),
			__( 'Simulator', 'checkout-fee-manager' ),
			$cap,
			'cfm-simulator',
			array( $this, 'render_simulator_page' )
		);

		add_submenu_page(
			'cfm-rules',
			__( 'Fee Analytics', 'checkout-fee-manager' ),
			__( 'Analytics', 'checkout-fee-manager' ),
			$cap,
			'cfm-analytics',
			array( $this, 'render_analytics_page' )
		);

		add_submenu_page(
			'cfm-rules',
			__( 'Import / Export', 'checkout-fee-manager' ),
			__( 'Import / Export', 'checkout-fee-manager' ),
			$cap,
			'cfm-import-export',
			array( $this, 'render_import_export_page' )
		);

		add_submenu_page(
			'cfm-rules',
			__( 'Templates', 'checkout-fee-manager' ),
			__( 'Templates', 'checkout-fee-manager' ),
			$cap,
			'cfm-templates',
			array( $this, 'render_templates_page' )
		);

		add_submenu_page(
			'cfm-rules',
			__( 'Settings', 'checkout-fee-manager' ),
			__( 'Settings', 'checkout-fee-manager' ),
			$cap,
			'cfm-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Hook.
	 */
	public function enqueue( $hook ) {
		if ( false === strpos( $hook, 'cfm-' ) && false === strpos( $hook, 'cfm_rules' ) ) {
			// Also load on order screens for meta box.
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen || ( 'shop_order' !== $screen->id && 'woocommerce_page_wc-orders' !== $screen->id ) ) {
				return;
			}
		}

		wp_enqueue_style(
			'cfm-admin',
			CFM_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			CFM_VERSION
		);

		wp_enqueue_script(
			'cfm-admin',
			CFM_PLUGIN_URL . 'assets/js/admin-rules.js',
			array( 'jquery', 'jquery-ui-sortable', 'wp-util' ),
			CFM_VERSION,
			true
		);

		$gateways = array();
		if ( function_exists( 'WC' ) && WC()->payment_gateways() ) {
			foreach ( WC()->payment_gateways()->payment_gateways() as $id => $gw ) {
				$gateways[ $id ] = $gw->get_title();
			}
		}

		$zones = array();
		if ( class_exists( 'WC_Shipping_Zones' ) ) {
			foreach ( WC_Shipping_Zones::get_zones() as $zone ) {
				$zones[ $zone['id'] ] = $zone['zone_name'];
			}
			$zones[0] = __( 'Locations not covered by your other zones', 'checkout-fee-manager' );
		}

		$roles = array();
		foreach ( wp_roles()->roles as $key => $role ) {
			$roles[ $key ] = $role['name'];
		}

		wp_localize_script(
			'cfm-admin',
			'cfmAdmin',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'restUrl'    => esc_url_raw( rest_url( 'cfm/v1/' ) ),
				'nonce'      => wp_create_nonce( 'cfm_admin' ),
				'restNonce'  => wp_create_nonce( 'wp_rest' ),
				'fields'     => CFM_Schema::condition_fields(),
				'operators'  => CFM_Schema::operators(),
				'feeTypes'   => CFM_Schema::fee_types(),
				'pctBases'   => CFM_Schema::percentage_bases(),
				'gateways'   => $gateways,
				'zones'      => $zones,
				'roles'      => $roles,
				'currency'   => get_woocommerce_currency_symbol(),
				'i18n'       => array(
					'addCondition'  => __( 'Add condition', 'checkout-fee-manager' ),
					'addGroup'      => __( 'Add group', 'checkout-fee-manager' ),
					'remove'        => __( 'Remove', 'checkout-fee-manager' ),
					'and'           => __( 'AND', 'checkout-fee-manager' ),
					'or'            => __( 'OR', 'checkout-fee-manager' ),
					'if'            => __( 'IF', 'checkout-fee-manager' ),
					'then'          => __( 'THEN', 'checkout-fee-manager' ),
					'confirmDelete' => __( 'Delete this fee rule?', 'checkout-fee-manager' ),
					'saved'         => __( 'Rule saved.', 'checkout-fee-manager' ),
					'addTier'       => __( 'Add tier', 'checkout-fee-manager' ),
				),
			)
		);
	}

	/**
	 * Plugin action links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		$custom = array(
			'<a href="' . esc_url( admin_url( 'admin.php?page=cfm-rules' ) ) . '">' . esc_html__( 'Fee Rules', 'checkout-fee-manager' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=cfm-settings' ) ) . '">' . esc_html__( 'Settings', 'checkout-fee-manager' ) . '</a>',
		);
		return array_merge( $custom, $links );
	}

	/**
	 * Show conflict detection notices on rules page.
	 */
	public function conflict_notices() {
		if ( ! isset( $_GET['page'] ) || 'cfm-rules' !== $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if ( 'yes' !== cfm()->get_setting( 'enable_conflict_detection', 'yes' ) ) {
			return;
		}
		if ( ! CFM_Capabilities::can_manage() ) {
			return;
		}
		$warnings = CFM_Conflict_Detector::detect();
		if ( empty( $warnings ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'Fee rule conflict detection', 'checkout-fee-manager' ) . '</strong></p><ul style="list-style:disc;margin-left:1.5em;">';
		foreach ( array_slice( $warnings, 0, 10 ) as $w ) {
			echo '<li>' . esc_html( $w['message'] ) . '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * Rules list page.
	 */
	public function render_rules_page() {
		if ( ! CFM_Capabilities::can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to manage checkout fees.', 'checkout-fee-manager' ) );
		}
		include CFM_PLUGIN_DIR . 'templates/admin/rules-list.php';
	}

	/**
	 * Rule edit page.
	 */
	public function render_rule_edit_page() {
		if ( ! CFM_Capabilities::can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to manage checkout fees.', 'checkout-fee-manager' ) );
		}
		include CFM_PLUGIN_DIR . 'templates/admin/rule-edit.php';
	}

	/**
	 * Simulator page.
	 */
	public function render_simulator_page() {
		if ( ! CFM_Capabilities::can_simulate() ) {
			wp_die( esc_html__( 'You do not have permission to use the fee simulator.', 'checkout-fee-manager' ) );
		}
		include CFM_PLUGIN_DIR . 'templates/admin/simulator.php';
	}

	/**
	 * Analytics page.
	 */
	public function render_analytics_page() {
		if ( ! CFM_Capabilities::can_view_analytics() ) {
			wp_die( esc_html__( 'You do not have permission to view fee analytics.', 'checkout-fee-manager' ) );
		}
		include CFM_PLUGIN_DIR . 'templates/admin/analytics.php';
	}

	/**
	 * Import/export page.
	 */
	public function render_import_export_page() {
		if ( ! CFM_Capabilities::can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to manage checkout fees.', 'checkout-fee-manager' ) );
		}
		include CFM_PLUGIN_DIR . 'templates/admin/import-export.php';
	}

	/**
	 * Templates page.
	 */
	public function render_templates_page() {
		if ( ! CFM_Capabilities::can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to manage checkout fees.', 'checkout-fee-manager' ) );
		}
		include CFM_PLUGIN_DIR . 'templates/admin/templates.php';
	}

	/**
	 * Settings page.
	 */
	public function render_settings_page() {
		if ( ! CFM_Capabilities::can_manage() ) {
			wp_die( esc_html__( 'You do not have permission to manage checkout fees.', 'checkout-fee-manager' ) );
		}
		include CFM_PLUGIN_DIR . 'templates/admin/settings.php';
	}
}
