<?php
/**
 * Test fixture: group fields in the ways sites use them, on the "Field test" post type
 * from fixture-acf-fields.php. Parts that need repeaters only load with ACF Pro or
 * Secure Custom Fields. Used by docker/checks/acf-groups.php.
 */

add_action(
	'acf/include_fields',
	static function (): void {
		$field = static fn( string $name, string $type, array $settings = array() ): array => array(
			'key'   => 'field_ftg_' . $name,
			'name'  => $name,
			'label' => ucfirst( str_replace( '_', ' ', $name ) ),
			'type'  => $type,
		) + $settings;
		$when  = static fn( string $name, string $operator = '==', string $value = '1' ): array => array( array( array( 'field' => 'field_ftg_' . $name, 'operator' => $operator, 'value' => $value ) ) );

		$fields = array(
			$field( 'has_address', 'true_false', array( 'ui' => 1 ) ),
			$field(
				'address',
				'group',
				array(
					'instructions' => 'Where to find us.',
					'layout'       => 'block',
					'sub_fields'   => array(
						$field( 'street', 'text', array( 'required' => 1 ) ),
						$field( 'city', 'text', array( 'required' => 1, 'default_value' => 'Amsterdam' ) ),
						$field( 'country', 'select', array( 'choices' => array( 'nl' => 'Netherlands', 'be' => 'Belgium' ), 'default_value' => 'nl' ) ),
						$field( 'province', 'text', array( 'conditional_logic' => $when( 'country', '==', 'be' ) ) ),
						// Depends on a field outside the group.
						$field( 'directions', 'textarea', array( 'required' => 1, 'conditional_logic' => $when( 'has_address' ) ) ),
						$field( 'photo', 'image' ),
						$field( 'nearby', 'relationship', array( 'post_type' => array( 'post' ), 'max' => 2 ) ),
						$field(
							'geo',
							'group',
							array(
								'sub_fields' => array(
									$field( 'lat', 'number', array( 'min' => -90, 'max' => 90 ) ),
									$field( 'lng', 'number', array( 'min' => -180, 'max' => 180 ) ),
								),
							)
						),
					),
				)
			),
			// Depends on a field inside the group.
			$field( 'belgian_vat', 'text', array( 'conditional_logic' => $when( 'country', '==', 'be' ) ) ),
		);

		if ( acf_get_setting( 'pro' ) ) {
			$fields[] = $field(
				'team',
				'repeater',
				array(
					'sub_fields' => array(
						$field(
							'member',
							'group',
							array(
								'sub_fields' => array(
									$field( 'member_name', 'text', array( 'required' => 1 ) ),
									$field( 'member_email', 'email' ),
								),
							)
						),
					),
				)
			);
			$fields[] = $field(
				'contact',
				'group',
				array(
					'sub_fields' => array(
						$field( 'contact_phone', 'text' ),
						$field( 'contact_hours', 'repeater', array( 'max' => 2, 'sub_fields' => array( $field( 'contact_day', 'text' ) ) ) ),
					),
				)
			);
		}

		acf_add_local_field_group(
			array(
				'key'      => 'group_ftg_groups',
				'title'    => 'Groups',
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'field_test' ) ) ),
				'fields'   => $fields,
			)
		);
	}
);
