<?php
/**
 * REST API endpoints.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_REST_API
 */
class CFM_REST_API {

	const NS = 'cfm/v1';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register routes.
	 */
	public function register_routes() {
		register_rest_route(
			self::NS,
			'/rules',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_rules' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_rule' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/rules/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_rule' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_rule' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_rule' ),
					'permission_callback' => array( $this, 'can_manage' ),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/fees',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'current_fees' ),
					'permission_callback' => '__return_true',
				),
			)
		);

		register_rest_route(
			self::NS,
			'/simulate',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'simulate' ),
					'permission_callback' => array( $this, 'can_simulate' ),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/analytics',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'analytics' ),
					'permission_callback' => array( $this, 'can_view' ),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/optional-fees',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'optional_fees' ),
					'permission_callback' => '__return_true',
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'set_optional_fees' ),
					'permission_callback' => '__return_true',
				),
			)
		);
	}

	/**
	 * Permission: manage.
	 *
	 * @return bool
	 */
	public function can_manage() {
		return CFM_Capabilities::can_manage();
	}

	/**
	 * Permission: simulate.
	 *
	 * @return bool
	 */
	public function can_simulate() {
		return CFM_Capabilities::can_simulate();
	}

	/**
	 * Permission: analytics.
	 *
	 * @return bool
	 */
	public function can_view() {
		return CFM_Capabilities::can_view_analytics();
	}

	/**
	 * List rules.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function list_rules( $request ) {
		$rules = cfm()->rules->all(
			array(
				'status' => $request->get_param( 'status' ) ? sanitize_key( $request->get_param( 'status' ) ) : '',
			)
		);
		$data = array();
		foreach ( $rules as $rule ) {
			$data[] = $rule->to_array();
		}
		return rest_ensure_response( $data );
	}

	/**
	 * Get rule.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_rule( $request ) {
		$rule = cfm()->rules->find( (int) $request['id'] );
		if ( ! $rule ) {
			return new WP_Error( 'cfm_not_found', __( 'Rule not found.', 'checkout-fee-manager' ), array( 'status' => 404 ) );
		}
		return rest_ensure_response( $rule->to_array() );
	}

	/**
	 * Create rule.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create_rule( $request ) {
		$data = $request->get_json_params();
		if ( ! is_array( $data ) ) {
			$data = $request->get_params();
		}
		$data['id'] = 0;
		$result     = cfm()->rules->save( $data );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$rule = cfm()->rules->find( $result );
		return rest_ensure_response( $rule ? $rule->to_array() : array( 'id' => $result ) );
	}

	/**
	 * Update rule.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_rule( $request ) {
		$existing = cfm()->rules->find( (int) $request['id'] );
		if ( ! $existing ) {
			return new WP_Error( 'cfm_not_found', __( 'Rule not found.', 'checkout-fee-manager' ), array( 'status' => 404 ) );
		}
		$data = $request->get_json_params();
		if ( ! is_array( $data ) ) {
			$data = $request->get_params();
		}
		$merged       = array_merge( $existing->to_array(), $data );
		$merged['id'] = (int) $request['id'];
		$result       = cfm()->rules->save( $merged );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$rule = cfm()->rules->find( $result );
		return rest_ensure_response( $rule->to_array() );
	}

	/**
	 * Delete rule.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete_rule( $request ) {
		$id = (int) $request['id'];
		if ( ! cfm()->rules->find( $id ) ) {
			return new WP_Error( 'cfm_not_found', __( 'Rule not found.', 'checkout-fee-manager' ), array( 'status' => 404 ) );
		}
		cfm()->rules->delete( $id );
		return rest_ensure_response( array( 'deleted' => true, 'id' => $id ) );
	}

	/**
	 * Current cart fees (public).
	 *
	 * @return WP_REST_Response
	 */
	public function current_fees() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return rest_ensure_response( array( 'fees' => array(), 'total' => 0 ) );
		}
		$context = CFM_Context::from_cart();
		$result  = cfm()->applier->matcher()->match( $context );
		$total   = 0;
		$fees    = array();
		foreach ( $result['fees'] as $fee ) {
			$total += (float) $fee['amount'];
			$fees[] = array(
				'rule_id' => $fee['rule_id'],
				'name'    => $fee['name'],
				'amount'  => $fee['amount'],
			);
		}
		return rest_ensure_response(
			array(
				'fees'     => $fees,
				'total'    => $total,
				'progress' => cfm()->applier->matcher()->get_progress( $context ),
			)
		);
	}

	/**
	 * Simulate.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function simulate( $request ) {
		$input   = $request->get_json_params();
		$context = CFM_Context::from_simulator( is_array( $input ) ? $input : array() );
		$result  = cfm()->applier->matcher()->match( $context );
		return rest_ensure_response( $result );
	}

	/**
	 * Analytics.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function analytics( $request ) {
		$from = $request->get_param( 'from' ) ? sanitize_text_field( $request->get_param( 'from' ) ) : gmdate( 'Y-m-d', strtotime( '-30 days' ) );
		$to   = $request->get_param( 'to' ) ? sanitize_text_field( $request->get_param( 'to' ) ) : gmdate( 'Y-m-d' );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $from ) ) {
			$from = gmdate( 'Y-m-d', strtotime( '-30 days' ) );
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $to ) ) {
			$to = gmdate( 'Y-m-d' );
		}
		return rest_ensure_response( CFM_Fee_Log::get_analytics( $from, $to ) );
	}

	/**
	 * Available optional fees.
	 *
	 * @return WP_REST_Response
	 */
	public function optional_fees() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return rest_ensure_response( array() );
		}
		$context = CFM_Context::from_cart();
		return rest_ensure_response( cfm()->applier->matcher()->get_available_optional( $context ) );
	}

	/**
	 * Set optional fee selections (session).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function set_optional_fees( $request ) {
		if ( ! WC()->session ) {
			return new WP_Error( 'cfm_no_session', __( 'No session available.', 'checkout-fee-manager' ), array( 'status' => 400 ) );
		}
		$params = $request->get_json_params();
		$selected = array();
		if ( isset( $params['selected'] ) && is_array( $params['selected'] ) ) {
			foreach ( $params['selected'] as $k => $v ) {
				$selected[ sanitize_key( $k ) ] = sanitize_text_field( (string) $v );
			}
		}
		WC()->session->set( 'cfm_optional_fees', $selected );
		if ( WC()->cart ) {
			WC()->cart->calculate_totals();
		}
		return rest_ensure_response( array( 'ok' => true, 'selected' => $selected ) );
	}
}
