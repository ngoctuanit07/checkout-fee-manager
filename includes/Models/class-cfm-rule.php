<?php
/**
 * Fee rule model.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Rule
 */
class CFM_Rule {

	/**
	 * Rule data.
	 *
	 * @var array
	 */
	protected $data = array();

	/**
	 * Defaults.
	 *
	 * @var array
	 */
	protected static $defaults = array(
		'id'               => 0,
		'name'             => '',
		'slug'             => '',
		'description'      => '',
		'status'           => 'enabled',
		'fee_type'         => 'fixed',
		'fee_amount'       => 0,
		'fee_amount_type'  => 'fixed',
		'percentage_base'  => 'subtotal',
		'min_fee'          => null,
		'max_fee'          => null,
		'fee_cap'          => null,
		'taxable'          => 0,
		'tax_class'        => '',
		'priority'         => 10,
		'conditions'       => array(),
		'condition_logic'  => 'and',
		'calculation_data' => array(),
		'optional_data'    => array(),
		'schedule_data'    => array(),
		'visibility'       => array( 'checkout', 'cart', 'admin_order', 'email' ),
		'messages'         => array(),
		'template_key'     => '',
		'is_optional'      => 0,
		'is_waiver'        => 0,
		'is_discount'      => 0,
		'apply_mode'       => 'add',
		'meta'             => array(),
		'created_at'       => '',
		'updated_at'       => '',
	);

	/**
	 * Constructor.
	 *
	 * @param array|object $data Raw data.
	 */
	public function __construct( $data = array() ) {
		if ( is_object( $data ) ) {
			$data = (array) $data;
		}
		$this->data = self::$defaults;
		if ( ! empty( $data ) ) {
			$this->hydrate( $data );
		}
	}

	/**
	 * Hydrate from DB/array.
	 *
	 * @param array $data Data.
	 */
	public function hydrate( array $data ) {
		foreach ( $data as $key => $value ) {
			if ( ! array_key_exists( $key, self::$defaults ) ) {
				continue;
			}
			if ( in_array( $key, array( 'conditions', 'calculation_data', 'optional_data', 'schedule_data', 'visibility', 'messages', 'meta' ), true ) ) {
				if ( is_string( $value ) ) {
					$decoded = json_decode( $value, true );
					$value   = is_array( $decoded ) ? $decoded : array();
				}
				if ( ! is_array( $value ) ) {
					$value = array();
				}
			}
			if ( in_array( $key, array( 'taxable', 'is_optional', 'is_waiver', 'is_discount' ), true ) ) {
				$value = (int) $value;
			}
			if ( in_array( $key, array( 'fee_amount', 'min_fee', 'max_fee', 'fee_cap', 'priority', 'id' ), true ) && '' !== $value && null !== $value ) {
				if ( 'priority' === $key || 'id' === $key ) {
					$value = (int) $value;
				} else {
					$value = (float) $value;
				}
			}
			$this->data[ $key ] = $value;
		}
	}

	/**
	 * Magic getter.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public function __get( $key ) {
		return isset( $this->data[ $key ] ) ? $this->data[ $key ] : null;
	}

	/**
	 * Magic isset.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	public function __isset( $key ) {
		return isset( $this->data[ $key ] );
	}

	/**
	 * Set property.
	 *
	 * @param string $key   Key.
	 * @param mixed  $value Value.
	 */
	public function set( $key, $value ) {
		if ( array_key_exists( $key, self::$defaults ) ) {
			$this->data[ $key ] = $value;
		}
	}

	/**
	 * Get all data.
	 *
	 * @return array
	 */
	public function to_array() {
		return $this->data;
	}

	/**
	 * Whether rule is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return 'enabled' === $this->data['status'];
	}

	/**
	 * Whether rule is optional (customer-selected).
	 *
	 * @return bool
	 */
	public function is_optional() {
		return ! empty( $this->data['is_optional'] );
	}

	/**
	 * Whether this is a discount (negative fee).
	 *
	 * @return bool
	 */
	public function is_discount() {
		return ! empty( $this->data['is_discount'] );
	}

	/**
	 * Whether this is a waiver rule.
	 *
	 * @return bool
	 */
	public function is_waiver() {
		return ! empty( $this->data['is_waiver'] );
	}

	/**
	 * Whether fee is taxable.
	 *
	 * @return bool
	 */
	public function is_taxable() {
		return ! empty( $this->data['taxable'] );
	}

	/**
	 * Display label for fee line.
	 *
	 * @return string
	 */
	public function get_label() {
		$prefix = cfm()->get_setting( 'fee_label_prefix', '' );
		$label  = $this->data['name'];
		if ( $prefix ) {
			$label = $prefix . $label;
		}
		/**
		 * Filter fee display label.
		 *
		 * @param string   $label Label.
		 * @param CFM_Rule $rule  Rule.
		 */
		return apply_filters( 'cfm_fee_label', $label, $this );
	}

	/**
	 * Get conditions (normalized groups).
	 *
	 * Supports:
	 * - Flat list of conditions with top-level condition_logic
	 * - Nested groups: [ { logic: 'and', conditions: [...] }, ... ]
	 *
	 * @return array
	 */
	public function get_conditions() {
		return is_array( $this->data['conditions'] ) ? $this->data['conditions'] : array();
	}

	/**
	 * Prepare row for DB insert/update.
	 *
	 * @return array
	 */
	public function to_db_row() {
		$row = $this->data;
		foreach ( array( 'conditions', 'calculation_data', 'optional_data', 'schedule_data', 'visibility', 'messages', 'meta' ) as $json_key ) {
			$row[ $json_key ] = wp_json_encode( isset( $row[ $json_key ] ) ? $row[ $json_key ] : array() );
		}
		// Nullables.
		foreach ( array( 'min_fee', 'max_fee', 'fee_cap' ) as $nullable ) {
			if ( '' === $row[ $nullable ] || null === $row[ $nullable ] ) {
				$row[ $nullable ] = null;
			}
		}
		unset( $row['created_at'], $row['updated_at'] );
		if ( empty( $row['id'] ) ) {
			unset( $row['id'] );
		}
		return $row;
	}

	/**
	 * Check schedule window.
	 *
	 * @param int|null $timestamp Timestamp.
	 * @return bool
	 */
	public function is_within_schedule( $timestamp = null ) {
		$schedule = $this->data['schedule_data'];
		if ( empty( $schedule ) || ! is_array( $schedule ) ) {
			return true;
		}

		$timestamp = $timestamp ? $timestamp : current_time( 'timestamp' );
		$tz_date   = wp_date( 'Y-m-d', $timestamp );
		$tz_time   = wp_date( 'H:i', $timestamp );

		if ( ! empty( $schedule['start_date'] ) && $tz_date < $schedule['start_date'] ) {
			return false;
		}
		if ( ! empty( $schedule['end_date'] ) && $tz_date > $schedule['end_date'] ) {
			return false;
		}
		if ( ! empty( $schedule['start_time'] ) && $tz_time < $schedule['start_time'] ) {
			// If both start and end time set for same-day window.
			if ( ! empty( $schedule['end_time'] ) && $schedule['start_time'] <= $schedule['end_time'] ) {
				return false;
			}
		}
		if ( ! empty( $schedule['end_time'] ) && $tz_time > $schedule['end_time'] ) {
			if ( ! empty( $schedule['start_time'] ) && $schedule['start_time'] <= $schedule['end_time'] ) {
				return false;
			}
		}

		// Days of week restriction inside schedule.
		if ( ! empty( $schedule['days'] ) && is_array( $schedule['days'] ) ) {
			$dow = (string) wp_date( 'w', $timestamp );
			if ( ! in_array( $dow, array_map( 'strval', $schedule['days'] ), true ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Visibility check.
	 *
	 * @param string $target Target key.
	 * @return bool
	 */
	public function is_visible_on( $target ) {
		$vis = $this->data['visibility'];
		if ( empty( $vis ) ) {
			return true;
		}
		return in_array( $target, (array) $vis, true );
	}
}
