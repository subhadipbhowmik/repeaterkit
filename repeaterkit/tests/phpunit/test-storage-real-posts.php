<?php
/**
 * PHPUnit tests for RepeaterKit Storage with Real WordPress Posts & Database
 *
 * @package RepeaterKit
 */

class Test_RepeaterKit_Storage extends WP_UnitTestCase {

	/**
	 * Test saving and loading rows directly to real postmeta.
	 */
	public function test_save_and_load_rows_on_real_post() {
		$post_id = $this->factory->post->create(
			array(
				'post_title' => 'Test Post Storage',
				'post_status' => 'publish',
			)
		);

		$field = \RepeaterKit\Schema::normalize_field(
			array(
				'key'        => 'field_rep_features',
				'name'       => 'features',
				'sub_fields' => array(
					array(
						'label' => 'Title',
						'name'  => 'title',
						'type'  => 'text',
					),
					array(
						'label' => 'Quantity',
						'name'  => 'quantity',
						'type'  => 'number',
					),
				),
			)
		);

		$submission = array(
			'row_1' => array(
				$field['sub_fields'][0]['key'] => 'High Velocity',
				$field['sub_fields'][1]['key'] => '100',
			),
			'row_2' => array(
				$field['sub_fields'][0]['key'] => 'Low Latency',
				$field['sub_fields'][1]['key'] => '25',
			),
		);

		// Save rows
		$saved_rows = \RepeaterKit\Storage::save_rows( $submission, $post_id, $field );

		$this->assertIsArray( $saved_rows );
		$this->assertCount( 2, $saved_rows );
		$this->assertSame( 'High Velocity', $saved_rows[0]['title'] );
		$this->assertSame( 100, $saved_rows[0]['quantity'] );
		$this->assertSame( 'Low Latency', $saved_rows[1]['title'] );
		$this->assertSame( 25, $saved_rows[1]['quantity'] );

		// Persist to postmeta as single-meta model
		update_post_meta( $post_id, 'features', $saved_rows );

		// Verify database persistence via get_post_meta
		$meta_in_db = get_post_meta( $post_id, 'features', true );
		$this->assertNotEmpty( $meta_in_db );

		// Load rows using Storage engine
		$loaded_rows = \RepeaterKit\Storage::load_rows( $meta_in_db, $field );
		$this->assertCount( 2, $loaded_rows );
		$this->assertSame( 'High Velocity', $loaded_rows[0]['title'] );
		$this->assertSame( 'Low Latency', $loaded_rows[1]['title'] );
	}

	/**
	 * Test corrupted / malformed data in postmeta gracefully recovers without PHP errors.
	 */
	public function test_malformed_meta_graceful_recovery() {
		$post_id = $this->factory->post->create();

		$field = \RepeaterKit\Schema::normalize_field(
			array(
				'name'       => 'test_corrupt',
				'sub_fields' => array(
					array(
						'name' => 'text_item',
						'type' => 'text',
					),
				),
			)
		);

		// 1. Completely corrupt random string
		$corrupt_blob = '<<<INVALID_CORRUPT_NOT_JSON_NOT_SERIALIZED>>>{}{';
		update_post_meta( $post_id, 'test_corrupt', $corrupt_blob );

		$recovered = \RepeaterKit\Storage::load_rows( get_post_meta( $post_id, 'test_corrupt', true ), $field );
		$this->assertIsArray( $recovered );
		$this->assertEmpty( $recovered );

		// 2. Truncated serialized data
		$truncated_serialized = 'a:2:{i:0;s:10:"incomplete';
		update_post_meta( $post_id, 'test_corrupt', $truncated_serialized );

		$recovered_ser = \RepeaterKit\Storage::load_rows( get_post_meta( $post_id, 'test_corrupt', true ), $field );
		$this->assertIsArray( $recovered_ser );
		$this->assertEmpty( $recovered_ser );
	}

	/**
	 * Test JSON and PHP serialized format inter-compatibility.
	 */
	public function test_json_and_serialized_payload_compatibility() {
		$field = \RepeaterKit\Schema::normalize_field(
			array(
				'name'       => 'team_members',
				'sub_fields' => array(
					array( 'name' => 'name', 'type' => 'text' ),
					array( 'name' => 'role', 'type' => 'text' ),
				),
			)
		);

		$raw_data = array(
			array(
				'_rpk_id' => 'r_101',
				'name'    => 'Alice Developer',
				'role'    => 'Engineer',
			),
			array(
				'_rpk_id' => 'r_102',
				'name'    => 'Bob Architect',
				'role'    => 'Designer',
			),
		);

		// Test JSON payload
		$json_str = wp_json_encode( $raw_data );
		$from_json = \RepeaterKit\Storage::load_rows( $json_str, $field );
		$this->assertCount( 2, $from_json );
		$this->assertSame( 'Alice Developer', $from_json[0]['name'] );

		// Test Serialized payload
		$ser_str = serialize( $raw_data );
		$from_ser = \RepeaterKit\Storage::load_rows( $ser_str, $field );
		$this->assertCount( 2, $from_ser );
		$this->assertSame( 'Bob Architect', $from_ser[1]['name'] );
	}
}
