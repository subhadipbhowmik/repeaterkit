<?php
/**
 * RepeaterKit - Gutenberg Dynamic Block
 *
 * Registers the `repeaterkit/repeater-display` server-rendered block
 * for no-code display in Block Themes and the WordPress Block Editor.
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
 * Class Block.
 *
 * Registers and renders the RepeaterKit Gutenberg block.
 */
class Block {

	/**
	 * Register block hooks.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_action( 'init', array( __CLASS__, 'register_block' ) );
	}

	/**
	 * Register the Gutenberg block and editor script.
	 *
	 * @return void
	 */
	public static function register_block(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'repeaterkit-block-js',
			REPEATERKIT_URL . 'assets/js/rpk-block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
			REPEATERKIT_VERSION,
			true
		);

		wp_localize_script(
			'repeaterkit-block-js',
			'repeaterkitBlockData',
			array(
				'fields' => self::get_available_repeater_fields(),
			)
		);

		register_block_type(
			'repeaterkit/repeater-display',
			array(
				'api_version'     => 2,
				'editor_script'   => 'repeaterkit-block-js',
				'render_callback' => array( __CLASS__, 'render_block' ),
				'attributes'      => array(
					'field'   => array(
						'type'    => 'string',
						'default' => '',
					),
					'layout'  => array(
						'type'    => 'string',
						'default' => 'list',
					),
					'post_id' => array(
						'type'    => 'number',
						'default' => 0,
					),
					'limit'   => array(
						'type'    => 'number',
						'default' => 0,
					),
				),
			)
		);
	}

	/**
	 * Server-side render callback for the block.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( array $attributes ): string {
		$output = Shortcode::render_repeater( $attributes );
		if ( '' === $output && defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return '<div style="padding:14px;border:1px dashed #c3c4c7;background:#f8fafc;color:#50575e;">' . esc_html__( 'RepeaterKit: No rows found for this field on the current post.', 'repeaterkit' ) . '</div>';
		}
		return $output;
	}

	/**
	 * Collect all RepeaterKit fields registered across ACF field groups.
	 *
	 * @return array<int, array{label:string, value:string}>
	 */
	protected static function get_available_repeater_fields(): array {
		$options = array();
		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
			return $options;
		}

		$groups = acf_get_field_groups();
		foreach ( $groups as $group ) {
			$fields = acf_get_fields( $group );
			if ( ! is_array( $fields ) ) {
				continue;
			}
			foreach ( $fields as $f ) {
				if ( ( $f['type'] ?? '' ) === Schema::FIELD_TYPE && ! empty( $f['name'] ) ) {
					$options[] = array(
						'label' => sprintf( '%s (%s)', (string) ( $f['label'] ?? $f['name'] ), (string) $f['name'] ),
						'value' => (string) $f['name'],
					);
				}
			}
		}

		return $options;
	}
}
