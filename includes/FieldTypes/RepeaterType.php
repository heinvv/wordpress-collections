<?php

namespace WordPressCollections\FieldTypes;

/** A list of rows that all have the same sub fields. */
final class RepeaterType extends RowsType {

	public function names(): array {
		return array( 'repeater' );
	}

	public function for_client( array $field, mixed $value ): mixed {
		return is_array( $value ) ? array_map( fn( $row ) => $this->row_for_client( $field['subFields'] ?? array(), (array) $row ), array_values( $value ) ) : null;
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return is_array( $value )
			? array_map( fn( $row ) => $this->clean_row( $field['subFields'] ?? array(), (array) $row, (array) $current ), array_values( $value ) )
			: null;
	}

	public function item_limit( array $field ): int {
		return (int) ( $field['max'] ?? 0 );
	}

	public function map_rows( array $field, mixed $value, callable $change ): mixed {
		return is_array( $value ) ? array_map( static fn( $row ) => $change( $field['subFields'] ?? array(), $row ), $value ) : $value;
	}
}
