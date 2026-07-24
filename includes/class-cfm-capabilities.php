<?php
/**
 * Capabilities and permissions.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Capabilities
 */
class CFM_Capabilities {

	const MANAGE  = 'cfm_manage_fees';
	const VIEW    = 'cfm_view_analytics';
	const SIMULATE = 'cfm_simulate_fees';

	/**
	 * Register capability checks / filters.
	 */
	public static function register() {
		// Caps added on activation; ensure shop managers have them after role updates.
		add_filter( 'woocommerce_shop_manager_editable_roles', array( __CLASS__, 'shop_manager_roles' ) );
	}

	/**
	 * Add caps to admin & shop_manager.
	 */
	public static function add_caps() {
		$roles = array( 'administrator', 'shop_manager' );
		$caps  = array( self::MANAGE, self::VIEW, self::SIMULATE );

		foreach ( $roles as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}
			foreach ( $caps as $cap ) {
				$role->add_cap( $cap );
			}
		}
	}

	/**
	 * Remove caps.
	 */
	public static function remove_caps() {
		$roles = array( 'administrator', 'shop_manager' );
		$caps  = array( self::MANAGE, self::VIEW, self::SIMULATE );

		foreach ( $roles as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}
			foreach ( $caps as $cap ) {
				$role->remove_cap( $cap );
			}
		}
	}

	/**
	 * Whether current user can manage fee rules.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( self::MANAGE ) || current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Whether current user can view analytics.
	 *
	 * @return bool
	 */
	public static function can_view_analytics() {
		return current_user_can( self::VIEW ) || current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Whether current user can use simulator.
	 *
	 * @return bool
	 */
	public static function can_simulate() {
		return current_user_can( self::SIMULATE ) || current_user_can( 'manage_woocommerce' );
	}

	/**
	 * Filter for shop manager editable roles (pass-through).
	 *
	 * @param array $roles Roles.
	 * @return array
	 */
	public static function shop_manager_roles( $roles ) {
		return $roles;
	}
}
