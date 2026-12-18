<?php
/**
 * PHPUnit tests for RepeaterKit Public Template API Loop Engine
 *
 * @package RepeaterKit
 */

class Test_RepeaterKit_Template_API extends WP_UnitTestCase {

	/**
	 * Clean up loop manager after each test.
	 */
	public function tear_down(): void {
		\RepeaterKit_Loop_Manager::reset();
		parent::tear_down();
	}

	/**
	 * Test basic loop traversal with repeaterkit_have_rows, repeaterkit_the_row, repeaterkit_get_sub_field.
	 */
	public function test_template_loop_iteration() {
		$post_id = $this->factory->post->create();

		$data = array(
			array(
				'_rpk_id'     => 'r_1',
				'title'       => 'First Card',
				'description' => 'First details',
				'price'       => 99,
			),
			array(
				'_rpk_id'     => 'r_2',
				'title'       => 'Second Card',
				'description' => 'Second details',
				'price'       => 199,
			),
		);

		update_post_meta( $post_id, 'pricing_cards', $data );

		$this->assertSame( 2, repeaterkit_get_row_count( 'pricing_cards', $post_id ) );

		$collected = array();
		while ( repeaterkit_have_rows( 'pricing_cards', $post_id ) ) {
			repeaterkit_the_row();
			$collected[] = array(
				'index' => repeaterkit_get_row_index(),
				'title' => repeaterkit_get_sub_field( 'title' ),
				'price' => repeaterkit_get_sub_field( 'price' ),
			);
		}

		$this->assertCount( 2, $collected );
		$this->assertSame( 1, $collected[0]['index'] );
		$this->assertSame( 'First Card', $collected[0]['title'] );
		$this->assertSame( 99, $collected[0]['price'] );

		$this->assertSame( 2, $collected[1]['index'] );
		$this->assertSame( 'Second Card', $collected[1]['title'] );
		$this->assertSame( 199, $collected[1]['price'] );
	}

	/**
	 * Test consecutive independent loops on the same page run cleanly without stale pointer.
	 */
	public function test_consecutive_independent_loops() {
		$post_id = $this->factory->post->create();

		$data = array(
			array( 'name' => 'Row A' ),
			array( 'name' => 'Row B' ),
			array( 'name' => 'Row C' ),
		);
		update_post_meta( $post_id, 'sample_list', $data );

		// Loop 1
		$loop1_count = 0;
		while ( repeaterkit_have_rows( 'sample_list', $post_id ) ) {
			repeaterkit_the_row();
			$loop1_count++;
		}
		$this->assertSame( 3, $loop1_count );

		// Loop 2 on same page
		$loop2_count = 0;
		while ( repeaterkit_have_rows( 'sample_list', $post_id ) ) {
			repeaterkit_the_row();
			$loop2_count++;
		}
		$this->assertSame( 3, $loop2_count );
	}

	/**
	 * Test repeaterkit_the_sub_field echoing with proper HTML escaping.
	 */
	public function test_repeaterkit_the_sub_field_escaping() {
		$post_id = $this->factory->post->create();

		$data = array(
			array(
				'unsafe_text' => '<img src=x onerror=alert(1)>Important Note',
			),
		);
		update_post_meta( $post_id, 'announcements', $data );

		$this->assertTrue( repeaterkit_have_rows( 'announcements', $post_id ) );
		repeaterkit_the_row();

		ob_start();
		repeaterkit_the_sub_field( 'unsafe_text', 'html' );
		$output = ob_get_clean();

		$this->assertStringNotContainsString( '<img src=x onerror=alert(1)>', $output );
		$this->assertStringContainsString( 'Important Note', $output );
	}

	/**
	 * Test repeaterkit_reset_rows resets loop state cleanly.
	 */
	public function test_repeaterkit_reset_rows() {
		$post_id = $this->factory->post->create();
		$data = array(
			array( 'item' => 'Item 1' ),
			array( 'item' => 'Item 2' ),
		);
		update_post_meta( $post_id, 'items', $data );

		repeaterkit_have_rows( 'items', $post_id );
		repeaterkit_the_row();
		$this->assertSame( 1, repeaterkit_get_row_index() );

		repeaterkit_reset_rows();
		$this->assertSame( 0, repeaterkit_get_row_index() );
	}
}
