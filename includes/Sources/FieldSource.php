<?php

namespace WordPressCollections\Sources;

/**
 * Where fields come from and where their values live: WordPress itself, taxonomies,
 * ACF, loose meta, WooCommerce, or a source an add-on registers.
 *
 * An add-on adds one on the `wpcollections_register_field_sources` action:
 *
 *     add_action( 'wpcollections_register_field_sources', function ( $sources ) {
 *         $sources->add( new My_Source() );
 *     } );
 *
 * A field is an array; build it with Field::describe() so it has every key the app needs.
 * Its `source` must be this source's name().
 */
interface FieldSource {

	/** A short, unique name, such as "acf". Fields of this source carry it as their `source`. */
	public function name(): string;

	/** What administrators see as the source of a field on the Setup page, such as "ACF". */
	public function label(): string;

	/**
	 * The fields this source has for a collection (a post type).
	 *
	 * @param int $post_id 0 for the collection as a whole; else one entry, for sources whose fields differ per entry.
	 * @return array<int, array<string, mixed>>
	 */
	public function fields( string $post_type, int $post_id = 0 ): array;

	/** The stored value of one of its fields, as it is kept, before the app shapes it for the form. */
	public function read( array $field, int|string $object_id ): mixed;

	/** Stores a value that was cleaned and checked, when a change is published. */
	public function write( array $field, int|string $object_id, mixed $value ): void;
}
