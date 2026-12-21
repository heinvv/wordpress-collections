<?php

namespace CollectionsDashboard\FieldTypes;

/** A field made of rows of sub fields: a group, a repeater or flexible content. */
abstract class RowsType extends BasicType {

	public function __construct( protected FieldTypes $types ) {
	}

	/** Each row holds its own sub fields' rules, so emptying one is not a sign of a bad value. */
	public function reports_invalid(): bool {
		return false;
	}

	/** A row of stored values, with each sub field's value as the app gets it. */
	protected function row_for_client( array $sub_fields, array $row ): array {
		$values = array();
		foreach ( $sub_fields as $sub_field ) {
			$values[ $sub_field['key'] ] = $this->types->for_client( $sub_field, $row[ $sub_field['key'] ] ?? null );
		}
		return $values;
	}

	/**
	 * A row of values the browser sent, each cleaned by its sub field's type.
	 * $current_rows are the rows now in use; a sub field may keep any value it has in one of them.
	 */
	protected function clean_row( array $sub_fields, array $row, array $current_rows ): array {
		$clean = array();
		foreach ( $sub_fields as $sub_field ) {
			$key     = $sub_field['key'];
			$known   = array_values( array_filter( array_map( static fn( $current_row ) => is_array( $current_row ) ? ( $current_row[ $key ] ?? null ) : null, $current_rows ), static fn( $known_value ) => null !== $known_value ) );
			$current = match ( true ) {
				! $sub_field['supported'] => $known,
				in_array( $sub_field['type'], array( 'repeater', 'flexible_content' ), true ) => array_merge( array(), ...array_filter( $known, 'is_array' ) ),
				'group' === $sub_field['type'] => $known[0] ?? null,
				default => array_merge( array(), ...array_map( static fn( $known_value ) => (array) $known_value, $known ) ),
			};
			$clean[ $key ] = $this->types->clean( $sub_field, $row[ $key ] ?? null, $current );
		}
		return $clean;
	}
}
