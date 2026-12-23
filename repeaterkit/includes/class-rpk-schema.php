<?php
/**
 * RepeaterKit - Schema Normalizer & Model Manager
 *
 * Handles subfield schema definitions, normalization, field configuration validation,
 * and REST API schema generation.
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
 * Class Schema.
 *
 * Normalizes field definitions and generates REST schema.
 */
class Schema {

	/**
	 * Canonical field type name.
	 */
	public const FIELD_TYPE = 'repeaterkit_repeater';

	/**
	 * Default field configuration settings.
	 *
	 * @return array
	 */
	public static function get_field_defaults(): array {
		return array(
			'sub_fields'        => array(),
			'layout'            => 'table',
			'min'               => 0,
			'max'               => 0,
			'button_label'      => __( 'Add Row', 'repeaterkit' ),
			'collapsed'         => '',
			'collapsed_default' => 0,
			'default_rows'      => 0,
			'pagination'        => 0,
			'rows_per_page'     => 10,
			'_rpk_v'            => REPEATERKIT_SCHEMA_VERSION,
		);
	}

	/**
	 * Normalizes a field configuration array, ensuring all settings and subfields
	 * have valid defaults, unique sanitized names, and appropriate structural keys.
	 *
	 * @param array $field Raw field configuration.
	 * @return array Normalized field configuration.
	 */
	public static function normalize_field( array $field ): array {
		$defaults = self::get_field_defaults();
		$field    = array_merge( $defaults, $field );

		// Validate layout option.
		if ( ! in_array( $field['layout'], array( 'table', 'block', 'row' ), true ) ) {
			$field['layout'] = 'table';
		}

		// Ensure positive integer limits.
		$field['min'] = max( 0, (int) $field['min'] );
		$field['max'] = max( 0, (int) $field['max'] );
		if ( $field['max'] > 0 && $field['min'] > $field['max'] ) {
			$field['min'] = $field['max'];
		}

		$field['button_label']      = ! empty( $field['button_label'] ) ? sanitize_text_field( (string) $field['button_label'] ) : __( 'Add Row', 'repeaterkit' );
		$field['collapsed_default'] = ! empty( $field['collapsed_default'] ) ? 1 : 0;
		$field['default_rows']      = max( 0, min( 50, (int) $field['default_rows'] ) );
		$field['pagination']        = ! empty( $field['pagination'] ) ? 1 : 0;
		$field['rows_per_page']     = max( 1, min( 100, (int) $field['rows_per_page'] ) );

		// Normalize subfields.
		$normalized_subfields = array();
		$used_names           = array();

		if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
			foreach ( $field['sub_fields'] as $subfield ) {
				if ( ! is_array( $subfield ) ) {
					continue;
				}

				$normalized_sf = self::normalize_subfield( $subfield, $used_names, $field['key'] ?? 'field_rpk' );
				if ( $normalized_sf ) {
					$used_names[]           = $normalized_sf['name'];
					$normalized_subfields[] = $normalized_sf;
				}
			}
		}

		$field['sub_fields'] = $normalized_subfields;

		return $field;
	}

	/**
	 * Normalize a single subfield definition.
	 *
	 * @param array  $subfield   Raw subfield settings.
	 * @param array  $used_names Array of already claimed subfield names in this repeater.
	 * @param string $parent_key Parent field key.
	 * @return array|null Normalized subfield or null if invalid.
	 */
	public static function normalize_subfield( array $subfield, array $used_names, string $parent_key ): ?array {
		// Subfield type.
		$type = ! empty( $subfield['type'] ) ? sanitize_key( $subfield['type'] ) : 'text';

		// Subfield label.
		$label = ! empty( $subfield['label'] ) ? sanitize_text_field( (string) $subfield['label'] ) : __( 'Field', 'repeaterkit' );

		// Subfield name / slug.
		$name = ! empty( $subfield['name'] ) ? sanitize_key( (string) $subfield['name'] ) : '';
		if ( empty( $name ) ) {
			$name = sanitize_key( str_replace( '-', '_', sanitize_title( $label ) ) );
		}
		if ( empty( $name ) ) {
			$name = 'subfield_' . ( count( $used_names ) + 1 );
		}

		// Ensure uniqueness within this repeater.
		$base_name = $name;
		$suffix    = 1;
		while ( in_array( $name, $used_names, true ) ) {
			$name = $base_name . '_' . $suffix;
			++$suffix;
		}

		// Subfield key.
		$key = ! empty( $subfield['key'] ) ? sanitize_key( (string) $subfield['key'] ) : '';
		if ( empty( $key ) || strpos( $key, 'field_' ) !== 0 ) {
			$key = 'field_' . md5( $parent_key . '_' . $name );
		}

		$normalized = array(
			'key'          => $key,
			'label'        => $label,
			'name'         => $name,
			'type'         => $type,
			'instructions' => ! empty( $subfield['instructions'] ) ? sanitize_text_field( (string) $subfield['instructions'] ) : '',
			'required'     => ! empty( $subfield['required'] ) ? 1 : 0,
			'wrapper'      => array(
				'width' => ! empty( $subfield['wrapper']['width'] ) ? sanitize_text_field( (string) $subfield['wrapper']['width'] ) : '',
				'class' => ! empty( $subfield['wrapper']['class'] ) ? sanitize_text_field( (string) $subfield['wrapper']['class'] ) : '',
				'id'    => ! empty( $subfield['wrapper']['id'] ) ? sanitize_text_field( (string) $subfield['wrapper']['id'] ) : '',
			),
		);

		// Carry over type-specific options (choices, default_value, etc.).
		$allowed_type_keys = array(
			'default_value',
			'placeholder',
			'maxlength',
			'choices',
			'allow_null',
			'multiple',
			'ui',
			'message',
			'layout',
			'min',
			'max',
			'step',
			'return_format',
			'library',
			'mime_types',
			'preview_size',
			'display_format',
			'first_day',
			'rows',
			'new_lines',
			'tabs',
			'toolbar',
			'media_upload',
			'enable_opacity',
			'width',
			'height',
			'conditional_logic',
		);

		foreach ( $allowed_type_keys as $prop ) {
			if ( isset( $subfield[ $prop ] ) ) {
				if ( 'choices' === $prop && is_string( $subfield['choices'] ) ) {
					$normalized['choices'] = self::parse_choices_string( $subfield['choices'] );
				} elseif ( 'conditional_logic' === $prop && is_array( $subfield['conditional_logic'] ) ) {
					$cl  = $subfield['conditional_logic'];
					$op  = (string) ( $cl['operator'] ?? '==' );
					$ops = array( '==', '!=', 'empty', '!empty' );
					$normalized['conditional_logic'] = array(
						'enabled'  => ! empty( $cl['enabled'] ) ? 1 : 0,
						'field'    => sanitize_key( (string) ( $cl['field'] ?? '' ) ),
						'operator' => in_array( $op, $ops, true ) ? $op : '==',
						'value'    => sanitize_text_field( (string) ( $cl['value'] ?? '' ) ),
					);
				} elseif ( in_array( $prop, array( 'allow_null', 'multiple', 'ui', 'media_upload', 'enable_opacity' ), true ) ) {
					$normalized[ $prop ] = ! empty( $subfield[ $prop ] ) ? 1 : 0;
				} elseif ( in_array( $prop, array( 'maxlength', 'rows', 'first_day', 'width', 'height' ), true ) ) {
					$normalized[ $prop ] = '' === (string) $subfield[ $prop ] ? '' : absint( $subfield[ $prop ] );
				} elseif ( is_string( $subfield[ $prop ] ) ) {
					$normalized[ $prop ] = sanitize_text_field( $subfield[ $prop ] );
				} else {
					$normalized[ $prop ] = $subfield[ $prop ];
				}
			}
		}

		return $normalized;
	}

	/**
	 * Parse an ACF-style newline-separated choices string ("value : Label" or "value")
	 * into an associative array.
	 *
	 * @param string $raw Raw textarea string.
	 * @return array
	 */
	public static function parse_choices_string( string $raw ): array {
		$choices = array();
		$lines   = preg_split( '/\r\n|\r|\n/', trim( $raw ) );
		if ( ! is_array( $lines ) ) {
			return $choices;
		}
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			if ( false !== strpos( $line, ' : ' ) ) {
				$parts = explode( ' : ', $line, 2 );
				$val   = sanitize_text_field( trim( $parts[0] ) );
				$label = sanitize_text_field( trim( $parts[1] ) );
			} elseif ( false !== strpos( $line, ':' ) ) {
				$parts = explode( ':', $line, 2 );
				$val   = sanitize_text_field( trim( $parts[0] ) );
				$label = sanitize_text_field( trim( $parts[1] ) );
			} else {
				$val   = sanitize_text_field( $line );
				$label = $val;
			}
			if ( '' !== $val ) {
				$choices[ $val ] = '' !== $label ? $label : $val;
			}
		}
		return $choices;
	}

	/**
	 * Build JSON Schema for the REST API response.
	 *
	 * @param array $field Normalized repeater field.
	 * @return array
	 */
	public static function get_rest_schema( array $field ): array {
		$field = self::normalize_field( $field );

		$item_properties = array(
			'_rpk_id' => array(
				'description' => esc_html__( 'Unique row identifier.', 'repeaterkit' ),
				'type'        => 'string',
			),
		);

		foreach ( $field['sub_fields'] as $sf ) {
			$item_properties[ $sf['name'] ] = array(
				'description' => esc_html( $sf['label'] ?? $sf['name'] ?? '' ),
				'type'        => in_array( $sf['type'] ?? 'text', array( 'number', 'range' ), true ) ? 'number' : 'string',
			);
		}

		$schema = array(
			'description' => ! empty( $field['instructions'] ) ? esc_html( $field['instructions'] ) : esc_html( $field['label'] ?? $field['name'] ?? '' ),
			'type'        => array( 'array', 'null' ),
			'items'       => array(
				'type'       => 'object',
				'properties' => $item_properties,
			),
		);

		if ( ! empty( $field['min'] ) ) {
			$schema['minItems'] = (int) $field['min'];
		}
		if ( ! empty( $field['max'] ) ) {
			$schema['maxItems'] = (int) $field['max'];
		}

		return $schema;
	}
}
