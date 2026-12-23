<?php
/**
 * RepeaterKit - WP-CLI Commands
 *
 * Provides `wp repeaterkit migrate` and `wp repeaterkit stats`
 * when running under WP-CLI.
 *
 * @package RepeaterKit
 * @since   1.2.0
 */

declare(strict_types=1);

namespace RepeaterKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class CLI.
 *
 * Registers WP-CLI commands for RepeaterKit.
 */
class CLI {

	/**
	 * Register WP-CLI commands when WP_CLI is active.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		if ( ! defined( 'WP_CLI' ) || ! \WP_CLI ) {
			return;
		}

		\WP_CLI::add_command( 'repeaterkit', __CLASS__ );
	}

	/**
	 * Migrate repeater postmeta between ACF Pro multi-meta and RepeaterKit single-meta.
	 *
	 * ## OPTIONS
	 *
	 * --field=<field_name>
	 * : Repeater field name to migrate.
	 *
	 * [--direction=<direction>]
	 * : Migration direction: acf_to_rpk or rpk_to_acf. Default: acf_to_rpk.
	 *
	 * [--dry-run]
	 * : Preview affected posts without writing changes.
	 *
	 * ## EXAMPLES
	 *
	 *     wp repeaterkit migrate --field=faq_items --direction=acf_to_rpk --dry-run
	 *     wp repeaterkit migrate --field=faq_items --direction=acf_to_rpk
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative flags.
	 * @return void
	 */
	public function migrate( array $args, array $assoc_args ): void {
		$field_name = sanitize_key( (string) ( $assoc_args['field'] ?? '' ) );
		if ( '' === $field_name ) {
			\WP_CLI::error( 'Please provide --field=<field_name>.' );
		}

		$direction = sanitize_key( (string) ( $assoc_args['direction'] ?? 'acf_to_rpk' ) );
		if ( ! in_array( $direction, array( 'acf_to_rpk', 'rpk_to_acf' ), true ) ) {
			\WP_CLI::error( 'Invalid --direction. Use acf_to_rpk or rpk_to_acf.' );
		}

		$dry_run = isset( $assoc_args['dry-run'] );
		$summary = Migrator::run_migration( $field_name, $direction, $dry_run );

		\WP_CLI::success(
			sprintf(
				'%s complete for "%s": scanned %d post(s), %d post(s) %s.',
				$dry_run ? 'Dry-run' : 'Migration',
				$field_name,
				$summary['scanned'],
				$summary['migrated'],
				$dry_run ? 'ready' : 'updated'
			)
		);
	}

	/**
	 * Show RepeaterKit field groups and registered repeater fields.
	 *
	 * @return void
	 */
	public function stats(): void {
		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
			\WP_CLI::warning( 'ACF / SCF is not active.' );
			return;
		}

		$rows = array();
		foreach ( acf_get_field_groups() as $group ) {
			$fields = acf_get_fields( $group );
			if ( ! is_array( $fields ) ) {
				continue;
			}
			foreach ( $fields as $f ) {
				if ( ( $f['type'] ?? '' ) === Schema::FIELD_TYPE ) {
					$rows[] = array(
						'group'     => (string) ( $group['title'] ?? '' ),
						'label'     => (string) ( $f['label'] ?? '' ),
						'name'      => (string) ( $f['name'] ?? '' ),
						'layout'    => (string) ( $f['layout'] ?? 'table' ),
						'subfields' => is_array( $f['sub_fields'] ?? null ) ? count( $f['sub_fields'] ) : 0,
					);
				}
			}
		}

		if ( empty( $rows ) ) {
			\WP_CLI::log( 'No RepeaterKit fields found.' );
			return;
		}

		\WP_CLI\Utils\format_items( 'table', $rows, array( 'group', 'label', 'name', 'layout', 'subfields' ) );
	}
}
