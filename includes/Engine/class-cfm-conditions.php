<?php
/**
 * Condition evaluation engine (AND/OR + nested groups).
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Conditions
 */
class CFM_Conditions {

	/**
	 * Evaluate rule conditions against context.
	 *
	 * @param CFM_Rule    $rule    Rule.
	 * @param CFM_Context $context Context.
	 * @return array{matched:bool,details:array}
	 */
	public function evaluate( CFM_Rule $rule, CFM_Context $context ) {
		$conditions = $rule->get_conditions();
		$logic      = strtolower( $rule->condition_logic ? $rule->condition_logic : 'and' );

		if ( empty( $conditions ) ) {
			return array(
				'matched' => true,
				'details' => array(),
			);
		}

		// Nested groups support: if first item has 'conditions' key, treat as groups.
		if ( isset( $conditions[0] ) && is_array( $conditions[0] ) && isset( $conditions[0]['conditions'] ) ) {
			return $this->evaluate_groups( $conditions, $logic, $context );
		}

		return $this->evaluate_list( $conditions, $logic, $context );
	}

	/**
	 * Evaluate list of conditions with logic.
	 *
	 * @param array       $conditions Conditions.
	 * @param string      $logic      and|or.
	 * @param CFM_Context $context    Context.
	 * @return array
	 */
	private function evaluate_list( array $conditions, $logic, CFM_Context $context ) {
		$details = array();
		$results = array();

		foreach ( $conditions as $condition ) {
			if ( ! is_array( $condition ) ) {
				continue;
			}
			// Nested group inside list.
			if ( isset( $condition['conditions'] ) && is_array( $condition['conditions'] ) ) {
				$group_logic = isset( $condition['logic'] ) ? $condition['logic'] : 'and';
				$group_result = $this->evaluate_list( $condition['conditions'], $group_logic, $context );
				$results[] = $group_result['matched'];
				$details[] = array(
					'type'    => 'group',
					'logic'   => $group_logic,
					'matched' => $group_result['matched'],
					'details' => $group_result['details'],
				);
				continue;
			}

			$result    = $this->match_condition( $condition, $context );
			$results[] = $result['matched'];
			$details[] = $result;
		}

		if ( empty( $results ) ) {
			return array( 'matched' => true, 'details' => $details );
		}

		$matched = ( 'or' === $logic )
			? in_array( true, $results, true )
			: ! in_array( false, $results, true );

		return array(
			'matched' => $matched,
			'details' => $details,
		);
	}

	/**
	 * Evaluate top-level groups.
	 *
	 * @param array       $groups  Groups.
	 * @param string      $logic   Logic between groups.
	 * @param CFM_Context $context Context.
	 * @return array
	 */
	private function evaluate_groups( array $groups, $logic, CFM_Context $context ) {
		return $this->evaluate_list( $groups, $logic, $context );
	}

	/**
	 * Match a single condition.
	 *
	 * @param array       $condition Condition.
	 * @param CFM_Context $context   Context.
	 * @return array
	 */
	public function match_condition( array $condition, CFM_Context $context ) {
		$field    = isset( $condition['field'] ) ? $condition['field'] : '';
		$operator = isset( $condition['operator'] ) ? $condition['operator'] : 'equals';
		$value    = isset( $condition['value'] ) ? $condition['value'] : null;
		$value2   = isset( $condition['value2'] ) ? $condition['value2'] : null;

		// Checkout field special: field=checkout_field, meta key in condition['key'].
		if ( 'checkout_field' === $field ) {
			$key      = isset( $condition['key'] ) ? $condition['key'] : '';
			$fields   = $context->get( 'checkout_fields', array() );
			$actual   = isset( $fields[ $key ] ) ? $fields[ $key ] : '';
			$matched  = $this->compare( $actual, $operator, $value, $value2 );
			return array(
				'field'    => $field,
				'key'      => $key,
				'operator' => $operator,
				'expected' => $value,
				'actual'   => $actual,
				'matched'  => $matched,
			);
		}

		$actual  = $this->resolve_field( $field, $context );
		$matched = $this->compare( $actual, $operator, $value, $value2, $field );

		/**
		 * Filter single condition match result.
		 *
		 * @param bool        $matched   Matched.
		 * @param array       $condition Condition.
		 * @param mixed       $actual    Actual value.
		 * @param CFM_Context $context   Context.
		 */
		$matched = apply_filters( 'cfm_condition_matched', $matched, $condition, $actual, $context );

		return array(
			'field'    => $field,
			'operator' => $operator,
			'expected' => $value,
			'actual'   => is_array( $actual ) ? array_slice( $actual, 0, 20 ) : $actual,
			'matched'  => (bool) $matched,
		);
	}

	/**
	 * Resolve context value for a field.
	 *
	 * @param string      $field   Field.
	 * @param CFM_Context $context Context.
	 * @return mixed
	 */
	private function resolve_field( $field, CFM_Context $context ) {
		$map = array(
			'payment_method'    => 'payment_method',
			'shipping_method'   => 'shipping_method',
			'shipping_zone'     => 'shipping_zone',
			'shipping_class'    => 'shipping_class',
			'billing_country'   => 'billing_country',
			'shipping_country'  => 'shipping_country',
			'billing_state'     => 'billing_state',
			'shipping_state'    => 'shipping_state',
			'billing_city'      => 'billing_city',
			'shipping_city'     => 'shipping_city',
			'billing_postcode'  => 'billing_postcode',
			'shipping_postcode' => 'shipping_postcode',
			'cart_subtotal'     => 'subtotal',
			'cart_total'        => 'total',
			'cart_quantity'     => 'quantity',
			'cart_weight'       => 'weight',
			'product_id'        => 'product_ids',
			'product_category'  => 'product_categories',
			'product_tag'       => 'product_tags',
			'product_variation' => 'product_variations',
			'product_weight'    => 'product_weights',
			'product_length'    => 'product_lengths',
			'product_width'     => 'product_widths',
			'product_height'    => 'product_heights',
			'product_volume'    => 'product_volumes',
			'product_type'      => 'product_types',
			'stock_status'      => 'stock_statuses',
			'user_role'         => 'user_roles',
			'user_id'           => 'user_id',
			'user_email'        => 'user_email',
			'is_guest'          => 'is_guest',
			'is_first_order'    => 'is_first_order',
			'order_count'       => 'order_count',
			'lifetime_spend'    => 'lifetime_spend',
			'coupon'            => 'coupons',
			'has_coupon'        => 'has_coupon',
			'day_of_week'       => 'day_of_week',
			'time_of_day'       => 'time_of_day',
			'date'              => 'date',
			'is_virtual'        => 'is_virtual',
			'is_downloadable'   => 'is_downloadable',
			'currency'          => 'currency',
		);

		$key = isset( $map[ $field ] ) ? $map[ $field ] : $field;
		return $context->get( $key );
	}

	/**
	 * Compare actual vs expected with operator.
	 *
	 * @param mixed  $actual   Actual.
	 * @param string $operator Operator.
	 * @param mixed  $expected Expected.
	 * @param mixed  $value2   Second value (between).
	 * @param string $field    Field name (for multi-value semantics).
	 * @return bool
	 */
	private function compare( $actual, $operator, $expected, $value2 = null, $field = '' ) {
		// Boolean fields.
		if ( is_bool( $actual ) || in_array( $field, array( 'is_guest', 'is_first_order', 'has_coupon', 'is_virtual', 'is_downloadable' ), true ) ) {
			$actual_bool   = filter_var( $actual, FILTER_VALIDATE_BOOLEAN );
			$expected_bool = filter_var( $expected, FILTER_VALIDATE_BOOLEAN );
			if ( 'equals' === $operator ) {
				return $actual_bool === $expected_bool;
			}
			if ( 'not_equals' === $operator ) {
				return $actual_bool !== $expected_bool;
			}
		}

		// Multi-value context fields (cart contains product, etc.).
		$multi_fields = array(
			'product_id', 'product_category', 'product_tag', 'product_variation',
			'product_type', 'stock_status', 'user_role', 'coupon', 'shipping_class',
			'product_weight', 'product_length', 'product_width', 'product_height', 'product_volume',
		);

		if ( in_array( $field, $multi_fields, true ) && is_array( $actual ) ) {
			return $this->compare_multi( $actual, $operator, $expected, $value2, $field );
		}

		switch ( $operator ) {
			case 'equals':
				return $this->normalize( $actual ) === $this->normalize( $expected );
			case 'not_equals':
				return $this->normalize( $actual ) !== $this->normalize( $expected );
			case 'gt':
				return (float) $actual > (float) $expected;
			case 'gte':
				return (float) $actual >= (float) $expected;
			case 'lt':
				return (float) $actual < (float) $expected;
			case 'lte':
				return (float) $actual <= (float) $expected;
			case 'between':
				$min = (float) $expected;
				$max = (float) $value2;
				$v   = is_numeric( $actual ) ? (float) $actual : $this->numeric_from_string( $actual );
				return $v >= $min && $v <= $max;
			case 'in':
				$list = $this->to_list( $expected );
				return in_array( $this->normalize( $actual ), array_map( array( $this, 'normalize' ), $list ), true );
			case 'not_in':
				$list = $this->to_list( $expected );
				return ! in_array( $this->normalize( $actual ), array_map( array( $this, 'normalize' ), $list ), true );
			case 'contains':
				return false !== stripos( (string) $actual, (string) $expected );
			case 'starts_with':
				return 0 === stripos( (string) $actual, (string) $expected );
			case 'empty':
				return empty( $actual ) && '0' !== (string) $actual;
			case 'not_empty':
				return ! empty( $actual ) || '0' === (string) $actual;
			default:
				return false;
		}
	}

	/**
	 * Compare multi-value actuals (any item matches).
	 *
	 * @param array  $actuals  Actual list.
	 * @param string $operator Operator.
	 * @param mixed  $expected Expected.
	 * @param mixed  $value2   Value2.
	 * @param string $field    Field.
	 * @return bool
	 */
	private function compare_multi( array $actuals, $operator, $expected, $value2, $field ) {
		// Numeric dimension/weight: any product meets threshold.
		$numeric_multi = array( 'product_weight', 'product_length', 'product_width', 'product_height', 'product_volume' );
		if ( in_array( $field, $numeric_multi, true ) ) {
			if ( empty( $actuals ) ) {
				return false;
			}
			foreach ( $actuals as $a ) {
				if ( $this->compare( $a, $operator, $expected, $value2, '' ) ) {
					return true;
				}
			}
			return false;
		}

		$actual_norm   = array_map( array( $this, 'normalize' ), $actuals );
		$expected_list = array_map( array( $this, 'normalize' ), $this->to_list( $expected ) );

		switch ( $operator ) {
			case 'equals':
			case 'in':
				return count( array_intersect( $actual_norm, $expected_list ) ) > 0;
			case 'not_equals':
			case 'not_in':
				return count( array_intersect( $actual_norm, $expected_list ) ) === 0;
			case 'contains':
				foreach ( $actual_norm as $a ) {
					if ( false !== stripos( (string) $a, (string) $expected ) ) {
						return true;
					}
				}
				return false;
			default:
				// For equals-like on single expected.
				return count( array_intersect( $actual_norm, $expected_list ) ) > 0;
		}
	}

	/**
	 * Normalize scalar for comparison.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	private function normalize( $value ) {
		if ( is_bool( $value ) ) {
			return $value ? '1' : '0';
		}
		if ( is_array( $value ) ) {
			return implode( ',', $value );
		}
		return strtolower( trim( (string) $value ) );
	}

	/**
	 * Convert expected to list.
	 *
	 * @param mixed $expected Expected.
	 * @return array
	 */
	private function to_list( $expected ) {
		if ( is_array( $expected ) ) {
			return $expected;
		}
		if ( is_string( $expected ) && false !== strpos( $expected, ',' ) ) {
			return array_map( 'trim', explode( ',', $expected ) );
		}
		return array( $expected );
	}

	/**
	 * Extract numeric from postcode-like strings.
	 *
	 * @param mixed $value Value.
	 * @return float
	 */
	private function numeric_from_string( $value ) {
		if ( is_numeric( $value ) ) {
			return (float) $value;
		}
		// Strip non-digits for postcode ranges.
		$digits = preg_replace( '/\D/', '', (string) $value );
		return $digits ? (float) $digits : 0;
	}
}
