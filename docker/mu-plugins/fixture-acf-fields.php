<?php
/**
 * Plugin Name: Fixture: ACF fields
 * Description: A "Field test" post type with one ACF field group holding every field type of free ACF. Used by docker/checks/acf-fields.php and for testing by hand.
 */

add_action(
	'init',
	static function (): void {
		register_post_type(
			'field_test',
			array(
				'label'        => 'Field tests',
				'labels'       => array( 'singular_name' => 'Field test' ),
				'public'       => true,
				'show_ui'      => true,
				'show_in_rest' => true,
				'supports'     => array( 'title' ),
			)
		);
	}
);

add_action(
	'acf/include_fields',
	static function (): void {
		$field = static fn( string $name, string $type, array $settings = array() ): array => array(
			'key'   => 'field_ft_' . $name,
			'name'  => $name,
			'label' => ucfirst( str_replace( '_', ' ', $name ) ),
			'type'  => $type,
		) + $settings;
		$choices = array( 'red' => 'Red', 'green' => 'Green', 'blue' => 'Blue' );

		acf_add_local_field_group(
			array(
				'key'      => 'group_ft_every_field',
				'title'    => 'Every field',
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'field_test' ) ) ),
				'fields'   => array(
					$field( 'basic', 'tab' ),
					$field( 'text', 'text', array( 'maxlength' => 20, 'placeholder' => 'Short text', 'required' => 1 ) ),
					$field( 'textarea', 'textarea', array( 'new_lines' => 'br' ) ),
					$field( 'number', 'number', array( 'min' => 1, 'max' => 10, 'step' => 1, 'append' => 'kg' ) ),
					$field( 'range', 'range', array( 'min' => 0, 'max' => 100, 'step' => 5 ) ),
					$field( 'email', 'email' ),
					$field( 'url', 'url' ),
					$field( 'password', 'password' ),
					$field( 'content', 'tab' ),
					$field( 'image', 'image', array( 'return_format' => 'array' ) ),
					$field( 'file', 'file', array( 'return_format' => 'id' ) ),
					$field( 'wysiwyg', 'wysiwyg', array( 'media_upload' => 0 ) ),
					$field( 'oembed', 'oembed' ),
					$field( 'choice', 'tab' ),
					$field( 'select', 'select', array( 'choices' => $choices, 'allow_null' => 1 ) ),
					$field( 'select_multiple', 'select', array( 'choices' => $choices, 'multiple' => 1, 'ui' => 1 ) ),
					$field( 'checkbox', 'checkbox', array( 'choices' => $choices, 'allow_custom' => 1, 'default_value' => array( 'red' ) ) ),
					$field( 'radio', 'radio', array( 'choices' => $choices, 'other_choice' => 1 ) ),
					$field( 'button_group', 'button_group', array( 'choices' => $choices ) ),
					$field( 'true_false', 'true_false', array( 'ui' => 1 ) ),
					$field( 'relational', 'tab' ),
					$field( 'link', 'link' ),
					$field( 'post_object', 'post_object', array( 'post_type' => array( 'post' ) ) ),
					$field( 'post_objects', 'post_object', array( 'post_type' => array( 'post', 'page' ), 'multiple' => 1 ) ),
					$field( 'page_link', 'page_link', array( 'post_type' => array( 'page' ), 'allow_archives' => 0 ) ),
					$field( 'relationship', 'relationship', array( 'post_type' => array( 'post' ), 'max' => 2 ) ),
					$field( 'taxonomy', 'taxonomy', array( 'taxonomy' => 'category', 'field_type' => 'checkbox', 'save_terms' => 0 ) ),
					$field( 'user', 'user', array( 'role' => array( 'editor', 'author' ) ) ),
					$field( 'pickers', 'tab' ),
					$field( 'google_map', 'google_map' ),
					$field( 'date_picker', 'date_picker', array( 'display_format' => 'd/m/Y', 'return_format' => 'd/m/Y' ) ),
					$field( 'date_time_picker', 'date_time_picker' ),
					$field( 'time_picker', 'time_picker' ),
					$field( 'color_picker', 'color_picker' ),
					$field( 'icon_picker', 'icon_picker' ),
					$field( 'layout', 'tab' ),
					$field( 'message', 'message', array( 'message' => 'Not a value.' ) ),
					$field( 'more', 'accordion' ),
					$field( 'group', 'group', array( 'sub_fields' => array( $field( 'group_text', 'text' ), $field( 'group_true_false', 'true_false' ) ) ) ),
					$field( 'conditional', 'text', array( 'conditional_logic' => array( array( array( 'field' => 'field_ft_true_false', 'operator' => '==', 'value' => '1' ) ) ) ) ),
				),
			)
		);
	}
);
