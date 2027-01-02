<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\FieldValues;

final class ListEntries {

	public function __construct(
		private Items $items,
		private EntryQuery $query,
		private FieldDetector $detector,
		private FieldValues $values
	) {}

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
				'image'  => $this->first_filled_in_image_thumbnail( $image_fields, $item, $change ),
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

	public function find( string $words, int $most_in_one_collection ): array {
		$found = array();
		foreach ( $this->items->post_types() as $post_type ) {
			$query = $this->query->run( $post_type, array(), array( 'search' => $words, 'titlesOnly' => true ) );
			$shown = 0;
			foreach ( $query->posts as $post ) {
				$item = $this->items->get( 'entry', (string) $post->ID );
				if ( $shown >= $most_in_one_collection || ! $this->items->is_available( $item ) ) {
					continue;
				}
				$summary = $item->summary( $this->items->change( $item ) );
				$found[] = array_intersect_key( $summary, array_flip( array( 'id', 'collection', 'title', 'state' ) ) );
				++$shown;
			}
		}
		return $found;
	}

	private function value( array $field, Item $item, Change $change ): mixed {
		return $change->value( $field['id'], fn() => $this->values->read( $field, $item->object_id() ) );
	}

	private function first_filled_in_image_thumbnail( array $image_fields, Item $item, Change $change ): ?string {
		foreach ( $image_fields as $field ) {
			$thumbnail = self::thumbnail( $this->value( $field, $item, $change ) );
			if ( $thumbnail ) {
				return $thumbnail;
			}
		}
		return null;
	}

	private static function thumbnail( mixed $image_or_gallery_value ): ?string {
		$attachment_id = is_array( $image_or_gallery_value ) ? ( $image_or_gallery_value[0] ?? null ) : $image_or_gallery_value;
		return $attachment_id ? ( FieldValues::describe_media( (int) $attachment_id )['thumbnail'] ?? null ) : null;
	}

	public static function image_field( array $fields ): ?array {
		return self::image_fields( $fields )[0] ?? null;
	}

	private static function image_fields( array $fields ): array {
		return array_values( array_filter( $fields, static fn( array $field ) => in_array( $field['type'], array( 'image', 'gallery' ), true ) && ( $field['inForm'] || $field['inList'] ) ) );
	}
}
