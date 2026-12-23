<?php
/**
 * RepeaterKit - No-Code Frontend Shortcode & Shared Renderer
 *
 * Provides the [repeaterkit] shortcode and shared safe rendering engine
 * used by both the shortcode and the Gutenberg Loop Block.
 *
 * @package RepeaterKit
 * @since   1.1.0
 */

declare(strict_types=1);

namespace RepeaterKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Shortcode.
 *
 * Renders RepeaterKit fields on the frontend without custom PHP.
 */
class Shortcode {

	/**
	 * Register shortcode hook.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_shortcode( 'repeaterkit', array( __CLASS__, 'handle_shortcode' ) );
	}

	/**
	 * Shortcode callback for [repeaterkit].
	 *
	 * @param array|string $atts Shortcode attributes.
	 * @return string Escaped HTML output.
	 */
	public static function handle_shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'field'   => '',
				'post_id' => 0,
				'layout'  => 'list',
				'fields'  => '',
				'limit'   => 0,
				'class'   => '',
			),
			is_array( $atts ) ? $atts : array(),
			'repeaterkit'
		);

		return self::render_repeater( $atts );
	}

	/**
	 * Render a RepeaterKit field into safe HTML.
	 *
	 * @param array $args Render arguments.
	 * @return string
	 */
	public static function render_repeater( array $args ): string {
		$field_name = sanitize_key( (string) ( $args['field'] ?? '' ) );
		if ( '' === $field_name ) {
			return '';
		}

		$post_id = ! empty( $args['post_id'] ) ? absint( $args['post_id'] ) : (int) get_the_ID();
		if ( $post_id <= 0 ) {
			return '';
		}

		$layout = sanitize_key( (string) ( $args['layout'] ?? 'list' ) );
		if ( ! in_array( $layout, array( 'list', 'grid', 'table', 'accordion' ), true ) ) {
			$layout = 'list';
		}

		$limit        = max( 0, absint( $args['limit'] ?? 0 ) );
		$custom_class = sanitize_html_class( (string) ( $args['class'] ?? '' ) );
		$only_fields  = array();
		if ( ! empty( $args['fields'] ) ) {
			$only_fields = array_filter( array_map( 'sanitize_key', explode( ',', (string) $args['fields'] ) ) );
		}

		$rows = function_exists( 'repeaterkit_get_rows' ) ? repeaterkit_get_rows( $field_name, $post_id ) : array();
		if ( empty( $rows ) || ! is_array( $rows ) ) {
			return '';
		}

		if ( $limit > 0 ) {
			$rows = array_slice( $rows, 0, $limit );
		}

		// Resolve field schema if available for human labels and types.
		$field_obj = function_exists( 'get_field_object' ) ? get_field_object( $field_name, $post_id, false, false ) : null;
		$sf_map    = array();
		if ( is_array( $field_obj ) && ! empty( $field_obj['sub_fields'] ) && is_array( $field_obj['sub_fields'] ) ) {
			foreach ( $field_obj['sub_fields'] as $sf ) {
				if ( ! empty( $sf['name'] ) ) {
					$sf_map[ $sf['name'] ] = $sf;
				}
			}
		}

		wp_enqueue_style(
			'repeaterkit-frontend-css',
			REPEATERKIT_URL . 'assets/css/rpk-frontend.css',
			array(),
			REPEATERKIT_VERSION
		);

		$columns = self::resolve_columns( $rows, $sf_map, $only_fields );
		if ( empty( $columns ) ) {
			return '';
		}

		$wrapper_class = trim( 'rpk-frontend rpk-frontend--' . $layout . ' ' . $custom_class );

		ob_start();
		if ( 'table' === $layout ) {
			echo '<table class="' . esc_attr( $wrapper_class ) . '"><thead><tr>';
			foreach ( $columns as $col_name ) {
				$label = $sf_map[ $col_name ]['label'] ?? ucwords( str_replace( '_', ' ', $col_name ) );
				echo '<th>' . esc_html( (string) $label ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $rows as $row ) {
				echo '<tr>';
				foreach ( $columns as $col_name ) {
					$sf = $sf_map[ $col_name ] ?? array( 'type' => 'text' );
					echo '<td>' . self::format_cell_html( $row[ $col_name ] ?? '', $sf ) . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside format_cell_html().
				}
				echo '</tr>';
			}
			echo '</tbody></table>';
		} elseif ( 'accordion' === $layout ) {
			$title_col = $columns[0];
			$body_cols = array_slice( $columns, 1 );
			echo '<div class="' . esc_attr( $wrapper_class ) . ' rpk-frontend__accordion">';
			foreach ( $rows as $idx => $row ) {
				$heading = (string) ( $row[ $title_col ] ?? '' );
				if ( '' === $heading ) {
					/* translators: %d: Item number */
					$heading = sprintf( __( 'Item %d', 'repeaterkit' ), $idx + 1 );
				}
				echo '<details class="rpk-frontend__acc-item"' . ( 0 === $idx ? ' open' : '' ) . '>';
				echo '<summary class="rpk-frontend__acc-summary">' . esc_html( wp_strip_all_tags( $heading ) ) . '</summary>';
				echo '<div class="rpk-frontend__acc-body">';
				foreach ( $body_cols as $col_name ) {
					$val = $row[ $col_name ] ?? '';
					if ( '' === $val || null === $val || array() === $val ) {
						continue;
					}
					$sf    = $sf_map[ $col_name ] ?? array( 'type' => 'text' );
					$label = $sf['label'] ?? ucwords( str_replace( '_', ' ', $col_name ) );
					echo '<div class="rpk-frontend__item">';
					echo '<span class="rpk-frontend__label">' . esc_html( (string) $label ) . '</span>';
					echo '<div class="rpk-frontend__value">' . self::format_cell_html( $val, $sf ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo '</div>';
				}
				echo '</div></details>';
			}
			echo '</div>';
		} else {
			echo '<div class="' . esc_attr( $wrapper_class ) . '">';
			foreach ( $rows as $row ) {
				echo '<div class="rpk-frontend__card">';
				foreach ( $columns as $col_name ) {
					$val = $row[ $col_name ] ?? '';
					if ( '' === $val || null === $val || array() === $val ) {
						continue;
					}
					$sf    = $sf_map[ $col_name ] ?? array( 'type' => 'text' );
					$label = $sf['label'] ?? ucwords( str_replace( '_', ' ', $col_name ) );
					echo '<div class="rpk-frontend__item">';
					echo '<span class="rpk-frontend__label">' . esc_html( (string) $label ) . '</span>';
					echo '<div class="rpk-frontend__value">' . self::format_cell_html( $val, $sf ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo '</div>';
				}
				echo '</div>';
			}
			echo '</div>';
		}

		return (string) ob_get_clean();
	}

	/**
	 * Determine ordered list of subfield names to display.
	 *
	 * @param array $rows        Repeater rows.
	 * @param array $sf_map      Subfield schema map.
	 * @param array $only_fields Optional filter list.
	 * @return array
	 */
	protected static function resolve_columns( array $rows, array $sf_map, array $only_fields ): array {
		$cols = ! empty( $sf_map ) ? array_keys( $sf_map ) : array();
		if ( empty( $cols ) && ! empty( $rows[0] ) && is_array( $rows[0] ) ) {
			foreach ( array_keys( $rows[0] ) as $k ) {
				if ( '_rpk_id' !== $k ) {
					$cols[] = $k;
				}
			}
		}
		if ( ! empty( $only_fields ) ) {
			$cols = array_values( array_intersect( $cols, $only_fields ) );
		}
		return $cols;
	}

	/**
	 * Format and strictly escape a single subfield value for frontend HTML output.
	 *
	 * @param mixed $val Subfield value.
	 * @param array $sf  Subfield definition.
	 * @return string Escaped HTML.
	 */
	protected static function format_cell_html( $val, array $sf ): string {
		$type = $sf['type'] ?? 'text';

		if ( 'image' === $type ) {
			$att_id = is_array( $val ) ? (int) ( $val['ID'] ?? $val['id'] ?? 0 ) : (int) $val;
			if ( $att_id > 0 ) {
				return (string) wp_get_attachment_image( $att_id, 'medium' );
			}
			if ( is_string( $val ) && '' !== $val ) {
				return '<img src="' . esc_url( $val ) . '" alt="" loading="lazy" />';
			}
			return '';
		}

		if ( 'file' === $type ) {
			$url = is_array( $val ) ? (string) ( $val['url'] ?? '' ) : ( is_numeric( $val ) ? (string) wp_get_attachment_url( (int) $val ) : (string) $val );
			if ( '' !== $url ) {
				return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Download File', 'repeaterkit' ) . '</a>';
			}
			return '';
		}

		if ( 'url' === $type || 'oembed' === $type ) {
			$url = (string) $val;
			return '' !== $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $url ) . '</a>' : '';
		}

		if ( 'email' === $type ) {
			$email = sanitize_email( (string) $val );
			return '' !== $email ? '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>' : '';
		}

		if ( 'color_picker' === $type ) {
			$hex = sanitize_hex_color( (string) $val );
			if ( $hex ) {
				return '<span class="rpk-frontend__color-swatch" style="background-color:' . esc_attr( $hex ) . ';"></span><code>' . esc_html( $hex ) . '</code>';
			}
			return esc_html( (string) $val );
		}

		if ( 'true_false' === $type ) {
			return ! empty( $val ) ? esc_html__( 'Yes', 'repeaterkit' ) : esc_html__( 'No', 'repeaterkit' );
		}

		if ( 'wysiwyg' === $type ) {
			return wp_kses_post( (string) $val );
		}

		if ( is_array( $val ) ) {
			return esc_html( implode( ', ', array_map( 'strval', $val ) ) );
		}

		return nl2br( esc_html( (string) $val ) );
	}
}
