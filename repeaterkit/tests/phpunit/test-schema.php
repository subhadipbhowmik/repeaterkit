<?php
/**
 * PHPUnit tests for RepeaterKit Schema & Normalization
 *
 * @package RepeaterKit
 */

class Test_RepeaterKit_Schema extends WP_UnitTestCase {

	/**
	 * Test default field schema structure and values.
	 */
	public function test_field_defaults() {
		$defaults = \RepeaterKit\Schema::get_field_defaults();

		$this->assertSame( 'table', $defaults['layout'], 'Default layout must be "table"' );
		$this->assertSame( 0, $defaults['min'], 'Default min must be 0' );
		$this->assertSame( 0, $defaults['max'], 'Default max must be 0' );
		$this->assertSame( 'Add Row', $defaults['button_label'], 'Default button_label must be "Add Row"' );
		$this->assertSame( '', $defaults['collapsed'], 'Default collapsed must be empty string' );
		$this->assertIsArray( $defaults['sub_fields'], 'Default sub_fields must be an array' );
		$this->assertEmpty( $defaults['sub_fields'], 'Default sub_fields must be empty' );
	}

	/**
	 * Test field normalization with auto-slug generation and key assignment.
	 */
	public function test_normalize_field_slugs_and_keys() {
		$raw_field = array(
			'key'        => 'field_rep_01',
			'label'      => 'Test Repeater',
			'name'       => 'test_repeater',
			'sub_fields' => array(
				array(
					'label' => 'Hero Title',
					'type'  => 'text',
				),
				array(
					'label' => 'Item Quantity',
					'name'  => 'custom_qty',
					'type'  => 'number',
				),
				array(
					'label' => 'Project URL',
					'type'  => 'url',
				),
			),
		);

		$normalized = \RepeaterKit\Schema::normalize_field( $raw_field );

		// Subfield 1: Auto-slugified name 'hero_title'
		$this->assertSame( 'hero_title', $normalized['sub_fields'][0]['name'] );
		$this->assertStringStartsWith( 'field_', $normalized['sub_fields'][0]['key'] );

		// Subfield 2: Preserved custom name 'custom_qty'
		$this->assertSame( 'custom_qty', $normalized['sub_fields'][1]['name'] );

		// Subfield 3: Auto-slugified name 'project_url'
		$this->assertSame( 'project_url', $normalized['sub_fields'][2]['name'] );
	}

	/**
	 * Test REST schema generation.
	 */
	public function test_rest_schema_structure() {
		$field = array(
			'name'       => 'specs',
			'sub_fields' => array(
				array(
					'name' => 'label',
					'type' => 'text',
				),
				array(
					'name' => 'value',
					'type' => 'text',
				),
			),
		);

		$rest_schema = \RepeaterKit\Schema::get_rest_schema( $field );

		$this->assertIsArray( $rest_schema );
		$this->assertTrue( in_array( 'array', (array) $rest_schema['type'], true ) );
		$this->assertArrayHasKey( 'items', $rest_schema );
		$this->assertArrayHasKey( 'properties', $rest_schema['items'] );
		$this->assertArrayHasKey( 'label', $rest_schema['items']['properties'] );
		$this->assertArrayHasKey( 'value', $rest_schema['items']['properties'] );
	}

	/**
	 * Test string choices parsing from Subfields Builder textarea.
	 */
	public function test_subfield_choices_string_parsing() {
		$field = \RepeaterKit\Schema::normalize_field(
			array(
				'key'        => 'field_rep_choices',
				'sub_fields' => array(
					array(
						'label'   => 'Color',
						'name'    => 'color',
						'type'    => 'select',
						'choices' => "red : Red\nblue : Blue\ngreen",
					),
				),
			)
		);

		$this->assertSame(
			array(
				'red'   => 'Red',
				'blue'  => 'Blue',
				'green' => 'green',
			),
			$field['sub_fields'][0]['choices']
		);
	}

	/**
	 * Ensure RepeaterKit_Field does not define render_field_general_settings (prevents ACF 6+ duplicate tabs).
	 */
	public function test_no_duplicate_general_settings_method() {
		$this->assertFalse(
			method_exists( '\RepeaterKit\RepeaterKit_Field', 'render_field_general_settings' ),
			'RepeaterKit_Field must use render_field_settings() only for General tab to avoid duplicate settings in ACF 6+.'
		);
	}
}
