<?php

namespace CollectionsDashboard\FieldTypes;

final class NumberType extends BasicType {

	public function names(): array {
		return array( 'number', 'range' );
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return is_numeric( $value ) ? (string) $value : null;
	}
}
