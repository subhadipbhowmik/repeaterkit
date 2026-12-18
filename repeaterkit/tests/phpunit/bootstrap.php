<?php
/**
 * PHPUnit bootstrap file for RepeaterKit with WordPress Test Suite
 *
 * @package RepeaterKit
 */

// Load Composer autoloader (includes Yoast PHPUnit Polyfills).
$vendor_autoload = dirname( dirname( __DIR__ ) ) . '/vendor/autoload.php';
if ( file_exists( $vendor_autoload ) ) {
	require_once $vendor_autoload;
}

$_tests_dir = getenv( 'WP_TESTS_DIR' );
if ( ! $_tests_dir ) {
	$_tests_dir = 'E:/wp-pluggin/test-env/wp-develop/tests/phpunit';
}

if ( ! defined( 'WP_TESTS_CONFIG_FILE_PATH' ) ) {
	define( 'WP_TESTS_CONFIG_FILE_PATH', 'E:/wp-pluggin/test-env/wp-tests-config.php' );
}

if ( ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', dirname( dirname( __DIR__ ) ) . '/vendor/yoast/phpunit-polyfills' );
}

require_once "{$_tests_dir}/includes/functions.php";

/**
 * Manually load ACF and RepeaterKit plugins.
 */
function _manually_load_repeaterkit() {
	// First load ACF Free.
	$acf_path = 'E:/wp-pluggin/test-env/site-acf/wp-content/plugins/advanced-custom-fields/acf.php';
	if ( file_exists( $acf_path ) ) {
		require_once $acf_path;
	}

	// Then load RepeaterKit.
	require_once dirname( dirname( __DIR__ ) ) . '/repeaterkit.php';
}
tests_add_filter( 'muplugins_loaded', '_manually_load_repeaterkit' );

// Start up the WP testing environment.
require "{$_tests_dir}/includes/bootstrap.php";
