<?php
/**
 * RepeaterKit - Bricks Builder Query Loop & Dynamic Data Integration
 *
 * Registers RepeaterKit as a native Bricks Query Loop type and provides
 * `{rpk_subfield:<name>}` dynamic data tags when Bricks is active.
 *
 * @package RepeaterKit
 * @since   1.2.0
 */

declare(strict_types=1);

namespace RepeaterKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Bricks.
 *
 * Integrates RepeaterKit with Bricks Builder.
 */
class Bricks {

	/**
	 * Register Bricks Builder hooks.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_filter( 'bricks/setup/control_options', array( __CLASS__, 'add_query_type_option' ) );
		add_filter( 'bricks/query/run', array( __CLASS__, 'run_query' ), 10, 2 );
		add_filter( 'bricks/query/loop_object', array( __CLASS__, 'set_loop_object' ), 10, 3 );
		add_filter( 'bricks/dynamic_data/render_tag', array( __CLASS__, 'render_dynamic_tag' ), 10, 3 );
	}

	/**
	 * Add RepeaterKit Repeater to Bricks Query Loop type options.
	 *
	 * @param array $control_options Bricks control options.
	 * @return array
	 */
	public static function add_query_type_option( array $control_options ): array {
		$control_options['queryTypes']['repeaterkit_repeater'] = esc_html__( 'RepeaterKit Repeater', 'repeaterkit' );
		return $control_options;
	}

	/**
	 * Execute Bricks Query Loop for a RepeaterKit field.
	 *
	 * @param array  $results   Default query results.
	 * @param object $query_obj Bricks Query instance.
	 * @return array
	 */
	public static function run_query( $results, $query_obj ) {
		if ( ! is_object( $query_obj ) || ( $query_obj->object_type ?? '' ) !== 'repeaterkit_repeater' ) {
			return $results;
		}

		$settings   = isset( $query_obj->settings ) && is_array( $query_obj->settings ) ? $query_obj->settings : array();
		$field_name = sanitize_key( (string) ( $settings['repeaterkit_field'] ?? '' ) );
		$post_id    = ! empty( $settings['repeaterkit_post_id'] ) ? absint( $settings['repeaterkit_post_id'] ) : get_the_ID();

		if ( '' === $field_name || ! $post_id || ! function_exists( 'repeaterkit_get_rows' ) ) {
			return array();
		}

		return repeaterkit_get_rows( $field_name, $post_id );
	}

	/**
	 * Expose current row array as Bricks loop object.
	 *
	 * @param mixed  $loop_object Current loop object.
	 * @param int    $loop_key    Current loop index.
	 * @param object $query_obj   Bricks Query instance.
	 * @return mixed
	 */
	public static function set_loop_object( $loop_object, $loop_key, $query_obj ) {
		if ( is_object( $query_obj ) && ( $query_obj->object_type ?? '' ) === 'repeaterkit_repeater' ) {
			return $loop_object;
		}
		return $loop_object;
	}

	/**
	 * Render `{rpk_subfield:name}` dynamic data tags inside Bricks loops.
	 *
	 * @param mixed  $tag     Tag string.
	 * @param object $post    Current post object.
	 * @param string $context Render context ('text', 'link', 'image', etc.).
	 * @return mixed
	 */
	public static function render_dynamic_tag( $tag, $post, string $context = 'text' ) {
		if ( ! is_string( $tag ) || 0 !== strpos( $tag, '{rpk_subfield:' ) ) {
			return $tag;
		}

		$sub_name = sanitize_key( trim( str_replace( array( '{rpk_subfield:', '}' ), '', $tag ) ) );
		if ( '' === $sub_name ) {
			return '';
		}

		$val = null;
		if ( class_exists( '\Bricks\Query' ) && method_exists( '\Bricks\Query', 'get_loop_object' ) ) {
			$loop_obj = \Bricks\Query::get_loop_object();
			if ( is_array( $loop_obj ) && array_key_exists( $sub_name, $loop_obj ) ) {
				$val = $loop_obj[ $sub_name ];
			}
		}

		if ( null === $val && function_exists( 'repeaterkit_get_sub_field' ) ) {
			$val = repeaterkit_get_sub_field( $sub_name, '' );
		}

		if ( is_array( $val ) ) {
			return esc_html( implode( ', ', array_map( 'strval', $val ) ) );
		}

		$str = (string) $val;
		if ( 'link' === $context || 'url' === $context ) {
			return esc_url( $str );
		}

		return wp_kses_post( $str );
	}
}
