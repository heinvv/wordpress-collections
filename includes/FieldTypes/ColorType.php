<?php

namespace WordPressCollections\FieldTypes;

final class ColorType extends BasicType {

	public function names(): array {
		return array( 'color_picker' );
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))$/i', (string) self::scalar( $value ) ) ? (string) $value : null;
	}
}
