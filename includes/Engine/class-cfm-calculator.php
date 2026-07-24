<?php
/**
 * Fee amount calculator.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Calculator
 */
class CFM_Calculator {

	/**
	 * Calculate fee amount for a matched rule.
	 *
	 * @param CFM_Rule    $rule    Rule.
	 * @param CFM_Context $context Context.
	 * @return array{amount:float,detail:array}
	 */
	public function calculate( CFM_Rule $rule, CFM_Context $context ) {
		$type   = $rule->fee_type ? $rule->fee_type : 'fixed';
		$amount = 0.0;
		$detail = array( 'type' => $type );

		switch ( $type ) {
			case 'fixed':
				$amount = (float) $rule->fee_amount;
				$detail['base_amount'] = $amount;
				break;

			case 'percentage':
				$base_key = $rule->percentage_base ? $rule->percentage_base : 'subtotal';
				$base_map = array(
					'subtotal' => 'subtotal',
					'total'    => 'total',
					'shipping' => 'shipping_total',
					'tax'      => 'tax_total',
					'products' => 'products_total',
				);
				$ctx_key = isset( $base_map[ $base_key ] ) ? $base_map[ $base_key ] : 'subtotal';
				$base    = (float) $context->get( $ctx_key, 0 );
				$pct     = (float) $rule->fee_amount;
				$amount  = $base * ( $pct / 100 );
				$detail['base']       = $base;
				$detail['percentage'] = $pct;
				$detail['base_key']   = $base_key;
				$detail['raw']        = $amount;
				break;

			case 'per_item':
				// Per cart line.
				$lines  = count( (array) $context->get( 'cart_items', array() ) );
				if ( ! $lines ) {
					// Fallback for simulator.
					$lines = max( 1, (int) $context->get( 'quantity', 0 ) > 0 ? 1 : 0 );
					if ( (int) $context->get( 'quantity', 0 ) > 0 && empty( $context->get( 'cart_items', array() ) ) ) {
						$lines = 1;
					}
				}
				$amount = (float) $rule->fee_amount * $lines;
				$detail['lines'] = $lines;
				break;

			case 'per_quantity':
				$qty    = (int) $context->get( 'quantity', 0 );
				$amount = (float) $rule->fee_amount * $qty;
				$detail['quantity'] = $qty;
				// Every N items support via calculation_data.
				$calc = $rule->calculation_data;
				if ( ! empty( $calc['every_n'] ) && (int) $calc['every_n'] > 0 ) {
					$blocks = (int) floor( $qty / (int) $calc['every_n'] );
					$amount = (float) $rule->fee_amount * $blocks;
					$detail['every_n'] = (int) $calc['every_n'];
					$detail['blocks']  = $blocks;
				}
				break;

			case 'per_weight':
				$weight = (float) $context->get( 'weight', 0 );
				$amount = (float) $rule->fee_amount * $weight;
				$detail['weight'] = $weight;
				break;

			case 'per_product':
				$amount = $this->per_matching_product( $rule, $context, $detail, false );
				break;

			case 'per_category':
				$amount = $this->per_matching_category( $rule, $context, $detail );
				break;

			case 'tiered':
				$amount = $this->tiered( $rule, $context, $detail );
				break;

			case 'formula':
				$amount = $this->formula( $rule, $context, $detail );
				break;

			default:
				$amount = (float) $rule->fee_amount;
				/**
				 * Filter custom fee type calculation.
				 *
				 * @param float       $amount  Amount.
				 * @param CFM_Rule    $rule    Rule.
				 * @param CFM_Context $context Context.
				 * @param array       $detail  Detail.
				 */
				$amount = apply_filters( 'cfm_calculate_fee_type_' . $type, $amount, $rule, $context, $detail );
		}

		// Min / max clamp.
		if ( null !== $rule->min_fee && '' !== $rule->min_fee && $amount < (float) $rule->min_fee ) {
			$detail['min_applied'] = (float) $rule->min_fee;
			$amount = (float) $rule->min_fee;
		}
		if ( null !== $rule->max_fee && '' !== $rule->max_fee && $amount > (float) $rule->max_fee ) {
			$detail['max_applied'] = (float) $rule->max_fee;
			$amount = (float) $rule->max_fee;
		}
		if ( null !== $rule->fee_cap && '' !== $rule->fee_cap && $amount > (float) $rule->fee_cap ) {
			$detail['cap_applied'] = (float) $rule->fee_cap;
			$amount = (float) $rule->fee_cap;
		}

		// Discount = negative amount.
		if ( $rule->is_discount() && $amount > 0 ) {
			$amount = -1 * $amount;
			$detail['is_discount'] = true;
		}

		// Round to store decimals.
		$decimals = wc_get_price_decimals();
		$amount   = round( $amount, $decimals );

		/**
		 * Filter calculated fee amount.
		 *
		 * @param float       $amount  Amount.
		 * @param CFM_Rule    $rule    Rule.
		 * @param CFM_Context $context Context.
		 * @param array       $detail  Calculation detail.
		 */
		$amount = apply_filters( 'cfm_calculated_fee_amount', $amount, $rule, $context, $detail );

		$detail['final_amount'] = $amount;

		return array(
			'amount' => $amount,
			'detail' => $detail,
		);
	}

	/**
	 * Per matching product fee.
	 *
	 * @param CFM_Rule    $rule    Rule.
	 * @param CFM_Context $context Context.
	 * @param array       $detail  Detail ref.
	 * @param bool        $by_qty  Multiply by qty.
	 * @return float
	 */
	private function per_matching_product( CFM_Rule $rule, CFM_Context $context, array &$detail, $by_qty = true ) {
		$calc     = $rule->calculation_data;
		$ids      = isset( $calc['product_ids'] ) ? array_map( 'intval', (array) $calc['product_ids'] ) : array();
		$per_map  = isset( $calc['product_fees'] ) && is_array( $calc['product_fees'] ) ? $calc['product_fees'] : array();
		$default  = (float) $rule->fee_amount;
		$total    = 0.0;
		$matched  = 0;
		$items    = $context->get( 'cart_items', array() );

		if ( empty( $items ) ) {
			// Simulator fallback: use product_ids from context.
			$ctx_ids = $context->get( 'product_ids', array() );
			foreach ( $ctx_ids as $pid ) {
				if ( $ids && ! in_array( (int) $pid, $ids, true ) ) {
					continue;
				}
				$fee = isset( $per_map[ $pid ] ) ? (float) $per_map[ $pid ] : $default;
				$total += $fee;
				++$matched;
			}
			$detail['matched_products'] = $matched;
			return $total;
		}

		foreach ( $items as $item ) {
			$product = isset( $item['data'] ) ? $item['data'] : null;
			if ( ! $product ) {
				continue;
			}
			$pid    = $product->get_id();
			$parent = $product->get_parent_id() ? $product->get_parent_id() : $pid;
			if ( $ids && ! in_array( (int) $pid, $ids, true ) && ! in_array( (int) $parent, $ids, true ) ) {
				continue;
			}
			$fee = $default;
			if ( isset( $per_map[ $pid ] ) ) {
				$fee = (float) $per_map[ $pid ];
			} elseif ( isset( $per_map[ $parent ] ) ) {
				$fee = (float) $per_map[ $parent ];
			}
			$qty = isset( $item['quantity'] ) ? (int) $item['quantity'] : 1;
			// calculation_data apply_mode: once | per_qty.
			$apply = isset( $calc['apply_per'] ) ? $calc['apply_per'] : 'quantity';
			if ( 'once' === $apply ) {
				$total += $fee;
			} else {
				$total += $fee * $qty;
			}
			++$matched;
		}
		$detail['matched_products'] = $matched;
		return $total;
	}

	/**
	 * Per matching category fee.
	 *
	 * @param CFM_Rule    $rule    Rule.
	 * @param CFM_Context $context Context.
	 * @param array       $detail  Detail.
	 * @return float
	 */
	private function per_matching_category( CFM_Rule $rule, CFM_Context $context, array &$detail ) {
		$calc     = $rule->calculation_data;
		$cat_ids  = isset( $calc['category_ids'] ) ? array_map( 'intval', (array) $calc['category_ids'] ) : array();
		$per_map  = isset( $calc['category_fees'] ) && is_array( $calc['category_fees'] ) ? $calc['category_fees'] : array();
		$default  = (float) $rule->fee_amount;
		$apply    = isset( $calc['apply_per'] ) ? $calc['apply_per'] : 'once'; // once | item | category.
		$total    = 0.0;
		$matched  = 0;
		$items    = $context->get( 'cart_items', array() );
		$seen_cats = array();

		if ( empty( $items ) ) {
			$ctx_cats = $context->get( 'product_categories', array() );
			foreach ( $ctx_cats as $cid ) {
				if ( $cat_ids && ! in_array( (int) $cid, $cat_ids, true ) ) {
					continue;
				}
				if ( 'category' === $apply && in_array( (int) $cid, $seen_cats, true ) ) {
					continue;
				}
				$fee = isset( $per_map[ $cid ] ) ? (float) $per_map[ $cid ] : $default;
				$total += $fee;
				$seen_cats[] = (int) $cid;
				++$matched;
			}
			$detail['matched_categories'] = $matched;
			return $total;
		}

		foreach ( $items as $item ) {
			$product = isset( $item['data'] ) ? $item['data'] : null;
			if ( ! $product ) {
				continue;
			}
			$parent = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
			$terms  = wc_get_product_term_ids( $parent, 'product_cat' );
			$qty    = isset( $item['quantity'] ) ? (int) $item['quantity'] : 1;
			$item_matched = false;

			foreach ( $terms as $cid ) {
				if ( $cat_ids && ! in_array( (int) $cid, $cat_ids, true ) ) {
					continue;
				}
				$fee = isset( $per_map[ $cid ] ) ? (float) $per_map[ $cid ] : $default;

				if ( 'once' === $apply ) {
					if ( ! $item_matched ) {
						$total += $fee;
						$item_matched = true;
						++$matched;
					}
				} elseif ( 'category' === $apply ) {
					if ( ! in_array( (int) $cid, $seen_cats, true ) ) {
						$total += $fee;
						$seen_cats[] = (int) $cid;
						++$matched;
					}
				} else {
					// per item qty.
					$total += $fee * $qty;
					++$matched;
					break;
				}
			}
		}

		$detail['matched_categories'] = $matched;
		$detail['apply_per']          = $apply;
		return $total;
	}

	/**
	 * Tiered calculation.
	 *
	 * @param CFM_Rule    $rule    Rule.
	 * @param CFM_Context $context Context.
	 * @param array       $detail  Detail.
	 * @return float
	 */
	private function tiered( CFM_Rule $rule, CFM_Context $context, array &$detail ) {
		$calc  = $rule->calculation_data;
		$tiers = isset( $calc['tiers'] ) && is_array( $calc['tiers'] ) ? $calc['tiers'] : array();
		$basis = isset( $calc['tier_basis'] ) ? $calc['tier_basis'] : 'subtotal';

		$basis_map = array(
			'subtotal' => 'subtotal',
			'total'    => 'total',
			'quantity' => 'quantity',
			'weight'   => 'weight',
		);
		$ctx_key = isset( $basis_map[ $basis ] ) ? $basis_map[ $basis ] : 'subtotal';
		$value   = (float) $context->get( $ctx_key, 0 );

		$detail['tier_basis'] = $basis;
		$detail['tier_value'] = $value;

		$matched_tier = null;
		foreach ( $tiers as $tier ) {
			$min = isset( $tier['min'] ) ? (float) $tier['min'] : 0;
			$max = isset( $tier['max'] ) && '' !== $tier['max'] && null !== $tier['max'] ? (float) $tier['max'] : null;
			if ( $value < $min ) {
				continue;
			}
			if ( null !== $max && $value > $max ) {
				continue;
			}
			$matched_tier = $tier;
			break;
		}

		if ( ! $matched_tier ) {
			$detail['tier'] = null;
			return 0.0;
		}

		$detail['tier'] = $matched_tier;
		$fee_type       = isset( $matched_tier['type'] ) ? $matched_tier['type'] : 'fixed';
		$fee_val        = isset( $matched_tier['amount'] ) ? (float) $matched_tier['amount'] : 0;

		if ( 'percentage' === $fee_type ) {
			return $value * ( $fee_val / 100 );
		}
		return $fee_val;
	}

	/**
	 * Formula calculation.
	 *
	 * @param CFM_Rule    $rule    Rule.
	 * @param CFM_Context $context Context.
	 * @param array       $detail  Detail.
	 * @return float
	 */
	private function formula( CFM_Rule $rule, CFM_Context $context, array &$detail ) {
		$calc    = $rule->calculation_data;
		$formula = isset( $calc['formula'] ) ? $calc['formula'] : '';
		if ( ! $formula && $rule->fee_amount ) {
			// Allow simple amount fallback.
			return (float) $rule->fee_amount;
		}

		$vars = array(
			'subtotal' => (float) $context->get( 'subtotal', 0 ),
			'total'    => (float) $context->get( 'total', 0 ),
			'shipping' => (float) $context->get( 'shipping_total', 0 ),
			'tax'      => (float) $context->get( 'tax_total', 0 ),
			'quantity' => (float) $context->get( 'quantity', 0 ),
			'weight'   => (float) $context->get( 'weight', 0 ),
			'products' => (float) $context->get( 'products_total', 0 ),
			'items'    => (float) $context->get( 'quantity', 0 ),
		);

		$detail['formula'] = $formula;
		$detail['vars']    = $vars;

		$result = CFM_Formula::evaluate( $formula, $vars );
		if ( is_wp_error( $result ) ) {
			$detail['error'] = $result->get_error_message();
			return 0.0;
		}
		return (float) $result;
	}
}
