<?php

namespace CollectionsDashboard\Sources;

use CollectionsDashboard\Settings;

final class RankMathSource implements FieldSource {

	public const NAME = 'rankmath';

	public const LABEL = 'Rank Math';

	private const META_KEY_PREFIX = 'rank_math_';

	private const ROBOTS_META_KEY = 'rank_math_robots';

	private const ROBOTS_VALUE_AS_THE_COLLECTION = 'default';

	public function __construct( private ?Settings $settings = null ) {}

	public function name(): string {
		return self::NAME;
	}

	public function label(): string {
		return self::LABEL;
	}

	public static function is_active(): bool {
		return class_exists( 'RankMath' ) && defined( 'RANK_MATH_VERSION' );
	}

	public static function is_available( string $post_type ): bool {
		if ( ! self::is_active() || ! is_post_type_viewable( $post_type ) ) {
			return false;
		}
		$box_is_on_by_default = 'web-story' !== $post_type;
		$settings_show_box    = self::is_on( self::titles_and_meta_setting_read_fresh( 'pt_' . $post_type . '_add_meta_box', $box_is_on_by_default ) );
		return false !== apply_filters( 'rank_math/metabox/add_seo_metabox', $settings_show_box ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.ValidHookName.UseUnderscores -- Rank Math's own filter.
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		if ( ! SeoPlugins::fills_the_tab( self::class ) || ! self::is_available( $post_type ) || ! ( $this->settings ?? new Settings() )->has_seo_tab( $post_type ) ) {
			return array();
		}
		$robots = self::collection_robots( $post_type );
		$social = __( 'Social media', 'collections-dashboard' );
		return array(
			$this->field(
				'title',
				'text',
				__( 'SEO title', 'collections-dashboard' ),
				array(
					'width'        => 'full',
					'instructions' => __( 'The title in search results. Empty means Rank Math’s template for this collection.', 'collections-dashboard' ),
					'preview'      => $this->search_result_preview( $post_type, $post_id ),
				)
			),
			$this->field( 'description', 'textarea', __( 'Meta description', 'collections-dashboard' ), array( 'instructions' => __( 'The text under the title in search results.', 'collections-dashboard' ) ) ),
			$this->field(
				'focus_keyword',
				'text',
				__( 'Focus keywords', 'collections-dashboard' ),
				array(
					'width'        => 'full',
					'instructions' => __( 'The search words this page should be found for, separated by commas; the first is the main one. Rank Math uses them in its analysis in WordPress.', 'collections-dashboard' ),
				)
			),
			$this->robots_field(
				'noindex',
				__( 'Show in search results', 'collections-dashboard' ),
				in_array( 'noindex', $robots, true ),
				array( 'index', 'noindex' )
			),
			$this->robots_field(
				'nofollow',
				__( 'Search engines follow its links', 'collections-dashboard' ),
				in_array( 'nofollow', $robots, true ),
				array( 'follow', 'nofollow' )
			),
			$this->field(
				'canonical_url',
				'url',
				__( 'Canonical URL', 'collections-dashboard' ),
				array(
					'shownByDefault' => false,
					'width'          => 'full',
					'instructions'   => __( 'Only when this page copies another one: the address of the original.', 'collections-dashboard' ),
				)
			),
			$this->field( 'pillar_content', 'true_false', __( 'Pillar content', 'collections-dashboard' ), array( 'instructions' => __( 'One of the most important pages of the website.', 'collections-dashboard' ) ) ),
			$this->field(
				'facebook_title',
				'text',
				__( 'Social title', 'collections-dashboard' ),
				array(
					'section' => $social,
					'width'   => 'full',
				)
			),
			$this->field( 'facebook_description', 'textarea', __( 'Social description', 'collections-dashboard' ), array( 'section' => $social ) ),
			$this->field(
				'facebook_image_id',
				'image',
				__( 'Social image', 'collections-dashboard' ),
				array(
					'section'      => $social,
					'instructions' => __( 'Shown when the page is shared. Empty means the featured image.', 'collections-dashboard' ),
					'mimeTypes'    => 'jpg, jpeg, png, gif, webp',
				)
			),
		);
	}

	private function field( string $name, string $type, string $label, array $extra = array(), string $meta = '' ): array {
		return Field::describe(
			self::NAME . ':' . $name,
			self::NAME,
			$type,
			$label,
			'' === $meta ? self::META_KEY_PREFIX . $name : $meta,
			array(
				'tab'            => YoastSource::TAB,
				'placement'      => 'main',
				'listPreference' => null,
				'section'        => SeoPlugins::section( self::LABEL, (string) ( $extra['section'] ?? '' ) ),
			) + $extra
		);
	}

	private function robots_field( string $name, string $label, bool $is_no_for_collection, array $stored_values_for_yes_and_no ): array {
		return $this->field(
			$name,
			'select',
			$label,
			array(
				'shownByDefault' => false,
				'choices'        => array(
					array(
						'value' => self::ROBOTS_VALUE_AS_THE_COLLECTION,
						'label' => $is_no_for_collection
							? __( 'As the collection: no', 'collections-dashboard' )
							: __( 'As the collection: yes', 'collections-dashboard' ),
					),
					array(
						'value' => $stored_values_for_yes_and_no[0],
						'label' => __( 'Yes', 'collections-dashboard' ),
					),
					array(
						'value' => $stored_values_for_yes_and_no[1],
						'label' => __( 'No', 'collections-dashboard' ),
					),
				),
				'default_value'  => self::ROBOTS_VALUE_AS_THE_COLLECTION,
			),
			self::ROBOTS_META_KEY
		);
	}

	private function search_result_preview( string $post_type, int $post_id ): array {
		$post = $post_id ? get_post( $post_id ) : null;
		$sep  = (string) apply_filters( 'rank_math/settings/title_separator', (string) self::titles_and_meta_setting_read_fresh( 'title_separator', '-' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.ValidHookName.UseUnderscores -- Rank Math's own filter.
		return array(
			'descriptionField'    => self::NAME . ':description',
			'wordFormat'          => '%word%',
			'titleTemplate'       => (string) self::titles_and_meta_setting_read_fresh( 'pt_' . $post_type . '_title', '%title% %sep% %sitename%' ),
			'descriptionTemplate' => (string) self::titles_and_meta_setting_read_fresh( 'pt_' . $post_type . '_description', '' ),
			'words'               => array(
				'sep'      => html_entity_decode( $sep, ENT_QUOTES ),
				'sitename' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'sitedesc' => html_entity_decode( get_bloginfo( 'description' ), ENT_QUOTES ),
			),
			'url'                 => $post && 'publish' === $post->post_status ? get_permalink( $post ) : home_url( '/' ),
		);
	}

	public function read( array $field, int|string $object_id ): mixed {
		$post_id = (int) $object_id;
		$name    = self::name_of( $field );
		if ( 'noindex' === $name || 'nofollow' === $name ) {
			$robots = get_post_meta( $post_id, self::ROBOTS_META_KEY, true );
			if ( ! is_array( $robots ) || ! $robots ) {
				return self::ROBOTS_VALUE_AS_THE_COLLECTION;
			}
			return 'noindex' === $name
				? ( in_array( 'noindex', $robots, true ) ? 'noindex' : 'index' )
				: ( in_array( 'nofollow', $robots, true ) ? 'nofollow' : 'follow' );
		}
		$value = get_post_meta( $post_id, $field['name'], true );
		if ( 'pillar_content' === $name ) {
			return 'on' === $value;
		}
		if ( '' === $value ) {
			return null;
		}
		return 'facebook_image_id' === $name ? (int) $value : $value;
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		$post_id = (int) $object_id;
		$name    = self::name_of( $field );
		if ( 'noindex' === $name || 'nofollow' === $name ) {
			$this->write_robots_half( $post_id, $name, null === $value ? self::ROBOTS_VALUE_AS_THE_COLLECTION : (string) $value );
			return;
		}
		if ( 'facebook_image_id' === $name ) {
			$rank_math_image_url = $value ? wp_get_attachment_url( (int) $value ) : false;
			self::store_sanitized_or_delete_when_empty( $post_id, 'facebook_image', $rank_math_image_url ? $rank_math_image_url : null );
			self::store_sanitized_or_delete_when_empty( $post_id, $name, $rank_math_image_url ? (string) (int) $value : null );
			return;
		}
		if ( 'pillar_content' === $name ) {
			self::store_sanitized_or_delete_when_empty( $post_id, $name, $value ? 'on' : null );
			return;
		}
		self::store_sanitized_or_delete_when_empty( $post_id, $name, null === $value ? null : (string) $value );
	}

	private function write_robots_half( int $post_id, string $name, string $value ): void {
		$current_robots              = get_post_meta( $post_id, self::ROBOTS_META_KEY, true );
		$entry_has_robots_of_its_own = is_array( $current_robots ) && $current_robots;
		if ( self::ROBOTS_VALUE_AS_THE_COLLECTION === $value && ! $entry_has_robots_of_its_own ) {
			return;
		}
		$collection_robots     = self::with_index_unless_noindex( self::collection_robots( (string) get_post_type( $post_id ) ) );
		$robots                = $entry_has_robots_of_its_own ? array_values( $current_robots ) : $collection_robots;
		$robot_and_its_no_form = 'noindex' === $name ? array( 'index', 'noindex' ) : array( 'follow', 'nofollow' );
		if ( self::ROBOTS_VALUE_AS_THE_COLLECTION === $value ) {
			$value = in_array( $robot_and_its_no_form[1], $collection_robots, true ) ? $robot_and_its_no_form[1] : $robot_and_its_no_form[0];
		}
		$robots                     = array_values( array_diff( $robots, $robot_and_its_no_form ) );
		$rank_math_lists_this_robot = 'follow' !== $value && in_array( $value, $robot_and_its_no_form, true );
		if ( $rank_math_lists_this_robot ) {
			$robots[] = $value;
		}
		$robots                        = self::with_index_unless_noindex( $robots );
		$back_at_the_collection_robots = self::same_robots( $robots, $collection_robots );
		if ( $back_at_the_collection_robots ) {
			delete_post_meta( $post_id, self::ROBOTS_META_KEY );
		} else {
			update_post_meta( $post_id, self::ROBOTS_META_KEY, $robots );
		}
	}

	private static function collection_robots( string $post_type ): array {
		$collection_has_robots_of_its_own = self::is_on( self::titles_and_meta_setting_read_fresh( 'pt_' . $post_type . '_custom_robots', false ) );
		$own_or_site_robots               = $collection_has_robots_of_its_own
			? self::titles_and_meta_setting_read_fresh( 'pt_' . $post_type . '_robots', array() )
			: self::titles_and_meta_setting_read_fresh( 'robots_global', array() );
		return array_values( array_filter( (array) $own_or_site_robots, 'is_string' ) );
	}

	private static function with_index_unless_noindex( array $robots ): array {
		return in_array( 'noindex', $robots, true ) || in_array( 'index', $robots, true ) ? $robots : array_merge( $robots, array( 'index' ) );
	}

	private static function same_robots( array $first, array $second ): bool {
		$first  = array_unique( $first );
		$second = array_unique( $second );
		sort( $first );
		sort( $second );
		return $first === $second;
	}

	private static function titles_and_meta_setting_read_fresh( string $key, mixed $fallback ): mixed {
		$titles = get_option( 'rank-math-options-titles', array() );
		return is_array( $titles ) && array_key_exists( $key, $titles ) ? $titles[ $key ] : $fallback;
	}

	private static function is_on( mixed $value ): bool {
		return true === $value || 'on' === $value || 1 === $value || '1' === $value;
	}

	private static function name_of( array $field ): string {
		return substr( $field['id'], strlen( self::NAME ) + 1 );
	}

	private static function store_sanitized_or_delete_when_empty( int $post_id, string $name, ?string $value ): void {
		$key = self::META_KEY_PREFIX . $name;
		if ( null === $value || '' === $value ) {
			delete_post_meta( $post_id, $key );
			return;
		}
		if ( class_exists( '\RankMath\Rest\Sanitize' ) ) {
			$value = \RankMath\Rest\Sanitize::get()->sanitize( $key, $value );
		}
		update_post_meta( $post_id, $key, wp_slash( $value ) );
	}
}
