<?php
/**
 * Security Test Suite: Tampered Saves, Strict Type Sanitization, and Stored XSS Mitigation
 *
 * Covers Stage E: Items 3 and 5
 *
 * @package RepeaterKit
 */

declare(strict_types=1);

namespace RepeaterKit\Tests;

use RepeaterKit\Storage;
use RepeaterKit\Subfields;
use RepeaterKit\Schema;
use RepeaterKit_Loop_Manager;

/**
 * Class Test_RepeaterKit_Security_Tampering_XSS
 */
class Test_RepeaterKit_Security_Tampering_XSS extends \WP_UnitTestCase {

	/**
	 * Test field group definition.
	 *
	 * @var array
	 */
	private $field;

	/**
	 * Test post ID.
	 *
	 * @var int
	 */
	private $post_id;

	/**
	 * Set up test environment.
	 */
	public function set_up(): void {
		parent::set_up();

		$this->post_id = $this->factory->post->create();

		$this->field = Schema::normalize_field(
			array(
				'key'        => 'field_rpk_tamper_test',
				'name'       => 'tamper_test',
				'type'       => 'repeaterkit_repeater',
				'max'        => 3,
				'sub_fields' => array(
					array(
						'key'   => 'field_sf_text',
						'name'  => 'text_field',
						'type'  => 'text',
					),
					array(
						'key'   => 'field_sf_number',
						'name'  => 'number_field',
						'type'  => 'number',
						'min'   => 5,
						'max'   => 50,
					),
					array(
						'key'     => 'field_sf_select',
						'name'    => 'select_field',
						'type'    => 'select',
						'choices' => array(
							'small'  => 'Small',
							'medium' => 'Medium',
							'large'  => 'Large',
						),
					),
					array(
						'key'   => 'field_sf_url',
						'name'  => 'url_field',
						'type'  => 'url',
					),
					array(
						'key'   => 'field_sf_wysiwyg',
						'name'  => 'wysiwyg_field',
						'type'  => 'wysiwyg',
					),
				),
			)
		);
	}

	// =========================================================================
	// ITEM 3: TAMPERED SAVES & DATA INTEGRITY
	// =========================================================================

	/**
	 * Test 3.1: Extra unreferenced keys injected into row submission are discarded.
	 */
	public function test_tampered_extra_keys_are_discarded(): void {
		$tampered_payload = array(
			'r_1' => array(
				'field_sf_text'    => 'Valid Text',
				'injected_role'    => 'administrator',
				'__proto__'        => 'pollute',
				'_wp_http_referer' => '/admin',
			),
		);

		$saved = Storage::save_rows( $tampered_payload, $this->post_id, $this->field );
		$this->assertCount( 1, $saved );

		$row = $saved[0];
		$this->assertSame( 'Valid Text', $row['text_field'] );
		$this->assertArrayNotHasKey( 'injected_role', $row );
		$this->assertArrayNotHasKey( '__proto__', $row );
		$this->assertArrayNotHasKey( '_wp_http_referer', $row );
	}

	/**
	 * Test 3.2: Array payload submitted for scalar text field is sanitized to empty string without PHP warnings.
	 */
	public function test_tampered_array_type_for_scalar_is_rejected(): void {
		$tampered_payload = array(
			'r_1' => array(
				'field_sf_text' => array( 'bad' => 'nested_array', 'exploit' => true ),
			),
		);

		$saved = Storage::save_rows( $tampered_payload, $this->post_id, $this->field );
		$this->assertSame( '', $saved[0]['text_field'] );
	}

	/**
	 * Test 3.3: Oversized string input is capped safely.
	 */
	public function test_tampered_oversized_string_is_capped(): void {
		$oversized_string = str_repeat( 'X', 25000 );
		$tampered_payload = array(
			'r_1' => array(
				'field_sf_text' => $oversized_string,
			),
		);

		$saved = Storage::save_rows( $tampered_payload, $this->post_id, $this->field );
		$this->assertLessThanOrEqual( 10000, strlen( $saved[0]['text_field'] ) );
	}

	/**
	 * Test 3.4: Out-of-bounds numbers are clamped to min and max boundaries.
	 */
	public function test_tampered_out_of_range_numbers(): void {
		$tampered_payload = array(
			'r_1' => array(
				'field_sf_number' => -100, // Below min 5.
			),
			'r_2' => array(
				'field_sf_number' => 9999, // Above max 50.
			),
			'r_3' => array(
				'field_sf_number' => 'not_a_number', // Non-numeric string.
			),
		);

		$saved = Storage::save_rows( $tampered_payload, $this->post_id, $this->field );
		$this->assertSame( 5, $saved[0]['number_field'] );
		$this->assertSame( 50, $saved[1]['number_field'] );
		$this->assertSame( 0, $saved[2]['number_field'] );
	}

	/**
	 * Test 3.5: Select values not in choices are discarded.
	 */
	public function test_tampered_select_values_not_in_choices_are_discarded(): void {
		$tampered_payload = array(
			'r_1' => array(
				'field_sf_select' => 'large', // Valid.
			),
			'r_2' => array(
				'field_sf_select' => 'super_mega_gigantic', // Invalid (not in choices).
			),
		);

		$saved = Storage::save_rows( $tampered_payload, $this->post_id, $this->field );
		$this->assertSame( 'large', $saved[0]['select_field'] );
		$this->assertSame( '', $saved[1]['select_field'] );
	}

	/**
	 * Test 3.6: Invalid row IDs with malicious characters are sanitized.
	 */
	public function test_tampered_invalid_row_ids_are_sanitized(): void {
		$tampered_payload = array(
			'r_bad<script>id!#' => array(
				'field_sf_text' => 'Row with bad ID',
			),
		);

		$saved = Storage::save_rows( $tampered_payload, $this->post_id, $this->field );
		$this->assertSame( 'r_badscriptid', $saved[0]['_rpk_id'] );
	}

	/**
	 * Test 3.7: Submitting more rows than max is strictly truncated server-side.
	 */
	public function test_tampered_exceeding_max_rows_is_truncated(): void {
		// Field max is 3. Submit 5 rows.
		$tampered_payload = array(
			'r_1' => array( 'field_sf_text' => 'Row 1' ),
			'r_2' => array( 'field_sf_text' => 'Row 2' ),
			'r_3' => array( 'field_sf_text' => 'Row 3' ),
			'r_4' => array( 'field_sf_text' => 'Row 4 (excess)' ),
			'r_5' => array( 'field_sf_text' => 'Row 5 (excess)' ),
		);

		$saved = Storage::save_rows( $tampered_payload, $this->post_id, $this->field );
		$this->assertCount( 3, $saved, 'Server must enforce max: 3 limit and drop rows 4 and 5.' );
		$this->assertSame( 'Row 3', $saved[2]['text_field'] );
	}

	// =========================================================================
	// ITEM 5: STORED XSS & CONTEXTUAL ESCAPING
	// =========================================================================

	/**
	 * Test 5.1: Script tags in text subfields are stripped by sanitize_text_field.
	 */
	public function test_xss_script_tags_stripped_in_text(): void {
		$payload = array(
			'r_1' => array(
				'field_sf_text' => '<script>alert("XSS")</script>Safe Content',
			),
		);

		$saved = Storage::save_rows( $payload, $this->post_id, $this->field );
		$this->assertSame( 'Safe Content', $saved[0]['text_field'] );
		$this->assertStringNotContainsString( '<script>', $saved[0]['text_field'] );
	}

	/**
	 * Test 5.2: javascript: pseudo-protocol in url subfield is stripped by esc_url_raw.
	 */
	public function test_xss_javascript_protocol_stripped_in_url(): void {
		$payload = array(
			'r_1' => array(
				'field_sf_url' => 'javascript:alert(document.cookie)',
			),
		);

		$saved = Storage::save_rows( $payload, $this->post_id, $this->field );
		$this->assertSame( '', $saved[0]['url_field'] );
	}

	/**
	 * Test 5.3: Dangerous attributes (onerror, onload) in WYSIWYG are stripped by wp_kses_post.
	 */
	public function test_xss_dangerous_html_attributes_stripped_in_wysiwyg(): void {
		$payload = array(
			'r_1' => array(
				'field_sf_wysiwyg' => '<p>Valid text <img src="x" onerror="alert(1)" /> <script>alert(2)</script></p>',
			),
		);

		$saved = Storage::save_rows( $payload, $this->post_id, $this->field );
		$this->assertStringNotContainsString( 'onerror', $saved[0]['wysiwyg_field'] );
		$this->assertStringNotContainsString( '<script>', $saved[0]['wysiwyg_field'] );
		$this->assertStringContainsString( 'Valid text', $saved[0]['wysiwyg_field'] );
	}

	/**
	 * Test 5.4: Template helper repeaterkit_the_sub_field contextual escaping prevents XSS execution.
	 */
	public function test_xss_template_api_contextual_escaping(): void {
		$malicious_rows = array(
			array(
				'_rpk_id'     => 'r_xss1',
				'text_field'  => '"><script>alert(1)</script>',
				'url_field'   => 'javascript:alert("url_xss")',
				'select_field'=> 'large',
			),
		);

		update_post_meta( $this->post_id, 'tamper_test', $malicious_rows );

		RepeaterKit_Loop_Manager::reset();
		$this->assertTrue( \repeaterkit_have_rows( 'tamper_test', $this->post_id ) );
		\repeaterkit_the_row();

		// HTML escaping context.
		ob_start();
		\repeaterkit_the_sub_field( 'text_field', 'html' );
		$html_output = ob_get_clean();
		$this->assertStringNotContainsString( '<script>', $html_output );
		$this->assertStringContainsString( '&quot;&gt;', $html_output );

		// Attribute escaping context.
		ob_start();
		\repeaterkit_the_sub_field( 'text_field', 'attr' );
		$attr_output = ob_get_clean();
		$this->assertStringNotContainsString( '<script>', $attr_output );

		// URL escaping context.
		ob_start();
		\repeaterkit_the_sub_field( 'url_field', 'url' );
		$url_output = ob_get_clean();
		$this->assertSame( '', $url_output );
	}
}
