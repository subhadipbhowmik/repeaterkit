<?php
/**
 * Security Audit Script: Static Analysis for Dangerous PHP Functions and Constructs
 *
 * Checks for:
 * 1. unserialize
 * 2. eval
 * 3. create_function
 * 4. extract
 * 5. variable variables ($$var)
 * 6. assert()
 * 7. preg_replace with /e modifier
 * 8. dynamic file includes
 * 9. $wpdb raw queries
 */

$root = dirname( __DIR__, 2 );
$files = array_merge(
	glob( $root . '/*.php' ),
	glob( $root . '/includes/*.php' )
);

$patterns = array(
	'unserialize'        => '/\bunserialize\s*\(/i',
	'eval'               => '/\beval\s*\(/i',
	'create_function'    => '/\bcreate_function\s*\(/i',
	'extract'            => '/\bextract\s*\(/i',
	'variable_variables' => '/\$\$[a-zA-Z_\x7f-\xff]/',
	'assert'             => '/\bassert\s*\(/i',
	'preg_replace_e'     => '/preg_replace\s*\(\s*[\'"][^\'"]*\/[^\'"]*e[^\'"]*[\'"]/',
	'dynamic_include'    => '/\b(include|include_once|require|require_once)\s*[\(\s]\s*\$[a-zA-Z0-9_]+/',
	'wpdb_usage'         => '/\$wpdb\b/',
);

$report = array();
$total_scanned = count( $files );

foreach ( $files as $file ) {
	$content = file_get_contents( $file );
	$lines   = explode( "\n", $content );

	foreach ( $lines as $line_idx => $line_content ) {
		$line_num = $line_idx + 1;
		$trimmed  = trim( $line_content );

		// Skip comments.
		if ( strpos( $trimmed, '//' ) === 0 || strpos( $trimmed, '*' ) === 0 || strpos( $trimmed, '/*' ) === 0 ) {
			continue;
		}

		foreach ( $patterns as $name => $pattern ) {
			if ( preg_match( $pattern, $trimmed ) ) {
				$report[] = array(
					'check' => $name,
					'file'  => basename( $file ),
					'line'  => $line_num,
					'code'  => $trimmed,
				);
			}
		}
	}
}

echo "=== REPEATERKIT STATIC CODE SECURITY AUDIT ===" . PHP_EOL;
echo "Files scanned: {$total_scanned}" . PHP_EOL;
echo "Hits found: " . count( $report ) . PHP_EOL . PHP_EOL;

foreach ( $report as $hit ) {
	printf( "[%s] %s:%d\n  Code: %s\n\n", $hit['check'], $hit['file'], $hit['line'], $hit['code'] );
}

if ( empty( $report ) ) {
	echo "RESULT: CLEAN (Zero dangerous functions found)." . PHP_EOL;
}
