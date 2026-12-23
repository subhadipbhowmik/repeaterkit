<?php
/**
 * PHPUnit tests for RepeaterKit v1.2.0 integrations & security.
 *
 * @package RepeaterKit
 */

class Test_RepeaterKit_V120_Features extends WP_UnitTestCase {

	/**
	 * Test Bricks Query Loop registration and query execution.
	 */
	public function test_bricks_query_loop_and_dynamic_tag_escaping() {
		$options = \RepeaterKit\Bricks::add_query_type_option( array( 'queryTypes' => array() ) );
		$this->assertArrayHasKey( 'repeaterkit_repeater', $options['queryTypes'] );

		$post_id = $this->factory->post->create();
		update_post_meta(
			$post_id,
			'bricks_rep',
			array(
				array(
					'_rpk_id' => 'r_1',
					'heading' => '<script>alert(1)</script>Bricks Heading',
					'url'     => 'javascript:alert(2)',
				),
			)
		);

		$fake_query = (object) array(
			'object_type' => 'repeaterkit_repeater',
			'settings'    => array(
				'repeaterkit_field'   => 'bricks_rep',
				'repeaterkit_post_id' => $post_id,
			),
		);

		$rows = \RepeaterKit\Bricks::run_query( array(), $fake_query );
		$this->assertCount( 1, $rows );

		repeaterkit_have_rows( 'bricks_rep', $post_id );
		repeaterkit_the_row();

		$rendered_text = \RepeaterKit\Bricks::render_dynamic_tag( '{rpk_subfield:heading}', get_post( $post_id ), 'text' );
		$this->assertStringNotContainsString( '<script>', $rendered_text );
		$this->assertStringContainsString( 'Bricks Heading', $rendered_text );

		$rendered_url = \RepeaterKit\Bricks::render_dynamic_tag( '{rpk_subfield:url}', get_post( $post_id ), 'url' );
		$this->assertSame( '', $rendered_url );

		\RepeaterKit_Loop_Manager::reset();
	}

	/**
	 * Test Elementor widget registration safely no-ops when Elementor is not active.
	 */
	public function test_elementor_safe_noop_without_elementor() {
		\RepeaterKit\Elementor::register_widgets( null );
		$this->assertFalse( class_exists( '\RepeaterKit\Elementor_Repeater_Widget' ) );
	}

	/**
	 * Test wpml-config.xml exists and is valid XML.
	 */
	public function test_wpml_config_valid_xml() {
		$path = REPEATERKIT_PATH . 'wpml-config.xml';
		$this->assertFileExists( $path );
		$xml = simplexml_load_file( $path );
		$this->assertNotFalse( $xml );
	}
}
