<?php
/**
 * PHPUnit tests for RepeaterKit v1.1.0 features and security hardening.
 *
 * @package RepeaterKit
 */

class Test_RepeaterKit_V110_Features extends WP_UnitTestCase {

	/**
	 * Test shortcode output escaping prevents XSS in all layouts.
	 */
	public function test_shortcode_xss_escaping() {
		$post_id = $this->factory->post->create();
		update_post_meta(
			$post_id,
			'xss_rep',
			array(
				array(
					'_rpk_id' => 'r_1',
					'title'   => '<script>alert("xss")</script>Safe Title',
					'link'    => 'javascript:alert(1)',
				),
			)
		);

		foreach ( array( 'list', 'grid', 'table', 'accordion' ) as $layout ) {
			$html = \RepeaterKit\Shortcode::render_repeater(
				array(
					'field'   => 'xss_rep',
					'post_id' => $post_id,
					'layout'  => $layout,
				)
			);
			$this->assertStringNotContainsString( '<script>', $html );
			$this->assertStringContainsString( 'Safe Title', $html );
		}
	}

	/**
	 * Test CSV formula injection neutralization.
	 */
	public function test_csv_formula_injection_neutralized() {
		$this->assertSame( "'=CMD()", \RepeaterKit\Export::escape_csv_cell( '=CMD()' ) );
		$this->assertSame( "'+1+1", \RepeaterKit\Export::escape_csv_cell( '+1+1' ) );
		$this->assertSame( "'-1+1", \RepeaterKit\Export::escape_csv_cell( '-1+1' ) );
		$this->assertSame( "'@SUM(A1)", \RepeaterKit\Export::escape_csv_cell( '@SUM(A1)' ) );
		$this->assertSame( 'Normal Text', \RepeaterKit\Export::escape_csv_cell( 'Normal Text' ) );
	}

	/**
	 * Test CSV parsing helper.
	 */
	public function test_csv_parsing() {
		$csv  = "question,category\n\"How to install?\",general\n\"Pricing?\",billing";
		$rows = \RepeaterKit\Export::parse_csv_rows( $csv );

		$this->assertCount( 2, $rows );
		$this->assertSame( 'How to install?', $rows[0]['question'] );
		$this->assertSame( 'billing', $rows[1]['category'] );
	}

	/**
	 * Test conditional logic schema normalization whitelists operators and sanitizes fields.
	 */
	public function test_conditional_logic_schema_normalization() {
		$field = \RepeaterKit\Schema::normalize_field(
			array(
				'key'        => 'field_cl',
				'sub_fields' => array(
					array(
						'label'             => 'Video URL',
						'name'              => 'video_url',
						'type'              => 'url',
						'conditional_logic' => array(
							'enabled'  => 1,
							'field'    => 'Media Type!!',
							'operator' => 'INVALID_OP',
							'value'    => '<b>video</b>',
						),
					),
				),
			)
		);

		$cl = $field['sub_fields'][0]['conditional_logic'];
		$this->assertSame( 1, $cl['enabled'] );
		$this->assertSame( 'mediatype', $cl['field'] );
		$this->assertSame( '==', $cl['operator'] );
		$this->assertSame( 'video', $cl['value'] );
	}

	/**
	 * Test ACF Pro <-> RepeaterKit Migrator dry-run and conversion.
	 */
	public function test_migrator_acf_pro_to_repeaterkit() {
		$post_id = $this->factory->post->create();
		update_post_meta( $post_id, 'legacy_faq', 2 );
		update_post_meta( $post_id, 'legacy_faq_0_q', 'Q1' );
		update_post_meta( $post_id, 'legacy_faq_0_a', 'A1' );
		update_post_meta( $post_id, 'legacy_faq_1_q', 'Q2' );
		update_post_meta( $post_id, 'legacy_faq_1_a', 'A2' );

		// Dry run must not overwrite postmeta.
		$dry = \RepeaterKit\Migrator::run_migration( 'legacy_faq', 'acf_to_rpk', true );
		$this->assertSame( 1, $dry['migrated'] );
		$this->assertEquals( 2, get_post_meta( $post_id, 'legacy_faq', true ) );

		// Live run converts to single-meta array.
		$live = \RepeaterKit\Migrator::run_migration( 'legacy_faq', 'acf_to_rpk', false );
		$this->assertSame( 1, $live['migrated'] );

		$converted = get_post_meta( $post_id, 'legacy_faq', true );
		$this->assertIsArray( $converted );
		$this->assertCount( 2, $converted );
		$this->assertSame( 'Q1', $converted[0]['q'] );
		$this->assertSame( 'A2', $converted[1]['a'] );
	}
}
