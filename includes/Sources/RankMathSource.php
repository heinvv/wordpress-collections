<?php

namespace CollectionsDashboard\Sources;

use CollectionsDashboard\Settings;

/**
 * The SEO fields of Rank Math: title, meta description, focus keywords, whether search engines
 * show and follow the page, canonical URL, pillar content, and the Facebook title, description
 * and image, which other social networks use too.
 *
 * Rank Math keeps them as post meta that starts with `rank_math_`, and fills in its variables
 * (%title%, %sep%) when the page is shown, so there is nothing to rebuild after publishing. Values
 * are cleaned with Rank Math's own sanitizer, as its editor does. Its scores and schema are left out.
 *
 * The robots are one list in `rank_math_robots`, such as ['noindex', 'nofollow']. An empty list
 * means "as the collection"; a list replaces the collection's robots as a whole. So the two robots
 * fields here write the list together: changing one keeps the other as it was, and the list goes
 * when both are back to the collection's.
 *
 * The fields are on the SEO tab where Rank Math has its box. The fields that can take a page out
 * of search engines are off until an admin turns them on.
 */
final class RankMathSource implements FieldSource {

	public const NAME = 'rankmath';

	public const LABEL = 'Rank Math';

	private const PREFIX = 'rank_math_';

	private const ROBOTS = 'rank_math_robots';

	/** The value of a robots field that leaves it to the collection. */
	private const AS_COLLECTION = 'default';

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

	/**
	 * Whether Rank Math has its box in the editor of this post type: it hides it where its
	 * Titles & Meta settings say so, for attachments by default, and for web stories.
	 */
	public static function is_available( string $post_type ): bool {
		if ( ! self::is_active() || ! is_post_type_viewable( $post_type ) ) {
			return false;
		}
		$has_box = self::is_on( self::option( 'pt_' . $post_type . '_add_meta_box', 'web-story' !== $post_type ) );
		return false !== apply_filters( 'rank_math/metabox/add_seo_metabox', $has_box ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.ValidHookName.UseUnderscores -- Rank Math's own filter.
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		if ( SeoPlugins::chosen() !== self::class || ! self::is_available( $post_type ) || ! ( $this->settings ?? new Settings() )->has_seo_tab( $post_type ) ) {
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
					'preview'      => $this->preview( $post_type, $post_id ),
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
			'' === $meta ? self::PREFIX . $name : $meta,
			array(
				'tab'            => YoastSource::TAB,
				'placement'      => 'main',
				'listPreference' => null,
			) + $extra
		);
	}

	/**
	 * One of the two robots fields: "as the collection", or a choice of its own.
	 *
	 * @param string[] $values The value for yes and for no, as Rank Math stores them.
	 */
	private function robots_field( string $name, string $label, bool $is_no_for_collection, array $values ): array {
		return $this->field(
			$name,
			'select',
			$label,
			array(
				'shownByDefault' => false,
				'choices'        => array(
					array(
						'value' => self::AS_COLLECTION,
						'label' => $is_no_for_collection
							? __( 'As the collection: no', 'collections-dashboard' )
							: __( 'As the collection: yes', 'collections-dashboard' ),
					),
					array(
						'value' => $values[0],
						'label' => __( 'Yes', 'collections-dashboard' ),
					),
					array(
						'value' => $values[1],
						'label' => __( 'No', 'collections-dashboard' ),
					),
				),
				'default_value'  => self::AS_COLLECTION,
			),
			self::ROBOTS
		);
	}

	/**
	 * What the app needs to show a search result as Google would: Rank Math's templates for this
	 * collection, the words they use, and the address of the entry.
	 */
	private function preview( string $post_type, int $post_id ): array {
		$post = $post_id ? get_post( $post_id ) : null;
		$sep  = (string) apply_filters( 'rank_math/settings/title_separator', (string) self::option( 'title_separator', '-' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.ValidHookName.UseUnderscores -- Rank Math's own filter.
		return array(
			'descriptionField'    => self::NAME . ':description',
			'wordFormat'          => '%word%',
			'titleTemplate'       => (string) self::option( 'pt_' . $post_type . '_title', '%title% %sep% %sitename%' ),
			'descriptionTemplate' => (string) self::option( 'pt_' . $post_type . '_description', '' ),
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
			$robots = get_post_meta( $post_id, self::ROBOTS, true );
			if ( ! is_array( $robots ) || ! $robots ) {
				return self::AS_COLLECTION;
			}
			// A list without noindex shows the page: Rank Math adds index itself.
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
			$this->write_robots( $post_id, $name, null === $value ? self::AS_COLLECTION : (string) $value );
			return;
		}
		if ( 'facebook_image_id' === $name ) {
			// Rank Math reads the address of the image, and keeps the id next to it.
			$url = $value ? wp_get_attachment_url( (int) $value ) : false;
			self::put( $post_id, 'facebook_image', $url ? $url : null );
			self::put( $post_id, $name, $url ? (string) (int) $value : null );
			return;
		}
		if ( 'pillar_content' === $name ) {
			self::put( $post_id, $name, $value ? 'on' : null );
			return;
		}
		self::put( $post_id, $name, null === $value ? null : (string) $value );
	}

	/**
	 * Sets one half of the robots list. The list starts from the collection's robots, as Rank
	 * Math's editor does, so the other half and any other robots stay as they were. Back at the
	 * collection's robots, the list goes, so later changes to the collection apply again.
	 */
	private function write_robots( int $post_id, string $name, string $value ): void {
		$current = get_post_meta( $post_id, self::ROBOTS, true );
		$is_own  = is_array( $current ) && $current;
		if ( self::AS_COLLECTION === $value && ! $is_own ) {
			return;
		}
		$collection = self::with_index( self::collection_robots( (string) get_post_type( $post_id ) ) );
		$robots     = $is_own ? array_values( $current ) : $collection;
		$pair       = 'noindex' === $name ? array( 'index', 'noindex' ) : array( 'follow', 'nofollow' );
		if ( self::AS_COLLECTION === $value ) {
			$value = in_array( $pair[1], $collection, true ) ? $pair[1] : $pair[0];
		}
		$robots = array_values( array_diff( $robots, $pair ) );
		// Rank Math lists index, but never follow: following is what happens without nofollow.
		if ( 'follow' !== $value && in_array( $value, $pair, true ) ) {
			$robots[] = $value;
		}
		$robots = self::with_index( $robots );
		if ( self::same_robots( $robots, $collection ) ) {
			delete_post_meta( $post_id, self::ROBOTS );
		} else {
			update_post_meta( $post_id, self::ROBOTS, $robots );
		}
	}

	/** The robots of a collection: its own where Rank Math is told so, else the site's. */
	private static function collection_robots( string $post_type ): array {
		$robots = self::is_on( self::option( 'pt_' . $post_type . '_custom_robots', false ) )
			? self::option( 'pt_' . $post_type . '_robots', array() )
			: self::option( 'robots_global', array() );
		return array_values( array_filter( (array) $robots, 'is_string' ) );
	}

	/** Adds index to a list without noindex, as Rank Math's editor does. */
	private static function with_index( array $robots ): array {
		return in_array( 'noindex', $robots, true ) || in_array( 'index', $robots, true ) ? $robots : array_merge( $robots, array( 'index' ) );
	}

	private static function same_robots( array $first, array $second ): bool {
		$first  = array_unique( $first );
		$second = array_unique( $second );
		sort( $first );
		sort( $second );
		return $first === $second;
	}

	/** One of Rank Math's Titles & Meta settings, read fresh: Rank Math keeps its own copy per request. */
	private static function option( string $key, mixed $fallback ): mixed {
		$titles = get_option( 'rank-math-options-titles', array() );
		return is_array( $titles ) && array_key_exists( $key, $titles ) ? $titles[ $key ] : $fallback;
	}

	private static function is_on( mixed $value ): bool {
		return true === $value || 'on' === $value || 1 === $value || '1' === $value;
	}

	private static function name_of( array $field ): string {
		return substr( $field['id'], strlen( self::NAME ) + 1 );
	}

	/** Stores a value cleaned by Rank Math's sanitizer, or removes the meta for an empty one, as Rank Math does itself. */
	private static function put( int $post_id, string $name, ?string $value ): void {
		$key = self::PREFIX . $name;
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
