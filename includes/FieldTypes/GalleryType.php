<?php

namespace WordPressCollections\FieldTypes;

/** Several images from the media library. */
final class GalleryType extends MediaType {

	public function names(): array {
		return array( 'gallery' );
	}

	public function for_client( array $field, mixed $value ): mixed {
		$ids = array_values( array_filter( array_map( 'intval', array_values( (array) $value ) ), static fn( int $id ) => 'attachment' === get_post_type( $id ) ) );
		return $ids ?: null;
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return self::clean_ids( $value, static fn( int $id ) => self::fits( $field, $id ) || in_array( $id, self::known_ids( $current ), true ) );
	}

	public function item_limit( array $field ): int {
		return (int) ( $field['max'] ?? 0 );
	}
}
