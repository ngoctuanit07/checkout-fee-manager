<?php
/**
 * Safe formula evaluator for fee calculation.
 *
 * Supports: numbers, + - * / ( ), and variables:
 * subtotal, total, shipping, tax, quantity, weight, products
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Formula
 */
class CFM_Formula {

	/**
	 * Evaluate formula with variables.
	 *
	 * @param string $formula Formula string.
	 * @param array  $vars    Variables.
	 * @return float|WP_Error
	 */
	public static function evaluate( $formula, array $vars = array() ) {
		$formula = trim( (string) $formula );
		if ( '' === $formula ) {
			return new WP_Error( 'cfm_empty_formula', __( 'Empty formula.', 'checkout-fee-manager' ) );
		}

		// Allowed variable names.
		$allowed_vars = array( 'subtotal', 'total', 'shipping', 'tax', 'quantity', 'weight', 'products', 'items' );
		$replacements = array();
		foreach ( $allowed_vars as $name ) {
			$replacements[ $name ] = isset( $vars[ $name ] ) ? (float) $vars[ $name ] : 0;
		}

		// Replace variable names with numeric literals (word boundaries).
		$expr = $formula;
		foreach ( $replacements as $name => $num ) {
			$expr = preg_replace( '/\b' . preg_quote( $name, '/' ) . '\b/i', (string) $num, $expr );
		}

		// Only allow safe characters after substitution.
		if ( ! preg_match( '/^[0-9+\-*\/%.()\s]+$/', $expr ) ) {
			return new WP_Error( 'cfm_invalid_formula', __( 'Formula contains invalid characters or unknown variables.', 'checkout-fee-manager' ) );
		}

		// Prevent consecutive operators abuse etc. Use token-based RPN evaluation.
		try {
			$result = self::evaluate_expression( $expr );
		} catch ( Exception $e ) {
			return new WP_Error( 'cfm_formula_error', $e->getMessage() );
		}

		if ( ! is_finite( $result ) ) {
			return new WP_Error( 'cfm_formula_nan', __( 'Formula result is not a finite number.', 'checkout-fee-manager' ) );
		}

		return (float) $result;
	}

	/**
	 * Shunting-yard + RPN evaluation.
	 *
	 * @param string $expr Expression.
	 * @return float
	 * @throws Exception On parse error.
	 */
	private static function evaluate_expression( $expr ) {
		$tokens = self::tokenize( $expr );
		$rpn    = self::to_rpn( $tokens );
		return self::eval_rpn( $rpn );
	}

	/**
	 * Tokenize.
	 *
	 * @param string $expr Expression.
	 * @return array
	 * @throws Exception On error.
	 */
	private static function tokenize( $expr ) {
		$tokens = array();
		$length = strlen( $expr );
		$i      = 0;
		while ( $i < $length ) {
			$ch = $expr[ $i ];
			if ( ctype_space( $ch ) ) {
				++$i;
				continue;
			}
			if ( strpos( '+-*/%()', $ch ) !== false ) {
				// Unary minus.
				if ( '-' === $ch ) {
					$prev = end( $tokens );
					if ( false === $prev || ( is_string( $prev ) && in_array( $prev, array( '+', '-', '*', '/', '%', '(' ), true ) ) ) {
						// Parse as negative number if next is digit.
						if ( $i + 1 < $length && ( ctype_digit( $expr[ $i + 1 ] ) || '.' === $expr[ $i + 1 ] ) ) {
							++$i;
							$num = self::read_number( $expr, $i );
							$tokens[] = -1 * $num;
							continue;
						}
					}
				}
				$tokens[] = $ch;
				++$i;
				continue;
			}
			if ( ctype_digit( $ch ) || '.' === $ch ) {
				$tokens[] = self::read_number( $expr, $i );
				continue;
			}
			throw new Exception( __( 'Invalid character in formula.', 'checkout-fee-manager' ) );
		}
		return $tokens;
	}

	/**
	 * Read number from position.
	 *
	 * @param string $expr Expression.
	 * @param int    $i    Position (by ref).
	 * @return float
	 */
	private static function read_number( $expr, &$i ) {
		$len  = strlen( $expr );
		$start = $i;
		while ( $i < $len && ( ctype_digit( $expr[ $i ] ) || '.' === $expr[ $i ] ) ) {
			++$i;
		}
		return (float) substr( $expr, $start, $i - $start );
	}

	/**
	 * Convert to RPN.
	 *
	 * @param array $tokens Tokens.
	 * @return array
	 * @throws Exception On error.
	 */
	private static function to_rpn( array $tokens ) {
		$out   = array();
		$stack = array();
		$prec  = array(
			'+' => 1,
			'-' => 1,
			'*' => 2,
			'/' => 2,
			'%' => 2,
		);

		foreach ( $tokens as $token ) {
			if ( is_float( $token ) || is_int( $token ) ) {
				$out[] = (float) $token;
			} elseif ( '(' === $token ) {
				$stack[] = $token;
			} elseif ( ')' === $token ) {
				while ( ! empty( $stack ) && '(' !== end( $stack ) ) {
					$out[] = array_pop( $stack );
				}
				if ( empty( $stack ) ) {
					throw new Exception( __( 'Mismatched parentheses in formula.', 'checkout-fee-manager' ) );
				}
				array_pop( $stack );
			} elseif ( isset( $prec[ $token ] ) ) {
				while ( ! empty( $stack ) && isset( $prec[ end( $stack ) ] ) && $prec[ end( $stack ) ] >= $prec[ $token ] ) {
					$out[] = array_pop( $stack );
				}
				$stack[] = $token;
			} else {
				throw new Exception( __( 'Invalid token in formula.', 'checkout-fee-manager' ) );
			}
		}
		while ( ! empty( $stack ) ) {
			$op = array_pop( $stack );
			if ( '(' === $op || ')' === $op ) {
				throw new Exception( __( 'Mismatched parentheses in formula.', 'checkout-fee-manager' ) );
			}
			$out[] = $op;
		}
		return $out;
	}

	/**
	 * Evaluate RPN.
	 *
	 * @param array $rpn RPN tokens.
	 * @return float
	 * @throws Exception On error.
	 */
	private static function eval_rpn( array $rpn ) {
		$stack = array();
		foreach ( $rpn as $token ) {
			if ( is_float( $token ) || is_int( $token ) ) {
				$stack[] = (float) $token;
				continue;
			}
			if ( count( $stack ) < 2 ) {
				throw new Exception( __( 'Invalid formula expression.', 'checkout-fee-manager' ) );
			}
			$b = array_pop( $stack );
			$a = array_pop( $stack );
			switch ( $token ) {
				case '+':
					$stack[] = $a + $b;
					break;
				case '-':
					$stack[] = $a - $b;
					break;
				case '*':
					$stack[] = $a * $b;
					break;
				case '/':
					if ( 0.0 === (float) $b ) {
						throw new Exception( __( 'Division by zero in formula.', 'checkout-fee-manager' ) );
					}
					$stack[] = $a / $b;
					break;
				case '%':
					if ( 0.0 === (float) $b ) {
						throw new Exception( __( 'Modulo by zero in formula.', 'checkout-fee-manager' ) );
					}
					$stack[] = fmod( $a, $b );
					break;
				default:
					throw new Exception( __( 'Unknown operator in formula.', 'checkout-fee-manager' ) );
			}
		}
		if ( 1 !== count( $stack ) ) {
			throw new Exception( __( 'Invalid formula expression.', 'checkout-fee-manager' ) );
		}
		return (float) $stack[0];
	}
}
