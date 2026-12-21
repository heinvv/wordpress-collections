<?php

namespace WordPressCollections\FieldTypes;

final class UrlType extends BasicType {

	public function names(): array {
		return array( 'url', 'oembed' );
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return sanitize_url( trim( (string) self::scalar( $value ) ) );
	}
}
