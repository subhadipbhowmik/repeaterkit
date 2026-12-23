<?php
/**
 * RepeaterKit - Custom Field Type Definition
 *
 * Implements the acf_field subclass for `repeaterkit_repeater`.
 *
 * @package RepeaterKit
 * @since   1.0.0
 */

declare(strict_types=1);

namespace RepeaterKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'RepeaterKit_Field' ) && class_exists( 'acf_field' ) ) :

	/**
	 * Class RepeaterKit_Field.
	 *
	 * Subclasses acf_field for repeaterkit_repeater.
	 */
	class RepeaterKit_Field extends \acf_field {

		/**
		 * Initialize the field type.
		 */
		public function initialize() {
			$this->name         = Schema::FIELD_TYPE;
			$this->label        = __( 'RepeaterKit Repeater', 'repeaterkit' );
			$this->category     = 'layout';
			$this->description  = __( 'A flexible, accessible repeater field for repeatable groups of subfields.', 'repeaterkit' );
			$this->defaults     = Schema::get_field_defaults();
			$this->show_in_rest = true;
			$this->supports     = array(
				'required'      => false,
				'bindings'      => false,
				'escaping_html' => true,
			);

			// Handle export & import of field definitions.
			$this->add_field_filter( 'acf/prepare_field_for_export', array( $this, 'prepare_field_for_export' ) );
			$this->add_field_filter( 'acf/prepare_field_for_import', array( $this, 'prepare_field_for_import' ) );
		}

		/**
		 * Normalize field settings before saving to database.
		 *
		 * @param array $field Field configuration.
		 * @return array
		 */
		public function update_field( $field ) {
			return Schema::normalize_field( (array) $field );
		}

		/**
		 * Prepare field settings for JSON / PHP export (RPK-D-001).
		 *
		 * @param array $field Field configuration.
		 * @return array
		 */
		public function prepare_field_for_export( array $field ): array {
			if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
				if ( function_exists( 'acf_prepare_fields_for_export' ) ) {
					$field['sub_fields'] = acf_prepare_fields_for_export( $field['sub_fields'] );
				}
			}
			return $field;
		}

		/**
		 * Prepare field settings for import (RPK-D-001).
		 *
		 * @param array $field Field configuration.
		 * @return array
		 */
		public function prepare_field_for_import( array $field ): array {
			if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
				if ( function_exists( 'acf_prepare_fields_for_import' ) ) {
					$field['sub_fields'] = acf_prepare_fields_for_import( $field['sub_fields'] );
				}
			}
			return Schema::normalize_field( $field );
		}

		/**
		 * Renders the field settings on the "General" settings tab (ACF 6+) and all settings on ACF 5.
		 *
		 * @param array $field Field configuration.
		 * @return void
		 */
		public function render_field_settings( $field ) {
			$field = (array) $field;
			$this->render_subfields_builder_setting( $field );
			$this->render_layout_setting( $field );
			$this->render_button_label_setting( $field );

			// ACF 5 fallback (does not have separate Validation/Presentation tabs).
			if ( ! function_exists( 'acf_get_combined_field_type_settings_tabs' ) ) {
				$this->render_field_validation_settings( $field );
				$this->render_field_presentation_settings( $field );
			}
		}

		/**
		 * Renders the field settings on the "Validation" settings tab (ACF 6+).
		 *
		 * @param array $field Field configuration.
		 * @return void
		 */
		public function render_field_validation_settings( array $field ): void {
			if ( ! function_exists( 'acf_render_field_setting' ) ) {
				return;
			}

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Minimum Rows', 'repeaterkit' ),
					'instructions' => __( 'Set the minimum number of rows required.', 'repeaterkit' ),
					'type'         => 'number',
					'name'         => 'min',
					'min'          => 0,
				)
			);

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Maximum Rows', 'repeaterkit' ),
					'instructions' => __( 'Set the maximum number of rows allowed (0 for unlimited).', 'repeaterkit' ),
					'type'         => 'number',
					'name'         => 'max',
					'min'          => 0,
				)
			);
		}

		/**
		 * Renders the field settings on the "Presentation" settings tab (ACF 6+).
		 *
		 * @param array $field Field configuration.
		 * @return void
		 */
		public function render_field_presentation_settings( array $field ): void {
			if ( ! function_exists( 'acf_render_field_setting' ) ) {
				return;
			}

			$choices = array( '' => __( 'Default (None)', 'repeaterkit' ) );
			if ( ! empty( $field['sub_fields'] ) && is_array( $field['sub_fields'] ) ) {
				foreach ( $field['sub_fields'] as $sf ) {
					$choices[ $sf['name'] ] = esc_html( $sf['label'] );
				}
			}

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Collapsed Row Summary Field', 'repeaterkit' ),
					'instructions' => __( 'Choose a subfield whose value will be displayed in the header when collapsed.', 'repeaterkit' ),
					'type'         => 'select',
					'name'         => 'collapsed',
					'choices'      => $choices,
				)
			);

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Start Rows Collapsed', 'repeaterkit' ),
					'instructions' => __( 'Collapse Block and Row items by default when opening the editor.', 'repeaterkit' ),
					'type'         => 'true_false',
					'name'         => 'collapsed_default',
					'ui'           => 1,
				)
			);

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Default Rows (New Posts)', 'repeaterkit' ),
					'instructions' => __( 'Pre-populate this many empty rows when creating a new post.', 'repeaterkit' ),
					'type'         => 'number',
					'name'         => 'default_rows',
					'min'          => 0,
					'max'          => 50,
				)
			);

			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Pagination & Row Search', 'repeaterkit' ),
					'instructions' => __( 'Enable live search filtering and client-side pagination for large repeaters.', 'repeaterkit' ),
					'type'         => 'true_false',
					'name'         => 'pagination',
					'ui'           => 1,
				)
			);

			acf_render_field_setting(
				$field,
				array(
					'label'             => __( 'Rows Per Page', 'repeaterkit' ),
					'instructions'      => __( 'Number of rows shown per page when pagination is enabled.', 'repeaterkit' ),
					'type'              => 'number',
					'name'              => 'rows_per_page',
					'min'               => 1,
					'max'               => 100,
					'conditional_logic' => array(
						array(
							array(
								'field'    => 'pagination',
								'operator' => '==',
								'value'    => '1',
							),
						),
					),
				)
			);
		}

		/**
		 * Subfields builder configuration setting.
		 *
		 * @param array $field Field configuration.
		 * @return void
		 */
		protected function render_subfields_builder_setting( array $field ): void {
			$field         = Schema::normalize_field( $field );
			$grouped_types = Subfields::get_grouped_types();

			echo '<div class="acf-field acf-field-setting-subfields rpk-subfields-setting" data-name="sub_fields" data-setting="repeaterkit_repeater">';
			echo '<div class="acf-label"><label>' . esc_html__( 'Sub Fields', 'repeaterkit' ) . '</label>';
			echo '<p class="description">' . esc_html__( 'Configure the fields that will appear inside each repeater row. Drag rows to reorder.', 'repeaterkit' ) . '</p></div>';
			echo '<div class="acf-input">';

			echo '<div class="rpk-subfields-table-wrap">';
			echo '<table class="rpk-subfields-table widefat">';
			echo '<thead><tr>';
			echo '<th class="rpk-col-handle"><span class="screen-reader-text">' . esc_html__( 'Order', 'repeaterkit' ) . '</span>#</th>';
			echo '<th class="rpk-col-label">' . esc_html__( 'Field Label', 'repeaterkit' ) . '</th>';
			echo '<th class="rpk-col-name">' . esc_html__( 'Field Name', 'repeaterkit' ) . '</th>';
			echo '<th class="rpk-col-type">' . esc_html__( 'Field Type', 'repeaterkit' ) . '</th>';
			echo '<th class="rpk-col-required">' . esc_html__( 'Required', 'repeaterkit' ) . '</th>';
			echo '<th class="rpk-col-actions">' . esc_html__( 'Actions', 'repeaterkit' ) . '</th>';
			echo '</tr></thead>';
			echo '<tbody class="rpk-subfields-list">';

			$index = 0;
			if ( ! empty( $field['sub_fields'] ) ) {
				foreach ( $field['sub_fields'] as $sf ) {
					$this->render_subfield_setting_row( $sf, $index, $field['prefix'] ?? 'acf_fields', $grouped_types );
					++$index;
				}
			}

			echo '</tbody></table>';

			echo '<div class="rpk-subfields-empty"';
			if ( $index > 0 ) {
				echo ' style="display: none;"';
			}
			echo '>';
			echo '<p>' . esc_html__( 'No subfields yet. Click "+ Add Subfield" below to define the columns/fields for each row.', 'repeaterkit' ) . '</p>';
			echo '</div>';

			echo '<div class="rpk-subfields-footer">';
			echo '<button type="button" class="button button-primary rpk-add-subfield"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html__( 'Add Subfield', 'repeaterkit' ) . '</button>';
			echo '<button type="button" class="button button-secondary rpk-toggle-code-drawer" aria-expanded="false"><span class="dashicons dashicons-editor-code" aria-hidden="true"></span> ' . esc_html__( 'Get Code', 'repeaterkit' ) . '</button>';
			echo '</div>';

			// Live Code Snippet Generator Drawer.
			echo '<div class="rpk-code-drawer" style="display: none;">';
			echo '<div class="rpk-code-drawer__header">';
			echo '<strong>' . esc_html__( 'Ready-to-Use Template Code & Shortcode', 'repeaterkit' ) . '</strong>';
			echo '<button type="button" class="button button-small rpk-copy-code">' . esc_html__( 'Copy Code', 'repeaterkit' ) . '</button>';
			echo '</div>';
			echo '<textarea readonly rows="10" class="rpk-code-output" aria-label="' . esc_attr__( 'Generated RepeaterKit Code', 'repeaterkit' ) . '"></textarea>';
			echo '</div>';

			echo '</div>'; // .rpk-subfields-table-wrap

			// Hidden template for new subfield row.
			echo '<template class="rpk-subfield-template">';
			$blank_sf = array(
				'key'      => 'field_rpk_{id}',
				'label'    => '',
				'name'     => '',
				'type'     => 'text',
				'required' => 0,
			);
			$this->render_subfield_setting_row( $blank_sf, '{index}', $field['prefix'] ?? 'acf_fields', $grouped_types );
			echo '</template>';

			echo '</div></div>';
		}

		/**
		 * Helper to render one row (plus collapsible ACF-accurate options drawer) in the subfield settings table.
		 *
		 * @param array      $sf            Subfield configuration.
		 * @param int|string $index         Row index.
		 * @param string     $prefix        Field name prefix.
		 * @param array      $grouped_types Grouped field types (category => slug => label).
		 * @return void
		 */
		protected function render_subfield_setting_row( array $sf, $index, string $prefix, array $grouped_types ): void {
			$row_prefix   = "{$prefix}[sub_fields][{$index}]";
			$current_type = $sf['type'] ?? 'text';
			$row_num      = is_numeric( $index ) ? ( (int) $index + 1 ) : '#';

			// Format choices array back into "value : Label" lines for editing.
			$choices_text = '';
			if ( ! empty( $sf['choices'] ) && is_array( $sf['choices'] ) ) {
				$lines = array();
				foreach ( $sf['choices'] as $c_val => $c_label ) {
					$lines[] = ( (string) $c_val === (string) $c_label ) ? (string) $c_val : "{$c_val} : {$c_label}";
				}
				$choices_text = implode( "\n", $lines );
			} elseif ( ! empty( $sf['choices'] ) && is_string( $sf['choices'] ) ) {
				$choices_text = $sf['choices'];
			}

			echo '<tr class="rpk-subfield-row" data-index="' . esc_attr( (string) $index ) . '" data-type="' . esc_attr( $current_type ) . '">';
			echo '<td class="rpk-col-handle" title="' . esc_attr__( 'Drag to reorder', 'repeaterkit' ) . '"><span class="dashicons dashicons-menu" aria-hidden="true"></span><span class="rpk-sf-order">' . esc_html( (string) $row_num ) . '</span></td>';

			// Label.
			echo '<td class="rpk-col-label">';
			echo '<input type="text" name="' . esc_attr( $row_prefix ) . '[label]" value="' . esc_attr( $sf['label'] ?? '' ) . '" class="rpk-sf-label" placeholder="' . esc_attr__( 'e.g. Question', 'repeaterkit' ) . '" aria-label="' . esc_attr__( 'Subfield Label', 'repeaterkit' ) . '" />';
			echo '<input type="hidden" name="' . esc_attr( $row_prefix ) . '[key]" value="' . esc_attr( $sf['key'] ?? '' ) . '" class="rpk-sf-key" />';
			echo '</td>';

			// Name.
			echo '<td class="rpk-col-name">';
			echo '<input type="text" name="' . esc_attr( $row_prefix ) . '[name]" value="' . esc_attr( $sf['name'] ?? '' ) . '" class="rpk-sf-name" placeholder="' . esc_attr__( 'e.g. question', 'repeaterkit' ) . '" aria-label="' . esc_attr__( 'Subfield Name', 'repeaterkit' ) . '" />';
			echo '</td>';

			// Type (grouped with optgroups matching ACF).
			echo '<td class="rpk-col-type">';
			echo '<select name="' . esc_attr( $row_prefix ) . '[type]" class="rpk-sf-type" aria-label="' . esc_attr__( 'Subfield Type', 'repeaterkit' ) . '">';
			foreach ( $grouped_types as $group_label => $group_items ) {
				if ( is_array( $group_items ) ) {
					echo '<optgroup label="' . esc_attr( (string) $group_label ) . '">';
					foreach ( $group_items as $type_slug => $type_label ) {
						echo '<option value="' . esc_attr( $type_slug ) . '" ' . selected( $current_type, $type_slug, false ) . '>' . esc_html( $type_label ) . '</option>';
					}
					echo '</optgroup>';
				} else {
					echo '<option value="' . esc_attr( (string) $group_label ) . '" ' . selected( $current_type, (string) $group_label, false ) . '>' . esc_html( (string) $group_items ) . '</option>';
				}
			}
			echo '</select>';
			echo '</td>';

			// Required.
			echo '<td class="rpk-col-required">';
			echo '<input type="checkbox" name="' . esc_attr( $row_prefix ) . '[required]" value="1" class="rpk-sf-required" ' . checked( ! empty( $sf['required'] ), true, false ) . ' aria-label="' . esc_attr__( 'Subfield Required', 'repeaterkit' ) . '" />';
			echo '</td>';

			// Actions.
			echo '<td class="rpk-col-actions">';
			echo '<div class="rpk-sf-actions">';
			echo '<button type="button" class="rpk-btn-action rpk-toggle-subfield-options" aria-expanded="false" title="' . esc_attr__( 'Subfield Options', 'repeaterkit' ) . '" aria-label="' . esc_attr__( 'Toggle Subfield Options', 'repeaterkit' ) . '"><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span></button>';
			echo '<button type="button" class="rpk-btn-action rpk-duplicate-subfield" title="' . esc_attr__( 'Duplicate Subfield', 'repeaterkit' ) . '" aria-label="' . esc_attr__( 'Duplicate Subfield', 'repeaterkit' ) . '"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span></button>';
			echo '<button type="button" class="rpk-btn-action rpk-action-delete rpk-delete-subfield" title="' . esc_attr__( 'Delete Subfield', 'repeaterkit' ) . '" aria-label="' . esc_attr__( 'Delete Subfield', 'repeaterkit' ) . '"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button>';
			echo '</div>';
			echo '</td>';

			echo '</tr>';

			// Visibility flags matching exact ACF Free per-type settings.
			$has_default     = in_array( $current_type, array( 'text', 'textarea', 'number', 'range', 'email', 'url', 'select', 'checkbox', 'radio', 'button_group', 'wysiwyg', 'color_picker' ), true );
			$has_placeholder = in_array( $current_type, array( 'text', 'textarea', 'number', 'email', 'url', 'password' ), true );
			$has_maxlength   = in_array( $current_type, array( 'text', 'textarea' ), true );
			$has_textarea    = ( 'textarea' === $current_type );
			$has_number      = in_array( $current_type, array( 'number', 'range' ), true );
			$has_choices     = in_array( $current_type, array( 'select', 'checkbox', 'radio', 'button_group' ), true );
			$has_choice_fmt  = in_array( $current_type, array( 'select', 'checkbox', 'radio', 'button_group' ), true );
			$has_choice_lay  = in_array( $current_type, array( 'checkbox', 'radio', 'button_group' ), true );
			$has_media       = in_array( $current_type, array( 'image', 'file' ), true );
			$has_image       = ( 'image' === $current_type );
			$has_wysiwyg     = ( 'wysiwyg' === $current_type );
			$has_oembed      = ( 'oembed' === $current_type );
			$has_true_false  = ( 'true_false' === $current_type );
			$has_picker_fmt  = in_array( $current_type, array( 'date_picker', 'date_time_picker', 'time_picker' ), true );
			$has_week_start  = in_array( $current_type, array( 'date_picker', 'date_time_picker' ), true );
			$has_color       = ( 'color_picker' === $current_type );

			echo '<tr class="rpk-subfield-options-row" data-index="' . esc_attr( (string) $index ) . '" style="display: none;">';
			echo '<td colspan="6" class="rpk-sf-options-cell">';
			echo '<div class="rpk-sf-options-grid">';

			// Instructions (applicable to all field types).
			echo '<div class="rpk-sf-opt">';
			echo '<label>' . esc_html__( 'Instructions', 'repeaterkit' ) . '</label>';
			echo '<input type="text" name="' . esc_attr( $row_prefix ) . '[instructions]" value="' . esc_attr( $sf['instructions'] ?? '' ) . '" class="rpk-sf-opt-instructions" placeholder="' . esc_attr__( 'Helpful note for editors...', 'repeaterkit' ) . '" />';
			echo '</div>';

			// Default Value (only for types that actually have a default value in ACF).
			echo '<div class="rpk-sf-opt rpk-sf-opt--default" style="' . ( $has_default ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Default Value', 'repeaterkit' ) . '</label>';
			echo '<input type="text" name="' . esc_attr( $row_prefix ) . '[default_value]" value="' . esc_attr( (string) ( $sf['default_value'] ?? '' ) ) . '" class="rpk-sf-opt-default" />';
			echo '</div>';

			// Placeholder (text, textarea, number, email, url, password).
			echo '<div class="rpk-sf-opt rpk-sf-opt--placeholder" style="' . ( $has_placeholder ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Placeholder Text', 'repeaterkit' ) . '</label>';
			echo '<input type="text" name="' . esc_attr( $row_prefix ) . '[placeholder]" value="' . esc_attr( (string) ( $sf['placeholder'] ?? '' ) ) . '" class="rpk-sf-opt-placeholder" />';
			echo '</div>';

			// Character Limit (text, textarea).
			echo '<div class="rpk-sf-opt rpk-sf-opt--maxlength" style="' . ( $has_maxlength ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Character Limit', 'repeaterkit' ) . '</label>';
			echo '<input type="number" min="0" step="1" name="' . esc_attr( $row_prefix ) . '[maxlength]" value="' . esc_attr( (string) ( $sf['maxlength'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'Leave blank for no limit', 'repeaterkit' ) . '" />';
			echo '</div>';

			// Textarea Rows & New Lines.
			$ta_new_lines = $sf['new_lines'] ?? 'wpautop';
			echo '<div class="rpk-sf-opt rpk-sf-opt--textarea" style="' . ( $has_textarea ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Rows & New Lines', 'repeaterkit' ) . '</label>';
			echo '<div class="rpk-sf-opt-inline-2">';
			echo '<input type="number" min="1" max="30" name="' . esc_attr( $row_prefix ) . '[rows]" value="' . esc_attr( (string) ( $sf['rows'] ?? '4' ) ) . '" placeholder="4" />';
			echo '<select name="' . esc_attr( $row_prefix ) . '[new_lines]">';
			echo '<option value="wpautop" ' . selected( $ta_new_lines, 'wpautop', false ) . '>' . esc_html__( 'Automatically add paragraphs', 'repeaterkit' ) . '</option>';
			echo '<option value="br" ' . selected( $ta_new_lines, 'br', false ) . '>' . esc_html__( 'Automatically add <br>', 'repeaterkit' ) . '</option>';
			echo '<option value="" ' . selected( $ta_new_lines, '', false ) . '>' . esc_html__( 'No formatting', 'repeaterkit' ) . '</option>';
			echo '</select>';
			echo '</div>';
			echo '</div>';

			// Number / Range Min, Max, Step.
			echo '<div class="rpk-sf-opt rpk-sf-opt--number-bounds" style="' . ( $has_number ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Minimum / Maximum / Step', 'repeaterkit' ) . '</label>';
			echo '<div class="rpk-sf-opt-inline">';
			echo '<input type="number" step="any" name="' . esc_attr( $row_prefix ) . '[min]" value="' . esc_attr( (string) ( $sf['min'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'Min', 'repeaterkit' ) . '" />';
			echo '<input type="number" step="any" name="' . esc_attr( $row_prefix ) . '[max]" value="' . esc_attr( (string) ( $sf['max'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'Max', 'repeaterkit' ) . '" />';
			echo '<input type="number" step="any" name="' . esc_attr( $row_prefix ) . '[step]" value="' . esc_attr( (string) ( $sf['step'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'Step', 'repeaterkit' ) . '" />';
			echo '</div>';
			echo '</div>';

			// Choices (select, checkbox, radio, button_group).
			echo '<div class="rpk-sf-opt rpk-sf-opt--full rpk-sf-opt--choices" style="' . ( $has_choices ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Choices (one per line, e.g. "value : Label")', 'repeaterkit' ) . '</label>';
			echo '<textarea rows="3" name="' . esc_attr( $row_prefix ) . '[choices]" class="rpk-sf-opt-choices" placeholder="' . esc_attr( "red : Red\nblue : Blue\ngreen : Green" ) . '">' . esc_textarea( $choices_text ) . '</textarea>';
			echo '</div>';

			// Choice Return Format (select, checkbox, radio, button_group).
			$choice_ret = $sf['return_format'] ?? 'value';
			echo '<div class="rpk-sf-opt rpk-sf-opt--choice-return" style="' . ( $has_choice_fmt ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Return Format', 'repeaterkit' ) . '</label>';
			echo '<select name="' . esc_attr( $row_prefix ) . '[return_format]">';
			echo '<option value="value" ' . selected( $choice_ret, 'value', false ) . '>' . esc_html__( 'Value', 'repeaterkit' ) . '</option>';
			echo '<option value="label" ' . selected( $choice_ret, 'label', false ) . '>' . esc_html__( 'Label', 'repeaterkit' ) . '</option>';
			echo '<option value="array" ' . selected( $choice_ret, 'array', false ) . '>' . esc_html__( 'Both (Array)', 'repeaterkit' ) . '</option>';
			echo '</select>';
			echo '</div>';

			// Choice Layout (checkbox, radio, button_group).
			$choice_layout = $sf['layout'] ?? 'vertical';
			echo '<div class="rpk-sf-opt rpk-sf-opt--choice-layout" style="' . ( $has_choice_lay ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Choice Layout', 'repeaterkit' ) . '</label>';
			echo '<select name="' . esc_attr( $row_prefix ) . '[layout]">';
			echo '<option value="vertical" ' . selected( $choice_layout, 'vertical', false ) . '>' . esc_html__( 'Vertical', 'repeaterkit' ) . '</option>';
			echo '<option value="horizontal" ' . selected( $choice_layout, 'horizontal', false ) . '>' . esc_html__( 'Horizontal', 'repeaterkit' ) . '</option>';
			echo '</select>';
			echo '</div>';

			// Select-specific toggles.
			echo '<div class="rpk-sf-opt rpk-sf-opt--select-flags" style="' . ( 'select' === $current_type ? '' : 'display:none;' ) . '">';
			echo '<label class="rpk-sf-opt-check"><input type="checkbox" name="' . esc_attr( $row_prefix ) . '[allow_null]" value="1" ' . checked( ! empty( $sf['allow_null'] ), true, false ) . ' /> ' . esc_html__( 'Allow Null', 'repeaterkit' ) . '</label>';
			echo '<label class="rpk-sf-opt-check"><input type="checkbox" name="' . esc_attr( $row_prefix ) . '[multiple]" value="1" ' . checked( ! empty( $sf['multiple'] ), true, false ) . ' /> ' . esc_html__( 'Select Multiple', 'repeaterkit' ) . '</label>';
			echo '</div>';

			// Media Return Format & Library (Image / File).
			$media_ret = $sf['return_format'] ?? 'array';
			$media_lib = $sf['library'] ?? 'all';
			echo '<div class="rpk-sf-opt rpk-sf-opt--media" style="' . ( $has_media ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Return Format', 'repeaterkit' ) . '</label>';
			echo '<select name="' . esc_attr( $row_prefix ) . '[return_format]">';
			echo '<option value="array" ' . selected( $media_ret, 'array', false ) . '>' . esc_html__( 'Array', 'repeaterkit' ) . '</option>';
			echo '<option value="url" ' . selected( $media_ret, 'url', false ) . '>' . esc_html__( 'URL', 'repeaterkit' ) . '</option>';
			echo '<option value="id" ' . selected( $media_ret, 'id', false ) . '>' . esc_html__( 'ID', 'repeaterkit' ) . '</option>';
			echo '</select>';
			echo '</div>';

			echo '<div class="rpk-sf-opt rpk-sf-opt--media" style="' . ( $has_media ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Library', 'repeaterkit' ) . '</label>';
			echo '<select name="' . esc_attr( $row_prefix ) . '[library]">';
			echo '<option value="all" ' . selected( $media_lib, 'all', false ) . '>' . esc_html__( 'All', 'repeaterkit' ) . '</option>';
			echo '<option value="uploadedTo" ' . selected( $media_lib, 'uploadedTo', false ) . '>' . esc_html__( 'Uploaded to post', 'repeaterkit' ) . '</option>';
			echo '</select>';
			echo '</div>';

			echo '<div class="rpk-sf-opt rpk-sf-opt--media" style="' . ( $has_media ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Allowed File Types', 'repeaterkit' ) . '</label>';
			echo '<input type="text" name="' . esc_attr( $row_prefix ) . '[mime_types]" value="' . esc_attr( (string) ( $sf['mime_types'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'e.g. jpg, png, pdf', 'repeaterkit' ) . '" />';
			echo '</div>';

			$prev_size = $sf['preview_size'] ?? 'medium';
			echo '<div class="rpk-sf-opt rpk-sf-opt--image" style="' . ( $has_image ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Preview Size', 'repeaterkit' ) . '</label>';
			echo '<select name="' . esc_attr( $row_prefix ) . '[preview_size]">';
			echo '<option value="thumbnail" ' . selected( $prev_size, 'thumbnail', false ) . '>' . esc_html__( 'Thumbnail', 'repeaterkit' ) . '</option>';
			echo '<option value="medium" ' . selected( $prev_size, 'medium', false ) . '>' . esc_html__( 'Medium', 'repeaterkit' ) . '</option>';
			echo '<option value="large" ' . selected( $prev_size, 'large', false ) . '>' . esc_html__( 'Large', 'repeaterkit' ) . '</option>';
			echo '<option value="full" ' . selected( $prev_size, 'full', false ) . '>' . esc_html__( 'Full Size', 'repeaterkit' ) . '</option>';
			echo '</select>';
			echo '</div>';

			// WYSIWYG Options.
			$w_tabs    = $sf['tabs'] ?? 'all';
			$w_toolbar = $sf['toolbar'] ?? 'full';
			$w_media   = isset( $sf['media_upload'] ) ? (int) $sf['media_upload'] : 1;
			echo '<div class="rpk-sf-opt rpk-sf-opt--wysiwyg" style="' . ( $has_wysiwyg ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Editor Tabs & Toolbar', 'repeaterkit' ) . '</label>';
			echo '<div class="rpk-sf-opt-inline-2">';
			echo '<select name="' . esc_attr( $row_prefix ) . '[tabs]">';
			echo '<option value="all" ' . selected( $w_tabs, 'all', false ) . '>' . esc_html__( 'Visual & Text', 'repeaterkit' ) . '</option>';
			echo '<option value="visual" ' . selected( $w_tabs, 'visual', false ) . '>' . esc_html__( 'Visual Only', 'repeaterkit' ) . '</option>';
			echo '<option value="text" ' . selected( $w_tabs, 'text', false ) . '>' . esc_html__( 'Text Only', 'repeaterkit' ) . '</option>';
			echo '</select>';
			echo '<select name="' . esc_attr( $row_prefix ) . '[toolbar]">';
			echo '<option value="full" ' . selected( $w_toolbar, 'full', false ) . '>' . esc_html__( 'Full Toolbar', 'repeaterkit' ) . '</option>';
			echo '<option value="basic" ' . selected( $w_toolbar, 'basic', false ) . '>' . esc_html__( 'Basic Toolbar', 'repeaterkit' ) . '</option>';
			echo '</select>';
			echo '</div>';
			echo '<label class="rpk-sf-opt-check" style="margin-top:6px;"><input type="checkbox" name="' . esc_attr( $row_prefix ) . '[media_upload]" value="1" ' . checked( $w_media, 1, false ) . ' /> ' . esc_html__( 'Show Media Upload Buttons', 'repeaterkit' ) . '</label>';
			echo '</div>';

			// oEmbed Size.
			echo '<div class="rpk-sf-opt rpk-sf-opt--oembed" style="' . ( $has_oembed ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Embed Width / Height (px)', 'repeaterkit' ) . '</label>';
			echo '<div class="rpk-sf-opt-inline-2">';
			echo '<input type="number" min="0" name="' . esc_attr( $row_prefix ) . '[width]" value="' . esc_attr( (string) ( $sf['width'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'Width (e.g. 640)', 'repeaterkit' ) . '" />';
			echo '<input type="number" min="0" name="' . esc_attr( $row_prefix ) . '[height]" value="' . esc_attr( (string) ( $sf['height'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'Height (e.g. 360)', 'repeaterkit' ) . '" />';
			echo '</div>';
			echo '</div>';

			// True / False Options.
			echo '<div class="rpk-sf-opt rpk-sf-opt--true-false" style="' . ( $has_true_false ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Toggle Message', 'repeaterkit' ) . '</label>';
			echo '<input type="text" name="' . esc_attr( $row_prefix ) . '[message]" value="' . esc_attr( (string) ( $sf['message'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'Displayed alongside the checkbox/toggle', 'repeaterkit' ) . '" />';
			echo '<div class="rpk-sf-opt-flags-row" style="margin-top:6px;">';
			echo '<label class="rpk-sf-opt-check"><input type="checkbox" name="' . esc_attr( $row_prefix ) . '[ui]" value="1" ' . checked( ! empty( $sf['ui'] ), true, false ) . ' /> ' . esc_html__( 'Stylized UI', 'repeaterkit' ) . '</label>';
			echo '<label class="rpk-sf-opt-check"><input type="checkbox" name="' . esc_attr( $row_prefix ) . '[default_value]" value="1" ' . checked( ! empty( $sf['default_value'] ), true, false ) . ' /> ' . esc_html__( 'Checked by Default', 'repeaterkit' ) . '</label>';
			echo '</div>';
			echo '</div>';

			// Date / Time Picker Formats.
			echo '<div class="rpk-sf-opt rpk-sf-opt--picker-fmt" style="' . ( $has_picker_fmt ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Display Format / Return Format', 'repeaterkit' ) . '</label>';
			echo '<div class="rpk-sf-opt-inline-2">';
			echo '<input type="text" name="' . esc_attr( $row_prefix ) . '[display_format]" value="' . esc_attr( (string) ( $sf['display_format'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'Display (e.g. d/m/Y)', 'repeaterkit' ) . '" />';
			echo '<input type="text" name="' . esc_attr( $row_prefix ) . '[return_format]" value="' . esc_attr( (string) ( $sf['return_format'] ?? '' ) ) . '" placeholder="' . esc_attr__( 'Return (e.g. d/m/Y)', 'repeaterkit' ) . '" />';
			echo '</div>';
			echo '</div>';

			$first_day = (int) ( $sf['first_day'] ?? 1 );
			echo '<div class="rpk-sf-opt rpk-sf-opt--week-start" style="' . ( $has_week_start ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Week Starts On', 'repeaterkit' ) . '</label>';
			echo '<select name="' . esc_attr( $row_prefix ) . '[first_day]">';
			echo '<option value="0" ' . selected( $first_day, 0, false ) . '>' . esc_html__( 'Sunday', 'repeaterkit' ) . '</option>';
			echo '<option value="1" ' . selected( $first_day, 1, false ) . '>' . esc_html__( 'Monday', 'repeaterkit' ) . '</option>';
			echo '<option value="6" ' . selected( $first_day, 6, false ) . '>' . esc_html__( 'Saturday', 'repeaterkit' ) . '</option>';
			echo '</select>';
			echo '</div>';

			// Color Picker Options.
			$color_ret = $sf['return_format'] ?? 'string';
			echo '<div class="rpk-sf-opt rpk-sf-opt--color" style="' . ( $has_color ? '' : 'display:none;' ) . '">';
			echo '<label>' . esc_html__( 'Color Return Format', 'repeaterkit' ) . '</label>';
			echo '<select name="' . esc_attr( $row_prefix ) . '[return_format]">';
			echo '<option value="string" ' . selected( $color_ret, 'string', false ) . '>' . esc_html__( 'Hex String', 'repeaterkit' ) . '</option>';
			echo '<option value="array" ' . selected( $color_ret, 'array', false ) . '>' . esc_html__( 'RGBA Array', 'repeaterkit' ) . '</option>';
			echo '</select>';
			echo '<label class="rpk-sf-opt-check" style="margin-top:6px;"><input type="checkbox" name="' . esc_attr( $row_prefix ) . '[enable_opacity]" value="1" ' . checked( ! empty( $sf['enable_opacity'] ), true, false ) . ' /> ' . esc_html__( 'Enable Transparency', 'repeaterkit' ) . '</label>';
			echo '</div>';

			// Subfield Conditional Logic + Optional Table Width (clean bottom row).
			$cl         = is_array( $sf['conditional_logic'] ?? null ) ? $sf['conditional_logic'] : array();
			$cl_enabled = ! empty( $cl['enabled'] );
			$cl_field   = (string) ( $cl['field'] ?? '' );
			$cl_op      = (string) ( $cl['operator'] ?? '==' );
			$cl_val     = (string) ( $cl['value'] ?? '' );

			echo '<div class="rpk-sf-opt rpk-sf-opt--full rpk-sf-opt--conditional">';
			echo '<div class="rpk-sf-opt-footer-bar">';
			echo '<label class="rpk-sf-opt-check"><input type="checkbox" class="rpk-sf-cl-enable" name="' . esc_attr( $row_prefix ) . '[conditional_logic][enabled]" value="1" ' . checked( $cl_enabled, true, false ) . ' /> ' . esc_html__( 'Conditional Logic (Show this subfield only when...)', 'repeaterkit' ) . '</label>';
			echo '<label class="rpk-sf-opt-width-inline"><span>' . esc_html__( 'Table Width (%)', 'repeaterkit' ) . '</span> <input type="number" min="0" max="100" step="1" name="' . esc_attr( $row_prefix ) . '[wrapper][width]" value="' . esc_attr( (string) ( $sf['wrapper']['width'] ?? '' ) ) . '" class="rpk-sf-opt-width" placeholder="' . esc_attr__( 'Auto', 'repeaterkit' ) . '" /></label>';
			echo '</div>';
			echo '<div class="rpk-sf-cl-rules" style="' . ( $cl_enabled ? '' : 'display:none;' ) . '">';
			echo '<select class="rpk-sf-cl-field" name="' . esc_attr( $row_prefix ) . '[conditional_logic][field]" data-selected="' . esc_attr( $cl_field ) . '">';
			echo '<option value="">' . esc_html__( '-- Select Subfield --', 'repeaterkit' ) . '</option>';
			if ( '' !== $cl_field ) {
				echo '<option value="' . esc_attr( $cl_field ) . '" selected="selected">' . esc_html( $cl_field ) . '</option>';
			}
			echo '</select>';
			echo '<select class="rpk-sf-cl-op" name="' . esc_attr( $row_prefix ) . '[conditional_logic][operator]">';
			echo '<option value="==" ' . selected( $cl_op, '==', false ) . '>' . esc_html__( 'is equal to', 'repeaterkit' ) . '</option>';
			echo '<option value="!=" ' . selected( $cl_op, '!=', false ) . '>' . esc_html__( 'is not equal to', 'repeaterkit' ) . '</option>';
			echo '<option value="!empty" ' . selected( $cl_op, '!empty', false ) . '>' . esc_html__( 'has any value', 'repeaterkit' ) . '</option>';
			echo '<option value="empty" ' . selected( $cl_op, 'empty', false ) . '>' . esc_html__( 'is empty', 'repeaterkit' ) . '</option>';
			echo '</select>';
			echo '<input type="text" class="rpk-sf-cl-val" name="' . esc_attr( $row_prefix ) . '[conditional_logic][value]" value="' . esc_attr( $cl_val ) . '" placeholder="' . esc_attr__( 'Comparison value', 'repeaterkit' ) . '" />';
			echo '</div>';
			echo '</div>';

			echo '</div>'; // .rpk-sf-options-grid
			echo '</td>';
			echo '</tr>';
		}

		/**
		 * Layout setting.
		 *
		 * @param array $field Field configuration array.
		 * @return void
		 */
		protected function render_layout_setting( array $field ): void {
			if ( ! function_exists( 'acf_render_field_setting' ) ) {
				return;
			}
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Layout', 'repeaterkit' ),
					'instructions' => __( 'Choose how repeater rows are arranged in the editor.', 'repeaterkit' ),
					'type'         => 'radio',
					'name'         => 'layout',
					'layout'       => 'horizontal',
					'choices'      => array(
						'table' => __( 'Table', 'repeaterkit' ),
						'block' => __( 'Block', 'repeaterkit' ),
						'row'   => __( 'Row', 'repeaterkit' ),
					),
				)
			);
		}

		/**
		 * Button label setting.
		 *
		 * @param array $field Field configuration array.
		 * @return void
		 */
		protected function render_button_label_setting( array $field ): void {
			if ( ! function_exists( 'acf_render_field_setting' ) ) {
				return;
			}
			acf_render_field_setting(
				$field,
				array(
					'label'        => __( 'Button Label', 'repeaterkit' ),
					'instructions' => __( 'Text displayed on the button to add a new row.', 'repeaterkit' ),
					'type'         => 'text',
					'name'         => 'button_label',
					'placeholder'  => __( 'Add Row', 'repeaterkit' ),
				)
			);
		}

		/**
		 * Load repeater values from database meta (Single-Meta Model).
		 *
		 * @param mixed $value   Value from DB.
		 * @param mixed $post_id Object ID.
		 * @param array $field   Field array.
		 * @return array Clean array of rows.
		 */
		public function load_value( $value, $post_id, $field ) {
			return Storage::load_rows( $value, $field );
		}

		/**
		 * Update repeater values to single meta row.
		 *
		 * @param mixed $value   Submitted data from $_POST['acf'][$field['key']].
		 * @param mixed $post_id Object ID.
		 * @param array $field   Field array.
		 * @return array
		 */
		public function update_value( $value, $post_id, $field ) {
			return Storage::save_rows( $value, $post_id, $field );
		}

		/**
		 * Format value for template output.
		 *
		 * @param mixed $value   Stored array of rows.
		 * @param mixed $post_id Object ID.
		 * @param array $field   Field array.
		 * @return array Formatted rows.
		 */
		public function format_value( $value, $post_id, $field ) {
			if ( empty( $value ) || ! is_array( $value ) ) {
				return array();
			}

			$field         = Schema::normalize_field( $field );
			$subfields_map = array();
			foreach ( $field['sub_fields'] as $sf ) {
				$subfields_map[ $sf['name'] ] = $sf;
			}

			$formatted = array();
			foreach ( $value as $row ) {
				if ( ! is_array( $row ) ) {
					continue;
				}
				$formatted_row = array(
					'_rpk_id' => $row['_rpk_id'] ?? '',
				);
				foreach ( $subfields_map as $name => $sf ) {
					$raw_val                = $row[ $name ] ?? ( $sf['default_value'] ?? '' );
					$formatted_row[ $name ] = Subfields::format_value( $raw_val, $sf, $post_id );
				}
				$formatted[] = $formatted_row;
			}

			return (array) apply_filters( 'repeaterkit/format_rows', $formatted, $post_id, $field );
		}

		/**
		 * Validate repeater value on submission.
		 *
		 * @param bool|string $valid Validity status.
		 * @param mixed       $value Submitted array of rows.
		 * @param array       $field Field definition.
		 * @param string      $input Input name attribute (e.g. acf[field_xxx]).
		 * @return bool|string
		 */
		public function validate_value( $valid, $value, $field, $input ) {
			$field = Schema::normalize_field( $field );
			$count = is_array( $value ) ? count( $value ) : 0;

			$min = (int) $field['min'];
			$max = (int) $field['max'];

			// Minimum rows validation.
			if ( $min > 0 && $count < $min ) {
				return sprintf(
				/* translators: 1: Field label, 2: Minimum rows, 3: Current rows */
					__( '%1$s requires at least %2$d rows (current: %3$d).', 'repeaterkit' ),
					$field['label'],
					$min,
					$count
				);
			}

			// Maximum rows validation.
			if ( $max > 0 && $count > $max ) {
				return sprintf(
				/* translators: 1: Field label, 2: Maximum rows, 3: Current rows */
					__( '%1$s allows a maximum of %2$d rows (current: %3$d).', 'repeaterkit' ),
					$field['label'],
					$max,
					$count
				);
			}

			// Validate required subfields per row.
			if ( is_array( $value ) && ! empty( $field['sub_fields'] ) ) {
				$row_number = 1;
				foreach ( $value as $row_id => $row_data ) {
					if ( ! is_array( $row_data ) ) {
						continue;
					}

					foreach ( $field['sub_fields'] as $sf ) {
						if ( empty( $sf['required'] ) ) {
							continue;
						}

						$sf_val = null;
						if ( isset( $row_data[ $sf['key'] ] ) ) {
							$sf_val = $row_data[ $sf['key'] ];
						} elseif ( isset( $row_data[ $sf['name'] ] ) ) {
							$sf_val = $row_data[ $sf['name'] ];
						}

						if ( null === $sf_val || '' === $sf_val || ( is_array( $sf_val ) && empty( $sf_val ) ) ) {
							$subfield_input_name = "{$input}[{$row_id}][{$sf['key']}]";
							$err_msg             = sprintf(
							/* translators: 1: Row index, 2: Subfield label */
								__( 'Row %1$d: %2$s is required.', 'repeaterkit' ),
								$row_number,
								$sf['label']
							);

							if ( function_exists( 'acf_add_validation_error' ) ) {
								acf_add_validation_error( $subfield_input_name, $err_msg );
							}
							$valid = false;
						}
					}
					++$row_number;
				}
			}

			return $valid;
		}

		/**
		 * Render the repeater field input interface in the post/taxonomy/user edit screen.
		 *
		 * @param array $field Field configuration array.
		 * @return void
		 */
		public function render_field( $field ) {
			global $pagenow;
			$field         = Schema::normalize_field( $field );
			$rows          = is_array( $field['value'] ) ? $field['value'] : array();
			$layout        = $field['layout'];
			$min           = (int) $field['min'];
			$max           = (int) $field['max'];
			$default_rows  = (int) ( $field['default_rows'] ?? 0 );
			$pagination    = ! empty( $field['pagination'] );
			$rows_per_page = max( 1, (int) ( $field['rows_per_page'] ?? 10 ) );

			// Pre-populate initial rows on brand-new posts when configured.
			if ( empty( $rows ) && 'post-new.php' === (string) $pagenow && ( $default_rows > 0 || $min > 0 ) ) {
				$initial_count = max( $default_rows, $min );
				if ( $max > 0 ) {
					$initial_count = min( $initial_count, $max );
				}
				for ( $i = 0; $i < $initial_count; $i++ ) {
					$rows[] = array( '_rpk_id' => 'r_' . substr( md5( 'init_' . $i . '_' . $field['key'] ), 0, 8 ) );
				}
			}

			$count = count( $rows );

			$wrapper_attrs = array(
				'class'                => 'rpk-repeater rpk-repeater--' . esc_attr( $layout ),
				'data-rpk-repeater'    => '1',
				'data-min'             => esc_attr( (string) $min ),
				'data-max'             => esc_attr( (string) $max ),
				'data-layout'          => esc_attr( $layout ),
				'data-field-key'       => esc_attr( $field['key'] ),
				'data-button-label'    => esc_attr( $field['button_label'] ),
				'data-collapsed-field' => esc_attr( $field['collapsed'] ),
				'data-pagination'      => $pagination ? '1' : '0',
				'data-rows-per-page'   => esc_attr( (string) $rows_per_page ),
			);

			$attrs_string = '';
			foreach ( $wrapper_attrs as $attr => $val ) {
				$attrs_string .= ' ' . $attr . '="' . $val . '"';
			}

			echo '<div' . $attrs_string . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

			// Top toolbar: collapse/expand all, live search (when pagination enabled), and JSON/CSV export/import.
			echo '<div class="rpk-toolbar">';
			echo '<div class="rpk-toolbar__left">';
			if ( 'table' !== $layout ) {
				echo '<button type="button" class="button-link rpk-action-collapse-all" aria-expanded="true">' . esc_html__( 'Collapse all', 'repeaterkit' ) . '</button>';
				echo ' &middot; ';
				echo '<button type="button" class="button-link rpk-action-expand-all">' . esc_html__( 'Expand all', 'repeaterkit' ) . '</button>';
			}
			if ( $pagination ) {
				echo '<input type="search" class="rpk-search-rows" placeholder="' . esc_attr__( 'Filter rows...', 'repeaterkit' ) . '" aria-label="' . esc_attr__( 'Filter repeater rows', 'repeaterkit' ) . '" />';
			}
			echo '</div>';
			echo '<div class="rpk-toolbar__right">';
			echo '<button type="button" class="button-link rpk-action-export" title="' . esc_attr__( 'Export rows as JSON', 'repeaterkit' ) . '">' . esc_html__( 'Export JSON', 'repeaterkit' ) . '</button>';
			echo ' &middot; ';
			echo '<button type="button" class="button-link rpk-action-import" title="' . esc_attr__( 'Import rows from JSON', 'repeaterkit' ) . '">' . esc_html__( 'Import JSON', 'repeaterkit' ) . '</button>';
			echo ' &middot; ';
			echo '<button type="button" class="button-link rpk-action-export-csv" title="' . esc_attr__( 'Export rows as CSV', 'repeaterkit' ) . '">' . esc_html__( 'Export CSV', 'repeaterkit' ) . '</button>';
			echo ' &middot; ';
			echo '<button type="button" class="button-link rpk-action-import-csv" title="' . esc_attr__( 'Import rows from CSV', 'repeaterkit' ) . '">' . esc_html__( 'Import CSV', 'repeaterkit' ) . '</button>';
			echo '</div>';
			echo '</div>';

			// Rows container (table or div).
			if ( 'table' === $layout ) {
				echo '<table class="rpk-table widefat">';
				echo '<thead><tr>';
				echo '<th class="rpk-table__col-order" style="width: 40px;">#</th>';
				foreach ( $field['sub_fields'] as $sf ) {
					echo '<th class="rpk-table__col-header"';
					if ( ! empty( $sf['wrapper']['width'] ) ) {
						echo ' style="width:' . esc_attr( $sf['wrapper']['width'] ) . '%;"';
					}
					echo '>' . esc_html( $sf['label'] );
					if ( ! empty( $sf['required'] ) ) {
						echo ' <span class="acf-required">*</span>';
					}
					echo '</th>';
				}
				echo '<th class="rpk-table__col-actions" style="width: 140px;">' . esc_html__( 'Actions', 'repeaterkit' ) . '</th>';
				echo '</tr></thead>';
				echo '<tbody class="rpk-rows-list">';
			} else {
				echo '<div class="rpk-rows-list">';
			}

			// Render active rows.
			$idx = 1;
			foreach ( $rows as $row ) {
				$row_id = $row['_rpk_id'] ?? ( 'r_' . substr( md5( (string) $idx . microtime() ), 0, 8 ) );
				$this->render_row( $field, $row, $row_id, $idx, false );
				++$idx;
			}

			if ( 'table' === $layout ) {
				echo '</tbody></table>';
			} else {
				echo '</div>';
			}

			// Empty State message.
			echo '<div class="rpk-empty-state"';
			if ( $count > 0 ) {
				echo ' style="display: none;"';
			}
			echo '>';
			echo '<p class="rpk-empty-state__msg">' . esc_html__( 'No rows yet. Click below to add the first row.', 'repeaterkit' ) . '</p>';
			echo '</div>';

			// Footer controls.
			echo '<div class="rpk-footer">';
			$is_max_reached = ( $max > 0 && $count >= $max );
			echo '<button type="button" class="button button-primary rpk-action-add"';
			if ( $is_max_reached ) {
				echo ' disabled="disabled"';
			}
			echo '>';
			echo '<span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> ' . esc_html( $field['button_label'] );
			echo '</button>';

			echo '<div class="rpk-footer__right">';
			if ( $pagination ) {
				echo '<div class="rpk-pagination" style="display:none;">';
				echo '<button type="button" class="button button-small rpk-page-prev" aria-label="' . esc_attr__( 'Previous page', 'repeaterkit' ) . '">&lsaquo;</button>';
				echo '<span class="rpk-page-info">1 / 1</span>';
				echo '<button type="button" class="button button-small rpk-page-next" aria-label="' . esc_attr__( 'Next page', 'repeaterkit' ) . '">&rsaquo;</button>';
				echo '</div>';
			}
			echo '<span class="rpk-row-counter" aria-live="polite">';
			$this->render_row_counter_text( $count, $max );
			echo '</span>';
			echo '</div>';
			echo '</div>';

			// Hidden template for client-side dynamic addition (RPK-R-001).
			echo '<template class="rpk-row-template">';
			$this->render_row( $field, array(), '{row-id}', '{row-num}', true );
			echo '</template>';

			echo '</div>'; // .rpk-repeater
		}

		/**
		 * Render a single repeater row.
		 *
		 * @param array      $field       Field definition array.
		 * @param array      $values      Row values.
		 * @param string     $row_id      Unique row identifier.
		 * @param int|string $row_num     Row display number.
		 * @param bool       $is_template Whether this is a hidden client-side template.
		 * @return void
		 */
		protected function render_row( array $field, array $values, string $row_id, $row_num, bool $is_template = false ): void {
			$layout       = $field['layout'];
			$input_prefix = "{$field['name']}[{$row_id}]";

			// Row summary for collapsed state.
			$summary_text = '';
			if ( ! empty( $field['collapsed'] ) && ! empty( $values[ $field['collapsed'] ] ) ) {
				$raw_summary  = $values[ $field['collapsed'] ];
				$summary_text = is_string( $raw_summary ) ? wp_trim_words( $raw_summary, 6, '...' ) : '';
			}

			if ( 'table' === $layout ) {
				/* translators: %s: Row number */
				$row_aria_label = sprintf( __( 'Row %s', 'repeaterkit' ), $row_num );
				echo '<tr class="rpk-row" data-rpk-row="1" data-id="' . esc_attr( $row_id ) . '" role="group" aria-label="' . esc_attr( $row_aria_label ) . '">';
				echo '<td class="rpk-table__col-order rpk-row__handle" title="' . esc_attr__( 'Drag to reorder', 'repeaterkit' ) . '">';
				echo '<span class="rpk-row__order">' . esc_html( (string) $row_num ) . '</span>';
				echo '<input type="hidden" name="' . esc_attr( $input_prefix ) . '[_rpk_id]" value="' . esc_attr( $row_id ) . '" />';
				echo '</td>';

				foreach ( $field['sub_fields'] as $sf ) {
					$val = $values[ $sf['name'] ] ?? ( $sf['default_value'] ?? '' );
					Subfields::render_subfield( $sf, $input_prefix, $val, 'table', $row_id );
				}

				echo '<td class="rpk-table__col-actions">';
				$this->render_row_action_buttons( $row_num );
				echo '</td>';
				echo '</tr>';
			} else {
				// Block or row layout.
				/* translators: %s: Row number */
				$row_aria_label = sprintf( __( 'Row %s', 'repeaterkit' ), $row_num );
				$is_collapsed   = ! $is_template && ! empty( $field['collapsed_default'] );
				$row_class      = 'rpk-row rpk-row--' . esc_attr( $layout ) . ( $is_collapsed ? ' rpk-row--collapsed' : '' );
				echo '<div class="' . esc_attr( $row_class ) . '" data-rpk-row="1" data-id="' . esc_attr( $row_id ) . '" role="group" aria-label="' . esc_attr( $row_aria_label ) . '">';
				echo '<div class="rpk-row__header">';
				echo '<div class="rpk-row__header-left">';
				echo '<button type="button" class="rpk-row__handle" aria-label="' . esc_attr__( 'Drag to reorder', 'repeaterkit' ) . '"><span class="dashicons dashicons-menu"></span></button>';
				echo '<button type="button" class="rpk-row__toggle" aria-expanded="' . ( $is_collapsed ? 'false' : 'true' ) . '" aria-controls="rpk-content-' . esc_attr( $row_id ) . '">';
				echo '<span class="dashicons dashicons-arrow-down-alt2 rpk-row__toggle-icon" aria-hidden="true"></span>';
				/* translators: %s: Row order markup */
				$row_title_text = sprintf( esc_html__( 'Row %s', 'repeaterkit' ), '<span class="rpk-row__order">' . esc_html( (string) $row_num ) . '</span>' );
				echo '<span class="rpk-row__title">' . wp_kses_post( $row_title_text ) . '</span>';
				echo '<span class="rpk-row__summary">' . esc_html( $summary_text ) . '</span>';
				echo '</button>';
				echo '</div>'; // .rpk-row__header-left

				echo '<div class="rpk-row__header-right">';
				$this->render_row_action_buttons( $row_num );
				echo '</div>';
				echo '</div>'; // .rpk-row__header

				echo '<div class="rpk-row__body" id="rpk-content-' . esc_attr( $row_id ) . '">';
				echo '<input type="hidden" name="' . esc_attr( $input_prefix ) . '[_rpk_id]" value="' . esc_attr( $row_id ) . '" />';

				$fields_class = ( 'row' === $layout ) ? 'rpk-row__fields acf-fields -left -border' : 'rpk-row__fields acf-fields -border';
				echo '<div class="' . esc_attr( $fields_class ) . '">';
				foreach ( $field['sub_fields'] as $sf ) {
					$val = $values[ $sf['name'] ] ?? ( $sf['default_value'] ?? '' );
					Subfields::render_subfield( $sf, $input_prefix, $val, 'block', $row_id );
				}
				echo '</div>'; // .rpk-row__fields
				echo '</div>'; // .rpk-row__body
				echo '</div>'; // .rpk-row
			}
		}

		/**
		 * Render row actions (Move Up, Move Down, Duplicate, Remove).
		 *
		 * @param int|string $row_num Row position number.
		 */
		protected function render_row_action_buttons( $row_num ): void {
			/* translators: %s: Row number */
			$up_label = sprintf( __( 'Move row %s up', 'repeaterkit' ), $row_num );
			/* translators: %s: Row number */
			$down_label = sprintf( __( 'Move row %s down', 'repeaterkit' ), $row_num );
			/* translators: %s: Row number */
			$dup_label = sprintf( __( 'Duplicate row %s', 'repeaterkit' ), $row_num );
			/* translators: %s: Row number */
			$del_label = sprintf( __( 'Remove row %s', 'repeaterkit' ), $row_num );

			echo '<div class="rpk-row__actions">';
			echo '<button type="button" class="rpk-btn-action rpk-action-move-up" title="' . esc_attr__( 'Move row up', 'repeaterkit' ) . '" aria-label="' . esc_attr( $up_label ) . '"><span class="dashicons dashicons-arrow-up-alt2"></span></button>';
			echo '<button type="button" class="rpk-btn-action rpk-action-move-down" title="' . esc_attr__( 'Move row down', 'repeaterkit' ) . '" aria-label="' . esc_attr( $down_label ) . '"><span class="dashicons dashicons-arrow-down-alt2"></span></button>';
			echo '<button type="button" class="rpk-btn-action rpk-action-duplicate" title="' . esc_attr__( 'Duplicate row', 'repeaterkit' ) . '" aria-label="' . esc_attr( $dup_label ) . '"><span class="dashicons dashicons-admin-page"></span></button>';
			echo '<button type="button" class="rpk-btn-action rpk-action-delete button-link-delete" title="' . esc_attr__( 'Remove row', 'repeaterkit' ) . '" aria-label="' . esc_attr( $del_label ) . '"><span class="dashicons dashicons-no-alt"></span></button>';
			echo '</div>';
		}

		/**
		 * Helper to print live row count text.
		 *
		 * @param int $count Current row count.
		 * @param int $max   Maximum allowed rows.
		 */
		protected function render_row_counter_text( int $count, int $max ): void {
			if ( $max > 0 ) {
				/* translators: 1: Current row count, 2: Maximum allowed rows */
				echo esc_html( sprintf( __( '%1$d of %2$d rows', 'repeaterkit' ), $count, $max ) );
			} else {
				/* translators: %d: Current row count */
				echo esc_html( sprintf( _n( '%d row', '%d rows', $count, 'repeaterkit' ), $count ) );
			}
		}

		/**
		 * Return REST schema.
		 *
		 * @param array $field Field configuration array.
		 * @return array
		 */
		public function get_rest_schema( array $field ) {
			return Schema::get_rest_schema( $field );
		}

		/**
		 * Format field value for WordPress REST API responses.
		 *
		 * @param mixed      $value   Raw stored value.
		 * @param string|int $post_id Post ID.
		 * @param array      $field   Field configuration array.
		 * @return array
		 */
		public function format_value_for_rest( $value, $post_id, array $field ): array {
			return $this->format_value( $value, $post_id, $field );
		}
	}

endif;
