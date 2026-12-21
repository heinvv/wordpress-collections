<?php

namespace WordPressCollections\FieldTypes;

/** Entries of the field's post types by id, or their archive pages by address when the field allows that. */
final class PageLinkType extends BasicType {

	public function names(): array {
		return array( 'page_link' );
	}

	public function for_client( array $field, mixed $value ): mixed {
		$links = array_map( static fn( $link ) => is_numeric( $link ) ? (int) $link : (string) $link, array_values( (array) $value ) );
		return $field['multiple'] ? $links : ( $links[0] ?? null );
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		$links = array_map( static fn( $link ) => is_numeric( $link ) ? absint( $link ) : sanitize_url( (string) $link ), array_filter( array_values( (array) $value ), 'is_scalar' ) );
		$known = array_map( static fn( $link ) => is_numeric( $link ) ? (int) $link : (string) $link, (array) $current );
		$links = array_filter( $links, static fn( $link ) => in_array( $link, $known, true ) || self::fits( $field, $link ) );
		return self::one_or_many( $field, array_values( array_unique( $links, SORT_REGULAR ) ) );
	}

	public function references(): ?string {
		return 'posts';
	}

	private static function fits( array $field, int|string $link ): bool {
		if ( is_int( $link ) ) {
			return $link > 0 && in_array( get_post_type( $link ), $field['postTypes'] ?? array(), true );
		}
		if ( empty( $field['allowArchives'] ) ) {
			return false;
		}
		$archives = array_filter( array_map( 'get_post_type_archive_link', $field['postTypes'] ?? array() ) );
		return in_array( $link, $archives, true );
	}
}
