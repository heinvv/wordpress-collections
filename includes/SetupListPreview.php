<?php

namespace CollectionsDashboard;

final class SetupListPreview {

	private const SAMPLE_ROWS = 3;

	private const LONGEST_SAMPLE_TEXT = 40;

	public function __construct( private FieldValues $values ) {}

	public function rows( string $post_type, array $fields ): array {
		$listable_fields = array_filter( $fields, static fn( array $field ) => ! empty( $field['listable'] ) );
		$posts           = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page' => self::SAMPLE_ROWS,
				'orderby'        => 'modified',
				'order'          => 'DESC',
			)
		);
		return array_map(
			fn( \WP_Post $post ) => array(
				'id'     => $post->ID,
				'title'  => '' === $post->post_title ? sprintf( /* translators: %d: an entry's ID */ __( 'Untitled (#%d)', 'collections-dashboard' ), $post->ID ) : html_entity_decode( $post->post_title, ENT_QUOTES ),
				'edited' => sprintf( /* translators: %s: a span of time, such as "2 days" */ __( '%s ago', 'collections-dashboard' ), human_time_diff( (int) get_post_modified_time( 'U', true, $post ) ) ),
				'values' => (object) array_map(
					fn( array $field ) => self::sample_text( $this->values->read( $field, $post->ID ) ),
					array_column( $listable_fields, null, 'id' )
				),
			),
			$posts
		);
	}

	public static function sample_text( mixed $value ): string {
		if ( null === $value || '' === $value || array() === $value || false === $value ) {
			return '';
		}
		if ( true === $value ) {
			return __( 'Yes', 'collections-dashboard' );
		}
		if ( is_array( $value ) ) {
			$texts_in_the_value = array_filter( $value, static fn( $item ) => is_string( $item ) && ! is_numeric( $item ) );
			return count( $texts_in_the_value ) === count( $value )
				? self::shortened( implode( ', ', $texts_in_the_value ) )
				: sprintf( /* translators: %d: number of items in a field, such as images in a gallery */ _n( '%d item', '%d items', count( $value ), 'collections-dashboard' ), count( $value ) );
		}
		return is_scalar( $value ) ? self::shortened( wp_strip_all_tags( (string) $value ) ) : '';
	}

	private static function shortened( string $text ): string {
		$text = trim( preg_replace( '/\s+/', ' ', $text ) );
		return mb_strlen( $text ) > self::LONGEST_SAMPLE_TEXT ? rtrim( mb_substr( $text, 0, self::LONGEST_SAMPLE_TEXT - 1 ) ) . '…' : $text;
	}
}
