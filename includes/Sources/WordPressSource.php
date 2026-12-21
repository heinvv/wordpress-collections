<?php

namespace CollectionsDashboard\Sources;

/**
 * The fields WordPress has itself: title, content, excerpt, featured image and whether
 * an entry is on the website.
 *
 * Title, content, excerpt and status are saved together with wp_update_post() when a change
 * is published (see Entries\PublishChanges), so write() only stores the featured image.
 */
final class WordPressSource implements FieldSource {

	public const NAME = 'wordpress';

	public function name(): string {
		return self::NAME;
	}

	public function label(): string {
		return 'WordPress';
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		$fields = array();
		if ( post_type_supports( $post_type, 'title' ) ) {
			$fields[] = Field::describe( 'core:post_title', self::NAME, 'text', __( 'Title', 'collections-dashboard' ), 'post_title', array( 'required' => true ) );
		}
		if ( post_type_supports( $post_type, 'editor' ) ) {
			$fields[] = Field::describe( 'core:post_content', self::NAME, 'wysiwyg', __( 'Content', 'collections-dashboard' ), 'post_content' );
		}
		if ( post_type_supports( $post_type, 'excerpt' ) ) {
			$fields[] = Field::describe( 'core:post_excerpt', self::NAME, 'textarea', __( 'Excerpt', 'collections-dashboard' ), 'post_excerpt' );
		}
		if ( post_type_supports( $post_type, 'thumbnail' ) ) {
			$fields[] = Field::describe( 'core:featured_image', self::NAME, 'image', __( 'Featured image', 'collections-dashboard' ), '_thumbnail_id' );
		}
		$fields[] = Field::describe(
			'core:post_status',
			self::NAME,
			'select',
			__( 'On the website', 'collections-dashboard' ),
			'post_status',
			array(
				'choices' => array(
					array(
						'value' => 'publish',
						'label' => __( 'Visible', 'collections-dashboard' ),
					),
					array(
						'value' => 'draft',
						'label' => __( 'Hidden', 'collections-dashboard' ),
					),
				),
			)
		);
		return $fields;
	}

	public function read( array $field, int|string $object_id ): mixed {
		$post_id = (int) $object_id;
		if ( '_thumbnail_id' === $field['name'] ) {
			return get_post_thumbnail_id( $post_id ) ?: null;
		}
		$value = get_post_field( $field['name'], $post_id, 'raw' );
		if ( 'post_status' === $field['name'] ) {
			return in_array( $value, array( 'publish', 'private', 'future' ), true ) ? 'publish' : 'draft';
		}
		return $value;
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		if ( '_thumbnail_id' === $field['name'] ) {
			$value ? set_post_thumbnail( (int) $object_id, (int) $value ) : delete_post_thumbnail( (int) $object_id );
		}
	}
}
