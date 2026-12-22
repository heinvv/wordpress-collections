<?php

namespace CollectionsDashboard;

use CollectionsDashboard\Sources\AcfSource;
use CollectionsDashboard\Sources\Field;
use CollectionsDashboard\Sources\FieldSources;
use CollectionsDashboard\Sources\MetaBoxSource;
use CollectionsDashboard\Sources\PodsSource;
use CollectionsDashboard\Sources\MetaSource;
use CollectionsDashboard\Sources\TaxonomySource;
use CollectionsDashboard\Sources\WooCommerceSource;
use CollectionsDashboard\Sources\WordPressSource;
use CollectionsDashboard\Sources\YoastSource;
use CollectionsDashboard\Sources\RankMathSource;
use CollectionsDashboard\Sources\AioseoSource;

/**
 * Finds out what content a site has: its post types and options pages, and for each
 * of them the WordPress fields, taxonomies, ACF fields and loose meta fields in use.
 */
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

	private const LIST_COLUMNS = 5;

	private array $field_cache = array();

	/** What ACF's "Hide on screen" setting calls the WordPress fields. */
	private const HIDDEN_BY_ACF = array(
		'core:post_content'   => 'the_content',
		'core:post_excerpt'   => 'excerpt',
		'core:featured_image' => 'featured_image',
	);

	/** The built-in sources, in the order their fields appear. Add-on sources follow. */
	private const BUILT_IN = array( WordPressSource::NAME, WooCommerceSource::NAME, TaxonomySource::NAME, AcfSource::NAME, MetaBoxSource::NAME, PodsSource::NAME, MetaSource::NAME, YoastSource::NAME, RankMathSource::NAME, AioseoSource::NAME );

	/** Sources whose fields are not stored as post meta of their own name. */
	private const NOT_META = array( WordPressSource::NAME, TaxonomySource::NAME, MetaSource::NAME );

	private FieldSources $sources;

	public function __construct( private Settings $settings, ?FieldSources $sources = null ) {
		$this->sources = $sources ?? new FieldSources( new WordPressSource(), new WooCommerceSource(), new TaxonomySource(), new AcfSource(), new MetaBoxSource(), new PodsSource(), new MetaSource(), new YoastSource( $settings ), new RankMathSource( $settings ), new AioseoSource( $settings ) );
	}

	public function register(): void {
		// The caches last one request, but a request can add meta keys after reading fields:
		// a REST batch, an ability that creates an entry, or a test.
		// Saving Setup can change the fields too, such as the SEO tab.
		foreach ( array( 'added_post_meta', 'deleted_post_meta', 'update_option_wpcollections_settings', 'add_option_wpcollections_settings' ) as $hook ) {
			add_action( $hook, array( $this, 'forget' ) );
		}
	}

	/** Drops what was detected so far, so the next call looks again. */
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

	/** @return array<string, \WP_Post_Type> */
	public function post_types(): array {
		$ignored    = array( 'attachment', 'product_variation', 'shop_order', 'shop_coupon', 'shop_order_refund', 'elementor_library', 'e-landing-page', 'e-floating-buttons' );
		$post_types = array_filter(
			get_post_types( array( 'show_ui' => true ), 'objects' ),
			static fn( \WP_Post_Type $post_type ) => ! in_array( $post_type->name, $ignored, true )
				&& ! preg_match( '/^(wp_|acf-|scf-|_pods_|elementor_|wpcf7_|wpforms|oembed_cache|user_request)/', $post_type->name )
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

	/** The readable name of a field's source. A field that a filter added has no source to ask. */
	public function source_label( string $name ): string {
		return $this->sources->get( $name )?->label() ?? $name;
	}

	public function single_fields( string $slug ): array {
		$collection = 'options:' . $slug;
		return $this->with_visibility( $collection, $this->arranged( $collection, $this->acf()?->options_page_fields( $slug ) ?? array() ) );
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

		$hidden_by_acf = $this->acf()?->hidden_on_screen( $post_type, $post_id ) ?? array();

		$sources = $this->sources->all();
		$fields  = array();
		// The built-in sources first, in this order; then those of add-ons.
		foreach ( self::BUILT_IN as $name ) {
			if ( isset( $sources[ $name ] ) ) {
				array_push( $fields, ...$sources[ $name ]->fields( $post_type, $post_id ) );
			}
		}
		foreach ( $fields as &$field ) {
			if ( isset( self::HIDDEN_BY_ACF[ $field['id'] ] ) && in_array( self::HIDDEN_BY_ACF[ $field['id'] ], $hidden_by_acf, true ) ) {
				$field['shownByDefault'] = false;
			}
		}
		unset( $field );
		foreach ( array_diff_key( $sources, array_flip( self::BUILT_IN ) ) as $source ) {
			array_push( $fields, ...$source->fields( $post_type, $post_id ) );
		}
		// A meta key that a field plugin looks after is not shown a second time as loose meta.
		$claimed = array_column( array_filter( $fields, static fn( array $field ) => ! in_array( $field['source'], self::NOT_META, true ) ), 'name' );
		$fields  = array_values( array_filter( $fields, static fn( array $field ) => MetaSource::NAME !== $field['source'] || ! in_array( $field['name'], $claimed, true ) ) );

		$fields = $this->arranged( $post_type, $fields );

		/**
		 * Lets a plugin add, remove or change the fields of a collection. A field with a
		 * source of its own is read and written through `wpcollections_read_value` and
		 * `wpcollections_write_value`.
		 */
		$fields = (array) apply_filters( 'wpcollections_fields', $fields, $post_type, $post_id );

		$this->field_cache[ $cache_key ] = $this->with_visibility( $post_type, $fields );
		return $this->field_cache[ $cache_key ];
	}

	private function field( string $id, string $source, string $type, string $label, string $name, array $extra = array() ): array {
		return Field::describe( $id, $source, $type, $label, $name, $extra );
	}

	/** Whether a field goes in the column beside the form: where it was put, else the WordPress side boxes. Matches isAsideField in the app. */
	public static function is_aside( array $field ): bool {
		if ( isset( $field['placement'] ) ) {
			return 'aside' === $field['placement'];
		}
		return in_array( $field['id'], array( 'core:post_status', 'core:featured_image' ), true ) || TaxonomySource::NAME === $field['source'];
	}

	/**
	 * The fields in the order and columns an admin chose in Setup. Fields that are new since
	 * then keep their place among each other at the end. Rules in code (before, after,
	 * placement) come later, so they still win.
	 */
	private function arranged( string $collection, array $fields ): array {
		foreach ( $fields as &$field ) {
			$place = $this->settings->field_place( $collection, $field['id'] );
			if ( '' !== $place ) {
				$field['placement'] = $place;
			}
		}
		unset( $field );
		$order = array_flip( $this->settings->field_order( $collection ) );
		if ( ! $order ) {
			return $fields;
		}
		$position = array();
		foreach ( $fields as $index => $field ) {
			$position[ $index ] = array( isset( $order[ $field['id'] ] ) ? 0 : 1, $order[ $field['id'] ] ?? 0, $index );
		}
		uksort( $fields, static fn( $first, $second ) => $position[ $first ] <=> $position[ $second ] );
		return array_values( $fields );
	}

	private function with_visibility( string $collection, array $fields ): array {
		$candidates = array();
		$by_id      = array_column( $fields, null, 'id' );
		foreach ( $fields as $index => $field ) {
			// A field may set its own listPreference; null keeps it out of the default columns.
			$preference = array_key_exists( 'listPreference', $field ) ? $field['listPreference'] : ( self::LIST_PREFERENCE[ $field['type'] ] ?? null );
			if ( null !== $preference && $field['supported'] && $field['shownByDefault'] && 'wordpress' !== $field['source'] ) {
				$candidates[ $field['id'] ] = array( $preference + ( $field['conditions'] ? 10 : 0 ), $index );
			}
		}
		asort( $candidates );
		// Field groups of different pages often share a name, such as "title". They show the same value, so one column will do.
		$names = array();
		foreach ( array_keys( $candidates ) as $id ) {
			$names[ $id ] = $by_id[ $id ]['source'] . ':' . $by_id[ $id ]['name'];
		}
		$default_columns = array_slice( array_keys( array_unique( $names ) ), 0, self::LIST_COLUMNS );

		foreach ( $fields as &$field ) {
			$can_be_listed   = in_array( $field['type'], self::LISTABLE_TYPES, true ) && ! in_array( $field['id'], array( 'core:post_title', 'core:post_status' ), true );
			$visibility      = $this->settings->field_visibility( $collection, $field['id'], $field['shownByDefault'], in_array( $field['id'], $default_columns, true ) );
			$label           = $this->settings->field_label( $collection, $field['id'] );
			if ( '' !== $label ) {
				$field['defaultLabel'] = $field['label'];
				$field['label']        = $label;
			}
			$field['inForm'] = $visibility['form'] || 'core:post_title' === $field['id'];
			$field['inList'] = $can_be_listed && $visibility['list'];
			$field['listable']   = $can_be_listed;
			// WordPress's own fields are columns of the post, not meta: only some of them can be sorted by, and none filtered.
			$is_column           = WordPressSource::NAME === $field['source'];
			$field['sortable']   = $is_column ? isset( WordPressSource::SORT_COLUMNS[ $field['name'] ] ) : in_array( $field['type'], self::SORTABLE_TYPES, true ) && ! $field['multiple'];
			$field['filterable'] = ! $is_column && in_array( $field['type'], self::FILTERABLE_TYPES, true ) && ( 'terms' === $field['type'] || ! $field['multiple'] );
			unset( $field['shownByDefault'], $field['listPreference'] );
		}
		return $fields;
	}
}
