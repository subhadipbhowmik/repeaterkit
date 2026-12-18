<?php
/**
 * RepeaterKit - Compatibility Gate & Environment Checker
 *
 * Checks environment dependencies (PHP, WordPress, ACF/SCF)
 * and displays helpful notices when requirements are not satisfied.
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
 * Class Compat.
 *
 * Verifies runtime compatibility requirements.
 */
class Compat {

	/**
	 * Minimum supported PHP version.
	 */
	public const MIN_PHP_VERSION = '7.4';

	/**
	 * Minimum supported WordPress version.
	 */
	public const MIN_WP_VERSION = '6.2';

	/**
	 * Check if the current system meets all prerequisites.
	 *
	 * @return bool
	 */
	public static function is_environment_compatible(): bool {
		if ( version_compare( PHP_VERSION, self::MIN_PHP_VERSION, '<' ) ) {
			return false;
		}

		global $wp_version;
		if ( version_compare( (string) $wp_version, self::MIN_WP_VERSION, '<' ) ) {
			return false;
		}

		return true;
	}

	/**
	 * Check whether Advanced Custom Fields or Secure Custom Fields is active.
	 * Detected purely by API availability, NEVER by directory slug.
	 *
	 * @return bool
	 */
	public static function is_acf_active(): bool {
		return class_exists( 'ACF' ) || function_exists( 'acf_register_field_type' );
	}

	/**
	 * Register admin notice when environment is incompatible or ACF is inactive.
	 *
	 * @return void
	 */
	public static function register_notices(): void {
		add_action( 'admin_notices', array( __CLASS__, 'render_admin_notices' ) );
	}

	/**
	 * Render admin notice if prerequisites are missing.
	 *
	 * @return void
	 */
	public static function render_admin_notices(): void {
		// Only display to administrators who can manage plugins.
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( ! self::is_environment_compatible() ) {
			echo '<div class="notice notice-error">';
			echo '<p><strong>' . esc_html__( 'RepeaterKit Notice:', 'repeaterkit' ) . '</strong> ';
			printf(
				/* translators: 1: Minimum PHP version, 2: Minimum WP version */
				esc_html__( 'RepeaterKit requires PHP %1$s+ and WordPress %2$s+. Please upgrade your environment.', 'repeaterkit' ),
				esc_html( self::MIN_PHP_VERSION ),
				esc_html( self::MIN_WP_VERSION )
			);
			echo '</p></div>';
			return;
		}

		if ( ! self::is_acf_active() ) {
			echo '<div class="notice notice-warning is-dismissible">';
			echo '<p><strong>' . esc_html__( 'RepeaterKit Notice:', 'repeaterkit' ) . '</strong> ';
			echo esc_html__( 'RepeaterKit requires either Advanced Custom Fields (ACF Free) or Secure Custom Fields (SCF) to be installed and activated.', 'repeaterkit' );
			echo '</p></div>';
		}
	}
}
