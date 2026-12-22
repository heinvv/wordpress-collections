<?php

namespace CollectionsDashboard\FieldTypes;

/** Entries of the field's post types: one or several for 'post_object', a list for 'relationship'. */
final class PostType extends BasicType {

	public function names(): array {
		return array( 'post_object', 'relationship' );
	}

	public function for_client( array $field, mixed $value ): mixed {
		$ids = array_map( 'intval', array_values( (array) $value ) );
		return 'relationship' === $field['type'] || $field['multiple'] ? $ids : ( $ids[0] ?? null );
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		$fits = static fn( int $id ) => in_array( get_post_type( $id ), $field['postTypes'], true ) && ! in_array( $id, $field['excluded'] ?? array(), true );
		return self::one_or_many( $field, self::clean_ids( $value, static fn( int $id ) => $fits( $id ) || in_array( $id, (array) $current, true ) ) );
	}

	public function references(): ?string {
		return 'posts';
	}

	/** ACF's relationship field has a maximum; its post object field does not. */
	public function item_limit( array $field ): int {
		return 'relationship' === $field['type'] ? (int) ( $field['max'] ?? 0 ) : 0;
	}
}
