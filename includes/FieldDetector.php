<?php

namespace CollectionsDashboard;

use CollectionsDashboard\Sources\AcfSource;
use CollectionsDashboard\Sources\Field;
use CollectionsDashboard\Sources\FieldSources;
use CollectionsDashboard\Sources\MetaSource;
use CollectionsDashboard\Sources\TaxonomySource;
use CollectionsDashboard\Sources\WordPressSource;

final class FieldDetector {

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

	private const DEFAULT_LIST_COLUMN_COUNT = 5;

	private const CONDITIONAL_FIELD_PENALTY = 10;

	private const ASIDE_FIELD_IDS = array( 'core:post_status', 'core:featured_image' );

	private array $field_cache = array();

	private const ACF_HIDE_ON_SCREEN_BY_FIELD_ID = array(
		'core:post_content'   => 'the_content',
		'core:post_excerpt'   => 'excerpt',
		'core:featured_image' => 'featured_image',
	);

	private const SOURCES_NOT_STORED_AS_META = array( WordPressSource::NAME, TaxonomySource::NAME, MetaSource::NAME );

	private FieldSources $sources;

	public function __construct( private Settings $settings, ?FieldSources $sources = null ) {
		$this->sources = $sources ?? FieldSources::built_in( $settings );
	}

	public function register(): void {
		$cache_invalidating_hooks = array( 'added_post_meta', 'deleted_post_meta', 'update_option_wpcollections_settings', 'add_option_wpcollections_settings' );
		foreach ( $cache_invalidating_hooks as $hook ) {
			add_action( $hook, array( $this, 'forget' ) );
		}
	}

	public function forget(): void {
		$this->field_cache = array();
		foreach ( $this->sources->all() as $source ) {
			if ( method_exists( $source, 'forget' ) ) {
				$source->forget();
			}
		}
	}

	public static function has_acf(): bool {
		return AcfSource::is_active();
	}

	private function acf(): ?AcfSource {
		$source = $this->sources->get( AcfSource::NAME );
		return $source instanceof AcfSource ? $source : null;
	}

	public function post_types(): array {
		$internal_post_types = array( 'attachment', 'product_variation', 'shop_order', 'shop_coupon', 'shop_order_refund', 'elementor_library', 'e-landing-page', 'e-floating-buttons' );
		$post_types          = array_filter(
			get_post_types( array( 'show_ui' => true ), 'objects' ),
			static fn( \WP_Post_Type $post_type ) => ! in_array( $post_type->name, $internal_post_types, true )
				&& ! preg_match( '/^(wp_|acf-|scf-|_pods_|elementor_|wpcf7_|wpforms|oembed_cache|user_request)/', $post_type->name )
		);
		return apply_filters( 'wpcollections_post_types', $post_types );
	}

	public function is_enabled( string $collection ): bool {
		$object = get_post_type_object( $collection );
		return $this->settings->is_enabled( $collection, $object ? $this->enabled_by_default( $object ) : true );
	}

	public function enabled_by_default( \WP_Post_Type $post_type ): bool {
		return (bool) apply_filters( 'wpcollections_enabled_by_default', is_post_type_viewable( $post_type ), $post_type );
	}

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
				'icon'     => ( new CollectionIcons( $this->settings ) )->of( $post_type->name ),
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

	public function singles( bool $include_disabled = false ): array {
		$singles = array();
		foreach ( $this->acf()?->options_pages() ?? array() as $page ) {
			$enabled = $this->settings->is_enabled( 'options:' . $page['name'] );
			if ( $enabled || $include_disabled ) {
				$singles[] = array(
					'name'       => $page['name'],
					'label'      => $page['label'],
					'enabled'    => $enabled,
					'postId'     => $page['postId'],
					'capability' => $page['capability'],
				);
			}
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

	public function source_label( string $name ): string {
		return $this->sources->get( $name )?->label() ?? $name;
	}

	public function single_fields( string $slug ): array {
		$collection = 'options:' . $slug;
		return $this->with_visibility( $collection, $this->in_setup_order( $collection, $this->acf()?->options_page_fields( $slug ) ?? array() ) );
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		$cache_key = $post_type . ':' . $post_id;
		if ( isset( $this->field_cache[ $cache_key ] ) ) {
			return $this->field_cache[ $cache_key ];
		}

		$hidden_by_acf = $this->acf()?->hidden_on_screen( $post_type, $post_id ) ?? array();

		$sources_by_name = $this->sources->all();
		$fields          = array();
		foreach ( FieldSources::BUILT_IN as $built_in_source_name_in_order ) {
			if ( isset( $sources_by_name[ $built_in_source_name_in_order ] ) ) {
				array_push( $fields, ...$sources_by_name[ $built_in_source_name_in_order ]->fields( $post_type, $post_id ) );
			}
		}
		foreach ( $fields as &$field ) {
			if ( isset( self::ACF_HIDE_ON_SCREEN_BY_FIELD_ID[ $field['id'] ] ) && in_array( self::ACF_HIDE_ON_SCREEN_BY_FIELD_ID[ $field['id'] ], $hidden_by_acf, true ) ) {
				$field['shownByDefault'] = false;
			}
		}
		unset( $field );
		$add_on_sources = array_diff_key( $sources_by_name, array_flip( FieldSources::BUILT_IN ) );
		foreach ( $add_on_sources as $source ) {
			array_push( $fields, ...$source->fields( $post_type, $post_id ) );
		}
		$field_plugin_meta_keys = array_column( array_filter( $fields, static fn( array $field ) => ! in_array( $field['source'], self::SOURCES_NOT_STORED_AS_META, true ) ), 'name' );
		$fields                 = array_values( array_filter( $fields, static fn( array $field ) => MetaSource::NAME !== $field['source'] || ! in_array( $field['name'], $field_plugin_meta_keys, true ) ) );

		$fields = $this->in_setup_order( $post_type, $fields );

		$fields = (array) apply_filters( 'wpcollections_fields', $fields, $post_type, $post_id );

		$this->field_cache[ $cache_key ] = $this->with_visibility( $post_type, $fields );
		return $this->field_cache[ $cache_key ];
	}

	private function field( string $id, string $source, string $type, string $label, string $name, array $extra = array() ): array {
		return Field::describe( $id, $source, $type, $label, $name, $extra );
	}

	public static function is_aside( array $field ): bool {
		if ( isset( $field['placement'] ) ) {
			return 'aside' === $field['placement'];
		}
		return in_array( $field['id'], self::ASIDE_FIELD_IDS, true ) || TaxonomySource::NAME === $field['source'];
	}

	private function in_setup_order( string $collection, array $fields ): array {
		foreach ( $fields as &$field ) {
			$place = $this->settings->field_place( $collection, $field['id'] );
			if ( '' !== $place ) {
				$field['placement'] = $place;
			}
			$section = $this->settings->field_section( $collection, $field['id'] );
			if ( null !== $section ) {
				$field['section'] = $section;
			}
			$width = $this->settings->field_width( $collection, $field['id'] );
			if ( '' !== $width ) {
				$field['width'] = $width;
			}
		}
		unset( $field );
		$order = array_flip( $this->settings->field_order( $collection ) );
		if ( ! $order ) {
			return $fields;
		}
		$sort_key_with_new_fields_last = array();
		foreach ( $fields as $index => $field ) {
			$sort_key_with_new_fields_last[ $index ] = array( isset( $order[ $field['id'] ] ) ? 0 : 1, $order[ $field['id'] ] ?? 0, $index );
		}
		uksort( $fields, static fn( $first, $second ) => $sort_key_with_new_fields_last[ $first ] <=> $sort_key_with_new_fields_last[ $second ] );
		return array_values( $fields );
	}

	private function with_visibility( string $collection, array $fields ): array {
		$candidates = array();
		$by_id      = array_column( $fields, null, 'id' );
		foreach ( $fields as $index => $field ) {
			$list_preference = array_key_exists( 'listPreference', $field ) ? $field['listPreference'] : ( self::LIST_PREFERENCE[ $field['type'] ] ?? null );
			if ( null !== $list_preference && $field['supported'] && $field['shownByDefault'] && 'wordpress' !== $field['source'] ) {
				$candidates[ $field['id'] ] = array( $list_preference + ( $field['conditions'] ? self::CONDITIONAL_FIELD_PENALTY : 0 ), $index );
			}
		}
		asort( $candidates );
		$stored_value_by_id = array();
		foreach ( array_keys( $candidates ) as $id ) {
			$stored_value_by_id[ $id ] = $by_id[ $id ]['source'] . ':' . $by_id[ $id ]['name'];
		}
		$default_columns = array_slice( array_keys( array_unique( $stored_value_by_id ) ), 0, self::DEFAULT_LIST_COLUMN_COUNT );

		foreach ( $fields as &$field ) {
			$can_be_listed = in_array( $field['type'], self::LISTABLE_TYPES, true ) && ! in_array( $field['id'], array( 'core:post_title', 'core:post_status' ), true );
			$visibility    = $this->settings->field_visibility( $collection, $field['id'], $field['shownByDefault'], in_array( $field['id'], $default_columns, true ) );
			$label         = $this->settings->field_label( $collection, $field['id'] );
			if ( '' !== $label ) {
				$field['defaultLabel'] = $field['label'];
				$field['label']        = $label;
			}
			$field['inForm']     = $visibility['form'] || 'core:post_title' === $field['id'];
			$field['inList']     = $can_be_listed && $visibility['list'];
			$field['listable']   = $can_be_listed;
			$is_post_column      = WordPressSource::NAME === $field['source'];
			$field['sortable']   = $is_post_column ? isset( WordPressSource::SORT_COLUMNS[ $field['name'] ] ) : in_array( $field['type'], self::SORTABLE_TYPES, true ) && ! $field['multiple'];
			$field['filterable'] = ! $is_post_column && in_array( $field['type'], self::FILTERABLE_TYPES, true ) && ( 'terms' === $field['type'] || ! $field['multiple'] );
			unset( $field['shownByDefault'], $field['listPreference'] );
		}
		return $fields;
	}
}
