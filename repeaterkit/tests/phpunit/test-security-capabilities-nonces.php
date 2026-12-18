<?php
/**
 * Security Test Suite: Capabilities, Nonces, Attachment IDOR, and Import Abuse
 *
 * Covers Stage E: Items 1, 2, 4, 6
 *
 * @package RepeaterKit
 */

declare(strict_types=1);

namespace RepeaterKit\Tests;

use RepeaterKit\Export;
use RepeaterKit\Subfields;
use RepeaterKit\Storage;
use RepeaterKit\Schema;

/**
 * Class Test_RepeaterKit_Security_Capabilities_Nonces
 */
class Test_RepeaterKit_Security_Capabilities_Nonces extends \WP_Ajax_UnitTestCase {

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
	 * Admin user ID.
	 *
	 * @var int
	 */
	private $admin_id;

	/**
	 * Author user ID.
	 *
	 * @var int
	 */
	private $author_id;

	/**
	 * Subscriber user ID.
	 *
	 * @var int
	 */
	private $subscriber_id;

	/**
	 * Set up test environment.
	 */
	public function set_up(): void {
		parent::set_up();

		// Create test users.
		$this->admin_id      = $this->factory->user->create( array( 'role' => 'administrator' ) );
		$this->author_id     = $this->factory->user->create( array( 'role' => 'author' ) );
		$this->subscriber_id = $this->factory->user->create( array( 'role' => 'subscriber' ) );

		// Create test post authored by author_id.
		$this->post_id = $this->factory->post->create(
			array(
				'post_author' => $this->author_id,
				'post_status' => 'publish',
				'post_title'  => 'Security Test Post',
			)
		);

		// Define test field.
		$this->field = Schema::normalize_field(
			array(
				'key'        => 'field_rpk_sec_features',
				'name'       => 'sec_features',
				'type'       => 'repeaterkit_repeater',
				'sub_fields' => array(
					array(
						'key'   => 'field_sf_title',
						'name'  => 'title',
						'type'  => 'text',
					),
					array(
						'key'   => 'field_sf_image',
						'name'  => 'image',
						'type'  => 'image',
					),
				),
			)
		);

		// Store initial rows.
		$initial_rows = array(
			array(
				'_rpk_id' => 'r_test1',
				'title'   => 'Initial Row Title',
				'image'   => 0,
			),
		);
		update_post_meta( $this->post_id, 'sec_features', $initial_rows );

		if ( function_exists( 'acf_add_local_field' ) ) {
			acf_add_local_field( $this->field );
		}
	}

	// =========================================================================
	// ITEM 1: CAPABILITY CHECKS
	// =========================================================================

	/**
	 * Test 1.1: Logged-out user calling export is rejected.
	 */
	public function test_export_logged_out_is_rejected(): void {
		wp_set_current_user( 0 );

		$_POST['nonce']     = wp_create_nonce( 'repeaterkit_ajax_nonce' );
		$_POST['post_id']   = $this->post_id;
		$_POST['field_key'] = $this->field['key'];

		try {
			$this->_handleAjax( 'repeaterkit_export_rows' );
		} catch ( \WPAjaxDieContinueException | \WPAjaxDieStopException $e ) {
			// Caught ajax die.
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Permission denied.', $response['data']['message'] );
	}

	/**
	 * Test 1.2: Subscriber user calling export is rejected with 403.
	 */
	public function test_export_subscriber_is_rejected(): void {
		wp_set_current_user( $this->subscriber_id );

		$_POST['nonce']     = wp_create_nonce( 'repeaterkit_ajax_nonce' );
		$_POST['post_id']   = $this->post_id;
		$_POST['field_key'] = $this->field['key'];

		try {
			$this->_handleAjax( 'repeaterkit_export_rows' );
		} catch ( \WPAjaxDieContinueException | \WPAjaxDieStopException $e ) {
			// Caught ajax die.
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Permission denied.', $response['data']['message'] );
	}

	/**
	 * Test 1.3: Author cannot export from another user's post.
	 */
	public function test_export_author_cannot_access_other_authors_post(): void {
		$other_author = $this->factory->user->create( array( 'role' => 'author' ) );
		wp_set_current_user( $other_author );

		$_POST['nonce']     = wp_create_nonce( 'repeaterkit_ajax_nonce' );
		$_POST['post_id']   = $this->post_id; // Authored by $this->author_id.
		$_POST['field_key'] = $this->field['key'];

		try {
			$this->_handleAjax( 'repeaterkit_export_rows' );
		} catch ( \WPAjaxDieContinueException | \WPAjaxDieStopException $e ) {
			// Caught ajax die.
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Permission denied.', $response['data']['message'] );
	}

	/**
	 * Test 1.4: Post author can export their own post.
	 */
	public function test_export_post_author_succeeds(): void {
		wp_set_current_user( $this->author_id );

		$_POST['nonce']     = wp_create_nonce( 'repeaterkit_ajax_nonce' );
		$_POST['post_id']   = $this->post_id;
		$_POST['field_key'] = $this->field['key'];

		try {
			$this->_handleAjax( 'repeaterkit_export_rows' );
		} catch ( \WPAjaxDieContinueException $e ) {
			// Expected completion.
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertTrue( $response['success'] );
		$this->assertSame( 1, $response['data']['count'] );
		$this->assertSame( 'Initial Row Title', $response['data']['rows'][0]['title'] );
	}

	/**
	 * Test 1.5: Administrator can export any post.
	 */
	public function test_export_administrator_succeeds(): void {
		wp_set_current_user( $this->admin_id );

		$_POST['nonce']     = wp_create_nonce( 'repeaterkit_ajax_nonce' );
		$_POST['post_id']   = $this->post_id;
		$_POST['field_key'] = $this->field['key'];

		try {
			$this->_handleAjax( 'repeaterkit_export_rows' );
		} catch ( \WPAjaxDieContinueException $e ) {
			// Expected completion.
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertTrue( $response['success'] );
		$this->assertSame( 1, $response['data']['count'] );
	}

	// =========================================================================
	// ITEM 2: NONCE VERIFICATION
	// =========================================================================

	/**
	 * Test 2.1: Missing nonce is rejected.
	 */
	public function test_missing_nonce_is_rejected(): void {
		wp_set_current_user( $this->admin_id );
		unset( $_POST['nonce'] );
		$_POST['post_id']   = $this->post_id;
		$_POST['field_key'] = $this->field['key'];

		try {
			$this->_handleAjax( 'repeaterkit_export_rows' );
			$this->fail( 'Expected rejection on missing nonce.' );
		} catch ( \WPAjaxDieStopException $e ) {
			$this->assertEmpty( $this->_last_response );
		}
	}

	/**
	 * Test 2.2: Invalid nonce is rejected.
	 */
	public function test_invalid_nonce_is_rejected(): void {
		wp_set_current_user( $this->admin_id );
		$_POST['nonce']     = 'bogus_nonce_value';
		$_POST['post_id']   = $this->post_id;
		$_POST['field_key'] = $this->field['key'];

		try {
			$this->_handleAjax( 'repeaterkit_export_rows' );
			$this->fail( 'Expected rejection on invalid nonce.' );
		} catch ( \WPAjaxDieStopException $e ) {
			$this->assertEmpty( $this->_last_response );
		}
	}

	/**
	 * Test 2.3: Nonce for wrong action is rejected.
	 */
	public function test_wrong_action_nonce_is_rejected(): void {
		wp_set_current_user( $this->admin_id );
		$_POST['nonce']     = wp_create_nonce( 'wrong_unrelated_action' );
		$_POST['post_id']   = $this->post_id;
		$_POST['field_key'] = $this->field['key'];

		try {
			$this->_handleAjax( 'repeaterkit_export_rows' );
			$this->fail( 'Expected rejection on wrong action nonce.' );
		} catch ( \WPAjaxDieStopException $e ) {
			$this->assertEmpty( $this->_last_response );
		}
	}

	// =========================================================================
	// ITEM 4: ATTACHMENT IDOR VERIFICATION
	// =========================================================================

	/**
	 * Test 4.1: Non-existent attachment ID is rejected (returns 0).
	 */
	public function test_attachment_idor_non_existent_id(): void {
		$sanitized = Subfields::sanitize_attachment_id( 9999999 );
		$this->assertSame( 0, $sanitized );
	}

	/**
	 * Test 4.2: Standard post ID (non-attachment) is rejected (returns 0).
	 */
	public function test_attachment_idor_standard_post_id(): void {
		$standard_post_id = $this->factory->post->create();
		$sanitized        = Subfields::sanitize_attachment_id( $standard_post_id );
		$this->assertSame( 0, $sanitized );
	}

	/**
	 * Test 4.3: Attachment attached to another user's private post is rejected for subscriber.
	 */
	public function test_attachment_idor_private_parent_belongs_to_other_user(): void {
		// Admin creates a private post and attaches an object to it.
		$private_post = $this->factory->post->create(
			array(
				'post_author' => $this->admin_id,
				'post_status' => 'private',
			)
		);
		$attachment_id = $this->factory->attachment->create_upload_object(
			__FILE__,
			$private_post
		);

		// Current user is subscriber (cannot read admin's private post).
		wp_set_current_user( $this->subscriber_id );
		$sanitized = Subfields::sanitize_attachment_id( $attachment_id );
		$this->assertSame( 0, $sanitized, 'Attachment belonging to private parent must be rejected for unauthorized user.' );

		// When current user is admin, attachment should be accepted.
		wp_set_current_user( $this->admin_id );
		$sanitized_admin = Subfields::sanitize_attachment_id( $attachment_id );
		$this->assertSame( $attachment_id, $sanitized_admin, 'Attachment belonging to private parent must be allowed for admin.' );
	}

	// =========================================================================
	// ITEM 6: IMPORT ABUSE VERIFICATION
	// =========================================================================

	/**
	 * Test 6.1: Oversized JSON payload (> 500 KB) is rejected with 413.
	 */
	public function test_import_oversized_payload_rejected(): void {
		wp_set_current_user( $this->admin_id );

		$_POST['nonce']      = wp_create_nonce( 'repeaterkit_ajax_nonce' );
		$_POST['post_id']    = $this->post_id;
		$_POST['field_key']  = $this->field['key'];
		$_POST['json_data']  = str_repeat( 'a', 520000 ); // 520 KB > 512,000 bytes.

		try {
			$this->_handleAjax( 'repeaterkit_import_rows' );
		} catch ( \WPAjaxDieContinueException | \WPAjaxDieStopException $e ) {
			// Caught ajax die.
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Payload exceeds 500 KB limit.', $response['data']['message'] );
	}

	/**
	 * Test 6.2: Malformed JSON syntax is rejected with 400.
	 */
	public function test_import_malformed_json_rejected(): void {
		wp_set_current_user( $this->admin_id );

		$_POST['nonce']      = wp_create_nonce( 'repeaterkit_ajax_nonce' );
		$_POST['post_id']    = $this->post_id;
		$_POST['field_key']  = $this->field['key'];
		$_POST['json_data']  = '{"unclosed_json": [1, 2, 3';

		try {
			$this->_handleAjax( 'repeaterkit_import_rows' );
		} catch ( \WPAjaxDieContinueException | \WPAjaxDieStopException $e ) {
			// Caught ajax die.
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertFalse( $response['success'] );
		$this->assertSame( 'Invalid JSON syntax.', $response['data']['message'] );
	}

	/**
	 * Test 6.3: JSON with unknown subfields strips unknown properties.
	 */
	public function test_import_strips_unknown_subfields(): void {
		wp_set_current_user( $this->admin_id );

		$import_payload = array(
			array(
				'title'                 => 'Clean Subfield Title',
				'malicious_injected_key' => 'evil_value',
				'admin_override'        => true,
			),
		);

		$_POST['nonce']     = wp_create_nonce( 'repeaterkit_ajax_nonce' );
		$_POST['post_id']   = $this->post_id;
		$_POST['field_key'] = $this->field['key'];
		$_POST['json_data'] = json_encode( $import_payload );

		try {
			$this->_handleAjax( 'repeaterkit_import_rows' );
		} catch ( \WPAjaxDieContinueException $e ) {
			// Expected completion.
		}

		$response = json_decode( $this->_last_response, true );
		$this->assertTrue( $response['success'] );
		$this->assertSame( 1, $response['data']['count'] );

		$imported_row = $response['data']['rows'][0];
		$this->assertSame( 'Clean Subfield Title', $imported_row['title'] );
		$this->assertArrayNotHasKey( 'malicious_injected_key', $imported_row );
		$this->assertArrayNotHasKey( 'admin_override', $imported_row );
	}
}
