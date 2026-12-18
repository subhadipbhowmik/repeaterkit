<?php
/**
 * RepeaterKit - Asset Manager
 *
 * Handles conditional enqueueing of CSS and JavaScript assets only on screens
 * where RepeaterKit fields or field group settings are displayed.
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
 * Class Assets.
 *
 * Handles script and style registrations.
 */
class Assets {

	/**
	 * Register asset hooks.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_action( 'acf/input/admin_enqueue_scripts', array( __CLASS__, 'enqueue_input_assets' ) );
		add_action( 'acf/field_group/admin_enqueue_scripts', array( __CLASS__, 'enqueue_field_group_assets' ) );
	}

	/**
	 * Enqueue assets on screens editing posts/terms/users where fields are rendered.
	 *
	 * @return void
	 */
	public static function enqueue_input_assets(): void {
		// Enqueue styles.
		wp_enqueue_style(
			'repeaterkit-field-css',
			REPEATERKIT_URL . 'assets/css/rpk-field.css',
			array(),
			REPEATERKIT_VERSION
		);

		// Enqueue scripts.
		wp_enqueue_script(
			'repeaterkit-field-js',
			REPEATERKIT_URL . 'assets/js/rpk-field.js',
			array( 'jquery', 'jquery-ui-sortable', 'wp-a11y', 'wp-util' ),
			REPEATERKIT_VERSION,
			true
		);

		// Localized parameters for JS.
		wp_localize_script(
			'repeaterkit-field-js',
			'repeaterkitData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'repeaterkit_ajax_nonce' ),
				'strings' => array(
					'deleteConfirm' => __( 'This row contains data. Are you sure you want to remove it?', 'repeaterkit' ),
					'maxReached'    => __( 'Maximum row limit reached.', 'repeaterkit' ),
					'minReached'    => __( 'Minimum row limit reached.', 'repeaterkit' ),
					'rowAdded'      => __( 'New row added.', 'repeaterkit' ),
					'rowDeleted'    => __( 'Row removed.', 'repeaterkit' ),
					'rowMovedUp'    => __( 'Row moved up.', 'repeaterkit' ),
					'rowMovedDown'  => __( 'Row moved down.', 'repeaterkit' ),
					'rowDuplicated' => __( 'Row duplicated.', 'repeaterkit' ),
					'collapsedAll'  => __( 'All rows collapsed.', 'repeaterkit' ),
					'expandedAll'   => __( 'All rows expanded.', 'repeaterkit' ),
					'exportSuccess' => __( 'Row data copied to clipboard.', 'repeaterkit' ),
					'importPrompt'  => __( 'Paste valid JSON row data to import:', 'repeaterkit' ),
					'importSuccess' => __( 'Rows imported successfully.', 'repeaterkit' ),
					'importError'   => __( 'Invalid JSON format or schema mismatch.', 'repeaterkit' ),
				),
			)
		);
	}

	/**
	 * Enqueue assets on ACF Field Group editor screen (subfield builder).
	 *
	 * @return void
	 */
	public static function enqueue_field_group_assets(): void {
		self::enqueue_input_assets();
	}
}
