<?php
/**
 * Plugin Name:       RepeaterKit - Repeater Fields for ACF
 * Plugin URI:        https://wordpress.org/plugins/repeaterkit/
 * Description:       A lightweight, accessible, and reliable repeater field type for Advanced Custom Fields (ACF) and Secure Custom Fields (SCF). Create repeating rows for FAQs, specs, team members, testimonials, and structured content.
 * Version:           1.3.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Shubhadip Bhowmik
 * Author URI:        https://profiles.wordpress.org/shubhadipbhowmikdev/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       repeaterkit
 *
 * Disclaimer:
 * RepeaterKit is an independent open-source plugin and is NOT affiliated with,
 * sponsored by, or endorsed by Advanced Custom Fields (ACF), WP Engine, or WordPress.org.
 * "ACF" and "Advanced Custom Fields" are trademarks of their respective owners.
 *
 * @package RepeaterKit
 */

declare(strict_types=1);

namespace RepeaterKit;

// Prevent direct execution.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin constants.
define( 'REPEATERKIT_VERSION', '1.3.0' );
define( 'REPEATERKIT_SCHEMA_VERSION', '1.0' );
define( 'REPEATERKIT_FILE', __FILE__ );
define( 'REPEATERKIT_PATH', plugin_dir_path( __FILE__ ) );
define( 'REPEATERKIT_URL', plugin_dir_url( __FILE__ ) );
define( 'REPEATERKIT_BASENAME', plugin_basename( __FILE__ ) );

// Autoload plugin classes.
require_once REPEATERKIT_PATH . 'includes/class-rpk-logger.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-compat.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-schema.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-subfields.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-storage.php';
if ( class_exists( 'acf_field' ) ) {
	require_once REPEATERKIT_PATH . 'includes/class-rpk-field.php';
}
require_once REPEATERKIT_PATH . 'includes/class-rpk-assets.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-export.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-shortcode.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-block.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-elementor.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-bricks.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-migrator.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-cli.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-loop-manager.php';
require_once REPEATERKIT_PATH . 'includes/template-api.php';
require_once REPEATERKIT_PATH . 'includes/class-rpk-plugin.php';

/**
 * Bootstrap the plugin.
 *
 * @return Plugin
 */
function repeaterkit_plugin(): Plugin {
	return Plugin::instance();
}

// Initialize.
repeaterkit_plugin();
