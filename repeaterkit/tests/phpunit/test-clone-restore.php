<?php
/**
 * PHPUnit tests for RepeaterKit Clone / Restore Roundtrip & Field Definition Export/Import
 *
 * @package RepeaterKit
 */

class Test_RepeaterKit_Clone_Restore extends WP_UnitTestCase {

	/**
	 * Test field definition prepare_for_export and prepare_for_import roundtrip.
	 */
	public function test_field_export_import_roundtrip() {
		$field_obj = new \RepeaterKit\RepeaterKit_Field();

		$original_field = array(
			'key'          => 'field_rpk_profile',
			'label'        => 'Profile Info',
			'name'         => 'profile_info',
			'type'         => 'repeaterkit_repeater',
			'layout'       => 'table',
			'min'          => 1,
			'max'          => 10,
			'button_label' => 'Add Profile Row',
			'sub_fields'   => array(
				array(
					'key'   => 'field_sf_name',
					'label' => 'Full Name',
					'name'  => 'full_name',
					'type'  => 'text',
				),
				array(
					'key'   => 'field_sf_bio',
					'label' => 'Biography',
					'name'  => 'bio',
					'type'  => 'textarea',
				),
			),
		);

		// Prepare for export
		$exported = $field_obj->prepare_field_for_export( $original_field );
		$this->assertIsArray( $exported );
		$this->assertArrayHasKey( 'sub_fields', $exported );

		// Simulate JSON encode/decode
		$json_transfer = json_decode( wp_json_encode( $exported ), true );

		// Prepare for import
		$imported = $field_obj->prepare_field_for_import( $json_transfer );
		$this->assertSame( 'table', $imported['layout'] );
		$this->assertSame( 1, $imported['min'] );
		$this->assertSame( 10, $imported['max'] );
		$this->assertSame( 'Add Profile Row', $imported['button_label'] );
		$this->assertCount( 2, $imported['sub_fields'] );
		$this->assertSame( 'full_name', $imported['sub_fields'][0]['name'] );
		$this->assertSame( 'bio', $imported['sub_fields'][1]['name'] );
	}

	/**
	 * Test cloning repeater rows between posts (Post A -> Post B) preserves data integrity.
	 */
	public function test_clone_rows_between_posts() {
		$post_a = $this->factory->post->create( array( 'post_title' => 'Post A' ) );
		$post_b = $this->factory->post->create( array( 'post_title' => 'Post B' ) );

		$field = \RepeaterKit\Schema::normalize_field(
			array(
				'key'        => 'field_timeline',
				'name'       => 'timeline',
				'sub_fields' => array(
					array( 'name' => 'year', 'type' => 'number' ),
					array( 'name' => 'event', 'type' => 'text' ),
				),
			)
		);

		$timeline_data = array(
			array(
				'_rpk_id' => 'r_2020',
				'year'    => 2020,
				'event'   => 'Project Launch',
			),
			array(
				'_rpk_id' => 'r_2024',
				'year'    => 2024,
				'event'   => 'Global Expansion',
			),
		);

		// Save to Post A
		update_post_meta( $post_a, 'timeline', $timeline_data );

		// Read from Post A and clone to Post B
		$source_rows = \RepeaterKit\Storage::load_rows( get_post_meta( $post_a, 'timeline', true ), $field );
		$this->assertCount( 2, $source_rows );

		update_post_meta( $post_b, 'timeline', $source_rows );

		// Verify Post B
		$cloned_rows = \RepeaterKit\Storage::load_rows( get_post_meta( $post_b, 'timeline', true ), $field );
		$this->assertCount( 2, $cloned_rows );
		$this->assertSame( 2020, $cloned_rows[0]['year'] );
		$this->assertSame( 'Project Launch', $cloned_rows[0]['event'] );
		$this->assertSame( 2024, $cloned_rows[1]['year'] );
		$this->assertSame( 'Global Expansion', $cloned_rows[1]['event'] );
	}
}
