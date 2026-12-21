<?php

namespace CollectionsDashboard\Sources;

/** The shape of a field, so every source gives the app the same keys. */
final class Field {

	/**
	 * @param string $id     Unique within a collection, usually "source:name".
	 * @param string $source The source's name().
	 * @param string $type   A field type the app knows, such as text, number, select or image.
	 * @param string $name   The name in storage, such as a meta key.
	 * @param array  $extra  Anything else, such as choices, required or instructions.
	 * @return array<string, mixed>
	 */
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

	/**
	 * Choices as the app lists them, from a value => label map. Groups of choices (optgroups) are flattened.
	 *
	 * @return array<int, array{value: string, label: string}>
	 */
	public static function choices( array $choices ): array {
		$list = array();
		foreach ( $choices as $value => $label ) {
			if ( is_array( $label ) ) {
				array_push( $list, ...self::choices( $label ) );
				continue;
			}
			$list[] = array(
				'value' => (string) $value,
				'label' => wp_strip_all_tags( (string) $label ),
			);
		}
		return $list;
	}
}
