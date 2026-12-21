<?php

namespace WordPressCollections\Sources;

/**
 * Advanced Custom Fields (or Secure Custom Fields): the field groups that apply to a post
 * type or entry, and the options pages ("singles") with theirs. Values are read and
 * written through ACF, so its own formatting and hooks still run.
 */
final class AcfSource implements FieldSource {

	public const NAME = 'acf';

	private const SUPPORTED_TYPES = array(
		'text', 'textarea', 'number', 'range', 'email', 'url', 'password', 'image', 'file', 'gallery', 'wysiwyg',
		'oembed', 'select', 'checkbox', 'radio', 'button_group', 'true_false', 'link', 'post_object', 'page_link',
		'relationship', 'taxonomy', 'user', 'date_picker', 'date_time_picker', 'time_picker', 'color_picker',
		'repeater', 'flexible_content', 'group',
	);

	public function name(): string {
		return self::NAME;
	}

	public static function is_active(): bool {
		return function_exists( 'acf_get_field_groups' );
	}

	/** With an entry, only the groups that apply to that one entry, the way the WordPress editor decides it. */
	public function fields( string $post_type, int $post_id = 0 ): array {
		$fields = array();
		foreach ( $this->groups( $post_type, $post_id ) as $group ) {
			array_push( $fields, ...$this->group_fields( $group ) );
		}
		return $fields;
	}

	/**
	 * What the first field group hides on the edit screen, such as "the_content" or "excerpt",
	 * as ACF's "Hide on screen" setting does in WordPress.
	 *
	 * @return string[]
	 */
	public function hidden_on_screen( string $post_type, int $post_id = 0 ): array {
		$groups = $this->groups( $post_type, $post_id );
		return $groups && is_array( $groups[0]['hide_on_screen'] ?? null ) ? $groups[0]['hide_on_screen'] : array();
	}

	private function groups( string $post_type, int $post_id ): array {
		if ( ! self::is_active() ) {
			return array();
		}
		return $post_id
			? acf_get_field_groups(
				array(
					'post_id'   => $post_id,
					'post_type' => $post_type,
				)
			)
			: $this->groups_for_post_type( $post_type );
	}

	/**
	 * Options pages that hold fields, whether they are on in Setup or not.
	 *
	 * @return array<int, array{name: string, label: string, postId: string, capability: string}>
	 */
	public function options_pages(): array {
		if ( ! function_exists( 'acf_get_options_pages' ) ) {
			return array();
		}
		$pages = array();
		foreach ( acf_get_options_pages() ?: array() as $page ) {
			if ( ! acf_get_field_groups( array( 'options_page' => $page['menu_slug'] ) ) ) {
				continue;
			}
			$pages[] = array(
				'name'       => $page['menu_slug'],
				'label'      => $page['page_title'],
				'postId'     => $page['post_id'],
				'capability' => $page['capability'] ?? 'edit_posts',
			);
		}
		return $pages;
	}

	public function options_page_fields( string $slug ): array {
		$fields = array();
		foreach ( acf_get_field_groups( array( 'options_page' => $slug ) ) as $group ) {
			array_push( $fields, ...$this->group_fields( $group ) );
		}
		return $fields;
	}

	public function read( array $field, int|string $object_id ): mixed {
		return empty( $field['cloneOf'] )
			? acf_get_value( $object_id, acf_get_field( $field['key'] ) )
			: ( acf_get_value( $object_id, acf_get_field( $field['cloneOf'] ) )[ $field['key'] ] ?? null );
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		$stored = self::for_storage( $field, $value );
		if ( empty( $field['cloneOf'] ) ) {
			$acf_field = acf_get_field( $field['key'] );
			// A paginated repeater treats what it gets as one page of edits once acf/save_post
			// has run in this request (publishing several entries at once). This app always
			// sends every row, so save it as a whole list.
			$acf_field['pagination'] = 0;
			acf_update_value( wp_slash( $stored ), acf_get_valid_post_id( $object_id ), $acf_field );
		} else {
			// The clone saves only the fields it is given.
			update_field( $field['cloneOf'], wp_slash( array( $field['key'] => $stored ) ), $object_id );
		}
	}

	/** ACF's own settings for a field, also for one that comes from a seamless clone. */
	public static function settings_of( array $field ): array|false {
		if ( empty( $field['cloneOf'] ) ) {
			return acf_get_field( $field['key'] );
		}
		foreach ( acf_get_field( $field['cloneOf'] )['sub_fields'] ?? array() as $sub_field ) {
			if ( $sub_field['key'] === $field['key'] ) {
				return $sub_field;
			}
		}
		return false;
	}

	/** The app's value in the shape ACF stores: 1 or 0 for switches, rows keyed by field key. */
	private static function for_storage( array $field, mixed $value ): mixed {
		$for_row = static function ( array $sub_fields, array $row ): array {
			foreach ( $sub_fields as $sub_field ) {
				$row[ $sub_field['key'] ] = self::for_storage( $sub_field, $row[ $sub_field['key'] ] ?? null );
			}
			return $row;
		};
		$layout_fields = static function ( string $name ) use ( $field ): array {
			foreach ( $field['layouts'] ?? array() as $layout ) {
				if ( $layout['name'] === $name ) {
					return $layout['subFields'];
				}
			}
			return array();
		};
		if ( null === $value ) {
			return '';
		}
		return match ( $field['type'] ) {
			'true_false' => $value ? 1 : 0,
			'group' => $for_row( $field['subFields'] ?? array(), $value ),
			'repeater' => array_map( static fn( array $row ) => $for_row( $field['subFields'] ?? array(), $row ), $value ),
			'flexible_content' => array_map( static fn( array $row ) => $for_row( $layout_fields( $row['acf_fc_layout'] ), $row ), $value ),
			default => $value,
		};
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
			$field['source']  = self::NAME;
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
			'supported'      => in_array( $type, self::SUPPORTED_TYPES, true ) && (bool) acf_get_field_type( $type ),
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
			$field['choices']       = Field::choices( $acf_field['choices'] );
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
}
