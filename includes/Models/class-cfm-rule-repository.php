<?php
/**
 * Rule repository (CRUD).
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Rule_Repository
 */
class CFM_Rule_Repository {

	/**
	 * Cache of enabled rules for request.
	 *
	 * @var CFM_Rule[]|null
	 */
	private $enabled_cache = null;

	/**
	 * Get table name.
	 *
	 * @return string
	 */
	private function table() {
		return CFM_DB::rules_table();
	}

	/**
	 * Find by ID.
	 *
	 * @param int $id Rule ID.
	 * @return CFM_Rule|null
	 */
	public function find( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table()} WHERE id = %d", absint( $id ) ), ARRAY_A );
		return $row ? new CFM_Rule( $row ) : null;
	}

	/**
	 * Find by slug.
	 *
	 * @param string $slug Slug.
	 * @return CFM_Rule|null
	 */
	public function find_by_slug( $slug ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table()} WHERE slug = %s", sanitize_title( $slug ) ), ARRAY_A );
		return $row ? new CFM_Rule( $row ) : null;
	}

	/**
	 * Get all rules.
	 *
	 * @param array $args Query args.
	 * @return CFM_Rule[]
	 */
	public function all( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'status'     => '',
			'is_optional'=> null,
			'search'     => '',
			'orderby'    => 'priority',
			'order'      => 'ASC',
			'limit'      => 0,
			'offset'     => 0,
		);
		$args = wp_parse_args( $args, $defaults );

		$where  = array( '1=1' );
		$values = array();

		if ( $args['status'] ) {
			$where[]  = 'status = %s';
			$values[] = $args['status'];
		}
		if ( null !== $args['is_optional'] ) {
			$where[]  = 'is_optional = %d';
			$values[] = (int) $args['is_optional'];
		}
		if ( $args['search'] ) {
			$where[]  = '(name LIKE %s OR description LIKE %s OR slug LIKE %s)';
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$values[] = $like;
			$values[] = $like;
			$values[] = $like;
		}

		$allowed_orderby = array( 'priority', 'name', 'id', 'status', 'fee_type', 'updated_at', 'created_at' );
		$orderby         = in_array( $args['orderby'], $allowed_orderby, true ) ? $args['orderby'] : 'priority';
		$order           = 'DESC' === strtoupper( $args['order'] ) ? 'DESC' : 'ASC';

		$sql = 'SELECT * FROM ' . $this->table() . ' WHERE ' . implode( ' AND ', $where ) . " ORDER BY {$orderby} {$order}, id ASC";

		if ( $args['limit'] > 0 ) {
			$sql     .= ' LIMIT %d OFFSET %d';
			$values[] = absint( $args['limit'] );
			$values[] = absint( $args['offset'] );
		}

		if ( ! empty( $values ) ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql = $wpdb->prepare( $sql, $values );
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = $wpdb->get_results( $sql, ARRAY_A );
		$out  = array();
		if ( $rows ) {
			foreach ( $rows as $row ) {
				$out[] = new CFM_Rule( $row );
			}
		}
		return $out;
	}

	/**
	 * Count rules.
	 *
	 * @param array $args Args.
	 * @return int
	 */
	public function count( $args = array() ) {
		global $wpdb;
		$where  = array( '1=1' );
		$values = array();
		if ( ! empty( $args['status'] ) ) {
			$where[]  = 'status = %s';
			$values[] = $args['status'];
		}
		$sql = 'SELECT COUNT(*) FROM ' . $this->table() . ' WHERE ' . implode( ' AND ', $where );
		if ( $values ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$sql = $wpdb->prepare( $sql, $values );
		}
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * Enabled rules (cached per request), ordered by priority.
	 *
	 * @param bool $force_refresh Force DB reload.
	 * @return CFM_Rule[]
	 */
	public function get_enabled( $force_refresh = false ) {
		if ( null !== $this->enabled_cache && ! $force_refresh ) {
			return $this->enabled_cache;
		}
		$this->enabled_cache = $this->all(
			array(
				'status'  => 'enabled',
				'orderby' => 'priority',
				'order'   => 'ASC',
			)
		);
		return $this->enabled_cache;
	}

	/**
	 * Clear cache.
	 */
	public function clear_cache() {
		$this->enabled_cache = null;
	}

	/**
	 * Sanitize rule payload (REST, import, form) before persistence.
	 *
	 * @param array $data Raw rule data.
	 * @return array
	 */
	public function sanitize_rule_data( array $data ) {
		$fee_types = array_keys( CFM_Schema::fee_types() );
		$pct_bases = array_keys( CFM_Schema::percentage_bases() );

		$out = array(
			'id'               => isset( $data['id'] ) ? absint( $data['id'] ) : 0,
			'name'             => isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '',
			'slug'             => isset( $data['slug'] ) ? sanitize_title( $data['slug'] ) : '',
			'description'      => isset( $data['description'] ) ? sanitize_textarea_field( $data['description'] ) : '',
			'status'           => ( isset( $data['status'] ) && 'enabled' === $data['status'] ) ? 'enabled' : 'disabled',
			'fee_type'         => ( isset( $data['fee_type'] ) && in_array( $data['fee_type'], $fee_types, true ) ) ? $data['fee_type'] : 'fixed',
			'fee_amount'       => isset( $data['fee_amount'] ) ? wc_format_decimal( $data['fee_amount'] ) : 0,
			'fee_amount_type'  => ( isset( $data['fee_amount_type'] ) && 'percentage' === $data['fee_amount_type'] ) ? 'percentage' : 'fixed',
			'percentage_base'  => ( isset( $data['percentage_base'] ) && in_array( $data['percentage_base'], $pct_bases, true ) ) ? $data['percentage_base'] : 'subtotal',
			'min_fee'          => ( isset( $data['min_fee'] ) && '' !== $data['min_fee'] && null !== $data['min_fee'] ) ? wc_format_decimal( $data['min_fee'] ) : null,
			'max_fee'          => ( isset( $data['max_fee'] ) && '' !== $data['max_fee'] && null !== $data['max_fee'] ) ? wc_format_decimal( $data['max_fee'] ) : null,
			'fee_cap'          => ( isset( $data['fee_cap'] ) && '' !== $data['fee_cap'] && null !== $data['fee_cap'] ) ? wc_format_decimal( $data['fee_cap'] ) : null,
			'taxable'          => ! empty( $data['taxable'] ) ? 1 : 0,
			'tax_class'        => isset( $data['tax_class'] ) ? sanitize_text_field( $data['tax_class'] ) : '',
			'priority'         => isset( $data['priority'] ) ? absint( $data['priority'] ) : 10,
			'conditions'       => $this->sanitize_conditions( isset( $data['conditions'] ) && is_array( $data['conditions'] ) ? $data['conditions'] : array() ),
			'condition_logic'  => ( isset( $data['condition_logic'] ) && 'or' === $data['condition_logic'] ) ? 'or' : 'and',
			'calculation_data' => $this->sanitize_calculation_data( isset( $data['calculation_data'] ) && is_array( $data['calculation_data'] ) ? $data['calculation_data'] : array() ),
			'optional_data'    => $this->sanitize_optional_data( isset( $data['optional_data'] ) && is_array( $data['optional_data'] ) ? $data['optional_data'] : array() ),
			'schedule_data'    => $this->sanitize_schedule_data( isset( $data['schedule_data'] ) && is_array( $data['schedule_data'] ) ? $data['schedule_data'] : array() ),
			'visibility'       => $this->sanitize_visibility( isset( $data['visibility'] ) ? $data['visibility'] : array( 'checkout', 'cart', 'admin_order', 'email' ) ),
			'messages'         => $this->sanitize_messages( isset( $data['messages'] ) && is_array( $data['messages'] ) ? $data['messages'] : array() ),
			'template_key'     => isset( $data['template_key'] ) ? sanitize_key( $data['template_key'] ) : '',
			'is_optional'      => ! empty( $data['is_optional'] ) ? 1 : 0,
			'is_waiver'        => ! empty( $data['is_waiver'] ) ? 1 : 0,
			'is_discount'      => ! empty( $data['is_discount'] ) ? 1 : 0,
			'apply_mode'       => ( isset( $data['apply_mode'] ) && in_array( $data['apply_mode'], array( 'add', 'replace', 'max', 'min' ), true ) ) ? $data['apply_mode'] : 'add',
			'meta'             => $this->sanitize_meta( isset( $data['meta'] ) && is_array( $data['meta'] ) ? $data['meta'] : array() ),
		);

		// Keep percentage amount type in sync with fee type when percentage.
		if ( 'percentage' === $out['fee_type'] ) {
			$out['fee_amount_type'] = 'percentage';
		}

		return $out;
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
					'logic'      => ( isset( $c['logic'] ) && 'or' === $c['logic'] ) ? 'or' : 'and',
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
					$item['value'] = array_map( 'sanitize_text_field', array_map( 'strval', $c['value'] ) );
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
	 * Sanitize calculation_data JSON blob.
	 *
	 * @param array $calc Calc data.
	 * @return array
	 */
	private function sanitize_calculation_data( array $calc ) {
		$out = array();
		if ( isset( $calc['formula'] ) ) {
			$out['formula'] = sanitize_text_field( $calc['formula'] );
		}
		if ( isset( $calc['every_n'] ) ) {
			$out['every_n'] = absint( $calc['every_n'] );
		}
		if ( isset( $calc['apply_per'] ) ) {
			$out['apply_per'] = sanitize_key( $calc['apply_per'] );
		}
		if ( isset( $calc['tier_basis'] ) ) {
			$allowed = array( 'subtotal', 'total', 'quantity', 'weight' );
			$out['tier_basis'] = in_array( $calc['tier_basis'], $allowed, true ) ? $calc['tier_basis'] : 'subtotal';
		}
		if ( ! empty( $calc['product_ids'] ) && is_array( $calc['product_ids'] ) ) {
			$out['product_ids'] = array_values( array_filter( array_map( 'absint', $calc['product_ids'] ) ) );
		}
		if ( ! empty( $calc['category_ids'] ) && is_array( $calc['category_ids'] ) ) {
			$out['category_ids'] = array_values( array_filter( array_map( 'absint', $calc['category_ids'] ) ) );
		}
		if ( ! empty( $calc['product_fees'] ) && is_array( $calc['product_fees'] ) ) {
			$out['product_fees'] = array();
			foreach ( $calc['product_fees'] as $pid => $fee ) {
				$out['product_fees'][ absint( $pid ) ] = wc_format_decimal( $fee );
			}
		}
		if ( ! empty( $calc['category_fees'] ) && is_array( $calc['category_fees'] ) ) {
			$out['category_fees'] = array();
			foreach ( $calc['category_fees'] as $cid => $fee ) {
				$out['category_fees'][ absint( $cid ) ] = wc_format_decimal( $fee );
			}
		}
		if ( ! empty( $calc['tiers'] ) && is_array( $calc['tiers'] ) ) {
			$out['tiers'] = array();
			foreach ( $calc['tiers'] as $tier ) {
				if ( ! is_array( $tier ) ) {
					continue;
				}
				$out['tiers'][] = array(
					'min'    => isset( $tier['min'] ) ? wc_format_decimal( $tier['min'] ) : 0,
					'max'    => ( isset( $tier['max'] ) && '' !== $tier['max'] && null !== $tier['max'] ) ? wc_format_decimal( $tier['max'] ) : '',
					'amount' => isset( $tier['amount'] ) ? wc_format_decimal( $tier['amount'] ) : 0,
					'type'   => ( isset( $tier['type'] ) && 'percentage' === $tier['type'] ) ? 'percentage' : 'fixed',
				);
			}
		}
		return $out;
	}

	/**
	 * Sanitize optional fee UI data.
	 *
	 * @param array $optional Optional data.
	 * @return array
	 */
	private function sanitize_optional_data( array $optional ) {
		$ui = isset( $optional['ui_type'] ) ? sanitize_key( $optional['ui_type'] ) : 'checkbox';
		if ( ! in_array( $ui, array( 'checkbox', 'toggle', 'radio', 'select' ), true ) ) {
			$ui = 'checkbox';
		}
		return array(
			'ui_type'     => $ui,
			'label'       => isset( $optional['label'] ) ? sanitize_text_field( $optional['label'] ) : '',
			'description' => isset( $optional['description'] ) ? sanitize_text_field( $optional['description'] ) : '',
			'group'       => isset( $optional['group'] ) ? sanitize_key( $optional['group'] ) : '',
			'default'     => ! empty( $optional['default'] ),
		);
	}

	/**
	 * Sanitize schedule window.
	 *
	 * @param array $schedule Schedule.
	 * @return array
	 */
	private function sanitize_schedule_data( array $schedule ) {
		$days = array();
		if ( ! empty( $schedule['days'] ) && is_array( $schedule['days'] ) ) {
			foreach ( $schedule['days'] as $d ) {
				$d = (string) $d;
				if ( preg_match( '/^[0-6]$/', $d ) ) {
					$days[] = $d;
				}
			}
		}
		return array(
			'start_date' => isset( $schedule['start_date'] ) ? sanitize_text_field( $schedule['start_date'] ) : '',
			'end_date'   => isset( $schedule['end_date'] ) ? sanitize_text_field( $schedule['end_date'] ) : '',
			'start_time' => isset( $schedule['start_time'] ) ? sanitize_text_field( $schedule['start_time'] ) : '',
			'end_time'   => isset( $schedule['end_time'] ) ? sanitize_text_field( $schedule['end_time'] ) : '',
			'days'       => $days,
		);
	}

	/**
	 * Sanitize visibility targets.
	 *
	 * @param mixed $visibility Visibility.
	 * @return array
	 */
	private function sanitize_visibility( $visibility ) {
		$allowed = array( 'checkout', 'cart', 'admin_order', 'email' );
		$vis     = is_array( $visibility ) ? array_map( 'sanitize_key', $visibility ) : array();
		$vis     = array_values( array_intersect( $vis, $allowed ) );
		return $vis ? $vis : $allowed;
	}

	/**
	 * Sanitize customer-facing messages.
	 *
	 * @param array $messages Messages.
	 * @return array
	 */
	private function sanitize_messages( array $messages ) {
		$type = isset( $messages['type'] ) ? sanitize_key( $messages['type'] ) : 'notice';
		if ( ! in_array( $type, array( 'notice', 'success', 'error' ), true ) ) {
			$type = 'notice';
		}
		return array(
			'checkout' => isset( $messages['checkout'] ) ? sanitize_textarea_field( $messages['checkout'] ) : '',
			'tooltip'  => isset( $messages['tooltip'] ) ? sanitize_text_field( $messages['tooltip'] ) : '',
			'type'     => $type,
		);
	}

	/**
	 * Sanitize meta (waiver / progress).
	 *
	 * @param array $meta Meta.
	 * @return array
	 */
	private function sanitize_meta( array $meta ) {
		$out = array();
		if ( ! empty( $meta['waive_rule_slugs'] ) && is_array( $meta['waive_rule_slugs'] ) ) {
			$out['waive_rule_slugs'] = array_values( array_filter( array_map( 'sanitize_title', $meta['waive_rule_slugs'] ) ) );
		}
		if ( ! empty( $meta['waive_rule_ids'] ) && is_array( $meta['waive_rule_ids'] ) ) {
			$out['waive_rule_ids'] = array_values( array_filter( array_map( 'absint', $meta['waive_rule_ids'] ) ) );
		}
		if ( ! empty( $meta['waive_all'] ) ) {
			$out['waive_all'] = 1;
		}
		if ( isset( $meta['progress_threshold'] ) && '' !== $meta['progress_threshold'] && null !== $meta['progress_threshold'] ) {
			$out['progress_threshold'] = (float) wc_format_decimal( $meta['progress_threshold'] );
		}
		if ( ! empty( $meta['progress_fee_name'] ) ) {
			$out['progress_fee_name'] = sanitize_text_field( $meta['progress_fee_name'] );
		}
		if ( ! empty( $meta['allow_zero'] ) ) {
			$out['allow_zero'] = 1;
		}
		if ( ! empty( $meta['is_demo'] ) ) {
			$out['is_demo'] = 1;
		}
		// Preserve other scalar meta keys safely.
		foreach ( $meta as $key => $value ) {
			$key = sanitize_key( $key );
			if ( isset( $out[ $key ] ) || '' === $key ) {
				continue;
			}
			if ( is_scalar( $value ) ) {
				$out[ $key ] = sanitize_text_field( (string) $value );
			}
		}
		return $out;
	}

	/**
	 * Save rule (insert or update).
	 *
	 * @param CFM_Rule|array $rule Rule.
	 * @return int|WP_Error Rule ID.
	 */
	public function save( $rule ) {
		global $wpdb;

		if ( $rule instanceof CFM_Rule ) {
			$rule = new CFM_Rule( $this->sanitize_rule_data( $rule->to_array() ) );
		} elseif ( is_array( $rule ) ) {
			$rule = new CFM_Rule( $this->sanitize_rule_data( $rule ) );
		} else {
			return new WP_Error( 'cfm_invalid_rule', __( 'Invalid fee rule data.', 'checkout-fee-manager' ) );
		}

		if ( empty( $rule->name ) ) {
			return new WP_Error( 'cfm_missing_name', __( 'Fee rule name is required.', 'checkout-fee-manager' ) );
		}

		$slug = $rule->slug ? $rule->slug : sanitize_title( $rule->name );
		$slug = $this->unique_slug( $slug, (int) $rule->id );
		$rule->set( 'slug', $slug );

		$row = $rule->to_db_row();
		$id  = isset( $row['id'] ) ? (int) $row['id'] : 0;
		unset( $row['id'] );

		if ( $id > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$result = $wpdb->update( $this->table(), $row, array( 'id' => $id ) );
			if ( false === $result ) {
				return new WP_Error( 'cfm_db_error', __( 'Could not update fee rule.', 'checkout-fee-manager' ) );
			}
			$this->clear_cache();
			/**
			 * Fires after a fee rule is updated.
			 *
			 * @param int      $id   Rule ID.
			 * @param CFM_Rule $rule Rule.
			 */
			do_action( 'cfm_rule_updated', $id, $rule );
			return $id;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert( $this->table(), $row );
		if ( ! $result ) {
			return new WP_Error( 'cfm_db_error', __( 'Could not create fee rule.', 'checkout-fee-manager' ) );
		}
		$new_id = (int) $wpdb->insert_id;
		$this->clear_cache();
		/**
		 * Fires after a fee rule is created.
		 *
		 * @param int      $new_id Rule ID.
		 * @param CFM_Rule $rule   Rule.
		 */
		do_action( 'cfm_rule_created', $new_id, $rule );
		return $new_id;
	}

	/**
	 * Delete rule.
	 *
	 * @param int $id Rule ID.
	 * @return bool
	 */
	public function delete( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->delete( $this->table(), array( 'id' => absint( $id ) ), array( '%d' ) );
		$this->clear_cache();
		if ( $deleted ) {
			do_action( 'cfm_rule_deleted', absint( $id ) );
		}
		return (bool) $deleted;
	}

	/**
	 * Duplicate rule.
	 *
	 * @param int $id Source ID.
	 * @return int|WP_Error New ID.
	 */
	public function duplicate( $id ) {
		$rule = $this->find( $id );
		if ( ! $rule ) {
			return new WP_Error( 'cfm_not_found', __( 'Rule not found.', 'checkout-fee-manager' ) );
		}
		$data         = $rule->to_array();
		$data['id']   = 0;
		$data['name'] = $data['name'] . ' ' . __( '(Copy)', 'checkout-fee-manager' );
		$data['slug'] = '';
		$data['status'] = 'disabled';
		return $this->save( $data );
	}

	/**
	 * Ensure unique slug.
	 *
	 * @param string $slug Slug.
	 * @param int    $exclude_id Exclude ID.
	 * @return string
	 */
	private function unique_slug( $slug, $exclude_id = 0 ) {
		global $wpdb;
		$slug    = sanitize_title( $slug );
		$base    = $slug;
		$counter = 2;
		while ( true ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$existing = $wpdb->get_var(
				$wpdb->prepare(
					"SELECT id FROM {$this->table()} WHERE slug = %s AND id != %d LIMIT 1",
					$slug,
					$exclude_id
				)
			);
			if ( ! $existing ) {
				return $slug;
			}
			$slug = $base . '-' . $counter;
			++$counter;
		}
	}

	/**
	 * Export rules as array.
	 *
	 * @param array $ids Optional IDs.
	 * @return array
	 */
	public function export( $ids = array() ) {
		if ( $ids ) {
			$rules = array();
			foreach ( $ids as $id ) {
				$r = $this->find( $id );
				if ( $r ) {
					$rules[] = $r;
				}
			}
		} else {
			$rules = $this->all();
		}
		$out = array();
		foreach ( $rules as $rule ) {
			$data = $rule->to_array();
			unset( $data['id'], $data['created_at'], $data['updated_at'] );
			$out[] = $data;
		}
		return $out;
	}

	/**
	 * Import rules from array.
	 *
	 * @param array $items Items.
	 * @param bool  $overwrite Overwrite by slug.
	 * @return array Results.
	 */
	public function import( array $items, $overwrite = false ) {
		$created = 0;
		$updated = 0;
		$errors  = array();

		foreach ( $items as $item ) {
			if ( empty( $item['name'] ) ) {
				$errors[] = __( 'Skipped item without name.', 'checkout-fee-manager' );
				continue;
			}
			$item['id'] = 0;
			if ( $overwrite && ! empty( $item['slug'] ) ) {
				$existing = $this->find_by_slug( $item['slug'] );
				if ( $existing ) {
					$item['id'] = $existing->id;
				}
			}
			$result = $this->save( $item );
			if ( is_wp_error( $result ) ) {
				$errors[] = $result->get_error_message();
			} elseif ( ! empty( $item['id'] ) ) {
				++$updated;
			} else {
				++$created;
			}
		}

		return compact( 'created', 'updated', 'errors' );
	}
}
