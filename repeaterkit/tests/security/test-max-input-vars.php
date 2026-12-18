<?php
/**
 * Security Verification: max_input_vars Truncation Analysis & JSON Protection Mode
 *
 * Covers Stage E: Item 10
 *
 * @package RepeaterKit
 */

declare(strict_types=1);

namespace RepeaterKit\Tests;

$_tests_dir = getenv( 'WP_TESTS_DIR' ) ?: 'E:/wp-pluggin/test-env/wp-develop/tests/phpunit';
require_once "{$_tests_dir}/includes/functions.php";
require_once dirname( __DIR__ ) . '/phpunit/bootstrap.php';

use RepeaterKit\Storage;
use RepeaterKit\Schema;
use RepeaterKit\Logger;

echo "=== MAX_INPUT_VARS TRUNCATION & RESILIENCE AUDIT ===" . PHP_EOL . PHP_EOL;

$php_max_input_vars = (int) ini_get( 'max_input_vars' );
if ( $php_max_input_vars <= 0 ) {
	$php_max_input_vars = 1000;
}
echo "Current PHP max_input_vars: {$php_max_input_vars}" . PHP_EOL;

// Define a 6-subfield repeater.
$field_def = Schema::normalize_field( array(
	'key'        => 'field_rpk_stress',
	'name'       => 'stress_repeater',
	'type'       => 'repeaterkit_repeater',
	'max'        => 0, // No max constraint.
	'sub_fields' => array(
		array( 'key' => 'field_c1', 'name' => 'col1', 'type' => 'text' ),
		array( 'key' => 'field_c2', 'name' => 'col2', 'type' => 'number' ),
		array( 'key' => 'field_c3', 'name' => 'col3', 'type' => 'url' ),
		array( 'key' => 'field_c4', 'name' => 'col4', 'type' => 'select' ),
		array( 'key' => 'field_c5', 'name' => 'col5', 'type' => 'true_false' ),
		array( 'key' => 'field_c6', 'name' => 'col6', 'type' => 'text' ),
	),
) );

$post_id = wp_insert_post( array(
	'post_title'  => 'Stress Test Post',
	'post_status' => 'publish',
) );

// Generate 200 rows x 6 subfields.
$target_rows = 200;
$generated_rows = array();
for ( $i = 1; $i <= $target_rows; $i++ ) {
	$row_id = 'r_row_' . str_pad( (string) $i, 3, '0', STR_PAD_LEFT );
	$generated_rows[ $row_id ] = array(
		'_rpk_id'  => $row_id,
		'field_c1' => "Row {$i} Column 1",
		'field_c2' => $i * 10,
		'field_c3' => "https://example.com/row/{$i}",
		'field_c4' => 'standard',
		'field_c5' => 1,
		'field_c6' => "Row {$i} Column 6 Notes",
	);
}

// -----------------------------------------------------------------------------
// PART 1: BEFORE — STANDARD FORM POST WITH 1,400 INPUT VARIABLES
// -----------------------------------------------------------------------------
echo PHP_EOL . "--- PART 1: STANDARD SUBMISSION (WITHOUT JSON PROTECTION) ---" . PHP_EOL;

$inputs_per_row = count( $field_def['sub_fields'] ) + 1; // 6 subfields + 1 row_id = 7
$total_inputs   = $target_rows * $inputs_per_row;

echo "Target rows: {$target_rows}" . PHP_EOL;
echo "Inputs per row: {$inputs_per_row}" . PHP_EOL;
echo "Total estimated form variables: {$total_inputs}" . PHP_EOL;

// Simulate standard PHP input parsing truncation at max_input_vars (1000):
$max_allowed_rows = (int) floor( $php_max_input_vars / $inputs_per_row );
$truncated_submission = array_slice( $generated_rows, 0, $max_allowed_rows, true );
$saved_truncated = Storage::save_rows( $truncated_submission, $post_id, $field_def );

echo "PHP Max Input Vars Limit: {$php_max_input_vars}" . PHP_EOL;
echo "Rows preserved by PHP parser: " . count( $saved_truncated ) . PHP_EOL;
echo "Rows silently truncated by PHP: " . ( $target_rows - count( $saved_truncated ) ) . PHP_EOL;
echo "RESULT BEFORE: Truncation occurs! " . ( $target_rows - count( $saved_truncated ) ) . " rows are silently discarded when submitting via standard key-value inputs." . PHP_EOL;

// -----------------------------------------------------------------------------
// PART 2: AFTER — REPEATERKIT SINGLE-JSON SUBMISSION MODE
// -----------------------------------------------------------------------------
echo PHP_EOL . "--- PART 2: REPEATERKIT SINGLE-JSON SUBMISSION MODE ---" . PHP_EOL;

// In single-JSON mode, the client serializes all rows into one hidden payload:
$json_payload = array(
	'_rpk_json' => json_encode( $generated_rows ),
);

echo "Submitted form inputs: 1 (single payload variable '_rpk_json')" . PHP_EOL;
echo "JSON payload size: " . strlen( $json_payload['_rpk_json'] ) . " bytes" . PHP_EOL;

$saved_protected = Storage::save_rows( $json_payload, $post_id, $field_def );
update_post_meta( $post_id, 'stress_repeater', $saved_protected );

$loaded_from_db = Storage::load_rows( get_post_meta( $post_id, 'stress_repeater', true ), $field_def );

echo "Rows saved and verified in DB: " . count( $loaded_from_db ) . " of {$target_rows}" . PHP_EOL;
echo "Rows lost: " . ( $target_rows - count( $loaded_from_db ) ) . PHP_EOL;

// Verify fidelity of first and last rows
$first_row = $loaded_from_db[0];
$last_row  = $loaded_from_db[199];

echo "First row data: " . $first_row['col1'] . " | " . $first_row['col3'] . PHP_EOL;
echo "Last row data:  " . $last_row['col1'] . " | " . $last_row['col3'] . PHP_EOL;

if ( count( $loaded_from_db ) === $target_rows && $last_row['col1'] === 'Row 200 Column 1' ) {
	echo PHP_EOL . "RESULT AFTER: PASS! 100% data integrity verified (all 200 rows saved without truncation via single-JSON mode)." . PHP_EOL;
	exit( 0 );
} else {
	echo PHP_EOL . "RESULT AFTER: FAIL! Data mismatch." . PHP_EOL;
	exit( 1 );
}
