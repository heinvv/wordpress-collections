<?php
/**
 * Plugin Name: Fixture: ACF repeaters
 * Description: Repeaters in the ways sites use them, on the "Field test" post type from fixture-acf-fields.php. Needs ACF Pro or Secure Custom Fields. Used by docker/checks/acf-repeaters.php.
 */

add_action(
	'acf/include_fields',
	static function (): void {
		if ( ! acf_get_setting( 'pro' ) ) {
			return;
		}
		$field = static fn( string $name, string $type, array $settings = array() ): array => array(
			'key'   => 'field_ftr_' . $name,
			'name'  => $name,
			'label' => ucfirst( str_replace( '_', ' ', $name ) ),
			'type'  => $type,
		) + $settings;

		acf_add_local_field_group(
			array(
				'key'      => 'group_ftr_repeaters',
				'title'    => 'Repeaters',
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'field_test' ) ) ),
				'fields'   => array(
					$field(
						'stops',
						'repeater',
						array(
							'min'          => 1,
							'layout'       => 'table',
							'button_label' => 'Add stop',
							'collapsed'    => 'field_ftr_stop_name',
							'sub_fields'   => array(
								$field( 'stop_name', 'text' ),
								$field( 'stop_day', 'select', array( 'choices' => array( 'mon' => 'Monday', 'tue' => 'Tuesday' ) ) ),
								$field( 'stop_map', 'google_map' ),
								$field( 'stop_post', 'post_object', array( 'post_type' => array( 'post' ) ) ),
							),
						)
					),
					$field(
						'long_list',
						'repeater',
						array(
							'pagination'    => 1,
							'rows_per_page' => 5,
							'sub_fields'    => array( $field( 'item', 'text' ) ),
						)
					),
					$field(
						'sections',
						'flexible_content',
						array(
							'layouts' => array(
								'layout_ftr_list' => array(
									'key'        => 'layout_ftr_list',
									'name'       => 'list',
									'label'      => 'List',
									'display'    => 'block',
									'sub_fields' => array(
										$field( 'list_title', 'text' ),
										$field( 'list_items', 'repeater', array( 'sub_fields' => array( $field( 'list_item', 'text' ) ) ) ),
									),
								),
							),
						)
					),
				),
			)
		);
	}
);
