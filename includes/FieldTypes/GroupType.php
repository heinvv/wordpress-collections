<?php

namespace WordPressCollections\FieldTypes;

/** One row of sub fields. */
final class GroupType extends RowsType {

	public function names(): array {
		return array( 'group' );
	}

	public function for_client( array $field, mixed $value ): mixed {
		return is_array( $value ) ? $this->row_for_client( $field['subFields'] ?? array(), $value ) : null;
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return is_array( $value ) ? $this->clean_row( $field['subFields'] ?? array(), $value, is_array( $current ) ? array( $current ) : array() ) : null;
	}

	public function map_rows( array $field, mixed $value, callable $change ): mixed {
		return is_array( $value ) ? $change( $field['subFields'] ?? array(), $value ) : $value;
	}
}
