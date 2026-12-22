<?php

namespace CollectionsDashboard\Sources;

/**
 * The fields WordPress has itself: title, content, excerpt, featured image, whether an
 * entry is on the website and from when, and the settings of the editor's side panel:
 * parent, order, template, slug, comments and sticky.
 *
 * Most of them are columns of the post, saved together with wp_update_post() when a change
 * is published (see Entries\PublishChanges and post_values()). write() only stores the
 * ones that are not: the featured image and sticky.
 */
final class WordPressSource implements FieldSource {

	public const NAME = 'wordpress';

	/** Fields that are not columns of the post; their names start with an underscore. */
	private const NOT_COLUMNS = array( '_thumbnail_id', '_sticky' );

	/** The fields a list can be sorted by, with WP_Query's name for the column. */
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
		$fields[] = self::status( $post_id );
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
		array_push( $fields, ...self::page_attributes( $post_type, $post_id ) );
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

	/** Visible or hidden. Private only for an entry that is private already, so nobody makes one public by accident. */
	private static function status( int $post_id ): array {
		$choices = array(
			array(
				'value' => 'publish',
				'label' => __( 'Visible', 'collections-dashboard' ),
			),
			array(
				'value' => 'draft',
				'label' => __( 'Hidden', 'collections-dashboard' ),
			),
		);
		if ( $post_id && 'private' === get_post_status( $post_id ) ) {
			$choices[] = array(
				'value' => 'private',
				'label' => __( 'Private: only for people who can edit it', 'collections-dashboard' ),
			);
		}
		return Field::describe( 'core:post_status', self::NAME, 'select', __( 'On the website', 'collections-dashboard' ), 'post_status', array( 'choices' => $choices ) );
	}

	/** Parent, order and template: what the "Page attributes" box offers in WordPress. */
	private static function page_attributes( string $post_type, int $post_id ): array {
		$fields = array();
		if ( is_post_type_hierarchical( $post_type ) ) {
			$fields[] = Field::describe(
				'core:post_parent',
				self::NAME,
				'post_object',
				__( 'Parent', 'collections-dashboard' ),
				'post_parent',
				array(
					// Fields of every collection are looked up by key, so this one needs the collection in it.
					'key'       => 'core:post_parent:' . $post_type,
					'placement' => 'aside',
					'postTypes' => array( $post_type ),
					'excluded'  => self::self_and_below( $post_type, $post_id ),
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

	/** An entry cannot be its own parent, nor sit below one of its children. */
	private static function self_and_below( string $post_type, int $post_id ): array {
		if ( ! $post_id ) {
			return array();
		}
		$children = get_pages(
			array(
				'post_type'   => $post_type,
				'child_of'    => $post_id,
				'post_status' => array( 'publish', 'private', 'draft', 'pending', 'future' ),
			)
		);
		return array_merge( array( $post_id ), array_map( static fn( \WP_Post $child ) => $child->ID, $children ?: array() ) );
	}

	public function read( array $field, int|string $object_id ): mixed {
		$post_id = (int) $object_id;
		switch ( $field['name'] ) {
			case '_thumbnail_id':
				return get_post_thumbnail_id( $post_id ) ?: null;
			case '_sticky':
				return is_sticky( $post_id );
			case 'post_status':
				$status = get_post_field( 'post_status', $post_id, 'raw' );
				// Scheduled is visible with a date in the future; see the publish date.
				return match ( $status ) {
					'publish', 'future' => 'publish',
					'private' => 'private',
					default => 'draft',
				};
			case 'post_date':
				// A draft that never had a date set goes on the website "immediately", as WordPress calls it.
				return '0000-00-00 00:00:00' === get_post_field( 'post_date_gmt', $post_id, 'raw' ) ? null : get_post_field( 'post_date', $post_id, 'raw' );
			case 'post_parent':
				return (int) get_post_field( 'post_parent', $post_id, 'raw' ) ?: null;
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

	/** Whether a field of this source is a column of the post, saved with wp_update_post(). */
	public static function is_column( array $field ): bool {
		return self::NAME === $field['source'] && ! in_array( $field['name'], self::NOT_COLUMNS, true );
	}

	/**
	 * Values by column name, as wp_update_post() takes them.
	 *
	 * @param array<string, mixed> $values Clean values by column name.
	 */
	public static function post_values( array $values ): array {
		foreach ( $values as $name => $value ) {
			$values[ $name ] = match ( $name ) {
				'comment_status' => $value ? 'open' : 'closed',
				'post_parent', 'menu_order' => (int) $value,
				default => $value ?? '',
			};
		}
		if ( array_key_exists( 'post_date', $values ) ) {
			// Without edit_date, WordPress keeps the date of a draft empty.
			$values['post_date_gmt'] = '' === $values['post_date'] ? '0000-00-00 00:00:00' : get_gmt_from_date( $values['post_date'] );
			$values['edit_date']     = '' !== $values['post_date'];
		}
		return $values;
	}
}
