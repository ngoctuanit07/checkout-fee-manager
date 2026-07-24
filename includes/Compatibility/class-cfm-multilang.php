<?php
/**
 * Multi-language & multi-currency compatibility.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Multilang
 */
class CFM_Multilang {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'cfm_fee_label', array( $this, 'translate_label' ), 10, 2 );
		add_filter( 'cfm_matched_fee', array( $this, 'translate_fee_fields' ), 10, 3 );
		add_filter( 'cfm_calculated_fee_amount', array( $this, 'convert_currency' ), 10, 4 );
	}

	/**
	 * Translate fee label via WPML/Polylang string translation if registered.
	 *
	 * @param string   $label Label.
	 * @param CFM_Rule $rule  Rule.
	 * @return string
	 */
	public function translate_label( $label, $rule ) {
		$string_name = 'cfm_rule_' . $rule->id . '_name';

		// WPML.
		if ( function_exists( 'icl_t' ) ) {
			$translated = icl_t( 'checkout-fee-manager', $string_name, $label );
			if ( $translated ) {
				return $translated;
			}
		}

		// Polylang string translations.
		if ( function_exists( 'pll__' ) ) {
			return pll__( $label );
		}

		return $label;
	}

	/**
	 * Translate description / messages on matched fee.
	 *
	 * @param array       $fee     Fee.
	 * @param CFM_Rule    $rule    Rule.
	 * @param CFM_Context $context Context.
	 * @return array
	 */
	public function translate_fee_fields( $fee, $rule, $context ) {
		if ( function_exists( 'icl_t' ) && ! empty( $fee['description'] ) ) {
			$fee['description'] = icl_t( 'checkout-fee-manager', 'cfm_rule_' . $rule->id . '_description', $fee['description'] );
		}
		if ( function_exists( 'icl_t' ) && ! empty( $fee['tooltip'] ) ) {
			$fee['tooltip'] = icl_t( 'checkout-fee-manager', 'cfm_rule_' . $rule->id . '_tooltip', $fee['tooltip'] );
		}
		return $fee;
	}

	/**
	 * Convert fixed fee amounts for multi-currency plugins when needed.
	 *
	 * Percentage fees are already based on cart totals in active currency.
	 *
	 * @param float       $amount  Amount.
	 * @param CFM_Rule    $rule    Rule.
	 * @param CFM_Context $context Context.
	 * @param array       $detail  Detail.
	 * @return float
	 */
	public function convert_currency( $amount, $rule, $context, $detail ) {
		// Fixed amounts stored in shop base currency — convert if Aelia / WOOCS / etc.
		if ( ! in_array( $rule->fee_type, array( 'fixed', 'per_item', 'per_quantity', 'per_weight', 'per_product', 'per_category' ), true ) ) {
			return $amount;
		}

		// WooCommerce multi-currency (WooCommerce Payments / built-in) — amounts usually already in active currency from cart.
		// Aelia Currency Switcher.
		if ( isset( $GLOBALS['woocommerce-aelia-currencyswitcher'] ) && is_callable( array( $GLOBALS['woocommerce-aelia-currencyswitcher'], 'convert' ) ) ) {
			$from = get_option( 'woocommerce_currency' );
			$to   = get_woocommerce_currency();
			if ( $from !== $to ) {
				$amount = $GLOBALS['woocommerce-aelia-currencyswitcher']->convert( $amount, $from, $to );
			}
		}

		// WOOCS.
		if ( isset( $GLOBALS['WOOCS'] ) && is_object( $GLOBALS['WOOCS'] ) && method_exists( $GLOBALS['WOOCS'], 'woocs_exchange_value' ) ) {
			$amount = $GLOBALS['WOOCS']->woocs_exchange_value( $amount );
		}

		/**
		 * Filter multi-currency converted fee amount.
		 *
		 * @param float    $amount Amount.
		 * @param CFM_Rule $rule   Rule.
		 */
		return apply_filters( 'cfm_multicurrency_amount', $amount, $rule );
	}
}
