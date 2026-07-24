<?php
/**
 * Detect possible conflicting / duplicate fee rules.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Conflict_Detector
 */
class CFM_Conflict_Detector {

	/**
	 * Analyze all rules for conflicts.
	 *
	 * @param CFM_Rule[]|null $rules Rules.
	 * @return array List of warnings.
	 */
	public static function detect( $rules = null ) {
		if ( null === $rules ) {
			$rules = cfm()->rules->all( array( 'status' => 'enabled' ) );
		}

		$warnings = array();
		$count    = count( $rules );

		for ( $i = 0; $i < $count; $i++ ) {
			for ( $j = $i + 1; $j < $count; $j++ ) {
				$a = $rules[ $i ];
				$b = $rules[ $j ];

				if ( $a->is_optional() || $b->is_optional() ) {
					continue;
				}
				if ( $a->is_waiver() || $b->is_waiver() ) {
					continue;
				}

				// Same name.
				if ( strtolower( trim( $a->name ) ) === strtolower( trim( $b->name ) ) ) {
					$warnings[] = array(
						'type'    => 'duplicate_name',
						'message' => sprintf(
							/* translators: 1: rule name 2: id 3: id */
							__( 'Possible duplicate fee: "%1$s" (rules #%2$d and #%3$d share the same name).', 'checkout-fee-manager' ),
							$a->name,
							$a->id,
							$b->id
						),
						'rule_ids' => array( $a->id, $b->id ),
					);
				}

				// Similar payment method conditions.
				$pay_a = self::extract_payment_methods( $a );
				$pay_b = self::extract_payment_methods( $b );
				if ( $pay_a && $pay_b && array_intersect( $pay_a, $pay_b ) ) {
					// Both fixed or both percentage on same payment.
					if ( $a->fee_type === $b->fee_type || ( in_array( $a->fee_type, array( 'fixed', 'percentage' ), true ) && in_array( $b->fee_type, array( 'fixed', 'percentage' ), true ) ) ) {
						$overlap = array_intersect( $pay_a, $pay_b );
						$warnings[] = array(
							'type'    => 'payment_overlap',
							'message' => sprintf(
								/* translators: 1: payment methods 2: rule id 3: rule id */
								__( 'Possible duplicate payment fee conflict for %1$s (rules #%2$d and #%3$d).', 'checkout-fee-manager' ),
								implode( ', ', $overlap ),
								$a->id,
								$b->id
							),
							'rule_ids' => array( $a->id, $b->id ),
						);
					}
				}

				// Empty conditions both — always apply together.
				if ( empty( $a->get_conditions() ) && empty( $b->get_conditions() ) && ! $a->is_optional() && ! $b->is_optional() ) {
					$warnings[] = array(
						'type'    => 'always_both',
						'message' => sprintf(
							/* translators: 1: id 2: id */
							__( 'Rules #%1$d and #%2$d both have no conditions and will always apply together.', 'checkout-fee-manager' ),
							$a->id,
							$b->id
						),
						'rule_ids' => array( $a->id, $b->id ),
					);
				}
			}
		}

		/**
		 * Filter conflict warnings.
		 *
		 * @param array $warnings Warnings.
		 * @param array $rules    Rules.
		 */
		return apply_filters( 'cfm_conflict_warnings', $warnings, $rules );
	}

	/**
	 * Extract payment method values from rule conditions.
	 *
	 * @param CFM_Rule $rule Rule.
	 * @return array
	 */
	private static function extract_payment_methods( CFM_Rule $rule ) {
		$methods = array();
		self::walk_conditions(
			$rule->get_conditions(),
			function ( $c ) use ( &$methods ) {
				if ( isset( $c['field'] ) && 'payment_method' === $c['field'] ) {
					$val = isset( $c['value'] ) ? $c['value'] : '';
					if ( is_array( $val ) ) {
						$methods = array_merge( $methods, $val );
					} else {
						$methods[] = (string) $val;
					}
				}
			}
		);
		return array_unique( array_map( 'strtolower', $methods ) );
	}

	/**
	 * Walk nested conditions.
	 *
	 * @param array    $conditions Conditions.
	 * @param callable $cb         Callback.
	 */
	private static function walk_conditions( array $conditions, $cb ) {
		foreach ( $conditions as $c ) {
			if ( ! is_array( $c ) ) {
				continue;
			}
			if ( isset( $c['conditions'] ) && is_array( $c['conditions'] ) ) {
				self::walk_conditions( $c['conditions'], $cb );
			} else {
				call_user_func( $cb, $c );
			}
		}
	}
}
