<?php
/**
 * RepeaterKit - Debug Logger
 *
 * Provides safe, privacy-preserving logging for diagnostic events.
 * Strictly complies with the logging policy:
 * - Logs NOTHING unless WP_DEBUG_LOG is enabled.
 * - NEVER logs user field values, personal data, or sensitive payloads.
 *
 * @package RepeaterKit
 * @since   1.0.0
 */

declare(strict_types=1);

namespace RepeaterKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Logger.
 *
 * Debug and diagnostic logger.
 */
class Logger {

	/**
	 * Log a debug message if debug logging is enabled.
	 *
	 * @param string $message Descriptive event message.
	 * @param string $context Diagnostic context (e.g. 'storage', 'schema', 'compat').
	 * @return void
	 */
	public static function debug( string $message, string $context = 'general' ): void {
		if ( ! defined( 'WP_DEBUG_LOG' ) || ! WP_DEBUG_LOG ) {
			return;
		}

		// Sanitize context and message.
		$safe_context = preg_replace( '/[^a-z0-9_-]/i', '', $context );
		$safe_msg     = sanitize_text_field( $message );

		$entry = sprintf( '[RepeaterKit][%s] %s', $safe_context, $safe_msg );

		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( $entry );
	}

	/**
	 * Log a warning message (e.g. malformed data recovery, schema mismatch).
	 *
	 * @param string $message Warning description.
	 * @param string $context Context category.
	 * @return void
	 */
	public static function warning( string $message, string $context = 'recovery' ): void {
		self::debug( 'WARNING: ' . $message, $context );
	}
}
