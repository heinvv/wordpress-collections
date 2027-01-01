<?php

namespace CollectionsDashboard\Sources;

final class WordPressSource implements FieldSource {

	public const NAME = 'wordpress';

	private const FIELDS_OUTSIDE_POST_COLUMNS = array( '_thumbnail_id', '_sticky' );

	private const EMPTY_DRAFT_DATE = '0000-00-00 00:00:00';

	public const SORT_COLUMNS = array(
		'post_title' => 'title',
		'post_date'  => 'date',
		'post_name'  => 'name',
		'menu_order' => 'menu_order',
	);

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
		$fields[] = self::status_field( $post_id );
		$fields[] = Field::describe(
			'core:post_date',
			self::NAME,
			'date_time_picker',
			__( 'Publish date', 'collections-dashboard' ),
			'post_date',
			array(
				'placement'    => 'aside',
				'instructions' => __( 'Empty means the moment it goes on the website. A date in the future schedules it.', 'collections-dashboard' ),
			)
		);
		if ( post_type_supports( $post_type, 'author' ) ) {
			$fields[] = self::author_field( $post_type );
		}
		array_push( $fields, ...self::page_attributes_box_fields( $post_type, $post_id ) );
		if ( is_post_type_viewable( $post_type ) ) {
			$fields[] = Field::describe(
				'core:post_name',
				self::NAME,
				'text',
				__( 'Slug', 'collections-dashboard' ),
				'post_name',
				array(
					'placement'      => 'aside',
					'shownByDefault' => false,
					'instructions'   => __( 'The last part of the web address. Empty means it is made from the title.', 'collections-dashboard' ),
				)
			);
		}
		if ( post_type_supports( $post_type, 'comments' ) ) {
			$fields[] = Field::describe(
				'core:comment_status',
				self::NAME,
				'true_false',
				__( 'Allow comments', 'collections-dashboard' ),
				'comment_status',
				array(
					'placement'      => 'aside',
					'shownByDefault' => false,
				)
			);
		}
		if ( 'post' === $post_type ) {
			$fields[] = Field::describe(
				'core:sticky',
				self::NAME,
				'true_false',
				__( 'Sticky', 'collections-dashboard' ),
				'_sticky',
				array(
					'placement'      => 'aside',
					'shownByDefault' => false,
					'instructions'   => __( 'Keeps it at the top of the blog.', 'collections-dashboard' ),
				)
			);
		}
		return $fields;
	}

	private static function status_field( int $post_id ): array {
		$status_choices     = array(
			array(
				'value' => 'publish',
				'label' => __( 'Visible', 'collections-dashboard' ),
			),
			array(
				'value' => 'draft',
				'label' => __( 'Hidden', 'collections-dashboard' ),
			),
		);
		$is_already_private = $post_id && 'private' === get_post_status( $post_id );
		if ( $is_already_private ) {
			$status_choices[] = array(
				'value' => 'private',
				'label' => __( 'Private: only for people who can edit it', 'collections-dashboard' ),
			);
		}
		return Field::describe( 'core:post_status', self::NAME, 'select', __( 'On the website', 'collections-dashboard' ), 'post_status', array( 'choices' => $status_choices ) );
	}

	private static function author_field( string $post_type ): array {
		$key_unique_across_collections = 'core:post_author:' . $post_type;
		return Field::describe(
			'core:post_author',
			self::NAME,
			'user',
			__( 'Author', 'collections-dashboard' ),
			'post_author',
			array(
				'key'            => $key_unique_across_collections,
				'placement'      => 'aside',
				'shownByDefault' => false,
				'roles'          => self::roles_that_can_write( $post_type ),
				'instructions'   => __( 'Who wrote it, as the website shows it. Empty means whoever made it.', 'collections-dashboard' ),
			)
		);
	}

	private static function roles_that_can_write( string $post_type ): array {
		$capability_to_write = get_post_type_object( $post_type )?->cap->edit_posts ?? 'edit_posts';
		$roles               = array();
		foreach ( wp_roles()->role_objects as $name => $role ) {
			if ( $role->has_cap( $capability_to_write ) ) {
				$roles[] = $name;
			}
		}
		return $roles;
	}

	private static function page_attributes_box_fields( string $post_type, int $post_id ): array {
		$fields = array();
		if ( is_post_type_hierarchical( $post_type ) ) {
			$key_unique_across_collections = 'core:post_parent:' . $post_type;
			$fields[]                      = Field::describe(
				'core:post_parent',
				self::NAME,
				'post_object',
				__( 'Parent', 'collections-dashboard' ),
				'post_parent',
				array(
					'key'       => $key_unique_across_collections,
					'placement' => 'aside',
					'postTypes' => array( $post_type ),
					'excluded'  => self::ids_that_cannot_be_its_parent( $post_type, $post_id ),
				)
			);
		}
		if ( post_type_supports( $post_type, 'page-attributes' ) ) {
			$fields[] = Field::describe(
				'core:menu_order',
				self::NAME,
				'number',
				__( 'Order', 'collections-dashboard' ),
				'menu_order',
				array(
					'placement'      => 'aside',
					'shownByDefault' => false,
					'instructions'   => __( 'Lower numbers come first where the website sorts by order.', 'collections-dashboard' ),
				)
			);
		}
		$templates = wp_get_theme()->get_page_templates( $post_id ? get_post( $post_id ) : null, $post_type );
		if ( $templates ) {
			$fields[] = Field::describe(
				'core:page_template',
				self::NAME,
				'select',
				__( 'Template', 'collections-dashboard' ),
				'page_template',
				array(
					'placement' => 'aside',
					'choices'   => Field::choices( array( 'default' => __( 'Default template', 'collections-dashboard' ) ) + $templates ),
				)
			);
		}
		return $fields;
	}

	private static function ids_that_cannot_be_its_parent( string $post_type, int $post_id ): array {
		if ( ! $post_id ) {
			return array();
		}
		$descendants = get_pages(
			array(
				'post_type'   => $post_type,
				'child_of'    => $post_id,
				'post_status' => array( 'publish', 'private', 'draft', 'pending', 'future' ),
			)
		);
		return array_merge( array( $post_id ), array_map( static fn( \WP_Post $descendant ) => $descendant->ID, $descendants ?: array() ) );
	}

	public function read( array $field, int|string $object_id ): mixed {
		$post_id = (int) $object_id;
		switch ( $field['name'] ) {
			case '_thumbnail_id':
				return get_post_thumbnail_id( $post_id ) ?: null;
			case '_sticky':
				return is_sticky( $post_id );
			case 'post_status':
				$wordpress_status = get_post_field( 'post_status', $post_id, 'raw' );
				return match ( $wordpress_status ) {
					'publish', 'future' => 'publish',
					'private' => 'private',
					default => 'draft',
				};
			case 'post_date':
				$publishes_immediately = self::EMPTY_DRAFT_DATE === get_post_field( 'post_date_gmt', $post_id, 'raw' );
				return $publishes_immediately ? null : get_post_field( 'post_date', $post_id, 'raw' );
			case 'post_parent':
				return (int) get_post_field( 'post_parent', $post_id, 'raw' ) ?: null;
			case 'post_author':
				return (int) get_post_field( 'post_author', $post_id, 'raw' ) ?: null;
			case 'menu_order':
				return (string) (int) get_post_field( 'menu_order', $post_id, 'raw' );
			case 'page_template':
				return get_page_template_slug( $post_id ) ?: 'default';
			case 'comment_status':
				return 'open' === get_post_field( 'comment_status', $post_id, 'raw' );
			case 'post_name':
				return urldecode( (string) get_post_field( 'post_name', $post_id, 'raw' ) );
		}
		return get_post_field( $field['name'], $post_id, 'raw' );
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		if ( '_thumbnail_id' === $field['name'] ) {
			$value ? set_post_thumbnail( (int) $object_id, (int) $value ) : delete_post_thumbnail( (int) $object_id );
		} elseif ( '_sticky' === $field['name'] ) {
			$value ? stick_post( (int) $object_id ) : unstick_post( (int) $object_id );
		}
	}

	public static function is_column( array $field ): bool {
		return self::NAME === $field['source'] && ! in_array( $field['name'], self::FIELDS_OUTSIDE_POST_COLUMNS, true );
	}

	public static function post_values( array $values_by_column ): array {
		foreach ( $values_by_column as $name => $value ) {
			$values_by_column[ $name ] = match ( $name ) {
				'comment_status' => $value ? 'open' : 'closed',
				'post_parent', 'menu_order', 'post_author' => (int) $value,
				default => $value ?? '',
			};
		}
		$author_left_empty = array_key_exists( 'post_author', $values_by_column ) && 0 === $values_by_column['post_author'];
		if ( $author_left_empty ) {
			unset( $values_by_column['post_author'] );
		}
		if ( array_key_exists( 'post_date', $values_by_column ) ) {
			$keeps_draft_date                  = '' !== $values_by_column['post_date'];
			$values_by_column['post_date_gmt'] = '' === $values_by_column['post_date'] ? self::EMPTY_DRAFT_DATE : get_gmt_from_date( $values_by_column['post_date'] );
			$values_by_column['edit_date']     = $keeps_draft_date;
		}
		return $values_by_column;
	}
}
