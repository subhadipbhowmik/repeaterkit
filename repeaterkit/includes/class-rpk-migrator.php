<?php
/**
 * RepeaterKit - ACF Pro <-> RepeaterKit Data Migrator
 *
 * Provides a secure admin tool under Tools -> RepeaterKit Migrator
 * to convert ACF Pro multi-meta repeater rows into RepeaterKit single-meta
 * format (and vice versa).
 *
 * @package RepeaterKit
 * @since   1.1.0
 */

declare(strict_types=1);

namespace RepeaterKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Migrator.
 *
 * Admin migration utility for repeater postmeta.
 */
class Migrator {

	/**
	 * Register admin menu hook.
	 *
	 * @return void
	 */
	public static function register_hooks(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_page' ) );
	}

	/**
	 * Add Tools -> RepeaterKit Migrator submenu.
	 *
	 * @return void
	 */
	public static function register_admin_page(): void {
		add_management_page(
			__( 'RepeaterKit Migrator', 'repeaterkit' ),
			__( 'RepeaterKit Migrator', 'repeaterkit' ),
			'manage_options',
			'repeaterkit-migrator',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	/**
	 * Render and process the migrator admin page.
	 *
	 * @return void
	 */
	public static function render_admin_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'repeaterkit' ) );
		}

		$result_message = '';
		$field_name     = '';
		$direction      = 'acf_to_rpk';
		$dry_run        = true;

		if ( isset( $_POST['repeaterkit_migrator_submit'] ) ) {
			check_admin_referer( 'repeaterkit_migrator_action', 'repeaterkit_migrator_nonce' );

			$field_name = isset( $_POST['rpk_field_name'] ) ? sanitize_key( (string) wp_unslash( $_POST['rpk_field_name'] ) ) : '';
			$direction  = isset( $_POST['rpk_direction'] ) ? sanitize_key( (string) wp_unslash( $_POST['rpk_direction'] ) ) : 'acf_to_rpk';
			$dry_run    = ! empty( $_POST['rpk_dry_run'] );

			if ( '' === $field_name ) {
				$result_message = __( 'Please enter a valid repeater field name.', 'repeaterkit' );
			} else {
				$summary = self::run_migration( $field_name, $direction, $dry_run );
				$result_message = sprintf(
					/* translators: 1: Mode label, 2: Scanned posts, 3: Migrated posts */
					__( '%1$s complete: scanned %2$d post(s), %3$d post(s) ready/updated.', 'repeaterkit' ),
					$dry_run ? __( 'Dry Run', 'repeaterkit' ) : __( 'Migration', 'repeaterkit' ),
					$summary['scanned'],
					$summary['migrated']
				);
			}
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'RepeaterKit Migrator', 'repeaterkit' ) . '</h1>';
		echo '<p>' . esc_html__( 'Convert existing ACF Pro multi-meta repeater rows into RepeaterKit single-meta format, or convert RepeaterKit rows back to ACF Pro multi-meta format.', 'repeaterkit' ) . '</p>';

		if ( '' !== $result_message ) {
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $result_message ) . '</p></div>';
		}

		echo '<form method="post" action="">';
		wp_nonce_field( 'repeaterkit_migrator_action', 'repeaterkit_migrator_nonce' );
		echo '<table class="form-table" role="presentation">';

		echo '<tr><th scope="row"><label for="rpk_field_name">' . esc_html__( 'Repeater Field Name', 'repeaterkit' ) . '</label></th>';
		echo '<td><input type="text" id="rpk_field_name" name="rpk_field_name" value="' . esc_attr( $field_name ) . '" class="regular-text" placeholder="faq_items" required /></td></tr>';

		echo '<tr><th scope="row"><label for="rpk_direction">' . esc_html__( 'Migration Direction', 'repeaterkit' ) . '</label></th>';
		echo '<td><select id="rpk_direction" name="rpk_direction">';
		echo '<option value="acf_to_rpk" ' . selected( $direction, 'acf_to_rpk', false ) . '>' . esc_html__( 'ACF Pro Multi-Meta -> RepeaterKit Single-Meta', 'repeaterkit' ) . '</option>';
		echo '<option value="rpk_to_acf" ' . selected( $direction, 'rpk_to_acf', false ) . '>' . esc_html__( 'RepeaterKit Single-Meta -> ACF Pro Multi-Meta', 'repeaterkit' ) . '</option>';
		echo '</select></td></tr>';

		echo '<tr><th scope="row">' . esc_html__( 'Dry Run Mode', 'repeaterkit' ) . '</th>';
		echo '<td><label><input type="checkbox" name="rpk_dry_run" value="1" ' . checked( $dry_run, true, false ) . ' /> ' . esc_html__( 'Preview how many posts will be affected without modifying the database.', 'repeaterkit' ) . '</label></td></tr>';

		echo '</table>';
		submit_button( __( 'Run Migrator', 'repeaterkit' ), 'primary', 'repeaterkit_migrator_submit' );
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Execute migration across posts containing the target field meta key.
	 *
	 * @param string $field_name Repeater field name.
	 * @param string $direction  'acf_to_rpk' or 'rpk_to_acf'.
	 * @param bool   $dry_run    Whether to skip database writes.
	 * @return array{scanned:int,migrated:int}
	 */
	public static function run_migration( string $field_name, string $direction = 'acf_to_rpk', bool $dry_run = true ): array {
		global $wpdb;

		$field_name = sanitize_key( $field_name );
		if ( '' === $field_name ) {
			return array( 'scanned' => 0, 'migrated' => 0 );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only migration lookup.
		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT DISTINCT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s",
				$field_name
			)
		);

		$scanned  = is_array( $post_ids ) ? count( $post_ids ) : 0;
		$migrated = 0;

		if ( empty( $post_ids ) ) {
			return array( 'scanned' => 0, 'migrated' => 0 );
		}

		foreach ( $post_ids as $raw_post_id ) {
			$post_id = (int) $raw_post_id;
			$val     = get_post_meta( $post_id, $field_name, true );

			if ( 'acf_to_rpk' === $direction && is_numeric( $val ) && (int) $val > 0 ) {
				$row_count = (int) $val;
				$rows      = self::read_acf_pro_rows( $post_id, $field_name, $row_count );
				if ( ! empty( $rows ) ) {
					if ( ! $dry_run ) {
						update_post_meta( $post_id, $field_name, $rows );
					}
					++$migrated;
				}
			} elseif ( 'rpk_to_acf' === $direction && is_array( $val ) && ! empty( $val ) ) {
				if ( ! $dry_run ) {
					self::write_acf_pro_rows( $post_id, $field_name, $val );
				}
				++$migrated;
			}
		}

		return array(
			'scanned'  => $scanned,
			'migrated' => $migrated,
		);
	}

	/**
	 * Read ACF Pro flat postmeta keys (<field>_<i>_<subfield>) into RepeaterKit row arrays.
	 *
	 * @param int    $post_id    Post ID.
	 * @param string $field_name Repeater field name.
	 * @param int    $row_count  Number of ACF Pro rows.
	 * @return array
	 */
	protected static function read_acf_pro_rows( int $post_id, string $field_name, int $row_count ): array {
		$all_meta = get_post_meta( $post_id );
		if ( ! is_array( $all_meta ) ) {
			return array();
		}

		$rows = array();
		for ( $i = 0; $i < $row_count; $i++ ) {
			$prefix = $field_name . '_' . $i . '_';
			$row    = array(
				'_rpk_id' => 'r_' . substr( md5( $field_name . '_' . $i . '_' . $post_id ), 0, 8 ),
			);
			foreach ( $all_meta as $meta_key => $meta_vals ) {
				if ( 0 === strpos( $meta_key, $prefix ) ) {
					$sub_name         = substr( $meta_key, strlen( $prefix ) );
					$raw              = $meta_vals[0] ?? '';
					$row[ $sub_name ] = maybe_unserialize( $raw );
				}
			}
			$rows[] = $row;
		}

		return $rows;
	}

	/**
	 * Write RepeaterKit rows back out as ACF Pro flat postmeta keys.
	 *
	 * @param int    $post_id    Post ID.
	 * @param string $field_name Repeater field name.
	 * @param array  $rows       RepeaterKit rows.
	 * @return void
	 */
	protected static function write_acf_pro_rows( int $post_id, string $field_name, array $rows ): void {
		$rows = array_values( $rows );
		foreach ( $rows as $i => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			foreach ( $row as $sub_name => $sub_val ) {
				if ( '_rpk_id' === $sub_name ) {
					continue;
				}
				update_post_meta( $post_id, "{$field_name}_{$i}_{$sub_name}", $sub_val );
			}
		}
		update_post_meta( $post_id, $field_name, count( $rows ) );
	}
}
