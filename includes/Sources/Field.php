<?php

namespace CollectionsDashboard\Sources;

final class Field {

	public static function describe( string $id, string $source, string $type, string $label, string $name, array $extra = array() ): array {
		return array_merge(
			array(
				'id'             => $id,
				'key'            => $id,
				'source'         => $source,
				'type'           => $type,
				'label'          => $label,
				'name'           => $name,
				'group'          => '',
				'section'        => '',
				'instructions'   => '',
				'required'       => false,
				'supported'      => true,
				'shownByDefault' => true,
				'multiple'       => false,
				'conditions'     => array(),
			),
			$extra
		);
	}

	public static function choices( array $labels_by_value ): array {
		$flat_choice_list = array();
		foreach ( $labels_by_value as $value => $label ) {
			$is_group_of_choices = is_array( $label );
			if ( $is_group_of_choices ) {
				array_push( $flat_choice_list, ...self::choices( $label ) );
				continue;
			}
			$flat_choice_list[] = array(
				'value' => (string) $value,
				'label' => wp_strip_all_tags( (string) $label ),
			);
		}
		return $flat_choice_list;
	}
}
