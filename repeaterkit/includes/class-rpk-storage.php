<?php
/**
 * RepeaterKit - Storage Engine
 *
 * Handles reading, writing, sanitizing, and recovering repeater rows.
 * Implements single-meta structured storage with robust error resilience.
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
 * Class Storage.
 *
 * Handles reading, writing, sanitizing, and recovering repeater rows.
 */
class Storage {

	/**
	 * Load repeater rows from raw database meta.
	 * Safely recovers from empty, malformed, serialized, or JSON-encoded values.
	 *
	 * @param mixed $raw_value Stored post meta value.
	 * @param array $field     Field definition array.
	 * @return array Clean array of row arrays.
	 */
	public static function load_rows( $raw_value, array $field ): array {
		if ( empty( $raw_value ) ) {
			return array();
		}

		$rows = array();

		// Handle string payloads (JSON or serialized).
		if ( is_string( $raw_value ) ) {
			$raw_value = trim( $raw_value );
			$decoded   = json_decode( $raw_value, true );

			if ( json_last_error() === JSON_ERROR_NONE && is_array( $decoded ) ) {
				$rows = $decoded;
			} elseif ( is_serialized( $raw_value ) ) {
				// Safely unserialize without instantiating arbitrary classes.
				// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- Safe fallback for malformed serialized postmeta.
				$unserialized = @unserialize( $raw_value, array( 'allowed_classes' => false ) );
				if ( is_array( $unserialized ) ) {
					$rows = $unserialized;
				} else {
					Logger::warning( 'Failed to unserialize stored repeater meta for field: ' . ( $field['name'] ?? 'unknown' ), 'storage' );
					return array();
				}
			} else {
				Logger::warning( 'Malformed string data in repeater field: ' . ( $field['name'] ?? 'unknown' ), 'storage' );
				return array();
			}
		} elseif ( is_array( $raw_value ) ) {
			$rows = $raw_value;
		} else {
			Logger::warning( 'Invalid data type encountered for repeater field: ' . ( $field['name'] ?? 'unknown' ), 'storage' );
			return array();
		}

		// Ensure all elements are arrays and assign row IDs if missing.
		$normalized_rows = array();
		foreach ( $rows as $idx => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			if ( empty( $row['_rpk_id'] ) ) {
				$row['_rpk_id'] = 'r_' . substr( md5( (string) $idx . microtime() ), 0, 8 );
			}
			$normalized_rows[] = $row;
		}

		return $normalized_rows;
	}

	/**
	 * Process and sanitize incoming form submission before saving to database.
	 *
	 * @param mixed $submitted Raw array from $_POST['acf'][$field['key']] or single JSON string.
	 * @param mixed $post_id   Post or object ID being saved.
	 * @param array $field     Repeater field definition array.
	 * @return array Sanitized array of rows ready for single-meta storage.
	 */
	public static function save_rows( $submitted, $post_id, array $field ): array {
		// Support opt-in single JSON field submission mode to bypass max_input_vars limits.
		if ( is_array( $submitted ) && isset( $submitted['_rpk_json'] ) && is_string( $submitted['_rpk_json'] ) ) {
			$decoded_json = json_decode( wp_unslash( $submitted['_rpk_json'] ), true );
			if ( is_array( $decoded_json ) ) {
				$submitted = $decoded_json;
			}
		} elseif ( is_string( $submitted ) ) {
			$decoded_json = json_decode( wp_unslash( $submitted ), true );
			if ( is_array( $decoded_json ) ) {
				$submitted = $decoded_json;
			}
		}

		if ( ! is_array( $submitted ) || empty( $submitted ) ) {
			return array();
		}

		$field = Schema::normalize_field( $field );

		// Index subfields by key and by name for reliable lookup.
		$subfields_by_key  = array();
		$subfields_by_name = array();
		foreach ( $field['sub_fields'] as $sf ) {
			$subfields_by_key[ $sf['key'] ]   = $sf;
			$subfields_by_name[ $sf['name'] ] = $sf;
		}

		$max_rows = (int) $field['max'];
		$rows     = array();
		$count    = 0;

		foreach ( $submitted as $row_id => $row_data ) {
			if ( ! is_array( $row_data ) ) {
				continue;
			}

			// Enforce server-side maximum rows limit.
			if ( $max_rows > 0 && $count >= $max_rows ) {
				break;
			}

			$clean_row = array(
				'_rpk_id' => sanitize_key( (string) $row_id ),
			);

			// Extract and sanitize known subfields strictly according to schema.
			foreach ( $subfields_by_key as $sf_key => $sf ) {
				$raw_val = null;
				if ( array_key_exists( $sf_key, $row_data ) ) {
					$raw_val = $row_data[ $sf_key ];
				} elseif ( array_key_exists( $sf['name'], $row_data ) ) {
					$raw_val = $row_data[ $sf['name'] ];
				}

				$clean_row[ $sf['name'] ] = Subfields::sanitize_value( $raw_val, $sf );
			}

			$rows[] = $clean_row;
			++$count;
		}

		self::check_max_input_vars( count( $rows ), count( $field['sub_fields'] ) );

		return (array) apply_filters( 'repeaterkit/save_rows', $rows, $post_id, $field );
	}

	/**
	 * Check if repeater field submissions approach PHP max_input_vars limit.
	 *
	 * @param int $row_count      Number of rows being saved.
	 * @param int $subfield_count Number of subfields per row.
	 * @return void
	 */
	public static function check_max_input_vars( int $row_count, int $subfield_count ): void {
		$max_input_vars = (int) ini_get( 'max_input_vars' );
		if ( $max_input_vars <= 0 ) {
			$max_input_vars = 1000;
		}

		$estimated_vars = $row_count * max( 1, $subfield_count );

		if ( $estimated_vars > ( $max_input_vars * 0.85 ) ) {
			Logger::warning(
				sprintf(
					'Repeater submission with %1$d rows x %2$d subfields (%3$d vars) approaches PHP max_input_vars (%4$d).',
					$row_count,
					$subfield_count,
					$estimated_vars,
					$max_input_vars
				),
				'performance'
			);
		}
	}
}
