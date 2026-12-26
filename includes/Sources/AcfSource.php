<?php

namespace CollectionsDashboard\Sources;

use CollectionsDashboard\Conditions;
use CollectionsDashboard\FieldTypes\FieldTypes;

/**
 * Advanced Custom Fields (or Secure Custom Fields): the field groups that apply to a post
 * type or entry, and the options pages ("singles") with theirs. Values are read and
 * written through ACF, so its own formatting and hooks still run.
 */
final class AcfSource implements FieldSource {

	public const NAME = 'acf';

	/** The app edits an ACF field when it has a type for it. */
	private FieldTypes $types;

	public function __construct( ?FieldTypes $types = null ) {
		$this->types = $types ?? FieldTypes::built_in();
	}

	public function name(): string {
		return self::NAME;
	}

	public function label(): string {
		return 'ACF';
	}

	public static function is_active(): bool {
		return function_exists( 'acf_get_field_groups' );
	}

	/**
	 * The fields of every group that can apply. A group that only applies with some categories
	 * or terms gets that as a condition on the taxonomy field, so the form shows it as soon as
	 * someone picks one, also before saving and on a new entry. With an entry, ACF decides its
	 * other rules, such as the template, the way the WordPress editor does.
	 */
	public function fields( string $post_type, int $post_id = 0 ): array {
		if ( ! self::is_active() ) {
			return array();
		}
		$fields = array();
		foreach ( acf_get_field_groups() as $group ) {
			$location = empty( $group['active'] ) ? null : $this->location( $group, $post_type, $post_id );
			if ( null === $location ) {
				continue;
			}
			$where = $this->where( $group, $post_type );
			foreach ( $this->group_fields( $group ) as $field ) {
				$field['conditions'] = Conditions::all_of( $location, $field['conditions'] );
				$field['groupWhere'] = $where;
				$fields[]            = $field;
			}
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

	/** The rules that ACF's term rules become: about the form's taxonomy fields. */
	private const TERM_RULES = array( 'post_category', 'post_taxonomy' );

	private function group_can_apply( array $group, string $post_type ): bool {
		return null !== $this->location( $group, $post_type, 0 );
	}

	/**
	 * When a group applies, as conditions on the taxonomy fields: an empty list when it always
	 * does, null when it never does. ACF's rules inside a group must all match, one group of
	 * rules is enough, the same as conditional logic, so they combine the same way.
	 */
	private function location( array $group, string $post_type, int $post_id ): ?array {
		$screen       = $post_id ? acf_get_location_screen( array( 'post_id' => $post_id, 'post_type' => $post_type ) ) : array();
		$alternatives = array();
		foreach ( (array) ( $group['location'] ?? array() ) as $rules ) {
			$about_entries = (bool) $post_id;
			$conditions    = array( array() );
			foreach ( (array) $rules as $rule ) {
				if ( in_array( $rule['param'] ?? '', self::TERM_RULES, true ) ) {
					$about_entries = true;
					$conditions    = self::both( $conditions, $this->term_rule( $rule, $post_type ) );
					continue;
				}
				$matches = $post_id ? acf_match_location_rule( $rule, $screen, $group ) : $this->can_match( $rule, $post_type );
				if ( null === $matches ) {
					continue;
				}
				$about_entries = true;
				if ( ! $matches ) {
					$conditions = array();
				}
			}
			if ( $about_entries ) {
				array_push( $alternatives, ...$conditions );
			}
		}
		if ( ! $alternatives ) {
			return null;
		}
		return in_array( array(), $alternatives, true ) ? array() : array_values( $alternatives );
	}

	/**
	 * Which entries of a post type a field group is for, in ACF's own words, such as
	 * "Page is Home or Page Template is Contact". Empty when it is for all of them.
	 */
	public function where( array $group, string $post_type ): string {
		$alternatives = array();
		foreach ( (array) ( $group['location'] ?? array() ) as $rules ) {
			$parts = array();
			foreach ( (array) $rules as $rule ) {
				$param   = (string) ( $rule['param'] ?? '' );
				$matches = in_array( $param, self::TERM_RULES, true ) ? true : $this->can_match( $rule, $post_type );
				if ( false === $matches ) {
					// This set of rules is for other entries.
					continue 2;
				}
				// The post type is the collection itself, and rules such as the user's role are not about entries.
				if ( null !== $matches && 'post_type' !== $param ) {
					$parts[] = self::rule_in_words( $rule );
				}
			}
			if ( ! $parts ) {
				return '';
			}
			$alternatives[] = implode( ' ' . __( 'and', 'collections-dashboard' ) . ' ', $parts );
		}
		return implode( ' ' . __( 'or', 'collections-dashboard' ) . ' ', array_unique( $alternatives ) );
	}

	/** One location rule as ACF shows it, such as "Page is Home". */
	private static function rule_in_words( array $rule ): string {
		$type   = function_exists( 'acf_get_location_type' ) ? acf_get_location_type( (string) $rule['param'] ) : null;
		$label  = $type && ! empty( $type->label ) ? (string) $type->label : (string) $rule['param'];
		$value  = (string) ( $rule['value'] ?? '' );
		$values = $type ? self::flat_values( (array) $type->get_values( $rule ) ) : array();
		$value  = isset( $values[ $value ] ) ? wp_strip_all_tags( (string) $values[ $value ] ) : $value;
		return '!=' === ( $rule['operator'] ?? '==' )
			/* translators: 1: what a rule is about, such as "Page", 2: its value, such as "Home" */
			? sprintf( __( '%1$s is not %2$s', 'collections-dashboard' ), $label, $value )
			/* translators: 1: what a rule is about, such as "Page", 2: its value, such as "Home" */
			: sprintf( __( '%1$s is %2$s', 'collections-dashboard' ), $label, $value );
	}

	/** Choices with groups of choices (optgroups) flattened. */
	private static function flat_values( array $values ): array {
		$flat = array();
		foreach ( $values as $key => $value ) {
			if ( is_array( $value ) ) {
				$flat += self::flat_values( $value );
			} else {
				$flat[ $key ] = $value;
			}
		}
		return $flat;
	}

	/**
	 * Lists of rules of which one must match, where both must: every pair joined.
	 * Here an empty list never matches, and a list with an empty list of rules always does.
	 */
	private static function both( array $first, array $second ): array {
		$joined = array();
		foreach ( $first as $rules ) {
			foreach ( $second as $more ) {
				$joined[] = array_merge( $rules, $more );
			}
		}
		return $joined;
	}

	/** Whether a rule that is not about terms can match some entry of a post type. Null: not about entries. */
	private function can_match( array $rule, string $post_type ): ?bool {
		$is    = '!=' !== ( $rule['operator'] ?? '==' );
		$value = (string) ( $rule['value'] ?? '' );
		return match ( $rule['param'] ?? '' ) {
			'post_type' => ( 'all' === $value || $post_type === $value ) === $is,
			'page', 'page_type', 'page_parent', 'page_template' => 'page' === $post_type,
			'post' => ! $is || get_post_type( (int) $value ) === $post_type,
			'post_template', 'post_status' => true,
			'post_format' => post_type_supports( $post_type, 'post-formats' ),
			'current_user', 'current_user_role' => null,
			default => false,
		};
	}

	/**
	 * A category or term rule as conditions on the taxonomy field: one list of rules that must
	 * all match, or several of which one is enough. An empty list never matches.
	 * Like ACF, an entry without a category counts as in the first one, Uncategorized.
	 */
	private function term_rule( array $rule, string $post_type ): array {
		$term = acf_get_term( (string) ( $rule['value'] ?? '' ) );
		if ( ! $term instanceof \WP_Term ) {
			return array();
		}
		$is = '!=' !== ( $rule['operator'] ?? '==' );
		if ( ! is_object_in_taxonomy( $post_type, $term->taxonomy ) ) {
			// Its entries have no such terms.
			return $is ? array() : array( array() );
		}
		$field       = 'taxonomy:' . $term->taxonomy;
		$id          = (string) $term->term_id;
		$is_fallback = 'category' === $term->taxonomy && 1 === $term->term_id;
		$has         = array( 'field' => $field, 'operator' => '==', 'value' => $id );
		$empty       = array( 'field' => $field, 'operator' => '==empty', 'value' => '' );
		if ( $is ) {
			return $is_fallback ? array( array( $has ), array( $empty ) ) : array( array( $has ) );
		}
		$has_not = array( 'field' => $field, 'operator' => '!=', 'value' => $id );
		return array( $is_fallback ? array( $has_not, array( 'field' => $field, 'operator' => '!=empty', 'value' => '' ) ) : array( $has_not ) );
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
			'supported'      => $this->types->has( $type ) && (bool) acf_get_field_type( $type ),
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
