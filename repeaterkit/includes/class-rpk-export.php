<?php
/**
 * RepeaterKit - Row Data JSON & CSV Export / Import Endpoint
 *
 * Implements secure per-field JSON and CSV export and import of row data.
 * Adheres strictly to security requirements:
 * - Nonce verification (`check_ajax_referer`)
 * - Capability checks per target post/object
 * - Strict payload size limits (500 KB)
 * - Schema and type validation before importing
 * - CSV formula-injection neutralization
 *
 * @package RepeaterKit
 * @since   1.0.0
 */

declare(strict_types=1);

namespace RepeaterKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Export.
 *
 * Implements JSON and CSV row export and import handlers.
 */
class Export {

	/**
	 * Maximum allowed import payload in bytes (500 KB).
	 */
	public const MAX_PAYLOAD_BYTES = 512000;

	/**
	 * Register AJAX endpoints.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_action( 'wp_ajax_repeaterkit_export_rows', array( __CLASS__, 'handle_export_rows' ) );
		add_action( 'wp_ajax_repeaterkit_import_rows', array( __CLASS__, 'handle_import_rows' ) );
		add_action( 'wp_ajax_repeaterkit_export_csv', array( __CLASS__, 'handle_export_csv' ) );
		add_action( 'wp_ajax_repeaterkit_import_csv', array( __CLASS__, 'handle_import_csv' ) );
	}

	/**
	 * Validate AJAX nonce, user capability, and target field.
	 *
	 * @return array{post_id:int,field:array}
	 */
	protected static function authorize_request(): array {
		check_ajax_referer( 'repeaterkit_ajax_nonce', 'nonce' );

		$post_id   = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$field_key = isset( $_POST['field_key'] ) ? sanitize_key( (string) $_POST['field_key'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( ! $field_key ) {
			wp_send_json_error( array( 'message' => __( 'Missing field key.', 'repeaterkit' ) ), 400 );
		}

		if ( $post_id > 0 ) {
			if ( ! current_user_can( 'edit_post', $post_id ) ) {
				wp_send_json_error( array( 'message' => __( 'Permission denied.', 'repeaterkit' ) ), 403 );
			}
		} elseif ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'repeaterkit' ) ), 403 );
		}

		$field = function_exists( 'acf_get_field' ) ? acf_get_field( $field_key ) : null;
		if ( ! $field || ! is_array( $field ) ) {
			wp_send_json_error( array( 'message' => __( 'Field not found.', 'repeaterkit' ) ), 404 );
		}

		return array(
			'post_id' => $post_id,
			'field'   => Schema::normalize_field( $field ),
		);
	}

	/**
	 * Export rows as sanitized JSON.
	 *
	 * @return void
	 */
	public static function handle_export_rows(): void {
		$ctx   = self::authorize_request();
		$field = $ctx['field'];

		$raw_value = get_post_meta( $ctx['post_id'], $field['name'], true );
		$rows      = Storage::load_rows( $raw_value, $field );

		wp_send_json_success(
			array(
				'field' => $field['name'],
				'count' => count( $rows ),
				'rows'  => $rows,
			)
		);
	}

	/**
	 * Import and validate rows from JSON.
	 *
	 * @return void
	 */
	public static function handle_import_rows(): void {
		$ctx        = self::authorize_request();
		$post_id    = $ctx['post_id'];
		$field      = $ctx['field'];
		$json_input = isset( $_POST['json_data'] ) ? wp_unslash( (string) $_POST['json_data'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( strlen( $json_input ) > self::MAX_PAYLOAD_BYTES ) {
			wp_send_json_error( array( 'message' => __( 'Payload exceeds 500 KB limit.', 'repeaterkit' ) ), 413 );
		}

		$decoded = json_decode( $json_input, true );
		if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid JSON syntax.', 'repeaterkit' ) ), 400 );
		}

		$raw_rows          = isset( $decoded['rows'] ) && is_array( $decoded['rows'] ) ? $decoded['rows'] : $decoded;
		$submission_format = array();
		foreach ( $raw_rows as $idx => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$row_id                       = 'r_' . substr( md5( (string) $idx . microtime() ), 0, 8 );
			$submission_format[ $row_id ] = $row;
		}

		$sanitized_rows = Storage::save_rows( $submission_format, $post_id, $field );
		if ( $post_id > 0 ) {
			update_post_meta( $post_id, $field['name'], $sanitized_rows );
		}

		wp_send_json_success(
			array(
				'count' => count( $sanitized_rows ),
				'rows'  => $sanitized_rows,
			)
		);
	}

	/**
	 * Neutralize spreadsheet formula injection on CSV export cells.
	 *
	 * @param string $value Raw cell string.
	 * @return string Safe CSV cell value.
	 */
	public static function escape_csv_cell( string $value ): string {
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $value;
		}
		return $value;
	}

	/**
	 * Export rows as RFC-4180 CSV with formula-injection protection.
	 *
	 * @return void
	 */
	public static function handle_export_csv(): void {
		$ctx       = self::authorize_request();
		$field     = $ctx['field'];
		$raw_value = get_post_meta( $ctx['post_id'], $field['name'], true );
		$rows      = Storage::load_rows( $raw_value, $field );

		$columns = array();
		foreach ( $field['sub_fields'] as $sf ) {
			$columns[] = $sf['name'];
		}

		$handle = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		if ( false === $handle ) {
			wp_send_json_error( array( 'message' => __( 'Unable to generate CSV.', 'repeaterkit' ) ), 500 );
		}

		fputcsv( $handle, $columns );
		foreach ( $rows as $row ) {
			$line = array();
			foreach ( $columns as $col ) {
				$val    = $row[ $col ] ?? '';
				$str    = is_array( $val ) ? wp_json_encode( $val ) : (string) $val;
				$line[] = self::escape_csv_cell( (string) $str );
			}
			fputcsv( $handle, $line );
		}

		rewind( $handle );
		$csv = stream_get_contents( $handle );
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose

		wp_send_json_success(
			array(
				'field' => $field['name'],
				'count' => count( $rows ),
				'csv'   => (string) $csv,
			)
		);
	}

	/**
	 * Import and sanitize rows from CSV.
	 *
	 * @return void
	 */
	public static function handle_import_csv(): void {
		$ctx       = self::authorize_request();
		$post_id   = $ctx['post_id'];
		$field     = $ctx['field'];
		$csv_input = isset( $_POST['csv_data'] ) ? wp_unslash( (string) $_POST['csv_data'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( strlen( $csv_input ) > self::MAX_PAYLOAD_BYTES ) {
			wp_send_json_error( array( 'message' => __( 'Payload exceeds 500 KB limit.', 'repeaterkit' ) ), 413 );
		}

		$rows_raw = self::parse_csv_rows( $csv_input );
		if ( empty( $rows_raw ) ) {
			wp_send_json_error( array( 'message' => __( 'No valid CSV rows found.', 'repeaterkit' ) ), 400 );
		}

		$submission_format = array();
		foreach ( $rows_raw as $idx => $row ) {
			$row_id                       = 'r_' . substr( md5( (string) $idx . microtime() ), 0, 8 );
			$submission_format[ $row_id ] = $row;
		}

		$sanitized_rows = Storage::save_rows( $submission_format, $post_id, $field );
		if ( $post_id > 0 ) {
			update_post_meta( $post_id, $field['name'], $sanitized_rows );
		}

		wp_send_json_success(
			array(
				'count' => count( $sanitized_rows ),
				'rows'  => $sanitized_rows,
			)
		);
	}

	/**
	 * Parse CSV string into associative row arrays using first row as column headers.
	 *
	 * @param string $csv_input Raw CSV text.
	 * @return array
	 */
	public static function parse_csv_rows( string $csv_input ): array {
		$lines = preg_split( '/\r\n|\r|\n/', trim( $csv_input ) );
		if ( ! is_array( $lines ) || count( $lines ) < 2 ) {
			return array();
		}

		$headers = array_map( 'sanitize_key', str_getcsv( (string) array_shift( $lines ) ) );
		$headers = array_filter( $headers );
		if ( empty( $headers ) ) {
			return array();
		}

		$parsed = array();
		foreach ( $lines as $line ) {
			if ( '' === trim( (string) $line ) ) {
				continue;
			}
			$values = str_getcsv( (string) $line );
			$row    = array();
			foreach ( $headers as $idx => $col_name ) {
				$row[ $col_name ] = $values[ $idx ] ?? '';
			}
			$parsed[] = $row;
		}

		return $parsed;
	}
}
