<?php
/**
 * Match enabled rules against context and calculate fees.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Rule_Matcher
 */
class CFM_Rule_Matcher {

	/**
	 * Conditions engine.
	 *
	 * @var CFM_Conditions
	 */
	private $conditions;

	/**
	 * Calculator.
	 *
	 * @var CFM_Calculator
	 */
	private $calculator;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->conditions = new CFM_Conditions();
		$this->calculator = new CFM_Calculator();
	}

	/**
	 * Evaluate all enabled rules.
	 *
	 * @param CFM_Context $context Context.
	 * @param array       $args    Args: include_optional, selected_optional, skip_waivers.
	 * @return array{fees:array,waivers:array,skipped:array,messages:array}
	 */
	public function match( CFM_Context $context, array $args = array() ) {
		$defaults = array(
			'include_optional'  => true,
			'selected_optional' => null, // null = from context.
			'skip_schedule'     => false,
		);
		$args = wp_parse_args( $args, $defaults );

		$selected = $args['selected_optional'];
		if ( null === $selected ) {
			$selected = $context->get( 'optional_selected', array() );
		}
		if ( ! is_array( $selected ) ) {
			$selected = array();
		}

		$rules = cfm()->rules->get_enabled();
		/**
		 * Filter rules before matching.
		 *
		 * @param CFM_Rule[]  $rules   Rules.
		 * @param CFM_Context $context Context.
		 */
		$rules = apply_filters( 'cfm_rules_before_match', $rules, $context );

		$fees     = array();
		$waivers  = array();
		$skipped  = array();
		$messages = array();

		foreach ( $rules as $rule ) {
			if ( ! $rule instanceof CFM_Rule ) {
				continue;
			}

			// Schedule.
			if ( ! $args['skip_schedule'] && ! $rule->is_within_schedule() ) {
				$skipped[] = array(
					'rule_id' => $rule->id,
					'name'    => $rule->name,
					'reason'  => 'schedule',
				);
				continue;
			}

			// Optional fees: only if selected (unless include_optional forces all for simulator).
			if ( $rule->is_optional() ) {
				$force_optional = ! empty( $args['force_all_optional'] );
				if ( ! $args['include_optional'] && ! $force_optional ) {
					continue;
				}
				$opt_key = 'rule_' . $rule->id;
				$group   = '';
				$opt     = $rule->optional_data;
				if ( ! empty( $opt['group'] ) ) {
					$group = $opt['group'];
				}

				$is_selected = $force_optional;
				if ( ! $is_selected && isset( $selected[ $opt_key ] ) ) {
					$is_selected = ! empty( $selected[ $opt_key ] );
				} elseif ( ! $is_selected && $group && isset( $selected[ 'group_' . $group ] ) ) {
					// Radio/select group: value equals rule id or slug.
					$is_selected = (string) $selected[ 'group_' . $group ] === (string) $rule->id
						|| (string) $selected[ 'group_' . $group ] === (string) $rule->slug;
				} elseif ( ! $is_selected && ! empty( $opt['default'] ) && empty( $selected ) ) {
					$is_selected = true;
				}

				if ( ! $is_selected ) {
					$skipped[] = array(
						'rule_id' => $rule->id,
						'name'    => $rule->name,
						'reason'  => 'optional_not_selected',
					);
					// Still check conditions for "available" messaging separately.
					continue;
				}
			}

			// Conditions.
			$result = $this->conditions->evaluate( $rule, $context );
			if ( ! $result['matched'] ) {
				$skipped[] = array(
					'rule_id' => $rule->id,
					'name'    => $rule->name,
					'reason'  => 'conditions',
					'details' => $result['details'],
				);
				continue;
			}

			/**
			 * Fires when a fee rule matches conditions.
			 *
			 * @param CFM_Rule    $rule    Rule.
			 * @param CFM_Context $context Context.
			 * @param array       $result  Condition result.
			 */
			do_action( 'jacklabs_checkout_fee_rule_matched', $rule, $context, $result );
			do_action( 'cfm_rule_matched', $rule, $context, $result );

			// Waiver rules collect targets, don't add fee amount themselves (unless amount > 0 for message).
			if ( $rule->is_waiver() ) {
				$meta = $rule->meta;
				$waivers[] = array(
					'rule_id'          => $rule->id,
					'name'             => $rule->name,
					'waive_rule_ids'   => isset( $meta['waive_rule_ids'] ) ? (array) $meta['waive_rule_ids'] : array(),
					'waive_rule_slugs' => isset( $meta['waive_rule_slugs'] ) ? (array) $meta['waive_rule_slugs'] : array(),
					'waive_all'        => ! empty( $meta['waive_all'] ),
					'progress_threshold' => isset( $meta['progress_threshold'] ) ? (float) $meta['progress_threshold'] : null,
					'progress_fee_name'  => isset( $meta['progress_fee_name'] ) ? $meta['progress_fee_name'] : $rule->name,
					'matched_conditions' => $result['details'],
				);
				continue;
			}

			$calc = $this->calculator->calculate( $rule, $context );
			if ( 0.0 === (float) $calc['amount'] && empty( $rule->meta['allow_zero'] ) ) {
				// Still allow zero if explicitly needed; skip zero fees by default.
				if ( ! $rule->is_discount() ) {
					$skipped[] = array(
						'rule_id' => $rule->id,
						'name'    => $rule->name,
						'reason'  => 'zero_amount',
					);
					continue;
				}
			}

			$fee = array(
				'rule_id'            => (int) $rule->id,
				'rule_name'          => $rule->name,
				'slug'               => $rule->slug,
				'name'               => $rule->get_label(),
				'description'        => $rule->description,
				'amount'             => (float) $calc['amount'],
				'fee_type'           => $rule->fee_type,
				'taxable'            => $rule->is_taxable(),
				'tax_class'          => $rule->tax_class,
				'priority'           => (int) $rule->priority,
				'is_optional'        => $rule->is_optional(),
				'is_discount'        => $rule->is_discount(),
				'calculation'        => $calc['detail'],
				'matched_conditions' => $result['details'],
				'visibility'         => $rule->visibility,
				'messages'           => $rule->messages,
				'tooltip'            => isset( $rule->messages['tooltip'] ) ? $rule->messages['tooltip'] : $rule->description,
			);

			/**
			 * Filter a matched fee before collection.
			 *
			 * @param array       $fee     Fee.
			 * @param CFM_Rule    $rule    Rule.
			 * @param CFM_Context $context Context.
			 */
			$fee = apply_filters( 'cfm_matched_fee', $fee, $rule, $context );

			if ( $fee ) {
				$fees[] = $fee;
				if ( ! empty( $rule->messages['checkout'] ) ) {
					$messages[] = array(
						'rule_id' => $rule->id,
						'text'    => $rule->messages['checkout'],
						'type'    => isset( $rule->messages['type'] ) ? $rule->messages['type'] : 'notice',
					);
				}
			}
		}

		// Apply waivers.
		if ( $waivers ) {
			$fees = $this->apply_waivers( $fees, $waivers );
		}

		// Sort by priority.
		usort(
			$fees,
			function ( $a, $b ) {
				if ( $a['priority'] === $b['priority'] ) {
					return $a['rule_id'] - $b['rule_id'];
				}
				return $a['priority'] - $b['priority'];
			}
		);

		/**
		 * Filter final matched fees set.
		 *
		 * @param array       $result  Result.
		 * @param CFM_Context $context Context.
		 */
		$result = array(
			'fees'     => $fees,
			'waivers'  => $waivers,
			'skipped'  => $skipped,
			'messages' => $messages,
		);

		return apply_filters( 'cfm_match_result', $result, $context );
	}

	/**
	 * Remove fees waived by waiver rules.
	 *
	 * @param array $fees    Fees.
	 * @param array $waivers Waivers.
	 * @return array
	 */
	private function apply_waivers( array $fees, array $waivers ) {
		$waive_ids   = array();
		$waive_slugs = array();
		$waive_all   = false;

		foreach ( $waivers as $w ) {
			if ( ! empty( $w['waive_all'] ) ) {
				$waive_all = true;
			}
			foreach ( $w['waive_rule_ids'] as $id ) {
				$waive_ids[] = (int) $id;
			}
			foreach ( $w['waive_rule_slugs'] as $slug ) {
				$waive_slugs[] = (string) $slug;
			}
		}

		if ( $waive_all ) {
			return array();
		}

		if ( empty( $waive_ids ) && empty( $waive_slugs ) ) {
			return $fees;
		}

		return array_values(
			array_filter(
				$fees,
				function ( $fee ) use ( $waive_ids, $waive_slugs ) {
					if ( in_array( (int) $fee['rule_id'], $waive_ids, true ) ) {
						return false;
					}
					if ( in_array( (string) $fee['slug'], $waive_slugs, true ) ) {
						return false;
					}
					return true;
				}
			)
		);
	}

	/**
	 * Get optional fees available (matched conditions) regardless of selection.
	 *
	 * @param CFM_Context $context Context.
	 * @return array
	 */
	public function get_available_optional( CFM_Context $context ) {
		$rules   = cfm()->rules->get_enabled();
		$out     = array();
		foreach ( $rules as $rule ) {
			if ( ! $rule->is_optional() ) {
				continue;
			}
			if ( ! $rule->is_within_schedule() ) {
				continue;
			}
			$result = $this->conditions->evaluate( $rule, $context );
			if ( ! $result['matched'] ) {
				continue;
			}
			$calc = $this->calculator->calculate( $rule, $context );
			$opt  = $rule->optional_data;
			$out[] = array(
				'rule_id'     => (int) $rule->id,
				'slug'        => $rule->slug,
				'name'        => $rule->get_label(),
				'description' => $rule->description,
				'amount'      => (float) $calc['amount'],
				'ui_type'     => isset( $opt['ui_type'] ) ? $opt['ui_type'] : 'checkbox',
				'label'       => isset( $opt['label'] ) ? $opt['label'] : $rule->name,
				'group'       => isset( $opt['group'] ) ? $opt['group'] : '',
				'default'     => ! empty( $opt['default'] ),
				'options'     => isset( $opt['options'] ) ? $opt['options'] : array(),
				'taxable'     => $rule->is_taxable(),
			);
		}
		return $out;
	}

	/**
	 * Progress bar data for free fee threshold waivers.
	 *
	 * @param CFM_Context $context Context.
	 * @return array|null
	 */
	public function get_progress( CFM_Context $context ) {
		$rules = cfm()->rules->get_enabled();
		$best  = null;

		foreach ( $rules as $rule ) {
			if ( ! $rule->is_waiver() ) {
				continue;
			}
			$meta = $rule->meta;
			if ( empty( $meta['progress_threshold'] ) ) {
				continue;
			}
			$threshold = (float) $meta['progress_threshold'];
			if ( $threshold <= 0 ) {
				continue;
			}
			// Only show if not yet waived (conditions for waiver not fully met) OR always show progress.
			$subtotal  = (float) $context->get( 'subtotal', 0 );
			$remaining = max( 0, $threshold - $subtotal );
			$percent   = min( 100, ( $subtotal / $threshold ) * 100 );
			$fee_name  = isset( $meta['progress_fee_name'] ) ? $meta['progress_fee_name'] : $rule->name;
			$fee_name  = sanitize_text_field( $fee_name );
			$candidate = array(
				'rule_id'     => $rule->id,
				'threshold'   => $threshold,
				'subtotal'    => $subtotal,
				'remaining'   => $remaining,
				'percent'     => $percent,
				'fee_name'    => $fee_name,
				'waived'      => $remaining <= 0,
				// Fee name is escaped; price HTML is trusted from wc_price().
				'message'     => $remaining > 0
					? sprintf(
						/* translators: 1: amount remaining 2: fee name */
						__( 'Spend %1$s more to waive the %2$s', 'checkout-fee-manager' ),
						wc_price( $remaining ),
						esc_html( $fee_name )
					)
					: sprintf(
						/* translators: %s fee name */
						__( '%s waived — thank you!', 'checkout-fee-manager' ),
						esc_html( $fee_name )
					),
			);
			if ( null === $best || $candidate['remaining'] < $best['remaining'] ) {
				$best = $candidate;
			}
		}

		return $best;
	}
}
