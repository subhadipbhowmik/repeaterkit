<?php
/**
 * Helper to seed Post 23 with N repeater rows for browser performance testing.
 */

declare(strict_types=1);

define( 'WP_USE_THEMES', false );
require_once dirname( __DIR__, 4 ) . '/test-env/site-acf/wp-load.php';

$count        = (int) ( $argv[1] ?? 10 );
$test_post_id = 23;

$rows = array();
for ( $i = 1; $i <= $count; $i++ ) {
	$row_id = 'r_perf_' . str_pad( (string) $i, 4, '0', STR_PAD_LEFT );
	$rows[] = array(
		'_rpk_id'       => $row_id,
		'feature_title' => "Performance Feature #{$i}",
		'feature_count' => ( $i * 3 ) % 100,
		'feature_link'  => "https://example.com/perf/{$i}",
	);
}

// Single-meta update on post 23.
update_post_meta( $test_post_id, 'test_featurestest_features', $rows );
echo "Successfully seeded {$count} rows into Post 23!\n";
