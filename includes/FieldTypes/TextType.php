<?php

namespace CollectionsDashboard\FieldTypes;

final class TextType extends BasicType {

	private const SINGLE_LINE = array( 'text', 'password' );

	public function names(): array {
		return array( 'text', 'password', 'textarea', 'wysiwyg' );
	}

	public function for_form( array $field, mixed $value ): mixed {
		$is_plain_text = 'wysiwyg' !== $field['type'] && is_string( $value );
		return $is_plain_text ? html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : $value;
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		$text = (string) self::scalar( $value );
		return self::clean_text( in_array( $field['type'], self::SINGLE_LINE, true ) ? preg_replace( '/[\r\n\t]+/', ' ', $text ) : $text );
	}

	public function reports_invalid(): bool {
		return false;
	}
}
