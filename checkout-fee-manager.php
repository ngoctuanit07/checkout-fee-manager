<?php
/**
 * Plugin Name:       Jacklabs Checkout Fee Manager for WooCommerce
 * Plugin URI:        https://jacklabs.io/checkout-fee-manager
 * Description:       Conditional fees, payment surcharges, smart rules & checkout cost automation for WooCommerce.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Jacklabs
 * Author URI:        https://jacklabs.io
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       checkout-fee-manager
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

define( 'CFM_VERSION', '1.0.0' );
define( 'CFM_PLUGIN_FILE', __FILE__ );
define( 'CFM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CFM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CFM_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'CFM_DB_VERSION', '1.0.0' );

/**
 * Check WooCommerce dependency before boot.
 */
function cfm_check_woocommerce() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'cfm_woocommerce_missing_notice' );
		return false;
	}
	return true;
}

/**
 * Admin notice when WooCommerce is missing.
 */
function cfm_woocommerce_missing_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p>';
	echo esc_html__( 'Jacklabs Checkout Fee Manager requires WooCommerce to be installed and active.', 'checkout-fee-manager' );
	echo '</p></div>';
}

/**
 * Autoload CFM classes.
 *
 * @param string $class Class name.
 */
function cfm_autoload( $class ) {
	if ( 0 !== strpos( $class, 'CFM_' ) ) {
		return;
	}

	$map = array(
		'CFM_Plugin'            => 'includes/class-cfm-plugin.php',
		'CFM_Installer'         => 'includes/class-cfm-installer.php',
		'CFM_Capabilities'      => 'includes/class-cfm-capabilities.php',
		'CFM_DB'                => 'includes/Database/class-cfm-db.php',
		'CFM_Schema'            => 'includes/Database/class-cfm-schema.php',
		'CFM_Rule'              => 'includes/Models/class-cfm-rule.php',
		'CFM_Rule_Repository'   => 'includes/Models/class-cfm-rule-repository.php',
		'CFM_Fee_Log'           => 'includes/Models/class-cfm-fee-log.php',
		'CFM_Context'           => 'includes/Engine/class-cfm-context.php',
		'CFM_Conditions'        => 'includes/Engine/class-cfm-conditions.php',
		'CFM_Calculator'        => 'includes/Engine/class-cfm-calculator.php',
		'CFM_Rule_Matcher'      => 'includes/Engine/class-cfm-rule-matcher.php',
		'CFM_Fee_Applier'       => 'includes/Engine/class-cfm-fee-applier.php',
		'CFM_Formula'           => 'includes/Engine/class-cfm-formula.php',
		'CFM_Conflict_Detector' => 'includes/Engine/class-cfm-conflict-detector.php',
		'CFM_Admin'             => 'includes/Admin/class-cfm-admin.php',
		'CFM_Admin_Rules'       => 'includes/Admin/class-cfm-admin-rules.php',
		'CFM_Admin_Simulator'   => 'includes/Admin/class-cfm-admin-simulator.php',
		'CFM_Admin_Analytics'   => 'includes/Admin/class-cfm-admin-analytics.php',
		'CFM_Admin_Settings'    => 'includes/Admin/class-cfm-admin-settings.php',
		'CFM_Admin_Import_Export' => 'includes/Admin/class-cfm-admin-import-export.php',
		'CFM_Checkout'          => 'includes/Frontend/class-cfm-checkout.php',
		'CFM_Optional_Fees'     => 'includes/Frontend/class-cfm-optional-fees.php',
		'CFM_Messages'          => 'includes/Frontend/class-cfm-messages.php',
		'CFM_Blocks'            => 'includes/Blocks/class-cfm-blocks.php',
		'CFM_REST_API'          => 'includes/API/class-cfm-rest-api.php',
		'CFM_Webhooks'          => 'includes/API/class-cfm-webhooks.php',
		'CFM_HPOS'              => 'includes/Compatibility/class-cfm-hpos.php',
		'CFM_Multilang'         => 'includes/Compatibility/class-cfm-multilang.php',
		'CFM_Order_Admin'       => 'includes/Admin/class-cfm-order-admin.php',
		'CFM_Templates'         => 'includes/class-cfm-templates.php',
		'CFM_Demo_Data'         => 'includes/class-cfm-demo-data.php',
	);

	if ( isset( $map[ $class ] ) ) {
		$file = CFM_PLUGIN_DIR . $map[ $class ];
		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
}

spl_autoload_register( 'cfm_autoload' );

/**
 * Activation hook.
 */
function cfm_activate() {
	require_once CFM_PLUGIN_DIR . 'includes/class-cfm-installer.php';
	CFM_Installer::activate();
}
register_activation_hook( __FILE__, 'cfm_activate' );

/**
 * Deactivation hook.
 */
function cfm_deactivate() {
	require_once CFM_PLUGIN_DIR . 'includes/class-cfm-installer.php';
	CFM_Installer::deactivate();
}
register_deactivation_hook( __FILE__, 'cfm_deactivate' );

/**
 * Bootstrap plugin after plugins loaded.
 */
function cfm_init() {
	load_plugin_textdomain( 'checkout-fee-manager', false, dirname( CFM_PLUGIN_BASENAME ) . '/languages' );

	if ( ! cfm_check_woocommerce() ) {
		return;
	}

	CFM_Plugin::instance()->init();
}
add_action( 'plugins_loaded', 'cfm_init', 20 );

/**
 * Declare HPOS compatibility early.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

/**
 * Helper: get plugin instance.
 *
 * @return CFM_Plugin
 */
function cfm() {
	return CFM_Plugin::instance();
}
