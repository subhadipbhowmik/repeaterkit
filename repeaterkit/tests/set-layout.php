<?php
/**
 * Helper to programmatically toggle ACF repeater field layout.
 */
define('WP_USE_THEMES', false);
require_once dirname(__DIR__, 3) . '/test-env/site-acf/wp-load.php';

$layout = $argv[1] ?? 'table';
$field = acf_get_field(12);
if ($field) {
	$field['layout'] = $layout;
	acf_update_field($field);
	echo "Layout successfully updated to: {$layout}\n";
} else {
	echo "Error: Field 12 not found!\n";
	exit(1);
}
