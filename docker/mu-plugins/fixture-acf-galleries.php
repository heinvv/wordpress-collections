<?php
/**
 * Plugin Name: Fixture: ACF galleries
 * Description: Galleries on the "Field test" post type from fixture-acf-fields.php. Needs ACF Pro or Secure Custom Fields. Used by docker/checks/acf-galleries.php.
 */

add_action(
	'acf/include_fields',
	static function (): void {
		if ( ! acf_get_setting( 'pro' ) ) {
			return;
		}
		$field = static fn( string $name, string $type, array $settings = array() ): array => array(
			'key'   => 'field_ftgl_' . $name,
			'name'  => $name,
			'label' => ucfirst( str_replace( '_', ' ', $name ) ),
			'type'  => $type,
		) + $settings;

		acf_add_local_field_group(
			array(
				'key'      => 'group_ftgl_galleries',
				'title'    => 'Galleries',
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'field_test' ) ) ),
				'fields'   => array(
					$field( 'photos', 'gallery', array( 'min' => 2, 'max' => 3, 'return_format' => 'array', 'insert' => 'append' ) ),
					$field( 'any_photos', 'gallery', array( 'return_format' => 'id' ) ),
					$field( 'albums', 'repeater', array( 'sub_fields' => array( $field( 'album_title', 'text' ), $field( 'album_photos', 'gallery', array( 'max' => 2 ) ) ) ) ),
				),
			)
		);
	}
);
