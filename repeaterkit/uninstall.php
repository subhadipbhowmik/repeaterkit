<?php
/**
 * RepeaterKit - Uninstall Handler
 *
 * Triggered only when the user deletes the plugin via WordPress admin.
 * Follows strict WordPress data protection guidelines:
 * - Cleans up internal plugin options, transients, and caches.
 * - NEVER deletes user post meta or field values by default.
 *
 * @package RepeaterKit
 * @since   1.0.0
 */

// If uninstall not called from WordPress, exit.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Clean internal transients.
delete_transient( 'repeaterkit_schema_cache' );
delete_transient( 'repeaterkit_version_check' );

// Clean internal options if any exist.
delete_option( 'repeaterkit_version' );
delete_option( 'repeaterkit_schema_version' );

// For multisite installations, clean site-transients across network if needed.
if ( is_multisite() ) {
	delete_site_transient( 'repeaterkit_schema_cache' );
	delete_site_transient( 'repeaterkit_version_check' );
}
