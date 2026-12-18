<?php
/**
 * Security Verification: Zero Outbound HTTP / Telemetry Network Calls
 *
 * Intercepts all outbound requests via pre_http_request filter and verifies
 * that RepeaterKit never triggers remote network requests.
 */

// Load WordPress test environment bootstrap.
$_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: 'E:/wp-pluggin/test-env/wp-develop/tests/phpunit';
require_once "{$_tests_dir}/includes/functions.php";

// Set up http interceptor.
$intercepted_requests = array();

tests_add_filter( 'pre_http_request', function( $preempt, $parsed_args, $url ) use ( &$intercepted_requests ) {
	$backtrace = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS );
	$intercepted_requests[] = array(
		'url'    => $url,
		'args'   => $parsed_args,
		'caller' => $backtrace[1]['function'] ?? 'unknown',
	);

	// Block any accidental external outbound requests during tests.
	return new WP_Error( 'http_blocked', 'External HTTP requests blocked during security verification.' );
}, 10, 3 );

require_once dirname( __DIR__ ) . '/phpunit/bootstrap.php';

echo "=== ZERO OUTBOUND NETWORK CALLS AUDIT ===" . PHP_EOL;

// 1. Trigger Schema & Field instantiation.
$field_def = \RepeaterKit\Schema::normalize_field( array(
	'key'        => 'field_sec_test',
	'name'       => 'sec_test',
	'type'       => 'repeaterkit_repeater',
	'sub_fields' => array(
		array( 'key' => 'field_sf1', 'name' => 'title', 'type' => 'text' ),
		array( 'key' => 'field_sf2', 'name' => 'url', 'type' => 'url' ),
	),
) );

// 2. Trigger Storage Save.
$raw_input = array(
	'r_1' => array( 'field_sf1' => 'Alpha', 'field_sf2' => 'https://example.com' ),
	'r_2' => array( 'field_sf1' => 'Beta', 'field_sf2' => 'https://example.org' ),
);
$post_id = wp_insert_post( array(
	'post_title'  => 'Zero Net Post',
	'post_status' => 'publish',
) );
$saved_rows = \RepeaterKit\Storage::save_rows( $raw_input, $post_id, $field_def );
update_post_meta( $post_id, 'sec_test', $saved_rows );

// 3. Trigger Storage Load.
$loaded_rows = \RepeaterKit\Storage::load_rows( get_post_meta( $post_id, 'sec_test', true ), $field_def );

// 4. Trigger Loop Manager.
\RepeaterKit_Loop_Manager::reset();
while ( \rpk_have_rows( 'sec_test', $post_id ) ) {
	\rpk_the_row();
	$t = \rpk_get_sub_field( 'title' );
	ob_start();
	\rpk_the_sub_field( 'title' );
	\rpk_the_sub_field( 'url', 'url' );
	ob_end_clean();
}

// 5. Trigger Asset hooks & Enqueue.
\RepeaterKit\Assets::register_hooks();

echo "Operations executed:" . PHP_EOL;
echo " - Schema normalization" . PHP_EOL;
echo " - Storage saving & row sanitization" . PHP_EOL;
echo " - Storage loading & recovery" . PHP_EOL;
echo " - Loop manager iteration & template API rendering" . PHP_EOL;
echo " - Asset registration" . PHP_EOL . PHP_EOL;

echo "Intercepted Outbound HTTP Requests: " . count( $intercepted_requests ) . PHP_EOL;

if ( empty( $intercepted_requests ) ) {
	echo "RESULT: PASS (Zero outbound network calls made; 100% telemetry-free)." . PHP_EOL;
	exit( 0 );
} else {
	echo "RESULT: FAIL (Outbound requests detected):" . PHP_EOL;
	print_r( $intercepted_requests );
	exit( 1 );
}
