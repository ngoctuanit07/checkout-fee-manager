<?php
/**
 * Optional customer-selectable checkout fees.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Optional_Fees
 */
class CFM_Optional_Fees {

	/**
	 * Constructor.
	 */
	public function __construct() {
		if ( 'yes' !== cfm()->get_setting( 'enable_optional_fees', 'yes' ) ) {
			// Still register AJAX so settings can re-enable without re-load issues; gate rendering only.
		}

		add_action( 'woocommerce_before_order_notes', array( $this, 'render_fields' ), 15 );
		add_action( 'woocommerce_checkout_after_customer_details', array( $this, 'render_fields_fallback' ), 5 );
		add_action( 'woocommerce_checkout_update_order_review', array( $this, 'capture_from_post' ) );
		add_action( 'wp_ajax_cfm_update_optional_fees', array( $this, 'ajax_update' ) );
		add_action( 'wp_ajax_nopriv_cfm_update_optional_fees', array( $this, 'ajax_update' ) );
		add_action( 'wc_ajax_cfm_update_optional_fees', array( $this, 'ajax_update' ) );
	}

	/**
	 * Capture optional fee selections during checkout update.
	 *
	 * @param string $posted_data Posted data string.
	 */
	public function capture_from_post( $posted_data ) {
		parse_str( $posted_data, $data );
		$this->store_selections( $data );
	}

	/**
	 * AJAX update optional fees.
	 */
	public function ajax_update() {
		check_ajax_referer( 'cfm_frontend', 'nonce' );
		$data = isset( $_POST['fees'] ) ? wp_unslash( $_POST['fees'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( is_string( $data ) ) {
			$decoded = json_decode( $data, true );
			$data    = is_array( $decoded ) ? $decoded : array();
		}
		if ( ! is_array( $data ) ) {
			$data = array();
		}
		$this->store_selections(
			array(
				'fees'                 => $data,
				'cfm_optional_present' => 1,
			)
		);
		if ( WC()->cart ) {
			WC()->cart->calculate_totals();
		}
		wp_send_json_success( array( 'message' => 'ok' ) );
	}

	/**
	 * Store selections in session.
	 *
	 * Keys stored as rule_{id} and group_{key} for the matcher.
	 *
	 * @param array $data Data.
	 */
	private function store_selections( array $data ) {
		if ( ! WC()->session ) {
			return;
		}

		$selected = $this->normalize_optional_map( $data );
		if ( ! empty( $data['cfm_optional'] ) && is_array( $data['cfm_optional'] ) ) {
			$selected = array_merge( $selected, $this->normalize_optional_map( $data['cfm_optional'] ) );
		}
		if ( ! empty( $data['fees'] ) && is_array( $data['fees'] ) ) {
			$selected = array_merge( $selected, $this->normalize_optional_map( $data['fees'] ) );
		}

		// Full snapshot (AJAX or form present flag): replace so unchecked boxes clear.
		if ( isset( $data['cfm_optional_present'] ) || isset( $data['fees'] ) ) {
			WC()->session->set( 'cfm_optional_fees', $selected );
			return;
		}

		$existing = WC()->session->get( 'cfm_optional_fees', array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}

		// Checkout update posts fee fields when the optional block is present.
		$has_fee_fields = false;
		foreach ( array_keys( $data ) as $key ) {
			if ( 0 === strpos( (string) $key, 'cfm_fee_' ) ) {
				$has_fee_fields = true;
				break;
			}
		}

		if ( $has_fee_fields ) {
			foreach ( array_keys( $existing ) as $ek ) {
				if ( 0 === strpos( $ek, 'rule_' ) ) {
					unset( $existing[ $ek ] );
				}
			}
			WC()->session->set( 'cfm_optional_fees', array_merge( $existing, $selected ) );
			return;
		}

		WC()->session->set( 'cfm_optional_fees', array_merge( $existing, $selected ) );
	}

	/**
	 * Normalize posted fee fields to rule_* / group_* map.
	 *
	 * @param array $map Map.
	 * @return array
	 */
	private function normalize_optional_map( array $map ) {
		$selected = array();
		foreach ( $map as $key => $value ) {
			if ( is_array( $value ) ) {
				continue;
			}
			$key = (string) $key;
			if ( 0 === strpos( $key, 'cfm_fee_rule_' ) ) {
				$rule_id = (int) str_replace( 'cfm_fee_rule_', '', $key );
				if ( $rule_id && $value ) {
					$selected[ 'rule_' . $rule_id ] = '1';
				}
				continue;
			}
			if ( 0 === strpos( $key, 'cfm_fee_group_' ) ) {
				$group = sanitize_key( str_replace( 'cfm_fee_group_', '', $key ) );
				$selected[ 'group_' . $group ] = sanitize_text_field( (string) $value );
				continue;
			}
			if ( 0 === strpos( $key, 'rule_' ) || 0 === strpos( $key, 'group_' ) ) {
				$selected[ sanitize_key( $key ) ] = sanitize_text_field( (string) $value );
			}
		}
		return $selected;
	}

	/**
	 * Render optional fee fields.
	 */
	public function render_fields() {
		if ( 'yes' !== cfm()->get_setting( 'enable_optional_fees', 'yes' ) ) {
			return;
		}
		if ( did_action( 'cfm_optional_fees_rendered' ) ) {
			return;
		}
		$this->output_fields();
		do_action( 'cfm_optional_fees_rendered' );
	}

	/**
	 * Fallback placement.
	 */
	public function render_fields_fallback() {
		if ( did_action( 'cfm_optional_fees_rendered' ) ) {
			return;
		}
		if ( 'yes' !== cfm()->get_setting( 'enable_optional_fees', 'yes' ) ) {
			return;
		}
		$this->output_fields();
		do_action( 'cfm_optional_fees_rendered' );
	}

	/**
	 * Output HTML fields.
	 */
	private function output_fields() {
		if ( ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		$context = CFM_Context::from_cart();
		$options = cfm()->applier->matcher()->get_available_optional( $context );
		if ( empty( $options ) ) {
			return;
		}

		$selected = WC()->session ? WC()->session->get( 'cfm_optional_fees', array() ) : array();
		if ( ! is_array( $selected ) ) {
			$selected = array();
		}

		// Group radio/select options.
		$groups   = array();
		$standalone = array();

		foreach ( $options as $opt ) {
			$ui = $opt['ui_type'];
			if ( in_array( $ui, array( 'radio', 'select' ), true ) && ! empty( $opt['group'] ) ) {
				$groups[ $opt['group'] ][] = $opt;
			} else {
				$standalone[] = $opt;
			}
		}

		echo '<div class="cfm-optional-fees" id="cfm-optional-fees">';
		echo '<h3>' . esc_html__( 'Optional extras', 'checkout-fee-manager' ) . '</h3>';
		echo '<input type="hidden" name="cfm_optional_present" value="1" />';

		foreach ( $standalone as $opt ) {
			$this->render_checkbox_or_toggle( $opt, $selected );
		}

		foreach ( $groups as $group_key => $items ) {
			$ui = $items[0]['ui_type'];
			if ( 'select' === $ui ) {
				$this->render_select_group( $group_key, $items, $selected );
			} else {
				$this->render_radio_group( $group_key, $items, $selected );
			}
		}

		echo '</div>';
	}

	/**
	 * Checkbox / toggle field.
	 *
	 * @param array $opt      Option.
	 * @param array $selected Selected.
	 */
	private function render_checkbox_or_toggle( array $opt, array $selected ) {
		$id      = 'cfm_fee_rule_' . $opt['rule_id'];
		$key     = 'rule_' . $opt['rule_id'];
		$checked = ! empty( $selected[ $key ] ) || ( empty( $selected ) && ! empty( $opt['default'] ) );
		$ui      = $opt['ui_type'];
		$class   = 'toggle' === $ui ? 'cfm-optional-fees__toggle' : 'cfm-optional-fees__checkbox';
		$amount  = wc_price( $opt['amount'] );
		?>
		<p class="form-row <?php echo esc_attr( $class ); ?>">
			<label for="<?php echo esc_attr( $id ); ?>" class="woocommerce-form__label-for-checkbox checkbox">
				<input type="checkbox"
					class="woocommerce-form__input-checkbox input-checkbox cfm-optional-input"
					name="cfm_fee_rule_<?php echo esc_attr( $opt['rule_id'] ); ?>"
					id="<?php echo esc_attr( $id ); ?>"
					value="1"
					data-rule-id="<?php echo esc_attr( $opt['rule_id'] ); ?>"
					<?php checked( $checked ); ?> />
				<span>
					<?php echo esc_html( $opt['label'] ); ?>
					<strong class="cfm-optional-amount">(+<?php echo wp_kses_post( $amount ); ?>)</strong>
				</span>
			</label>
			<?php if ( ! empty( $opt['description'] ) ) : ?>
				<span class="description"><?php echo esc_html( $opt['description'] ); ?></span>
			<?php endif; ?>
		</p>
		<?php
	}

	/**
	 * Radio group.
	 *
	 * @param string $group    Group key.
	 * @param array  $items    Items.
	 * @param array  $selected Selected.
	 */
	private function render_radio_group( $group, array $items, array $selected ) {
		$sel_key = 'group_' . $group;
		$current = isset( $selected[ $sel_key ] ) ? $selected[ $sel_key ] : '';
		echo '<fieldset class="cfm-optional-fees__radio-group">';
		echo '<legend>' . esc_html( ucwords( str_replace( array( '-', '_' ), ' ', $group ) ) ) . '</legend>';

		// None option.
		$none_id = 'cfm_fee_group_' . $group . '_none';
		echo '<label><input type="radio" class="cfm-optional-input" name="cfm_fee_group_' . esc_attr( $group ) . '" id="' . esc_attr( $none_id ) . '" value="" ' . checked( $current, '', false ) . ' /> ';
		echo esc_html__( 'None', 'checkout-fee-manager' ) . '</label>';

		foreach ( $items as $opt ) {
			$id = 'cfm_fee_group_' . $group . '_' . $opt['rule_id'];
			$val = (string) $opt['rule_id'];
			$is_checked = (string) $current === $val || ( '' === $current && ! empty( $opt['default'] ) );
			echo '<label for="' . esc_attr( $id ) . '">';
			echo '<input type="radio" class="cfm-optional-input" name="cfm_fee_group_' . esc_attr( $group ) . '" id="' . esc_attr( $id ) . '" value="' . esc_attr( $val ) . '" ' . checked( $is_checked, true, false ) . ' /> ';
			echo esc_html( $opt['label'] ) . ' <strong>(+' . wp_kses_post( wc_price( $opt['amount'] ) ) . ')</strong>';
			echo '</label>';
		}
		echo '</fieldset>';
	}

	/**
	 * Select dropdown group.
	 *
	 * @param string $group    Group.
	 * @param array  $items    Items.
	 * @param array  $selected Selected.
	 */
	private function render_select_group( $group, array $items, array $selected ) {
		$sel_key = 'group_' . $group;
		$current = isset( $selected[ $sel_key ] ) ? $selected[ $sel_key ] : '';
		$id      = 'cfm_fee_group_' . $group;
		echo '<p class="form-row cfm-optional-fees__select">';
		echo '<label for="' . esc_attr( $id ) . '">' . esc_html( ucwords( str_replace( array( '-', '_' ), ' ', $group ) ) ) . '</label>';
		echo '<select name="cfm_fee_group_' . esc_attr( $group ) . '" id="' . esc_attr( $id ) . '" class="cfm-optional-input">';
		echo '<option value="">' . esc_html__( 'No thanks', 'checkout-fee-manager' ) . '</option>';
		foreach ( $items as $opt ) {
			$val = (string) $opt['rule_id'];
			printf(
				'<option value="%s" %s>%s (+%s)</option>',
				esc_attr( $val ),
				selected( (string) $current === $val, true, false ),
				esc_html( $opt['label'] ),
				esc_html( wp_strip_all_tags( wc_price( $opt['amount'] ) ) )
			);
		}
		echo '</select></p>';
	}
}
