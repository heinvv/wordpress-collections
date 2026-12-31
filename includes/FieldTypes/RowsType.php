<?php

namespace CollectionsDashboard\FieldTypes;

abstract class RowsType extends BasicType {

	public function __construct( protected FieldTypes $types ) {
	}

	public function reports_invalid(): bool {
		return false;
	}

	protected function row_for_client( array $sub_fields, array $row ): array {
		$values = array();
		foreach ( $sub_fields as $sub_field ) {
			$values[ $sub_field['key'] ] = $this->types->for_client( $sub_field, $row[ $sub_field['key'] ] ?? null );
		}
		return $values;
	}

	protected function clean_row( array $sub_fields, array $row, array $current_rows ): array {
		$clean = array();
		foreach ( $sub_fields as $sub_field ) {
			$key                         = $sub_field['key'];
			$sub_field_values_in_use     = array_values( array_filter( array_map( static fn( $current_row ) => is_array( $current_row ) ? ( $current_row[ $key ] ?? null ) : null, $current_rows ), static fn( $known_value ) => null !== $known_value ) );
			$sub_field_value_it_may_keep = match ( true ) {
				! $sub_field['supported'] => $sub_field_values_in_use,
				in_array( $sub_field['type'], array( 'repeater', 'flexible_content' ), true ) => array_merge( array(), ...array_filter( $sub_field_values_in_use, 'is_array' ) ),
				'group' === $sub_field['type'] => $sub_field_values_in_use[0] ?? null,
				default => array_merge( array(), ...array_map( static fn( $known_value ) => (array) $known_value, $sub_field_values_in_use ) ),
			};
			$clean[ $key ] = $this->types->clean( $sub_field, $row[ $key ] ?? null, $sub_field_value_it_may_keep );
		}
		return $clean;
	}
}
