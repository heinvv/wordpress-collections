<?php
/**
 * Plugin Name: Fixture: ACF Pro fields
 * Description: The Pro field types (repeater, flexible content, gallery, clone, and the options page) on the "Field test" post type from fixture-acf-fields.php. Only loads with ACF Pro or Secure Custom Fields. Used by docker/checks/acf-pro-fields.php.
 */

add_action(
	'acf/include_fields',
	static function (): void {
		if ( ! acf_get_setting( 'pro' ) ) {
			return;
		}
		$field = static fn( string $name, string $type, array $settings = array() ): array => array(
			'key'   => 'field_ftp_' . $name,
			'name'  => $name,
			'label' => ucfirst( str_replace( '_', ' ', $name ) ),
			'type'  => $type,
		) + $settings;

		acf_add_local_field_group(
			array(
				'key'      => 'group_ftp_pro',
				'title'    => 'Pro fields',
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'field_test' ) ) ),
				'fields'   => array(
					$field(
						'repeater',
						'repeater',
						array(
							'min'          => 0,
							'max'          => 3,
							'button_label' => 'Add person',
							'sub_fields'   => array(
								$field( 'person_name', 'text', array( 'required' => 1 ) ),
								$field( 'person_photo', 'image' ),
								$field( 'person_is_lead', 'true_false' ),
								$field( 'person_role', 'text', array( 'conditional_logic' => array( array( array( 'field' => 'field_ftp_person_is_lead', 'operator' => '==', 'value' => '1' ) ) ) ) ),
								$field( 'person_links', 'repeater', array( 'sub_fields' => array( $field( 'person_link', 'url' ) ) ) ),
							),
						)
					),
					$field(
						'blocks',
						'flexible_content',
						array(
							'button_label' => 'Add block',
							'layouts'      => array(
								'layout_ftp_text'  => array( 'key' => 'layout_ftp_text', 'name' => 'text_block', 'label' => 'Text', 'display' => 'block', 'sub_fields' => array( $field( 'block_text', 'wysiwyg' ) ) ),
								'layout_ftp_quote' => array( 'key' => 'layout_ftp_quote', 'name' => 'quote_block', 'label' => 'Quote', 'display' => 'block', 'sub_fields' => array( $field( 'block_quote', 'textarea' ), $field( 'block_author', 'text' ) ) ),
							),
						)
					),
					$field( 'gallery', 'gallery', array( 'min' => 0, 'max' => 3 ) ),
					$field( 'clone_seamless', 'clone', array( 'clone' => array( 'field_ft_email', 'field_ft_url' ), 'display' => 'seamless' ) ),
					$field( 'clone_group', 'clone', array( 'clone' => array( 'field_ft_email' ), 'display' => 'group', 'prefix_name' => 1 ) ),
					$field( 'nav_menu', 'nav_menu' ),
				),
			)
		);

		acf_add_options_page(
			array(
				'page_title' => 'Site settings',
				'menu_slug'  => 'ftp-site-settings',
				'capability' => 'edit_posts',
			)
		);
		acf_add_local_field_group(
			array(
				'key'      => 'group_ftp_options',
				'title'    => 'Site settings',
				'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'ftp-site-settings' ) ) ),
				'fields'   => array(
					$field( 'phone', 'text' ),
					$field( 'opening_hours', 'repeater', array( 'sub_fields' => array( $field( 'day', 'text' ), $field( 'hours', 'text' ) ) ) ),
				),
			)
		);
	}
);
