<?php

namespace WordPressCollections;

/**
 * Finds out what content a site has: its post types and options pages, and for each
 * of them the WordPress fields, taxonomies, ACF fields and loose meta fields in use.
 */
final class FieldDetector {

	private const SUPPORTED_ACF_TYPES = array(
		'text', 'textarea', 'number', 'range', 'email', 'url', 'password', 'image', 'file', 'gallery', 'wysiwyg',
		'oembed', 'select', 'checkbox', 'radio', 'button_group', 'true_false', 'link', 'post_object', 'page_link',
		'relationship', 'taxonomy', 'user', 'date_picker', 'date_time_picker', 'time_picker', 'color_picker',
		'repeater', 'flexible_content', 'group',
	);

	private const LIST_PREFERENCE = array(
		'select'           => 0,
		'radio'            => 0,
		'button_group'     => 0,
		'number'           => 1,
		'range'            => 1,
		'date_picker'      => 1,
		'date_time_picker' => 1,
		'terms'            => 2,
		'post_object'      => 3,
		'relationship'     => 3,
		'user'             => 3,
		'true_false'       => 4,
		'email'            => 5,
		'text'             => 5,
	);

	private const LISTABLE_TYPES = array(
		'select', 'radio', 'button_group', 'checkbox', 'number', 'range', 'date_picker', 'date_time_picker', 'time_picker',
		'terms', 'taxonomy', 'post_object', 'page_link', 'relationship', 'user', 'true_false', 'email', 'text', 'url', 'color_picker',
	);

	private const SORTABLE_TYPES = array( 'select', 'radio', 'button_group', 'number', 'range', 'date_picker', 'date_time_picker', 'text', 'email', 'true_false' );

	private const FILTERABLE_TYPES = array( 'select', 'radio', 'button_group', 'true_false', 'terms' );

	private const LIST_COLUMNS = 5;

	private array $field_cache = array();
	private array $meta_cache  = array();

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		// The caches last one request, but a request can add meta keys after reading fields:
		// a REST batch, an ability that creates an entry, or a test.
		foreach ( array( 'added_post_meta', 'deleted_post_meta' ) as $hook ) {
			add_action( $hook, array( $this, 'forget' ) );
		}
	}

	/** Drops what was detected so far, so the next call looks again. */
	public function forget(): void {
		$this->field_cache = array();
		$this->meta_cache  = array();
	}

	public static function has_acf(): bool {
		return function_exists( 'acf_get_field_groups' );
	}

	/** @return array<string, \WP_Post_Type> */
	public function post_types(): array {
		$ignored    = array( 'attachment', 'product_variation', 'shop_order', 'shop_coupon', 'shop_order_refund', 'elementor_library', 'e-landing-page', 'e-floating-buttons' );
		$post_types = array_filter(
			get_post_types( array( 'show_ui' => true ), 'objects' ),
			static fn( \WP_Post_Type $post_type ) => ! in_array( $post_type->name, $ignored, true )
				&& ! preg_match( '/^(wp_|acf-|scf-|elementor_|wpcf7_|wpforms|oembed_cache|user_request)/', $post_type->name )
		);
		/** Lets a site add or remove post types. */
		return apply_filters( 'wpcollections_post_types', $post_types );
	}

	/** Whether a collection is on: the Setup choice, else its default. Options pages are on by default. */
	public function is_enabled( string $collection ): bool {
		$object = get_post_type_object( $collection );
		return $this->settings->is_enabled( $collection, $object ? $this->enabled_by_default( $object ) : true );
	}

	/**
	 * Post types with pages on the website are on until an admin turns them off.
	 * Internal ones (orders, form entries, logs) wait in Setup until an admin turns them on.
	 */
	public function enabled_by_default( \WP_Post_Type $post_type ): bool {
		/** Lets a site choose which collections are on before anyone saves Setup. */
		return (bool) apply_filters( 'wpcollections_enabled_by_default', is_post_type_viewable( $post_type ), $post_type );
	}

	/** @return array<int, array<string, mixed>> */
	public function collections( bool $include_disabled = false ): array {
		$collections = array();
		foreach ( $this->post_types() as $post_type ) {
			$enabled = $this->is_enabled( $post_type->name );
			if ( ! $enabled && ! $include_disabled ) {
				continue;
			}
			$counts        = (array) wp_count_posts( $post_type->name );
			$collections[] = array(
				'name'     => $post_type->name,
				'label'    => $post_type->labels->name,
				'singular' => $post_type->labels->singular_name,
				'enabled'  => $enabled,
				'count'    => array_sum( array_intersect_key( array_map( 'intval', $counts ), array_flip( Entries::STATUSES ) ) ),
			);
		}
		$built_in = array( 'page', 'post' );
		usort(
			$collections,
			static fn( $first, $second ) => array( in_array( $first['name'], $built_in, true ), $first['label'] ) <=> array( in_array( $second['name'], $built_in, true ), $second['label'] )
		);
		return $collections;
	}

	/** ACF options pages that hold fields. */
	public function singles( bool $include_disabled = false ): array {
		if ( ! function_exists( 'acf_get_options_pages' ) ) {
			return array();
		}
		$singles = array();
		foreach ( acf_get_options_pages() ?: array() as $page ) {
			$slug    = $page['menu_slug'];
			$enabled = $this->settings->is_enabled( 'options:' . $slug );
			if ( ( ! $enabled && ! $include_disabled ) || ! acf_get_field_groups( array( 'options_page' => $slug ) ) ) {
				continue;
			}
			$singles[] = array(
				'name'    => $slug,
				'label'   => $page['page_title'],
				'enabled' => $enabled,
				'postId'     => $page['post_id'],
				'capability' => $page['capability'] ?? 'edit_posts',
			);
		}
		return $singles;
	}

	public function single( string $slug ): ?array {
		foreach ( $this->singles() as $single ) {
			if ( $single['name'] === $slug ) {
				return $single;
			}
		}
		return null;
	}

	/**
	 * An ACF image or file field's limits: width and height in pixels, size in bytes.
	 * ACF keeps sizes in megabytes. Limits that are not set are left out.
	 *
	 * @return array<string, int>
	 */
	public static function media_limits( array $acf_field ): array {
		$limits = array(
			'minWidth'  => (int) ( $acf_field['min_width'] ?? 0 ),
			'minHeight' => (int) ( $acf_field['min_height'] ?? 0 ),
			'maxWidth'  => (int) ( $acf_field['max_width'] ?? 0 ),
			'maxHeight' => (int) ( $acf_field['max_height'] ?? 0 ),
			'minSize'   => (int) round( (float) ( $acf_field['min_size'] ?? 0 ) * MB_IN_BYTES ),
			'maxSize'   => (int) round( (float) ( $acf_field['max_size'] ?? 0 ) * MB_IN_BYTES ),
		);
		return array_filter( $limits, static fn( int $limit ) => $limit > 0 );
	}

	public function single_fields( string $slug ): array {
		$fields = array();
		foreach ( acf_get_field_groups( array( 'options_page' => $slug ) ) as $group ) {
			array_push( $fields, ...$this->group_fields( $group ) );
		}
		return $this->with_visibility( 'options:' . $slug, $fields );
	}

	/**
	 * Every field of a collection. With an entry, only the ACF groups that apply to
	 * that one entry are included, the same way the WordPress editor decides it.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function fields( string $post_type, int $post_id = 0 ): array {
		$cache_key = $post_type . ':' . $post_id;
		if ( isset( $this->field_cache[ $cache_key ] ) ) {
			return $this->field_cache[ $cache_key ];
		}

		$groups = array();
		if ( self::has_acf() ) {
			$groups = $post_id
				? acf_get_field_groups(
					array(
						'post_id'   => $post_id,
						'post_type' => $post_type,
					)
				)
				: $this->groups_for_post_type( $post_type );
		}
		$hidden_by_acf = $groups && is_array( $groups[0]['hide_on_screen'] ?? null ) ? $groups[0]['hide_on_screen'] : array();

		$fields = array_merge( $this->wordpress_fields( $post_type, $hidden_by_acf ), $this->taxonomy_fields( $post_type ) );
		foreach ( $groups as $group ) {
			array_push( $fields, ...$this->group_fields( $group ) );
		}
		array_push( $fields, ...$this->meta_fields( $post_type ) );

		/**
		 * Lets a plugin add, remove or change the fields of a collection. A field with a
		 * source of its own is read and written through `wpcollections_read_value` and
		 * `wpcollections_write_value`.
		 */
		$fields = (array) apply_filters( 'wpcollections_fields', $fields, $post_type, $post_id );

		$this->field_cache[ $cache_key ] = $this->with_visibility( $post_type, $fields );
		return $this->field_cache[ $cache_key ];
	}

	private function wordpress_fields( string $post_type, array $hidden_by_acf ): array {
		$fields = array();
		if ( post_type_supports( $post_type, 'title' ) ) {
			$fields[] = $this->field( 'core:post_title', 'wordpress', 'text', __( 'Title', 'wordpress-collections' ), 'post_title', array( 'required' => true ) );
		}
		if ( post_type_supports( $post_type, 'editor' ) ) {
			$fields[] = $this->field( 'core:post_content', 'wordpress', 'wysiwyg', __( 'Content', 'wordpress-collections' ), 'post_content', array( 'shownByDefault' => ! in_array( 'the_content', $hidden_by_acf, true ) ) );
		}
		if ( post_type_supports( $post_type, 'excerpt' ) ) {
			$fields[] = $this->field( 'core:post_excerpt', 'wordpress', 'textarea', __( 'Excerpt', 'wordpress-collections' ), 'post_excerpt', array( 'shownByDefault' => ! in_array( 'excerpt', $hidden_by_acf, true ) ) );
		}
		if ( post_type_supports( $post_type, 'thumbnail' ) ) {
			$fields[] = $this->field( 'core:featured_image', 'wordpress', 'image', __( 'Featured image', 'wordpress-collections' ), '_thumbnail_id', array( 'shownByDefault' => ! in_array( 'featured_image', $hidden_by_acf, true ) ) );
		}
		$fields[] = $this->field(
			'core:post_status',
			'wordpress',
			'select',
			__( 'On the website', 'wordpress-collections' ),
			'post_status',
			array(
				'choices' => array(
					array(
						'value' => 'publish',
						'label' => __( 'Visible', 'wordpress-collections' ),
					),
					array(
						'value' => 'draft',
						'label' => __( 'Hidden', 'wordpress-collections' ),
					),
				),
			)
		);
		return $fields;
	}

	private function taxonomy_fields( string $post_type ): array {
		$fields = array();
		foreach ( get_object_taxonomies( $post_type, 'objects' ) as $taxonomy ) {
			if ( ! $taxonomy->show_ui || 'post_format' === $taxonomy->name ) {
				continue;
			}
			$fields[] = $this->field(
				'taxonomy:' . $taxonomy->name,
				'taxonomy',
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

	private function groups_for_post_type( string $post_type ): array {
		return array_values(
			array_filter(
				acf_get_field_groups(),
				fn( array $group ) => ! empty( $group['active'] ) && $this->group_can_apply( $group, $post_type )
			)
		);
	}

	private function group_can_apply( array $group, string $post_type ): bool {
		foreach ( (array) ( $group['location'] ?? array() ) as $rules ) {
			$about_entries = false;
			$applies       = true;
			foreach ( (array) $rules as $rule ) {
				$is      = '!=' !== ( $rule['operator'] ?? '==' );
				$value   = (string) ( $rule['value'] ?? '' );
				$matches = match ( $rule['param'] ?? '' ) {
					'post_type' => $is === ( 'all' === $value || $value === $post_type ),
					'page', 'page_type', 'page_parent', 'page_template' => 'page' === $post_type,
					'post' => ! $is || get_post_type( (int) $value ) === $post_type,
					'post_template', 'post_status' => true,
					'post_format' => post_type_supports( $post_type, 'post-formats' ),
					'post_category' => is_object_in_taxonomy( $post_type, 'category' ),
					'post_taxonomy' => is_object_in_taxonomy( $post_type, strtok( $value, ':' ) ),
					'current_user', 'current_user_role' => null,
					default => false,
				};
				if ( null === $matches ) {
					continue;
				}
				$about_entries = true;
				$applies       = $applies && $matches;
			}
			if ( $about_entries && $applies ) {
				return true;
			}
		}
		return false;
	}

	private function group_fields( array $group ): array {
		$section = '';
		$fields  = array();
		foreach ( acf_get_fields( $group ) ?: array() as $acf_field ) {
			if ( in_array( $acf_field['type'], array( 'tab', 'accordion' ), true ) ) {
				$section = empty( $acf_field['endpoint'] ) ? $acf_field['label'] : '';
				continue;
			}
			if ( in_array( $acf_field['type'], array( 'message', 'separator' ), true ) ) {
				continue;
			}
			$field = $this->describe_acf_field( $acf_field );
			// A field from a seamless clone only exists inside that clone, so it is read and saved through it.
			if ( ! empty( $acf_field['_clone'] ) ) {
				$field['cloneOf'] = $acf_field['_clone'];
			}
			$field['id']      = 'acf:' . $acf_field['key'];
			$field['source']  = 'acf';
			$field['group']   = $group['title'];
			$field['section'] = $section;
			$fields[]         = $field;
		}
		return $fields;
	}

	public function describe_acf_field( array $acf_field ): array {
		$type = $acf_field['type'];
		// A clone shown as a group is read and saved by ACF just like a group. (Seamless clones are already replaced by their fields.)
		if ( 'clone' === $type && 'group' === ( $acf_field['display'] ?? '' ) && ! empty( $acf_field['sub_fields'] ) ) {
			$type = 'group';
		}
		$field = array(
			'key'            => $acf_field['key'],
			'name'           => $acf_field['name'],
			'label'          => '' !== (string) $acf_field['label'] ? $acf_field['label'] : $acf_field['name'],
			'type'           => $type,
			'instructions'   => wp_strip_all_tags( $acf_field['instructions'] ?? '' ),
			'required'       => ! empty( $acf_field['required'] ),
			'supported'      => in_array( $type, self::SUPPORTED_ACF_TYPES, true ) && (bool) acf_get_field_type( $type ),
			'shownByDefault' => true,
			'conditions'     => is_array( $acf_field['conditional_logic'] ?? null ) ? array_values( $acf_field['conditional_logic'] ) : array(),
		);

		foreach ( array( 'min', 'max', 'step', 'prepend', 'append', 'placeholder', 'default_value' ) as $setting ) {
			if ( isset( $acf_field[ $setting ] ) && '' !== $acf_field[ $setting ] && ! is_array( $acf_field[ $setting ] ) ) {
				$field[ $setting ] = $acf_field[ $setting ];
			}
		}
		if ( 'checkbox' === $type && ! empty( $acf_field['default_value'] ) ) {
			$field['default_value'] = (array) $acf_field['default_value'];
		}
		if ( is_array( $acf_field['choices'] ?? null ) ) {
			$field['choices']       = $this->choices( $acf_field['choices'] );
			$field['allowCustom']   = ! empty( $acf_field['allow_custom'] ) || ! empty( $acf_field['other_choice'] ) || ! empty( $acf_field['create_options'] );
			$field['allowNothing']  = ! empty( $acf_field['allow_null'] );
		}
		$field['multiple'] = match ( $type ) {
			'checkbox', 'relationship', 'gallery' => true,
			'taxonomy' => in_array( $acf_field['field_type'] ?? '', array( 'checkbox', 'multi_select' ), true ),
			default => ! empty( $acf_field['multiple'] ),
		};
		if ( 'taxonomy' === $type ) {
			$field['taxonomy'] = $acf_field['taxonomy'];
		}
		if ( 'user' === $type ) {
			$field['roles'] = array_values( array_filter( (array) ( $acf_field['role'] ?? array() ) ) );
		}
		if ( 'page_link' === $type ) {
			$field['allowArchives'] = ! empty( $acf_field['allow_archives'] );
		}
		if ( in_array( $type, array( 'post_object', 'relationship', 'page_link' ), true ) ) {
			$post_types         = array_filter( (array) ( $acf_field['post_type'] ?? array() ) );
			$field['postTypes'] = array_values( $post_types ?: array_diff( get_post_types( array( 'public' => true ) ), array( 'attachment' ) ) );
		}
		if ( in_array( $type, array( 'image', 'gallery', 'file' ), true ) ) {
			$field['mimeTypes'] = (string) ( $acf_field['mime_types'] ?? '' );
			$field['limits']    = self::media_limits( $acf_field );
		}
		if ( ! empty( $acf_field['sub_fields'] ) ) {
			$field['subFields'] = $this->describe_sub_fields( $acf_field['sub_fields'] );
			$field['buttonLabel'] = (string) ( $acf_field['button_label'] ?? '' );
		}
		if ( 'flexible_content' === $type ) {
			$field['buttonLabel'] = (string) ( $acf_field['button_label'] ?? '' );
			$field['layouts']     = array_values(
				array_map(
					fn( array $layout ) => array(
						'name'      => $layout['name'],
						'label'     => $layout['label'],
						'subFields' => $this->describe_sub_fields( $layout['sub_fields'] ?? array() ),
					),
					$acf_field['layouts'] ?? array()
				)
			);
		}
		return $field;
	}

	private function describe_sub_fields( array $sub_fields ): array {
		$described = array();
		foreach ( $sub_fields as $sub_field ) {
			if ( ! in_array( $sub_field['type'], array( 'tab', 'accordion', 'message', 'separator' ), true ) ) {
				$described[] = $this->describe_acf_field( $sub_field );
			}
		}
		return $described;
	}

	private function choices( array $choices ): array {
		$list = array();
		foreach ( $choices as $value => $label ) {
			if ( is_array( $label ) ) {
				array_push( $list, ...$this->choices( $label ) );
				continue;
			}
			$list[] = array(
				'value' => (string) $value,
				'label' => wp_strip_all_tags( (string) $label ),
			);
		}
		return $list;
	}

	/**
	 * Meta fields that exist in the database, or are registered in code, and that
	 * no ACF field looks after.
	 */
	private function meta_fields( string $post_type ): array {
		$fields = array();
		foreach ( $this->detect_meta( $post_type ) as $meta_key => $detected ) {
			$fields[] = $this->field(
				'meta:' . $meta_key,
				'meta',
				$detected['type'],
				$detected['label'],
				$meta_key,
				array(
					'supported'      => 'structured' !== $detected['type'],
					'shownByDefault' => 'structured' !== $detected['type'] && ( $detected['inRest'] || ! is_protected_meta( $meta_key, 'post' ) ),
					'storageFormat'  => $detected['format'] ?? '',
					'instructions'   => $detected['description'],
				) + array_intersect_key( $detected, array_flip( array( 'choices', 'default_value' ) ) )
			);
		}
		return $fields;
	}

	private function detect_meta( string $post_type ): array {
		if ( isset( $this->meta_cache[ $post_type ] ) ) {
			return $this->meta_cache[ $post_type ];
		}
		global $wpdb;
		$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT meta.meta_key AS meta_key, COUNT(*) AS total, COUNT(DISTINCT meta.post_id) AS entries
				FROM {$wpdb->postmeta} AS meta INNER JOIN {$wpdb->posts} AS posts ON posts.ID = meta.post_id
				WHERE posts.post_type = %s AND posts.post_status NOT IN ('auto-draft', 'trash', 'inherit')
				GROUP BY meta.meta_key ORDER BY meta.meta_key LIMIT 1000",
				$post_type
			)
		);
		$registered = array_merge( get_registered_meta_keys( 'post' ), get_registered_meta_keys( 'post', $post_type ) );
		$in_use     = array();
		foreach ( $rows as $row ) {
			$in_use[ (string) $row->meta_key ] = (int) $row->total > (int) $row->entries;
		}
		foreach ( $registered as $meta_key => $arguments ) {
			$in_use[ $meta_key ] = ( $in_use[ $meta_key ] ?? false ) || empty( $arguments['single'] );
		}

		$ignored  = '/^(_edit_|_wp_|_thumbnail_id$|_wpcollections_|_oembed_|_encloseme$|_pingme$|_elementor|_menu_item|_acf|_scf|_customize|footnotes$|_yoast_|_rank_math|rank_math_|_aioseo|_jetpack|_wpas_|_et_|_wpb_|_dp_|_layout_meta)/';
		$detected = array();
		foreach ( $in_use as $meta_key => $has_several_rows ) {
			$meta_key = (string) $meta_key;
			if ( '' === $meta_key || preg_match( $ignored, $meta_key ) || str_ends_with( $meta_key, '_layout_meta' ) ) {
				continue;
			}
			if ( $this->belongs_to_acf( $post_type, $meta_key, $in_use ) ) {
				continue;
			}
			$detected[ $meta_key ] = $has_several_rows
				? array( 'type' => 'structured' )
				: $this->guess_meta_type( $registered[ $meta_key ]['type'] ?? '', $this->sample_values( $post_type, $meta_key ) );
			$detected[ $meta_key ]['label'] = ! empty( $registered[ $meta_key ]['label'] )
				? $registered[ $meta_key ]['label']
				: ucfirst( trim( str_replace( array( '_', '-' ), ' ', $meta_key ) ) );
			$detected[ $meta_key ] = array_merge( $detected[ $meta_key ], $this->registered_details( $registered[ $meta_key ] ?? array(), $detected[ $meta_key ]['type'] ) );
		}
		$this->meta_cache[ $post_type ] = $detected;
		return $detected;
	}

	/**
	 * What register_post_meta() tells about a key: its description, default and,
	 * through its REST schema, the values it allows.
	 */
	private function registered_details( array $arguments, string $type ): array {
		$schema  = is_array( $arguments['show_in_rest'] ?? null ) ? (array) ( $arguments['show_in_rest']['schema'] ?? array() ) : array();
		$details = array(
			'description' => wp_strip_all_tags( (string) ( $arguments['description'] ?? '' ) ),
			'inRest'      => ! empty( $arguments['show_in_rest'] ),
		);
		if ( 'structured' === $type ) {
			return $details;
		}
		if ( ! empty( $schema['enum'] ) && is_array( $schema['enum'] ) ) {
			$details['type']    = 'select';
			$details['choices'] = $this->choices( array_combine( array_map( 'strval', $schema['enum'] ), array_map( 'strval', $schema['enum'] ) ) );
		}
		if ( isset( $arguments['default'] ) && is_scalar( $arguments['default'] ) ) {
			$details['default_value'] = $arguments['default'];
		}
		return $details;
	}

	/** ACF keeps a "_name" row with the field key next to every "name" row. */
	private function belongs_to_acf( string $post_type, string $meta_key, array $in_use ): bool {
		if ( ! self::has_acf() ) {
			return false;
		}
		if ( str_starts_with( $meta_key, '_' ) && isset( $in_use[ substr( $meta_key, 1 ) ] ) ) {
			foreach ( $this->sample_values( $post_type, $meta_key ) as $value ) {
				if ( preg_match( '/^field_[\w-]+$/', $value ) ) {
					return true;
				}
			}
		}
		// Rows of a repeater are called "name_0_sub_name". Without ACF Pro their own fields are unknown.
		if ( preg_match( '/^_?(.+?)_\d+_/', $meta_key, $row ) && isset( $in_use[ '_' . $row[1] ] ) && $this->belongs_to_acf( $post_type, $row[1], $in_use ) ) {
			return true;
		}
		if ( isset( $in_use[ '_' . $meta_key ] ) ) {
			foreach ( $this->sample_values( $post_type, '_' . $meta_key ) as $value ) {
				if ( str_starts_with( $value, 'field_' ) && acf_get_field( strtok( $value, ' ' ) ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/** @return string[] */
	private function sample_values( string $post_type, string $meta_key ): array {
		global $wpdb;
		return array_map(
			'strval',
			$wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->prepare(
					"SELECT DISTINCT meta.meta_value FROM {$wpdb->postmeta} AS meta INNER JOIN {$wpdb->posts} AS posts ON posts.ID = meta.post_id
					WHERE posts.post_type = %s AND meta.meta_key = %s AND meta.meta_value <> '' LIMIT 30",
					$post_type,
					$meta_key
				)
			)
		);
	}

	/** @param string[] $samples */
	private function guess_meta_type( string $registered_type, array $samples ): array {
		$all = static function ( callable $test ) use ( $samples ): bool {
			foreach ( $samples as $sample ) {
				if ( ! $test( $sample ) ) {
					return false;
				}
			}
			return (bool) $samples;
		};
		if ( in_array( $registered_type, array( 'array', 'object' ), true ) ) {
			return array( 'type' => 'structured' );
		}
		foreach ( $samples as $sample ) {
			if ( is_serialized( $sample ) || ( preg_match( '/^[\[{]/', $sample ) && is_array( json_decode( $sample, true ) ) ) ) {
				return array( 'type' => 'structured' );
			}
		}
		if ( 'boolean' === $registered_type || $all( static fn( $sample ) => '0' === $sample || '1' === $sample ) ) {
			return array( 'type' => 'true_false' );
		}
		if ( in_array( $registered_type, array( 'integer', 'number' ), true ) ) {
			return array( 'type' => 'number' );
		}
		if ( $all( static fn( $sample ) => (bool) preg_match( '/^\d{4}-(0\d|1[0-2])-([0-2]\d|3[01])$/', $sample ) ) ) {
			return array(
				'type'   => 'date_picker',
				'format' => 'Y-m-d',
			);
		}
		if ( $all( static fn( $sample ) => (bool) preg_match( '/^(19|20)\d{2}(0\d|1[0-2])([0-2]\d|3[01])$/', $sample ) ) ) {
			return array(
				'type'   => 'date_picker',
				'format' => 'Ymd',
			);
		}
		if ( $all( static fn( $sample ) => (bool) preg_match( '/^-?(0|[1-9]\d{0,14})(\.\d+)?$/', $sample ) ) ) {
			return array( 'type' => 'number' );
		}
		if ( $all( static fn( $sample ) => (bool) is_email( $sample ) ) ) {
			return array( 'type' => 'email' );
		}
		if ( $all( static fn( $sample ) => (bool) preg_match( '#^https?://\S+$#', $sample ) ) ) {
			return array( 'type' => 'url' );
		}
		foreach ( $samples as $sample ) {
			if ( strlen( $sample ) > 120 || str_contains( $sample, "\n" ) || preg_match( '/<[a-z][^>]*>/i', $sample ) ) {
				return array( 'type' => 'textarea' );
			}
		}
		return array( 'type' => 'text' );
	}

	private function field( string $id, string $source, string $type, string $label, string $name, array $extra = array() ): array {
		return array_merge(
			array(
				'id'             => $id,
				'key'            => $id,
				'source'         => $source,
				'type'           => $type,
				'label'          => $label,
				'name'           => $name,
				'group'          => '',
				'section'        => '',
				'instructions'   => '',
				'required'       => false,
				'supported'      => true,
				'shownByDefault' => true,
				'multiple'       => false,
				'conditions'     => array(),
			),
			$extra
		);
	}

	private function with_visibility( string $collection, array $fields ): array {
		$candidates = array();
		foreach ( $fields as $index => $field ) {
			// A field may set its own listPreference; null keeps it out of the default columns.
			$preference = array_key_exists( 'listPreference', $field ) ? $field['listPreference'] : ( self::LIST_PREFERENCE[ $field['type'] ] ?? null );
			if ( null !== $preference && $field['supported'] && $field['shownByDefault'] && 'wordpress' !== $field['source'] ) {
				$candidates[ $field['id'] ] = array( $preference + ( $field['conditions'] ? 10 : 0 ), $index );
			}
		}
		asort( $candidates );
		$default_columns = array_slice( array_keys( $candidates ), 0, self::LIST_COLUMNS );

		foreach ( $fields as &$field ) {
			$can_be_listed   = in_array( $field['type'], self::LISTABLE_TYPES, true ) && ! in_array( $field['id'], array( 'core:post_title', 'core:post_status' ), true );
			$visibility      = $this->settings->field_visibility( $collection, $field['id'], $field['shownByDefault'], in_array( $field['id'], $default_columns, true ) );
			$field['inForm'] = $visibility['form'] || 'core:post_title' === $field['id'];
			$field['inList'] = $can_be_listed && $visibility['list'];
			$field['listable']   = $can_be_listed;
			$field['sortable']   = in_array( $field['type'], self::SORTABLE_TYPES, true ) && ! $field['multiple'];
			$field['filterable'] = in_array( $field['type'], self::FILTERABLE_TYPES, true ) && ( 'terms' === $field['type'] || ! $field['multiple'] );
			unset( $field['shownByDefault'], $field['listPreference'] );
		}
		return $fields;
	}
}
