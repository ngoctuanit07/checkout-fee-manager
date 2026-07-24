<?php
/**
 * Admin AJAX / form handlers for rules CRUD.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Admin_Rules
 */
class CFM_Admin_Rules {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_post_cfm_save_rule', array( $this, 'handle_save' ) );
		add_action( 'admin_post_cfm_delete_rule', array( $this, 'handle_delete' ) );
		add_action( 'admin_post_cfm_duplicate_rule', array( $this, 'handle_duplicate' ) );
		add_action( 'admin_post_cfm_toggle_rule', array( $this, 'handle_toggle' ) );
		add_action( 'admin_post_cfm_bulk_rules', array( $this, 'handle_bulk' ) );
		add_action( 'admin_post_cfm_install_template', array( $this, 'handle_install_template' ) );
		add_action( 'admin_post_cfm_load_demo_data', array( $this, 'handle_load_demo_data' ) );
		add_action( 'admin_post_cfm_remove_demo_data', array( $this, 'handle_remove_demo_data' ) );
		add_action( 'wp_ajax_cfm_save_rule_ajax', array( $this, 'ajax_save' ) );
	}

	/**
	 * Verify nonce and capability.
	 *
	 * @param string $nonce_action Nonce action.
	 */
	private function authorize( $nonce_action = 'cfm_admin' ) {
		if ( ! CFM_Capabilities::can_manage() ) {
			wp_die( esc_html__( 'Permission denied.', 'checkout-fee-manager' ) );
		}
		check_admin_referer( $nonce_action );
	}

	/**
	 * Sanitize and build rule data from POST.
	 *
	 * @return array
	 */
	private function rule_from_request() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';

		$conditions_raw = isset( $_POST['conditions_json'] ) ? wp_unslash( $_POST['conditions_json'] ) : '[]';
		$conditions     = json_decode( $conditions_raw, true );
		if ( ! is_array( $conditions ) ) {
			$conditions = array();
		}
		$conditions = $this->sanitize_conditions( $conditions );

		$calc_raw = isset( $_POST['calculation_data_json'] ) ? wp_unslash( $_POST['calculation_data_json'] ) : '{}';
		$calc     = json_decode( $calc_raw, true );
		if ( ! is_array( $calc ) ) {
			$calc = array();
		}

		$optional_raw = isset( $_POST['optional_data_json'] ) ? wp_unslash( $_POST['optional_data_json'] ) : '{}';
		$optional     = json_decode( $optional_raw, true );
		if ( ! is_array( $optional ) ) {
			$optional = array();
		}
		// Prefer explicit form fields (work without JS).
		if ( isset( $_POST['optional_ui_type'] ) ) {
			$optional['ui_type'] = sanitize_key( wp_unslash( $_POST['optional_ui_type'] ) );
		}
		if ( isset( $_POST['optional_label'] ) ) {
			$optional['label'] = sanitize_text_field( wp_unslash( $_POST['optional_label'] ) );
		}
		if ( isset( $_POST['optional_group'] ) ) {
			$optional['group'] = sanitize_key( wp_unslash( $_POST['optional_group'] ) );
		}
		$optional['default'] = ! empty( $_POST['optional_default'] );
		if ( isset( $_POST['description'] ) && empty( $optional['description'] ) ) {
			$optional['description'] = sanitize_text_field( wp_unslash( $_POST['description'] ) );
		}
		if ( isset( $optional['label'] ) ) {
			$optional['label'] = sanitize_text_field( $optional['label'] );
		}
		if ( isset( $optional['description'] ) ) {
			$optional['description'] = sanitize_text_field( $optional['description'] );
		}
		if ( isset( $optional['ui_type'] ) ) {
			$optional['ui_type'] = sanitize_key( $optional['ui_type'] );
		}
		if ( isset( $optional['group'] ) ) {
			$optional['group'] = sanitize_key( $optional['group'] );
		}

		$schedule = array(
			'start_date' => isset( $_POST['schedule_start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_start_date'] ) ) : '',
			'end_date'   => isset( $_POST['schedule_end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_end_date'] ) ) : '',
			'start_time' => isset( $_POST['schedule_start_time'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_start_time'] ) ) : '',
			'end_time'   => isset( $_POST['schedule_end_time'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_end_time'] ) ) : '',
			'days'       => isset( $_POST['schedule_days'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['schedule_days'] ) ) : array(),
		);

		$visibility = isset( $_POST['visibility'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['visibility'] ) ) : array( 'checkout', 'cart', 'admin_order', 'email' );

		$messages = array(
			'checkout' => isset( $_POST['message_checkout'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message_checkout'] ) ) : '',
			'tooltip'  => isset( $_POST['message_tooltip'] ) ? sanitize_text_field( wp_unslash( $_POST['message_tooltip'] ) ) : '',
			'type'     => isset( $_POST['message_type'] ) ? sanitize_key( wp_unslash( $_POST['message_type'] ) ) : 'notice',
		);

		$meta = array();
		if ( ! empty( $_POST['waive_rule_slugs'] ) ) {
			$meta['waive_rule_slugs'] = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_POST['waive_rule_slugs'] ) ) ) ) ) );
		}
		if ( ! empty( $_POST['waive_rule_ids'] ) ) {
			$meta['waive_rule_ids'] = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['waive_rule_ids'] ) ) ) ) );
		}
		if ( ! empty( $_POST['waive_all'] ) ) {
			$meta['waive_all'] = 1;
		}
		if ( isset( $_POST['progress_threshold'] ) && '' !== $_POST['progress_threshold'] ) {
			$meta['progress_threshold'] = (float) wc_format_decimal( wp_unslash( $_POST['progress_threshold'] ) );
		}
		if ( ! empty( $_POST['progress_fee_name'] ) ) {
			$meta['progress_fee_name'] = sanitize_text_field( wp_unslash( $_POST['progress_fee_name'] ) );
		}

		// Tiers from form fields if not in JSON.
		if ( empty( $calc['tiers'] ) && ! empty( $_POST['tier_min'] ) && is_array( $_POST['tier_min'] ) ) {
			$tiers = array();
			$mins  = array_map( 'sanitize_text_field', wp_unslash( $_POST['tier_min'] ) );
			$maxs  = isset( $_POST['tier_max'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['tier_max'] ) ) : array();
			$amts  = isset( $_POST['tier_amount'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['tier_amount'] ) ) : array();
			$types = isset( $_POST['tier_type'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['tier_type'] ) ) : array();
			foreach ( $mins as $i => $min ) {
				$tiers[] = array(
					'min'    => $min,
					'max'    => isset( $maxs[ $i ] ) ? $maxs[ $i ] : '',
					'amount' => isset( $amts[ $i ] ) ? $amts[ $i ] : 0,
					'type'   => isset( $types[ $i ] ) ? $types[ $i ] : 'fixed',
				);
			}
			$calc['tiers'] = $tiers;
		}
		if ( ! empty( $_POST['tier_basis'] ) ) {
			$calc['tier_basis'] = sanitize_key( wp_unslash( $_POST['tier_basis'] ) );
		}
		if ( ! empty( $_POST['formula'] ) ) {
			$calc['formula'] = sanitize_text_field( wp_unslash( $_POST['formula'] ) );
		}
		if ( ! empty( $_POST['every_n'] ) ) {
			$calc['every_n'] = absint( $_POST['every_n'] );
		}
		if ( ! empty( $_POST['apply_per'] ) ) {
			$calc['apply_per'] = sanitize_key( wp_unslash( $_POST['apply_per'] ) );
		}
		if ( ! empty( $_POST['category_ids'] ) ) {
			$calc['category_ids'] = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['category_ids'] ) ) ) ) );
		}
		if ( ! empty( $_POST['product_ids'] ) ) {
			$calc['product_ids'] = array_filter( array_map( 'absint', explode( ',', sanitize_text_field( wp_unslash( $_POST['product_ids'] ) ) ) ) );
		}

		$min_fee = isset( $_POST['min_fee'] ) && '' !== $_POST['min_fee'] ? wc_format_decimal( wp_unslash( $_POST['min_fee'] ) ) : null;
		$max_fee = isset( $_POST['max_fee'] ) && '' !== $_POST['max_fee'] ? wc_format_decimal( wp_unslash( $_POST['max_fee'] ) ) : null;
		$fee_cap = isset( $_POST['fee_cap'] ) && '' !== $_POST['fee_cap'] ? wc_format_decimal( wp_unslash( $_POST['fee_cap'] ) ) : null;

		$data = array(
			'id'               => isset( $_POST['rule_id'] ) ? absint( $_POST['rule_id'] ) : 0,
			'name'             => $name,
			'slug'             => isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '',
			'description'      => isset( $_POST['description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['description'] ) ) : '',
			'status'           => isset( $_POST['status'] ) && 'enabled' === $_POST['status'] ? 'enabled' : 'disabled',
			'fee_type'         => isset( $_POST['fee_type'] ) ? sanitize_key( wp_unslash( $_POST['fee_type'] ) ) : 'fixed',
			'fee_amount'       => isset( $_POST['fee_amount'] ) ? wc_format_decimal( wp_unslash( $_POST['fee_amount'] ) ) : 0,
			'fee_amount_type'  => isset( $_POST['fee_type'] ) && 'percentage' === $_POST['fee_type'] ? 'percentage' : 'fixed',
			'percentage_base'  => isset( $_POST['percentage_base'] ) ? sanitize_key( wp_unslash( $_POST['percentage_base'] ) ) : 'subtotal',
			'min_fee'          => $min_fee,
			'max_fee'          => $max_fee,
			'fee_cap'          => $fee_cap,
			'taxable'          => ! empty( $_POST['taxable'] ) ? 1 : 0,
			'tax_class'        => isset( $_POST['tax_class'] ) ? sanitize_text_field( wp_unslash( $_POST['tax_class'] ) ) : '',
			'priority'         => isset( $_POST['priority'] ) ? absint( $_POST['priority'] ) : 10,
			'conditions'       => $conditions,
			'condition_logic'  => isset( $_POST['condition_logic'] ) && 'or' === $_POST['condition_logic'] ? 'or' : 'and',
			'calculation_data' => $calc,
			'optional_data'    => $optional,
			'schedule_data'    => $schedule,
			'visibility'       => $visibility,
			'messages'         => $messages,
			'is_optional'      => ! empty( $_POST['is_optional'] ) ? 1 : 0,
			'is_waiver'        => ! empty( $_POST['is_waiver'] ) ? 1 : 0,
			'is_discount'      => ! empty( $_POST['is_discount'] ) ? 1 : 0,
			'apply_mode'       => isset( $_POST['apply_mode'] ) ? sanitize_key( wp_unslash( $_POST['apply_mode'] ) ) : 'add',
			'meta'             => $meta,
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		return $data;
	}

	/**
	 * Sanitize conditions tree.
	 *
	 * @param array $conditions Conditions.
	 * @return array
	 */
	private function sanitize_conditions( array $conditions ) {
		$out = array();
		foreach ( $conditions as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			if ( isset( $c['conditions'] ) && is_array( $c['conditions'] ) ) {
				$out[] = array(
					'logic'      => isset( $c['logic'] ) && 'or' === $c['logic'] ? 'or' : 'and',
					'conditions' => $this->sanitize_conditions( $c['conditions'] ),
				);
				continue;
			}
			$item = array(
				'field'    => isset( $c['field'] ) ? sanitize_key( $c['field'] ) : '',
				'operator' => isset( $c['operator'] ) ? sanitize_key( $c['operator'] ) : 'equals',
			);
			if ( isset( $c['value'] ) ) {
				if ( is_array( $c['value'] ) ) {
					$item['value'] = array_map( 'sanitize_text_field', $c['value'] );
				} else {
					$item['value'] = sanitize_text_field( (string) $c['value'] );
				}
			}
			if ( isset( $c['value2'] ) ) {
				$item['value2'] = sanitize_text_field( (string) $c['value2'] );
			}
			if ( isset( $c['key'] ) ) {
				$item['key'] = sanitize_key( $c['key'] );
			}
			if ( $item['field'] ) {
				$out[] = $item;
			}
		}
		return $out;
	}

	/**
	 * Handle save form.
	 */
	public function handle_save() {
		$this->authorize( 'cfm_save_rule' );
		$data   = $this->rule_from_request();
		$result = cfm()->rules->save( $data );

		if ( is_wp_error( $result ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page'    => 'cfm-rule-edit',
						'rule_id' => isset( $data['id'] ) ? $data['id'] : 0,
						'error'   => rawurlencode( $result->get_error_message() ),
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'cfm-rule-edit',
					'rule_id' => $result,
					'updated' => 1,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * AJAX save.
	 */
	public function ajax_save() {
		check_ajax_referer( 'cfm_admin', 'nonce' );
		if ( ! CFM_Capabilities::can_manage() ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}
		$data   = $this->rule_from_request();
		$result = cfm()->rules->save( $data );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( array( 'id' => $result, 'message' => __( 'Rule saved.', 'checkout-fee-manager' ) ) );
	}

	/**
	 * Delete rule.
	 */
	public function handle_delete() {
		$this->authorize( 'cfm_delete_rule' );
		$id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $id ) {
			cfm()->rules->delete( $id );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=cfm-rules&deleted=1' ) );
		exit;
	}

	/**
	 * Duplicate rule.
	 */
	public function handle_duplicate() {
		$this->authorize( 'cfm_duplicate_rule' );
		$id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$new_id = $id ? cfm()->rules->duplicate( $id ) : 0;
		if ( is_wp_error( $new_id ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=cfm-rules&error=' . rawurlencode( $new_id->get_error_message() ) ) );
			exit;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=cfm-rule-edit&rule_id=' . absint( $new_id ) ) );
		exit;
	}

	/**
	 * Toggle status.
	 */
	public function handle_toggle() {
		$this->authorize( 'cfm_toggle_rule' );
		$id = isset( $_GET['rule_id'] ) ? absint( $_GET['rule_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$rule = $id ? cfm()->rules->find( $id ) : null;
		if ( $rule ) {
			$data = $rule->to_array();
			$data['status'] = 'enabled' === $rule->status ? 'disabled' : 'enabled';
			cfm()->rules->save( $data );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=cfm-rules&toggled=1' ) );
		exit;
	}

	/**
	 * Bulk actions.
	 */
	public function handle_bulk() {
		$this->authorize( 'cfm_bulk_rules' );
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$action = isset( $_POST['bulk_action'] ) ? sanitize_key( wp_unslash( $_POST['bulk_action'] ) ) : '';
		$ids    = isset( $_POST['rule_ids'] ) ? array_map( 'absint', (array) $_POST['rule_ids'] ) : array();
		// phpcs:enable
		foreach ( $ids as $id ) {
			$rule = cfm()->rules->find( $id );
			if ( ! $rule ) {
				continue;
			}
			if ( 'delete' === $action ) {
				cfm()->rules->delete( $id );
			} elseif ( 'enable' === $action || 'disable' === $action ) {
				$data = $rule->to_array();
				$data['status'] = 'enable' === $action ? 'enabled' : 'disabled';
				cfm()->rules->save( $data );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=cfm-rules&bulk=1' ) );
		exit;
	}

	/**
	 * Install template as new rule.
	 */
	public function handle_install_template() {
		$this->authorize( 'cfm_install_template' );
		$key = isset( $_GET['template'] ) ? sanitize_key( wp_unslash( $_GET['template'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tpl = CFM_Templates::get( $key );
		if ( ! $tpl ) {
			wp_safe_redirect( admin_url( 'admin.php?page=cfm-templates&error=1' ) );
			exit;
		}
		$data = array_merge(
			array(
				'status'   => 'disabled',
				'priority' => 10,
				'taxable'  => 0,
			),
			$tpl
		);
		$data['template_key'] = $key;
		$data['id']           = 0;
		$result = cfm()->rules->save( $data );
		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=cfm-templates&error=' . rawurlencode( $result->get_error_message() ) ) );
			exit;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=cfm-rule-edit&rule_id=' . absint( $result ) ) );
		exit;
	}

	/**
	 * Load demo fee rules and sample analytics.
	 */
	public function handle_load_demo_data() {
		$this->authorize( 'cfm_load_demo_data' );

		// Allow re-seeding analytics if requested.
		$with_analytics = empty( $_GET['no_analytics'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $with_analytics ) {
			// Reset analytics flag so sample stats can be inserted again when missing demo logs.
			delete_option( 'cfm_demo_analytics_seeded' );
		}

		$result = CFM_Demo_Data::seed(
			array(
				'force'         => true,
				'analytics'     => $with_analytics,
				'only_if_empty' => false,
			)
		);

		$redirect = add_query_arg(
			array(
				'page'          => 'cfm-rules',
				'demo_loaded'   => 1,
				'demo_created'  => (int) $result['created'],
				'demo_skipped'  => (int) $result['skipped'],
				'demo_analytics'=> (int) $result['analytics'],
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Remove demo fee rules and sample analytics.
	 */
	public function handle_remove_demo_data() {
		$this->authorize( 'cfm_remove_demo_data' );
		$result = CFM_Demo_Data::remove();
		$redirect = add_query_arg(
			array(
				'page'              => 'cfm-rules',
				'demo_removed'      => 1,
				'demo_rules_deleted'=> (int) $result['rules_deleted'],
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}
}
