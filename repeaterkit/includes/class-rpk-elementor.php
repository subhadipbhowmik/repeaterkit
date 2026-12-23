<?php
/**
 * RepeaterKit - Elementor Widget Integration
 *
 * Registers the RepeaterKit Repeater widget when Elementor is active.
 * Safely no-ops if Elementor is not installed.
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
 * Class Elementor.
 *
 * Coordinates Elementor widget registration.
 */
class Elementor {

	/**
	 * Register Elementor hooks.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_action( 'elementor/widgets/register', array( __CLASS__, 'register_widgets' ) );
	}

	/**
	 * Register the RepeaterKit Elementor widget.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 * @return void
	 */
	public static function register_widgets( $widgets_manager ): void {
		if ( ! class_exists( '\Elementor\Widget_Base' ) || ! is_object( $widgets_manager ) ) {
			return;
		}

		require_once REPEATERKIT_PATH . 'includes/class-rpk-elementor-widget.php';

		if ( class_exists( __NAMESPACE__ . '\Elementor_Repeater_Widget' ) ) {
			$widgets_manager->register( new Elementor_Repeater_Widget() );
		}
	}
}
