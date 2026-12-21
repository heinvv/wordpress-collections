<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\FieldValues;

/** Shows one page of a collection, with waiting changes included. */
final class ListEntries {

	public function __construct(
		private Items $items,
		private EntryQuery $query,
		private FieldDetector $detector,
		private FieldValues $values
	) {}

	/** @see EntryQuery::run() for what a request can have. */
	public function list( string $post_type, array $request ): array {
		$fields       = $this->detector->fields( $post_type );
		$query        = $this->query->run( $post_type, $fields, $request );
		$columns      = array_values( array_filter( $fields, static fn( array $field ) => $field['inList'] ) );
		$image_fields = self::image_fields( $fields );
		$entries      = array();
		$references   = array(
			'media' => array(),
			'posts' => array(),
			'terms' => array(),
			'users' => array(),
		);
		foreach ( $query->posts as $post ) {
			$item   = $this->items->get( 'entry', (string) $post->ID );
			$change = $this->items->change( $item );
			$values = array();
			foreach ( $columns as $field ) {
				$values[ $field['id'] ] = $this->values->for_form( $field, $this->value( $field, $item, $change ) );
			}
			foreach ( $this->values->references( $columns, $values ) as $kind => $found ) {
				$references[ $kind ] += (array) $found;
			}
			$entries[] = $item->summary( $change ) + array(
				'image'  => $this->image( $image_fields, $item, $change ),
				'values' => (object) $values,
			);
		}

		return array(
			'entries'    => $entries,
			'references' => array_map( static fn( array $group ) => (object) $group, $references ),
			'total'      => (int) $query->found_posts,
			'page'       => EntryQuery::page( $request ),
			'pages'      => (int) $query->max_num_pages,
			'perPage'    => EntryQuery::PER_PAGE,
		);
	}

	private function value( array $field, Item $item, Change $change ): mixed {
		return $change->value( $field['id'], fn() => $this->values->read( $field, $item->object_id() ) );
	}

	/** The first image that is filled in, so that an entry without a featured image can show another one. */
	private function image( array $image_fields, Item $item, Change $change ): ?string {
		foreach ( $image_fields as $field ) {
			$thumbnail = self::thumbnail( $this->value( $field, $item, $change ) );
			if ( $thumbnail ) {
				return $thumbnail;
			}
		}
		return null;
	}

	/** @param mixed $value The value of an image or gallery field. */
	private static function thumbnail( mixed $value ): ?string {
		$attachment_id = is_array( $value ) ? ( $value[0] ?? null ) : $value;
		return $attachment_id ? ( FieldValues::describe_media( (int) $attachment_id )['thumbnail'] ?? null ) : null;
	}

	/** The first image a collection has: the featured image, else an image or gallery field. */
	public static function image_field( array $fields ): ?array {
		return self::image_fields( $fields )[0] ?? null;
	}

	/** @return array<int, array> */
	private static function image_fields( array $fields ): array {
		return array_values( array_filter( $fields, static fn( array $field ) => in_array( $field['type'], array( 'image', 'gallery' ), true ) && ( $field['inForm'] || $field['inList'] ) ) );
	}
}
