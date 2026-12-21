<?php

namespace CollectionsDashboard\FieldTypes;

/**
 * The defaults for a field type, and the helpers the built-in types share.
 * A value is a single line of text unless the type says otherwise.
 */
abstract class BasicType implements FieldType {

	public function empty_value(): mixed {
		return null;
	}

	public function for_client( array $field, mixed $value ): mixed {
		return is_scalar( $value ) ? (string) $value : $value;
	}

	public function for_form( array $field, mixed $value ): mixed {
		return $value;
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return self::clean_text( (string) self::scalar( $value ) );
	}

	public function reports_invalid(): bool {
		return true;
	}

	public function references(): ?string {
		return null;
	}

	public function item_limit( array $field ): int {
		return 0;
	}

	public function map_rows( array $field, mixed $value, callable $change ): mixed {
		return $value;
	}

	protected static function scalar( mixed $value ): string|int|float|bool {
		return is_scalar( $value ) ? $value : '';
	}

	/** Text as ACF stores it: as it is for people who may post HTML, through wp_kses for others. */
	protected static function clean_text( string $value ): string {
		$allowed = function_exists( 'acf_allow_unfiltered_html' ) ? acf_allow_unfiltered_html() : current_user_can( 'unfiltered_html' );
		$value   = wp_check_invalid_utf8( $value );
		return $allowed ? $value : wp_kses_post( $value );
	}

	/** The positive ids in a value that pass $exists, each once. */
	protected static function clean_ids( mixed $value, callable $exists ): array {
		$ids = array_map( 'absint', array_filter( array_values( (array) $value ), 'is_scalar' ) );
		return array_values( array_unique( array_filter( $ids, static fn( int $id ) => $id > 0 && $exists( $id ) ) ) );
	}

	/** A list for a field that takes several values, the first value for one that takes one. */
	protected static function one_or_many( array $field, array $values ): mixed {
		if ( ! $values ) {
			return null;
		}
		return $field['multiple'] ? $values : $values[0];
	}

	protected static function known_ids( mixed $current ): array {
		return array_map( 'intval', (array) $current );
	}
}
