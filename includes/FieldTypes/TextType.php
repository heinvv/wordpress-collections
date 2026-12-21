<?php

namespace WordPressCollections\FieldTypes;

final class TextType extends BasicType {

	private const SINGLE_LINE = array( 'text', 'password' );

	public function names(): array {
		return array( 'text', 'password', 'textarea', 'wysiwyg' );
	}

	/**
	 * Plain text is stored with HTML entities when it went through wp_kses (people without
	 * unfiltered_html, as in ACF), and ACF's own form shows it decoded through the input's
	 * attribute. The app's inputs show text as it is, so decode it here.
	 */
	public function for_form( array $field, mixed $value ): mixed {
		$is_plain = 'wysiwyg' !== $field['type'];
		return $is_plain && is_string( $value ) ? html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : $value;
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		$text = (string) self::scalar( $value );
		return self::clean_text( in_array( $field['type'], self::SINGLE_LINE, true ) ? preg_replace( '/[\r\n\t]+/', ' ', $text ) : $text );
	}

	/** Cleaning HTML to nothing is a valid outcome. */
	public function reports_invalid(): bool {
		return false;
	}
}
