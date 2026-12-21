<?php

namespace CollectionsDashboard\FieldTypes;

/** Terms of a taxonomy: 'terms' for WordPress's own taxonomies, 'taxonomy' for ACF's taxonomy field. */
final class TermsType extends BasicType {

	public function names(): array {
		return array( 'terms', 'taxonomy' );
	}

	public function for_client( array $field, mixed $value ): mixed {
		$ids = array_map( 'intval', array_values( (array) $value ) );
		return 'terms' === $field['type'] ? $ids : ( $field['multiple'] ? $ids : ( $ids[0] ?? null ) );
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		$ids = self::clean_ids( $value, static fn( int $id ) => (bool) term_exists( $id, $field['taxonomy'] ) );
		return 'terms' === $field['type'] ? $ids : self::one_or_many( $field, $ids );
	}

	public function references(): ?string {
		return 'terms';
	}
}
