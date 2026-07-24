<?php
/**
 * Import / export rules.
 *
 * @package CheckoutFeeManager
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class CFM_Admin_Import_Export
 */
class CFM_Admin_Import_Export {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_post_cfm_export_rules', array( $this, 'export' ) );
		add_action( 'admin_post_cfm_import_rules', array( $this, 'import' ) );
	}

	/**
	 * Export JSON or CSV.
	 */
	public function export() {
		if ( ! CFM_Capabilities::can_manage() ) {
			wp_die( esc_html__( 'Permission denied.', 'checkout-fee-manager' ) );
		}
		check_admin_referer( 'cfm_export_rules' );

		$format = isset( $_GET['format'] ) ? sanitize_key( wp_unslash( $_GET['format'] ) ) : 'json'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$rules  = cfm()->rules->export();

		if ( 'csv' === $format ) {
			$this->export_csv( $rules );
			return;
		}

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=cfm-rules-' . gmdate( 'Y-m-d' ) . '.json' );
		echo wp_json_encode(
			array(
				'plugin'  => 'checkout-fee-manager',
				'version' => CFM_VERSION,
				'rules'   => $rules,
			),
			JSON_PRETTY_PRINT
		);
		exit;
	}

	/**
	 * Export CSV.
	 *
	 * @param array $rules Rules.
	 */
	private function export_csv( array $rules ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=cfm-rules-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fputcsv(
			$out,
			array( 'name', 'slug', 'status', 'fee_type', 'fee_amount', 'percentage_base', 'priority', 'taxable', 'is_optional', 'is_discount', 'is_waiver', 'condition_logic', 'conditions', 'description' )
		);
		foreach ( $rules as $r ) {
			fputcsv(
				$out,
				array(
					$r['name'],
					$r['slug'],
					$r['status'],
					$r['fee_type'],
					$r['fee_amount'],
					$r['percentage_base'],
					$r['priority'],
					$r['taxable'],
					$r['is_optional'],
					$r['is_discount'],
					$r['is_waiver'],
					$r['condition_logic'],
					wp_json_encode( $r['conditions'] ),
					$r['description'],
				)
			);
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Import upload.
	 */
	public function import() {
		if ( ! CFM_Capabilities::can_manage() ) {
			wp_die( esc_html__( 'Permission denied.', 'checkout-fee-manager' ) );
		}
		check_admin_referer( 'cfm_import_rules' );

		$overwrite = ! empty( $_POST['overwrite'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( empty( $_FILES['import_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_safe_redirect( admin_url( 'admin.php?page=cfm-import-export&error=nofile' ) );
			exit;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$tmp  = $_FILES['import_file']['tmp_name']; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$name = isset( $_FILES['import_file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['import_file']['name'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$size = isset( $_FILES['import_file']['size'] ) ? (int) $_FILES['import_file']['size'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		// Reject non-upload paths, oversized payloads, and unexpected extensions.
		$max_bytes = 2 * MB_IN_BYTES;
		if ( ! is_uploaded_file( $tmp ) || $size <= 0 || $size > $max_bytes ) {
			wp_safe_redirect( admin_url( 'admin.php?page=cfm-import-export&error=size' ) );
			exit;
		}
		if ( ! preg_match( '/\.(json|csv)$/i', $name ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=cfm-import-export&error=type' ) );
			exit;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$raw = file_get_contents( $tmp );
		if ( false === $raw || '' === $raw ) {
			wp_safe_redirect( admin_url( 'admin.php?page=cfm-import-export&error=parse' ) );
			exit;
		}

		$items = array();
		if ( preg_match( '/\.csv$/i', $name ) ) {
			$items = $this->parse_csv( $raw );
		} else {
			$json = json_decode( $raw, true );
			if ( isset( $json['rules'] ) && is_array( $json['rules'] ) ) {
				$items = $json['rules'];
			} elseif ( is_array( $json ) && isset( $json[0] ) ) {
				$items = $json;
			}
		}

		// Cap bulk import size to avoid memory exhaustion.
		if ( count( $items ) > 500 ) {
			$items = array_slice( $items, 0, 500 );
		}

		if ( empty( $items ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=cfm-import-export&error=parse' ) );
			exit;
		}

		$result = cfm()->rules->import( $items, $overwrite );
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'cfm-import-export',
					'created' => $result['created'],
					'updated' => $result['updated'],
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Parse simple CSV export.
	 *
	 * @param string $raw Raw CSV.
	 * @return array
	 */
	private function parse_csv( $raw ) {
		$lines = preg_split( '/\r\n|\r|\n/', $raw );
		if ( count( $lines ) < 2 ) {
			return array();
		}
		$header = str_getcsv( array_shift( $lines ) );
		$items  = array();
		foreach ( $lines as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$row = str_getcsv( $line );
			$data = array();
			foreach ( $header as $i => $col ) {
				$data[ $col ] = isset( $row[ $i ] ) ? $row[ $i ] : '';
			}
			if ( ! empty( $data['conditions'] ) ) {
				$decoded = json_decode( $data['conditions'], true );
				$data['conditions'] = is_array( $decoded ) ? $decoded : array();
			}
			$items[] = $data;
		}
		return $items;
	}
}
