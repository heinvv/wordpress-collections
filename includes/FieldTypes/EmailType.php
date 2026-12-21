<?php

namespace CollectionsDashboard\FieldTypes;

final class EmailType extends BasicType {

	public function names(): array {
		return array( 'email' );
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return sanitize_email( (string) self::scalar( $value ) );
	}
}
