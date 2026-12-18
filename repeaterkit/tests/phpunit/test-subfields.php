<?php
/**
 * PHPUnit tests for RepeaterKit Subfields, Sanitization & Attachment IDOR Checks
 *
 * @package RepeaterKit
 */

class Test_RepeaterKit_Subfields extends WP_UnitTestCase {

	/**
	 * Test that all 19 supported subfield types are registered.
	 */
	public function test_supported_subfield_types() {
		$types = \RepeaterKit\Subfields::get_supported_types();

		$this->assertIsArray( $types );
		$this->assertGreaterThanOrEqual( 19, count( $types ) );
		$this->assertArrayHasKey( 'text', $types );
		$this->assertArrayHasKey( 'textarea', $types );
		$this->assertArrayHasKey( 'number', $types );
		$this->assertArrayHasKey( 'range', $types );
		$this->assertArrayHasKey( 'email', $types );
		$this->assertArrayHasKey( 'url', $types );
		$this->assertArrayHasKey( 'image', $types );
		$this->assertArrayHasKey( 'file', $types );
		$this->assertArrayHasKey( 'wysiwyg', $types );
		$this->assertArrayHasKey( 'select', $types );
		$this->assertArrayHasKey( 'checkbox', $types );
		$this->assertArrayHasKey( 'radio', $types );
		$this->assertArrayHasKey( 'true_false', $types );
		$this->assertArrayHasKey( 'button_group', $types );
		$this->assertArrayHasKey( 'oembed', $types );
		$this->assertArrayHasKey( 'color_picker', $types );
		$this->assertArrayHasKey( 'date_picker', $types );
		$this->assertArrayHasKey( 'date_time_picker', $types );
		$this->assertArrayHasKey( 'time_picker', $types );
	}

	/**
	 * Test text subfield sanitization strips script tags.
	 */
	public function test_text_sanitization_strips_xss() {
		$dirty = '<script>alert("xss")</script>Safe Content<b>Bold</b>';
		$clean = \RepeaterKit\Subfields::sanitize_value( $dirty, array( 'type' => 'text' ) );

		$this->assertSame( 'Safe ContentBold', $clean );
	}

	/**
	 * Test number subfield casts integers and floats properly, returning 0 on invalid input.
	 */
	public function test_number_sanitization() {
		$this->assertSame( 42, \RepeaterKit\Subfields::sanitize_value( '42', array( 'type' => 'number' ) ) );
		$this->assertSame( 3.1415, \RepeaterKit\Subfields::sanitize_value( '3.1415', array( 'type' => 'number' ) ) );
		$this->assertSame( 0, \RepeaterKit\Subfields::sanitize_value( 'not-a-number', array( 'type' => 'number' ) ) );
	}

	/**
	 * Test URL and email sanitization.
	 */
	public function test_url_and_email_sanitization() {
		// Valid URL
		$this->assertSame( 'https://example.com/path', \RepeaterKit\Subfields::sanitize_value( 'https://example.com/path', array( 'type' => 'url' ) ) );

		// Malicious javascript URL scheme must be stripped
		$bad_url = \RepeaterKit\Subfields::sanitize_value( 'javascript:alert(1)', array( 'type' => 'url' ) );
		$this->assertEmpty( $bad_url );

		// Valid email
		$this->assertSame( 'dev@example.org', \RepeaterKit\Subfields::sanitize_value( 'dev@example.org', array( 'type' => 'email' ) ) );

		// Invalid email
		$this->assertSame( '', \RepeaterKit\Subfields::sanitize_value( 'not-an-email', array( 'type' => 'email' ) ) );
	}

	/**
	 * Test Attachment IDOR protection with real WordPress post objects in database.
	 */
	public function test_attachment_idor_security() {
		// 1. Create a real attachment in WordPress database
		$attachment_id = $this->factory->attachment->create_upload_object(
			DIR_TESTDATA . '/images/canola.jpg'
		);

		// 2. Create a standard post (non-attachment)
		$standard_post_id = $this->factory->post->create(
			array(
				'post_title' => 'Standard Post Not An Attachment',
				'post_type'  => 'post',
			)
		);

		// Valid attachment ID must be accepted
		$this->assertSame( $attachment_id, \RepeaterKit\Subfields::sanitize_attachment_id( $attachment_id ) );

		// Non-attachment post ID must be rejected (returns 0)
		$this->assertSame( 0, \RepeaterKit\Subfields::sanitize_attachment_id( $standard_post_id ) );

		// Non-existent ID must be rejected (returns 0)
		$this->assertSame( 0, \RepeaterKit\Subfields::sanitize_attachment_id( 9999999 ) );
	}
}
