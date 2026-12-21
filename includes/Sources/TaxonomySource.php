<?php

namespace CollectionsDashboard\Sources;

/** Categories, tags and custom taxonomies of a post type, as one terms field each. */
final class TaxonomySource implements FieldSource {

	public const NAME = 'taxonomy';

	public function name(): string {
		return self::NAME;
	}

	public function label(): string {
		return __( 'Taxonomy', 'collections-dashboard' );
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		$fields = array();
		foreach ( get_object_taxonomies( $post_type, 'objects' ) as $taxonomy ) {
			if ( ! $taxonomy->show_ui || 'post_format' === $taxonomy->name ) {
				continue;
			}
			$fields[] = Field::describe(
				'taxonomy:' . $taxonomy->name,
				self::NAME,
				'terms',
				$taxonomy->labels->name,
				$taxonomy->name,
				array(
					'taxonomy' => $taxonomy->name,
					'multiple' => true,
				)
			);
		}
		return $fields;
	}

	public function read( array $field, int|string $object_id ): mixed {
		return wp_get_object_terms( (int) $object_id, $field['taxonomy'], array( 'fields' => 'ids' ) );
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		wp_set_object_terms( (int) $object_id, array_map( 'intval', (array) $value ), $field['taxonomy'] );
	}
}
