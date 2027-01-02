<?php

namespace CollectionsDashboard\Sources;

use CollectionsDashboard\Conditions;
use CollectionsDashboard\FieldTypes\FieldTypes;

final class AcfSource implements FieldSource {

	public const NAME = 'acf';

	private const PAGINATION_OFF = 0;

	private const LARGEST_PERCENT_FOR_A_THIRD = 40;

	private const LARGEST_PERCENT_FOR_A_HALF = 60;

	private FieldTypes $field_types_the_app_can_edit;

	public function __construct( ?FieldTypes $types = null ) {
		$this->field_types_the_app_can_edit = $types ?? FieldTypes::built_in();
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

	public function fields( string $post_type, int $post_id = 0 ): array {
		if ( ! self::is_active() ) {
			return array();
		}
		$fields = array();
		foreach ( acf_get_field_groups() as $group ) {
			$conditions_if_group_applies = empty( $group['active'] ) ? null : $this->conditions_if_group_applies( $group, $post_type, $post_id );
			if ( null === $conditions_if_group_applies ) {
				continue;
			}
			$which_entries_in_acf_words = $this->where( $group, $post_type );
			foreach ( $this->group_fields( $group ) as $field ) {
				$field['conditions'] = Conditions::all_of( $conditions_if_group_applies, $field['conditions'] );
				$field['groupWhere'] = $which_entries_in_acf_words;
				$fields[]            = $field;
			}
		}
		return $fields;
	}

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
		$stored = self::value_in_the_shape_acf_stores( $field, $value );
		if ( empty( $field['cloneOf'] ) ) {
			$acf_field               = acf_get_field( $field['key'] );
			$acf_field['pagination'] = self::PAGINATION_OFF;
			acf_update_value( wp_slash( $stored ), acf_get_valid_post_id( $object_id ), $acf_field );
		} else {
			$only_this_field_of_the_clone = array( $field['key'] => $stored );
			update_field( $field['cloneOf'], wp_slash( $only_this_field_of_the_clone ), $object_id );
		}
	}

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

	private static function value_in_the_shape_acf_stores( array $field, mixed $value ): mixed {
		$for_row       = static function ( array $sub_fields, array $row ): array {
			foreach ( $sub_fields as $sub_field ) {
				$row[ $sub_field['key'] ] = self::value_in_the_shape_acf_stores( $sub_field, $row[ $sub_field['key'] ] ?? null );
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

	public static function media_limits( array $acf_field ): array {
		$limits_in_pixels_and_bytes = array(
			'minWidth'  => (int) ( $acf_field['min_width'] ?? 0 ),
			'minHeight' => (int) ( $acf_field['min_height'] ?? 0 ),
			'maxWidth'  => (int) ( $acf_field['max_width'] ?? 0 ),
			'maxHeight' => (int) ( $acf_field['max_height'] ?? 0 ),
			'minSize'   => (int) round( (float) ( $acf_field['min_size'] ?? 0 ) * MB_IN_BYTES ),
			'maxSize'   => (int) round( (float) ( $acf_field['max_size'] ?? 0 ) * MB_IN_BYTES ),
		);
		return array_filter( $limits_in_pixels_and_bytes, static fn( int $limit ) => $limit > 0 );
	}

	private function groups_for_post_type( string $post_type ): array {
		return array_values(
			array_filter(
				acf_get_field_groups(),
				fn( array $group ) => ! empty( $group['active'] ) && $this->group_can_apply( $group, $post_type )
			)
		);
	}

	private const ACF_TERM_RULES = array( 'post_category', 'post_taxonomy' );

	private function group_can_apply( array $group, string $post_type ): bool {
		return null !== $this->conditions_if_group_applies( $group, $post_type, 0 );
	}

	private function conditions_if_group_applies( array $group, string $post_type, int $post_id ): ?array {
		$screen       = $post_id ? acf_get_location_screen( array( 'post_id' => $post_id, 'post_type' => $post_type ) ) : array();
		$alternatives = array();
		foreach ( (array) ( $group['location'] ?? array() ) as $rules ) {
			$rules_are_about_entries = (bool) $post_id;
			$conditions              = array( array() );
			foreach ( (array) $rules as $rule ) {
				if ( in_array( $rule['param'] ?? '', self::ACF_TERM_RULES, true ) ) {
					$rules_are_about_entries = true;
					$conditions              = self::both_must_match( $conditions, $this->term_rule_conditions( $rule, $post_type ) );
					continue;
				}
				$matches = $post_id ? acf_match_location_rule( $rule, $screen, $group ) : $this->can_match_some_entry( $rule, $post_type );
				if ( null === $matches ) {
					continue;
				}
				$rules_are_about_entries = true;
				if ( ! $matches ) {
					$conditions = array();
				}
			}
			if ( $rules_are_about_entries ) {
				array_push( $alternatives, ...$conditions );
			}
		}
		if ( ! $alternatives ) {
			return null;
		}
		$applies_always = in_array( array(), $alternatives, true );
		return $applies_always ? array() : array_values( $alternatives );
	}

	public function where( array $group, string $post_type ): string {
		$alternatives = array();
		foreach ( (array) ( $group['location'] ?? array() ) as $rules ) {
			$parts = array();
			foreach ( (array) $rules as $rule ) {
				$param                       = (string) ( $rule['param'] ?? '' );
				$matches                     = in_array( $param, self::ACF_TERM_RULES, true ) ? true : $this->can_match_some_entry( $rule, $post_type );
				$rules_are_for_other_entries = false === $matches;
				if ( $rules_are_for_other_entries ) {
					continue 2;
				}
				$is_about_entries = null !== $matches && 'post_type' !== $param;
				if ( $is_about_entries ) {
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

	private static function rule_in_words( array $rule ): string {
		$type   = function_exists( 'acf_get_location_type' ) ? acf_get_location_type( (string) $rule['param'] ) : null;
		$label  = $type && ! empty( $type->label ) ? (string) $type->label : (string) $rule['param'];
		$value  = (string) ( $rule['value'] ?? '' );
		$values = $type ? self::values_with_optgroups_flattened( (array) $type->get_values( $rule ) ) : array();
		$value  = isset( $values[ $value ] ) ? wp_strip_all_tags( (string) $values[ $value ] ) : $value;
		return '!=' === ( $rule['operator'] ?? '==' )
			/* translators: 1: what a rule is about, such as "Page", 2: its value, such as "Home" */
			? sprintf( __( '%1$s is not %2$s', 'collections-dashboard' ), $label, $value )
			/* translators: 1: what a rule is about, such as "Page", 2: its value, such as "Home" */
			: sprintf( __( '%1$s is %2$s', 'collections-dashboard' ), $label, $value );
	}

	private static function values_with_optgroups_flattened( array $values ): array {
		$flat = array();
		foreach ( $values as $key => $value ) {
			if ( is_array( $value ) ) {
				$flat += self::values_with_optgroups_flattened( $value );
			} else {
				$flat[ $key ] = $value;
			}
		}
		return $flat;
	}

	private static function both_must_match( array $first_rule_alternatives, array $second_rule_alternatives ): array {
		$joined = array();
		foreach ( $first_rule_alternatives as $rules ) {
			foreach ( $second_rule_alternatives as $more ) {
				$joined[] = array_merge( $rules, $more );
			}
		}
		return $joined;
	}

	private function can_match_some_entry( array $rule, string $post_type ): ?bool {
		$operator_is_equals = '!=' !== ( $rule['operator'] ?? '==' );
		$value              = (string) ( $rule['value'] ?? '' );
		return match ( $rule['param'] ?? '' ) {
			'post_type' => ( 'all' === $value || $post_type === $value ) === $operator_is_equals,
			'page', 'page_type', 'page_parent', 'page_template' => 'page' === $post_type,
			'post' => ! $operator_is_equals || get_post_type( (int) $value ) === $post_type,
			'post_template', 'post_status' => true,
			'post_format' => post_type_supports( $post_type, 'post-formats' ),
			'current_user', 'current_user_role' => null,
			default => false,
		};
	}

	private function term_rule_conditions( array $rule, string $post_type ): array {
		$term = acf_get_term( (string) ( $rule['value'] ?? '' ) );
		if ( ! $term instanceof \WP_Term ) {
			return array();
		}
		$operator_is_equals          = '!=' !== ( $rule['operator'] ?? '==' );
		$entries_can_have_such_terms = is_object_in_taxonomy( $post_type, $term->taxonomy );
		if ( ! $entries_can_have_such_terms ) {
			return $operator_is_equals ? array() : array( array() );
		}
		$is_uncategorized = 'category' === $term->taxonomy && 1 === $term->term_id;

		$field = 'taxonomy:' . $term->taxonomy;
		$id    = (string) $term->term_id;
		$has   = array( 'field' => $field, 'operator' => '==', 'value' => $id );
		$empty = array( 'field' => $field, 'operator' => '==empty', 'value' => '' );
		if ( $operator_is_equals ) {
			return $is_uncategorized ? array( array( $has ), array( $empty ) ) : array( array( $has ) );
		}
		$has_not = array( 'field' => $field, 'operator' => '!=', 'value' => $id );
		return array( $is_uncategorized ? array( $has_not, array( 'field' => $field, 'operator' => '!=empty', 'value' => '' ) ) : array( $has_not ) );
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
			$field                = $this->describe_acf_field( $acf_field );
			$is_in_seamless_clone = ! empty( $acf_field['_clone'] );
			if ( $is_in_seamless_clone ) {
				$field['cloneOf'] = $acf_field['_clone'];
			}
			$field['id']      = 'acf:' . $acf_field['key'];
			$field['source']  = self::NAME;
			$field['group']   = $group['title'];
			$field['section'] = $section;
			$width_from_acf   = self::width_of_wrapper( $acf_field );
			if ( '' !== $width_from_acf ) {
				$field['width'] = $width_from_acf;
			}
			$fields[] = $field;
		}
		return $fields;
	}

	private static function width_of_wrapper( array $acf_field ): string {
		$percent = (float) ( $acf_field['wrapper']['width'] ?? 0 );
		if ( $percent <= 0 ) {
			return '';
		}
		if ( $percent <= self::LARGEST_PERCENT_FOR_A_THIRD ) {
			return 'third';
		}
		return $percent <= self::LARGEST_PERCENT_FOR_A_HALF ? 'half' : 'full';
	}

	public function describe_acf_field( array $acf_field ): array {
		$type              = $acf_field['type'];
		$is_clone_as_group = 'clone' === $type && 'group' === ( $acf_field['display'] ?? '' ) && ! empty( $acf_field['sub_fields'] );
		if ( $is_clone_as_group ) {
			$type = 'group';
		}
		$field = array(
			'key'            => $acf_field['key'],
			'name'           => $acf_field['name'],
			'label'          => '' !== (string) $acf_field['label'] ? $acf_field['label'] : $acf_field['name'],
			'type'           => $type,
			'instructions'   => wp_strip_all_tags( $acf_field['instructions'] ?? '' ),
			'required'       => ! empty( $acf_field['required'] ),
			'supported'      => $this->field_types_the_app_can_edit->has( $type ) && (bool) acf_get_field_type( $type ),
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
			$field['choices']      = Field::choices( $acf_field['choices'] );
			$field['allowCustom']  = ! empty( $acf_field['allow_custom'] ) || ! empty( $acf_field['other_choice'] ) || ! empty( $acf_field['create_options'] );
			$field['allowNothing'] = ! empty( $acf_field['allow_null'] );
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
			$field['subFields']   = $this->describe_sub_fields( $acf_field['sub_fields'] );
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
