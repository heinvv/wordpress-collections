<?php

namespace CollectionsDashboard\FieldTypes;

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

	protected static function clean_text( string $value ): string {
		$user_may_post_unfiltered_html = function_exists( 'acf_allow_unfiltered_html' ) ? acf_allow_unfiltered_html() : current_user_can( 'unfiltered_html' );
		$value                         = wp_check_invalid_utf8( $value );
		return $user_may_post_unfiltered_html ? $value : wp_kses_post( $value );
	}

	protected static function clean_ids( mixed $value, callable $exists ): array {
		$ids                  = array_map( 'absint', array_filter( array_values( (array) $value ), 'is_scalar' ) );
		$positive_existing_ids = array_filter( $ids, static fn( int $id ) => $id > 0 && $exists( $id ) );
		return array_values( array_unique( $positive_existing_ids ) );
	}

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
