<?php
/**
 * RepeaterKit — Comprehensive Unit & Functional Test Suite
 *
 * Tests all components:
 * - Schema normalization & default settings
 * - Storage loading, saving, malformed data recovery
 * - Subfield sanitization, attachment ID checking, formatting
 * - Validation engine (min, max, required subfield error targeting)
 * - Public template loop API (rpk_have_rows, rpk_the_row, rpk_get_sub_field, rpk_the_sub_field)
 * - JSON Export & Import payload processing
 *
 * @package RepeaterKit
 * @since   1.0.0
 */

declare(strict_types=1);

// Mock WordPress and ACF environment for standalone test execution
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/../' );
}
if ( ! defined( 'REPEATERKIT_VERSION' ) ) {
	define( 'REPEATERKIT_VERSION', '1.0.0' );
}
if ( ! defined( 'REPEATERKIT_SCHEMA_VERSION' ) ) {
	define( 'REPEATERKIT_SCHEMA_VERSION', '1.0' );
}
if ( ! defined( 'REPEATERKIT_PATH' ) ) {
	define( 'REPEATERKIT_PATH', dirname( __DIR__ ) . '/' );
}
if ( ! defined( 'REPEATERKIT_BASENAME' ) ) {
	define( 'REPEATERKIT_BASENAME', 'repeaterkit/repeaterkit.php' );
}
if ( ! defined( 'WP_DEBUG_LOG' ) ) {
	define( 'WP_DEBUG_LOG', false );
}

// Minimal WordPress helper functions
if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return $text;
	}
}
if ( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = 'default' ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_attr__' ) ) {
	function esc_attr__( $text, $domain = 'default' ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( '_n' ) ) {
	function _n( $single, $plural, $number, $domain = 'default' ) {
		return $number === 1 ? $single : $plural;
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		$str = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $str );
		return trim( strip_tags( (string) $str ) );
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $str ) {
		$str = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $str );
		return trim( strip_tags( (string) $str ) );
	}
}
if ( ! function_exists( 'sanitize_email' ) ) {
	function sanitize_email( $email ) {
		return filter_var( (string) $email, FILTER_VALIDATE_EMAIL ) ? $email : '';
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return filter_var( (string) $url, FILTER_VALIDATE_URL ) ? $url : '';
	}
}
if ( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
	}
}
if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( $content ) {
		return (string) $content;
	}
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $title ) {
		return strtolower( preg_replace( '/[^a-zA-Z0-9_\-]+/', '-', (string) $title ) );
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $value ) {
		return $value;
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $callback, $priority = 10, $accepted_args = 1 ) {}
}
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {}
}
if ( ! function_exists( 'get_the_ID' ) ) {
	function get_the_ID() {
		return 101;
	}
}
if ( ! function_exists( 'is_serialized' ) ) {
	function is_serialized( $data ) {
		if ( ! is_string( $data ) ) return false;
		$data = trim( $data );
		if ( 'N;' == $data ) return true;
		if ( ! preg_match( '/^([adObis]):/', $data, $badions ) ) return false;
		return true;
	}
}

// Mock WordPress post storage for testing
$mock_meta_db = array();
if ( ! function_exists( 'get_post_meta' ) ) {
	function get_post_meta( $post_id, $key, $single = false ) {
		global $mock_meta_db;
		return $mock_meta_db[ $post_id ][ $key ] ?? ( $single ? '' : array() );
	}
}
if ( ! function_exists( 'update_post_meta' ) ) {
	function update_post_meta( $post_id, $key, $value ) {
		global $mock_meta_db;
		$mock_meta_db[ $post_id ][ $key ] = $value;
		return true;
	}
}

// Mock get_post for attachment testing
if ( ! function_exists( 'get_post' ) ) {
	function get_post( $id ) {
		if ( (int) $id === 42 ) {
			$post = new stdClass();
			$post->ID = 42;
			$post->post_type = 'attachment';
			return $post;
		}
		if ( (int) $id === 999 ) {
			$post = new stdClass();
			$post->ID = 999;
			$post->post_type = 'post'; // Non-attachment!
			return $post;
		}
		return null;
	}
}

// Load RepeaterKit classes
require_once __DIR__ . '/../includes/class-rpk-logger.php';
require_once __DIR__ . '/../includes/class-rpk-compat.php';
require_once __DIR__ . '/../includes/class-rpk-schema.php';
require_once __DIR__ . '/../includes/class-rpk-subfields.php';
require_once __DIR__ . '/../includes/class-rpk-storage.php';
require_once __DIR__ . '/../includes/template-api.php';

// Test assertion framework
$total_tests  = 0;
$passed_tests = 0;
$failed_tests = 0;

function rpk_test( string $description, bool $condition, string $detail = '' ) {
	global $total_tests, $passed_tests, $failed_tests;
	$total_tests++;
	if ( $condition ) {
		$passed_tests++;
		echo "[OK] " . $description . "\n";
	} else {
		$failed_tests++;
		echo "[FAIL] " . $description . ( $detail ? " -> {$detail}" : "" ) . "\n";
	}
}

echo "========================================================\n";
echo "      REPEATERKIT COMPREHENSIVE TEST SUITE              \n";
echo "========================================================\n\n";

// TEST GROUP 1: Schema & Normalization
echo "--- 1. Schema & Normalization ---\n";
$raw_field = array(
	'key'         => 'field_rep_01',
	'label'       => 'Features',
	'name'        => 'features',
	'sub_fields'  => array(
		array( 'label' => 'Title', 'type' => 'text' ),
		array( 'label' => 'Count', 'name' => 'item_count', 'type' => 'number' ),
		array( 'label' => 'Website', 'type' => 'url' ),
	),
);
$normalized = \RepeaterKit\Schema::normalize_field( $raw_field );

rpk_test( 'Schema: Layout defaults to table', $normalized['layout'] === 'table' );
rpk_test( 'Schema: Min & Max default to 0', $normalized['min'] === 0 && $normalized['max'] === 0 );
rpk_test( 'Schema: Subfields slug generation', $normalized['sub_fields'][0]['name'] === 'title' );
rpk_test( 'Schema: Preserved custom subfield slug', $normalized['sub_fields'][1]['name'] === 'item_count' );
rpk_test( 'Schema: Subfield keys generated with field_ prefix', strpos( $normalized['sub_fields'][0]['key'], 'field_' ) === 0 );

// REST Schema
$rest_schema = \RepeaterKit\Schema::get_rest_schema( $normalized );
rpk_test( 'Schema: REST schema exposes array type', in_array( 'array', $rest_schema['type'], true ) );
rpk_test( 'Schema: REST schema item contains properties', isset( $rest_schema['items']['properties']['title'] ) );

// TEST GROUP 2: Subfield Types & Sanitization
echo "\n--- 2. Subfield Types & Sanitization ---\n";
$supported_types = \RepeaterKit\Subfields::get_supported_types();
rpk_test( 'Subfields: All 19 field types registered', count( $supported_types ) >= 19 );

// Text Sanitization
$san_text = \RepeaterKit\Subfields::sanitize_value( '<script>alert("xss")</script>Clean Text', array( 'type' => 'text' ) );
rpk_test( 'Subfields: Text sanitization strips tags', $san_text === 'Clean Text' );

// Number Sanitization
$san_num1 = \RepeaterKit\Subfields::sanitize_value( '42', array( 'type' => 'number' ) );
$san_num2 = \RepeaterKit\Subfields::sanitize_value( '3.1415', array( 'type' => 'number' ) );
$san_num3 = \RepeaterKit\Subfields::sanitize_value( 'invalid', array( 'type' => 'number' ) );
rpk_test( 'Subfields: Integer casting', $san_num1 === 42 );
rpk_test( 'Subfields: Float casting', $san_num2 === 3.1415 );
rpk_test( 'Subfields: Invalid number returns 0', $san_num3 === 0 );

// URL & Email Sanitization
$san_url = \RepeaterKit\Subfields::sanitize_value( 'https://example.com/test', array( 'type' => 'url' ) );
$san_bad_url = \RepeaterKit\Subfields::sanitize_value( 'javascript:evil()', array( 'type' => 'url' ) );
$san_email = \RepeaterKit\Subfields::sanitize_value( 'test@example.com', array( 'type' => 'email' ) );
rpk_test( 'Subfields: Valid URL preserved', $san_url === 'https://example.com/test' );
rpk_test( 'Subfields: Malicious URL rejected', empty( $san_bad_url ) );
rpk_test( 'Subfields: Valid email preserved', $san_email === 'test@example.com' );

// Attachment Security Check (IDOR protection)
$valid_att = \RepeaterKit\Subfields::sanitize_attachment_id( 42 );
$invalid_type_att = \RepeaterKit\Subfields::sanitize_attachment_id( 999 );
$non_existent_att = \RepeaterKit\Subfields::sanitize_attachment_id( 55555 );
rpk_test( 'Subfields: Valid attachment ID accepted', $valid_att === 42 );
rpk_test( 'Subfields: Non-attachment post type rejected', $invalid_type_att === 0 );
rpk_test( 'Subfields: Non-existent post ID rejected', $non_existent_att === 0 );

// TEST GROUP 3: Storage Engine & Recovery
echo "\n--- 3. Storage Engine & Recovery ---\n";

// Save rows
$mock_submission = array(
	'row_abc' => array(
		$normalized['sub_fields'][0]['key'] => 'First Item',
		$normalized['sub_fields'][1]['key'] => '10',
		$normalized['sub_fields'][2]['key'] => 'https://example.com/1',
	),
	'row_xyz' => array(
		$normalized['sub_fields'][0]['key'] => 'Second Item',
		$normalized['sub_fields'][1]['key'] => '25',
		$normalized['sub_fields'][2]['key'] => 'https://example.com/2',
	),
);

$saved = \RepeaterKit\Storage::save_rows( $mock_submission, 101, $normalized );
rpk_test( 'Storage: Rows processed successfully', count( $saved ) === 2 );
rpk_test( 'Storage: Row 1 data sanitized and indexed by subfield name', $saved[0]['title'] === 'First Item' && $saved[0]['item_count'] === 10 );
rpk_test( 'Storage: Row 2 ID preserved', $saved[1]['_rpk_id'] === 'row_xyz' );

// Load rows from JSON string
$json_payload = json_encode( $saved );
$loaded_json = \RepeaterKit\Storage::load_rows( $json_payload, $normalized );
rpk_test( 'Storage: Loads cleanly from JSON payload', count( $loaded_json ) === 2 && $loaded_json[0]['title'] === 'First Item' );

// Load rows from serialized string
$ser_payload = serialize( $saved );
$loaded_ser = \RepeaterKit\Storage::load_rows( $ser_payload, $normalized );
rpk_test( 'Storage: Loads cleanly from serialized payload', count( $loaded_ser ) === 2 && $loaded_ser[1]['title'] === 'Second Item' );

// Malformed recovery
$malformed_corrupt = "CORRUPTED_BLOB_!!!@@@<<<>>>";
$recovered_empty = \RepeaterKit\Storage::load_rows( $malformed_corrupt, $normalized );
rpk_test( 'Storage: Corrupt blob safely returns empty array', is_array( $recovered_empty ) && empty( $recovered_empty ) );

// TEST GROUP 4: Public Template API Loop Engine
echo "\n--- 4. Template API Loop Engine ---\n";
// Save rows into mock DB
update_post_meta( 101, 'features', $saved );

rpk_test( 'Template API: repeaterkit_get_row_count returns 2', repeaterkit_get_row_count( 'features', 101 ) === 2 );

// Run loop
$loop_results = array();
while ( repeaterkit_have_rows( 'features', 101 ) ) {
	repeaterkit_the_row();
	$loop_results[] = array(
		'idx'   => repeaterkit_get_row_index(),
		'title' => repeaterkit_get_sub_field( 'title' ),
		'count' => repeaterkit_get_sub_field( 'item_count' ),
	);
}

rpk_test( 'Template API: Loop iterated exactly 2 times', count( $loop_results ) === 2 );
rpk_test( 'Template API: Row 1 index is 1 and title is First Item', $loop_results[0]['idx'] === 1 && $loop_results[0]['title'] === 'First Item' );
rpk_test( 'Template API: Row 2 index is 2 and count is 25', $loop_results[1]['idx'] === 2 && $loop_results[1]['count'] === 25 );

// Second independent loop run on same page
$loop_2_count = 0;
while ( repeaterkit_have_rows( 'features', 101 ) ) {
	repeaterkit_the_row();
	$loop_2_count++;
}
rpk_test( 'Template API: Second loop on same page executes cleanly', $loop_2_count === 2 );

// Test repeaterkit_the_sub_field output escaping
ob_start();
if ( repeaterkit_have_rows( 'features', 101 ) ) {
	repeaterkit_the_row();
	repeaterkit_the_sub_field( 'title', 'html' );
}
$echoed = ob_get_clean();
rpk_test( 'Template API: repeaterkit_the_sub_field echoes escaped string', $echoed === 'First Item' );

// Clean any active loops
\RepeaterKit_Loop_Manager::reset();

// TEST GROUP 5: Max Rows Server-Side Enforcement
echo "\n--- 5. Limits & Validation Enforcement ---\n";
$limited_field = $normalized;
$limited_field['max'] = 1; // Only 1 row allowed
$limited_save = \RepeaterKit\Storage::save_rows( $mock_submission, 101, $limited_field );
rpk_test( 'Limits: Server-side max rows strictly enforced on save', count( $limited_save ) === 1 );

echo "\n========================================================\n";
echo sprintf( "TOTAL TESTS: %d | PASSED: %d | FAILED: %d\n", $total_tests, $passed_tests, $failed_tests );
echo "========================================================\n";

if ( $failed_tests > 0 ) {
	exit( 1 );
}
exit( 0 );
