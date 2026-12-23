<?php
/**
 * PHPUnit tests for RepeaterKit v1.3.0 runtime parity & ACF Pro JSON conversion.
 *
 * @package RepeaterKit
 */

class Test_RepeaterKit_V130_Features extends WP_UnitTestCase {

	/**
	 * Test maxlength enforcement on text and textarea subfields.
	 */
	public function test_maxlength_sanitization() {
		$text_sf = array(
			'type'      => 'text',
			'maxlength' => 5,
		);
		$this->assertSame( 'Hello', \RepeaterKit\Subfields::sanitize_value( 'Hello World', $text_sf ) );

		$ta_sf = array(
			'type'      => 'textarea',
			'maxlength' => 10,
		);
		$this->assertSame( 'Line 12345', \RepeaterKit\Subfields::sanitize_value( 'Line 1234567890', $ta_sf ) );
	}

	/**
	 * Test color_picker rgba() sanitization when enable_opacity is enabled vs disabled.
	 */
	public function test_color_picker_opacity_sanitization() {
		$opaque_sf = array(
			'type'           => 'color_picker',
			'enable_opacity' => 0,
		);
		$this->assertSame( '#ff00aa', \RepeaterKit\Subfields::sanitize_value( '#ff00aa', $opaque_sf ) );
		$this->assertSame( '', \RepeaterKit\Subfields::sanitize_value( 'rgba(255, 0, 170, 0.5)', $opaque_sf ) );

		$alpha_sf = array(
			'type'           => 'color_picker',
			'enable_opacity' => 1,
		);
		$this->assertSame( 'rgba(255, 0, 170, 0.5)', \RepeaterKit\Subfields::sanitize_value( 'rgba(255, 0, 170, 0.5)', $alpha_sf ) );
		$this->assertSame( '', \RepeaterKit\Subfields::sanitize_value( 'javascript:alert(1)', $alpha_sf ) );
	}

	/**
	 * Test textarea new_lines formatting modes (wpautop, br, raw).
	 */
	public function test_textarea_new_lines_formatting() {
		$raw = "First line\nSecond line";

		$wpautop_out = \RepeaterKit\Subfields::format_value(
			$raw,
			array(
				'type'      => 'textarea',
				'new_lines' => 'wpautop',
			),
			1
		);
		$this->assertStringContainsString( '<p>', $wpautop_out );

		$br_out = \RepeaterKit\Subfields::format_value(
			$raw,
			array(
				'type'      => 'textarea',
				'new_lines' => 'br',
			),
			1
		);
		$this->assertStringContainsString( '<br />', $br_out );

		$none_out = \RepeaterKit\Subfields::format_value(
			$raw,
			array(
				'type'      => 'textarea',
				'new_lines' => '',
			),
			1
		);
		$this->assertSame( $raw, $none_out );
	}

	/**
	 * Test choice return_format (value, label, array) for select and checkbox.
	 */
	public function test_choice_return_format() {
		$choices = array(
			'red'   => 'Crimson Red',
			'green' => 'Forest Green',
		);

		$this->assertSame(
			'Crimson Red',
			\RepeaterKit\Subfields::format_value(
				'red',
				array(
					'type'          => 'select',
					'choices'       => $choices,
					'return_format' => 'label',
				),
				1
			)
		);

		$this->assertSame(
			array(
				'value' => 'green',
				'label' => 'Forest Green',
			),
			\RepeaterKit\Subfields::format_value(
				'green',
				array(
					'type'          => 'radio',
					'choices'       => $choices,
					'return_format' => 'array',
				),
				1
			)
		);

		$this->assertSame(
			array(
				array(
					'value' => 'red',
					'label' => 'Crimson Red',
				),
				array(
					'value' => 'green',
					'label' => 'Forest Green',
				),
			),
			\RepeaterKit\Subfields::format_value(
				array( 'red', 'green' ),
				array(
					'type'          => 'checkbox',
					'choices'       => $choices,
					'return_format' => 'array',
				),
				1
			)
		);
	}

	/**
	 * Test date/time picker return_format and range numeric casting.
	 */
	public function test_date_time_and_range_formatting() {
		$this->assertSame(
			'2026-12-23',
			\RepeaterKit\Subfields::format_value(
				'20261223',
				array(
					'type'          => 'date_picker',
					'return_format' => 'Y-m-d',
				),
				1
			)
		);

		$this->assertSame(
			'2:30 pm',
			\RepeaterKit\Subfields::format_value(
				'14:30:00',
				array(
					'type'          => 'time_picker',
					'return_format' => 'g:i a',
				),
				1
			)
		);

		$this->assertSame(
			42,
			\RepeaterKit\Subfields::format_value( '42', array( 'type' => 'range' ), 1 )
		);
	}

	/**
	 * Test ACF Pro Repeater JSON conversion helper.
	 */
	public function test_acf_pro_json_converter() {
		$invalid = \RepeaterKit\Migrator::convert_acf_json( '{bad json' );
		$this->assertFalse( $invalid['success'] );

		$payload = wp_json_encode(
			array(
				array(
					'key'    => 'group_test_1',
					'title'  => 'FAQ Group',
					'fields' => array(
						array(
							'key'          => 'field_faq_rep',
							'label'        => 'FAQs',
							'name'         => 'faqs',
							'type'         => 'repeater',
							'layout'       => 'table',
							'button_label' => 'Add FAQ',
							'sub_fields'   => array(
								array(
									'key'   => 'field_q',
									'label' => 'Question',
									'name'  => 'question',
									'type'  => 'text',
								),
							),
						),
					),
				),
			)
		);

		$res = \RepeaterKit\Migrator::convert_acf_json( $payload );
		$this->assertTrue( $res['success'] );
		$this->assertSame( 1, $res['converted_count'] );
		$converted_field = $res['data'][0]['fields'][0];
		$this->assertSame( 'repeaterkit_repeater', $converted_field['type'] );
		$this->assertArrayNotHasKey( 'sub_fields', $converted_field );
		$this->assertArrayHasKey( 'rpk_sub_fields', $converted_field );
		$this->assertSame( 'question', $converted_field['rpk_sub_fields'][0]['name'] );
	}
}
