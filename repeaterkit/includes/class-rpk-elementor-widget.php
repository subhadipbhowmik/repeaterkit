<?php
/**
 * RepeaterKit - Elementor Widget Class
 *
 * Loaded only when Elementor's Widget_Base class is available.
 *
 * @package RepeaterKit
 * @since   1.2.0
 */

declare(strict_types=1);

namespace RepeaterKit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( '\Elementor\Widget_Base' ) && ! class_exists( __NAMESPACE__ . '\Elementor_Repeater_Widget' ) ) :

	/**
	 * Class Elementor_Repeater_Widget.
	 */
	class Elementor_Repeater_Widget extends \Elementor\Widget_Base {

		/**
		 * Widget slug.
		 *
		 * @return string
		 */
		public function get_name(): string {
			return 'repeaterkit_repeater';
		}

		/**
		 * Widget display title.
		 *
		 * @return string
		 */
		public function get_title(): string {
			return esc_html__( 'RepeaterKit Repeater', 'repeaterkit' );
		}

		/**
		 * Widget icon.
		 *
		 * @return string
		 */
		public function get_icon(): string {
			return 'eicon-post-list';
		}

		/**
		 * Widget categories.
		 *
		 * @return array
		 */
		public function get_categories(): array {
			return array( 'general' );
		}

		/**
		 * Register Elementor widget controls.
		 *
		 * @return void
		 */
		protected function register_controls(): void {
			$this->start_controls_section(
				'repeaterkit_section',
				array(
					'label' => esc_html__( 'RepeaterKit Settings', 'repeaterkit' ),
					'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
				)
			);

			$options = array( '' => esc_html__( '-- Select Field --', 'repeaterkit' ) );
			if ( function_exists( 'acf_get_field_groups' ) && function_exists( 'acf_get_fields' ) ) {
				foreach ( acf_get_field_groups() as $group ) {
					$fields = acf_get_fields( $group );
					if ( ! is_array( $fields ) ) {
						continue;
					}
					foreach ( $fields as $f ) {
						if ( ( $f['type'] ?? '' ) === Schema::FIELD_TYPE && ! empty( $f['name'] ) ) {
							$options[ (string) $f['name'] ] = sprintf( '%s (%s)', (string) ( $f['label'] ?? $f['name'] ), (string) $f['name'] );
						}
					}
				}
			}

			$this->add_control(
				'field',
				array(
					'label'   => esc_html__( 'Repeater Field', 'repeaterkit' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => $options,
					'default' => '',
				)
			);

			$this->add_control(
				'layout',
				array(
					'label'   => esc_html__( 'Layout', 'repeaterkit' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => array(
						'list'      => esc_html__( 'List (Cards)', 'repeaterkit' ),
						'grid'      => esc_html__( 'Grid', 'repeaterkit' ),
						'accordion' => esc_html__( 'Accordion', 'repeaterkit' ),
						'table'     => esc_html__( 'Table', 'repeaterkit' ),
					),
					'default' => 'list',
				)
			);

			$this->add_control(
				'post_id',
				array(
					'label'   => esc_html__( 'Post ID (0 = Current Post)', 'repeaterkit' ),
					'type'    => \Elementor\Controls_Manager::NUMBER,
					'default' => 0,
					'min'     => 0,
				)
			);

			$this->add_control(
				'limit',
				array(
					'label'   => esc_html__( 'Row Limit (0 = All Rows)', 'repeaterkit' ),
					'type'    => \Elementor\Controls_Manager::NUMBER,
					'default' => 0,
					'min'     => 0,
				)
			);

			$this->end_controls_section();
		}

		/**
		 * Render widget output on the frontend and editor preview.
		 *
		 * @return void
		 */
		protected function render(): void {
			$settings = $this->get_settings_for_display();
			$output   = Shortcode::render_repeater(
				array(
					'field'   => (string) ( $settings['field'] ?? '' ),
					'layout'  => (string) ( $settings['layout'] ?? 'list' ),
					'post_id' => absint( $settings['post_id'] ?? 0 ),
					'limit'   => absint( $settings['limit'] ?? 0 ),
				)
			);

			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output is strictly escaped inside Shortcode::render_repeater().
			echo $output;
		}
	}

endif;
