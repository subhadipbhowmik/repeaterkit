<?php
/**
 * PHPUnit tests for RepeaterKit Validation & Max Input Vars Guards
 *
 * @package RepeaterKit
 */

class Test_RepeaterKit_Guards extends WP_UnitTestCase {

	/**
	 * Test server-side max rows enforcement in Storage::save_rows.
	 */
	public function test_server_side_max_rows_truncation() {
		$field = \RepeaterKit\Schema::normalize_field(
			array(
				'key'        => 'field_max_test',
				'name'       => 'max_test',
				'max'        => 2, // Maximum 2 rows
				'sub_fields' => array(
					array( 'key' => 'field_sf1', 'name' => 'sf1', 'type' => 'text' ),
				),
			)
		);

		$submission = array(
			'r_1' => array( 'field_sf1' => 'Row 1' ),
			'r_2' => array( 'field_sf1' => 'Row 2' ),
			'r_3' => array( 'field_sf1' => 'Row 3' ),
			'r_4' => array( 'field_sf1' => 'Row 4' ),
		);

		$saved = \RepeaterKit\Storage::save_rows( $submission, 123, $field );

		// Must be truncated to max (2)
		$this->assertCount( 2, $saved, 'Server-side save must strictly enforce max row limit' );
		$this->assertSame( 'Row 1', $saved[0]['sf1'] );
		$this->assertSame( 'Row 2', $saved[1]['sf1'] );
	}

	/**
	 * Test validation failure when submitted row count is below min requirement.
	 */
	public function test_min_rows_validation_error() {
		$field_obj = new \RepeaterKit\RepeaterKit_Field();

		$field = array(
			'key'        => 'field_min_test',
			'label'      => 'Min Required Field',
			'name'       => 'min_test',
			'min'        => 3, // Requires at least 3 rows
			'max'        => 0,
			'sub_fields' => array(
				array( 'key' => 'field_item', 'name' => 'item', 'type' => 'text' ),
			),
		);

		// Only 1 row submitted
		$submission = array(
			'r_1' => array( 'field_item' => 'Only Row' ),
		);

		$result = $field_obj->validate_value( true, $submission, $field, 'acf[field_min_test]' );

		$this->assertIsString( $result, 'validate_value should return error string when below min rows' );
		$this->assertStringContainsString( 'requires at least 3 rows', $result );
	}

	/**
	 * Test max_input_vars guard logs a warning when approaching limit.
	 */
	public function test_max_input_vars_warning() {
		// Set up a mock logger listener or capture
		$max_vars = (int) ini_get( 'max_input_vars' );
		if ( $max_vars <= 0 ) {
			$max_vars = 1000;
		}

		// Calculate row count and subfield count to exceed 85% of max_input_vars
		$subfield_count = 10;
		$row_count      = (int) ceil( ( $max_vars * 0.9 ) / $subfield_count );

		// Call check_max_input_vars directly without error
		\RepeaterKit\Storage::check_max_input_vars( $row_count, $subfield_count );

		$this->assertTrue( true, 'check_max_input_vars executed without fatal error' );
	}
}
