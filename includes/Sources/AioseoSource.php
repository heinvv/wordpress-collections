<?php

namespace CollectionsDashboard\Sources;

use AIOSEO\Plugin\Common\Models\Post as AioseoPost;
use CollectionsDashboard\Settings;

/**
 * The SEO fields of All in One SEO (AIOSEO): title, meta description, focus keyphrase, whether
 * search engines show and follow the page, canonical URL, cornerstone content, and the Facebook
 * title, description and image, which other social networks use too.
 *
 * AIOSEO keeps them in a table of its own, `aioseo_posts`, not in post meta. This source reads
 * and writes them only through AIOSEO's Post model: savePost() cleans the values, changes only
 * the fields it is given, copies some to post meta for translation plugins, refreshes AIOSEO's
 * cache and image data, and tells AIOSEO's add-ons. That is how AIOSEO's own quick edit saves.
 * It needs AIOSEO 4.9.8 or newer; older versions reset the fields they were not given.
 *
 * The robots are all or nothing in AIOSEO: "use the default settings", or the post's own set. So
 * the two robots fields here write the set together: changing one keeps the other as it was, and
 * the post goes back to the defaults when both are back to the collection's.
 *
 * Left out: the TruSEO scores and additional keyphrases, schema, and Pro features.
 */
final class AioseoSource implements FieldSource {

	public const NAME = 'aioseo';

	public const LABEL = 'All in One SEO';

	/** The first version whose savePost() changes only the fields it is given. */
	private const MINIMUM_VERSION = '4.9.8';

	/** The value of a robots field that leaves it to the collection. */
	private const AS_COLLECTION = 'default';

	/** AIOSEO's robots flags, as savePost() takes them, besides noindex and nofollow. */
	private const OTHER_ROBOTS = array( 'noarchive', 'noimageindex', 'notranslate', 'nosnippet', 'noodp' );

	public function __construct( private ?Settings $settings = null ) {}

	public function name(): string {
		return self::NAME;
	}

	public function label(): string {
		return self::LABEL;
	}

	public static function is_active(): bool {
		return defined( 'AIOSEO_VERSION' ) && version_compare( AIOSEO_VERSION, self::MINIMUM_VERSION, '>=' ) && function_exists( 'aioseo' ) && class_exists( AioseoPost::class );
	}

	/** Whether AIOSEO has its box in the editor of this post type: it can be turned off per post type in Search Appearance. */
	public static function is_available( string $post_type ): bool {
		if ( ! self::is_active() || ! is_post_type_viewable( $post_type ) ) {
			return false;
		}
		$type = self::post_type_options( $post_type );
		return null !== $type && ! empty( $type['advanced']['showMetaBox'] ?? true );
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		if ( SeoPlugins::chosen() !== self::class || ! self::is_available( $post_type ) || ! ( $this->settings ?? new Settings() )->has_seo_tab( $post_type ) ) {
			return array();
		}
		$robots = self::collection_robots( $post_type );
		$fields = array(
			$this->field(
				'title',
				'text',
				__( 'SEO title', 'collections-dashboard' ),
				array(
					'width'        => 'full',
					'instructions' => __( 'The title in search results. Empty means AIOSEO’s template for this collection.', 'collections-dashboard' ),
					'preview'      => $this->preview( $post_type, $post_id ),
				)
			),
			$this->field( 'description', 'textarea', __( 'Meta description', 'collections-dashboard' ), array( 'instructions' => __( 'The text under the title in search results.', 'collections-dashboard' ) ) ),
			$this->field(
				'focus_keyword',
				'text',
				__( 'Focus keyphrase', 'collections-dashboard' ),
				array(
					'width'        => 'full',
					'instructions' => __( 'The search words this page should be found for. AIOSEO uses it in its analysis in WordPress.', 'collections-dashboard' ),
				)
			),
			$this->robots_field( 'noindex', __( 'Show in search results', 'collections-dashboard' ), $robots['noindex'], array( 'index', 'noindex' ) ),
			$this->robots_field( 'nofollow', __( 'Search engines follow its links', 'collections-dashboard' ), $robots['nofollow'], array( 'follow', 'nofollow' ) ),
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
			$this->field( 'pillar_content', 'true_false', __( 'Cornerstone content', 'collections-dashboard' ), array( 'instructions' => __( 'One of the most important pages of the website.', 'collections-dashboard' ) ) ),
		);
		if ( ! empty( self::options()['social']['facebook']['general']['enable'] ?? true ) ) {
			$social = __( 'Social media', 'collections-dashboard' );
			array_push(
				$fields,
				$this->field(
					'og_title',
					'text',
					__( 'Social title', 'collections-dashboard' ),
					array(
						'section' => $social,
						'width'   => 'full',
					)
				),
				$this->field( 'og_description', 'textarea', __( 'Social description', 'collections-dashboard' ), array( 'section' => $social ) ),
				$this->field(
					'og_image',
					'image',
					__( 'Social image', 'collections-dashboard' ),
					array(
						'section'      => $social,
						'instructions' => __( 'Shown when the page is shared. Empty means AIOSEO’s choice for this collection.', 'collections-dashboard' ),
						'mimeTypes'    => 'jpg, jpeg, png, gif, webp',
					)
				)
			);
		}
		return $fields;
	}

	/** A field whose name is the column in AIOSEO's table. */
	private function field( string $name, string $type, string $label, array $extra = array() ): array {
		return Field::describe(
			self::NAME . ':' . $name,
			self::NAME,
			$type,
			$label,
			$name,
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
	 * @param string[] $values The value for yes and for no.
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
			)
		);
	}

	/**
	 * What the app needs to show a search result as Google would: AIOSEO's templates for this
	 * collection, the tags they use (#post_title, #separator_sa), and the address of the entry.
	 */
	private function preview( string $post_type, int $post_id ): array {
		$post = $post_id ? get_post( $post_id ) : null;
		$type = self::post_type_options( $post_type ) ?? array();
		return array(
			'descriptionField'    => self::NAME . ':description',
			'wordFormat'          => '#word',
			'titleTemplate'       => (string) ( $type['title'] ?? '#post_title #separator_sa #site_title' ),
			'descriptionTemplate' => (string) ( $type['metaDescription'] ?? '' ),
			'words'               => array(
				'separator_sa' => html_entity_decode( (string) ( self::options()['searchAppearance']['global']['separator'] ?? '-' ), ENT_QUOTES ),
				'site_title'   => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'tagline'      => html_entity_decode( get_bloginfo( 'description' ), ENT_QUOTES ),
			),
			'url'                 => $post && 'publish' === $post->post_status ? get_permalink( $post ) : home_url( '/' ),
		);
	}

	public function read( array $field, int|string $object_id ): mixed {
		$post = AioseoPost::getPost( (int) $object_id );
		switch ( $field['name'] ) {
			case 'noindex':
			case 'nofollow':
				if ( $post->robots_default ) {
					return self::AS_COLLECTION;
				}
				$is_no = (bool) $post->{'robots_' . $field['name']};
				return 'noindex' === $field['name'] ? ( $is_no ? 'noindex' : 'index' ) : ( $is_no ? 'nofollow' : 'follow' );
			case 'pillar_content':
				return (bool) $post->pillar_content;
			case 'focus_keyword':
				return self::focus_keyword( $post );
			case 'og_image':
				// Only an image of its own: AIOSEO's other choices (featured image, first image) are the collection's.
				$id = 'custom_image' === $post->og_image_type && $post->og_image_custom_url ? attachment_url_to_postid( $post->og_image_custom_url ) : 0;
				return $id ? $id : null;
			default:
				$value = $post->{$field['name']};
				return null === $value || '' === $value ? null : (string) $value;
		}
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		$post_id = (int) $object_id;
		$name    = $field['name'];
		switch ( $name ) {
			case 'noindex':
			case 'nofollow':
				$data = $this->robots( $post_id, $name, null === $value ? self::AS_COLLECTION : (string) $value );
				break;
			case 'pillar_content':
				$data = array( 'pillar_content' => (bool) $value );
				break;
			case 'focus_keyword':
				$data = self::with_focus_keyword( AioseoPost::getPost( $post_id ), null === $value ? '' : (string) $value );
				break;
			case 'og_image':
				$url  = $value ? wp_get_attachment_url( (int) $value ) : false;
				$data = $url
					? array(
						'og_image_type'       => 'custom_image',
						'og_image_custom_url' => $url,
					)
					: array(
						'og_image_type'       => 'default',
						'og_image_custom_url' => null,
					);
				break;
			default:
				$data = array( $name => null === $value || '' === $value ? null : (string) $value );
		}
		if ( $data ) {
			AioseoPost::savePost( $post_id, $data );
		}
	}

	/**
	 * The robots to save when one of the two fields changes. A post on the defaults starts from the
	 * collection's robots, so the other field and AIOSEO's other robots stay as they were. Back
	 * at the collection's robots, the post goes back to the defaults, so later changes to the
	 * collection apply again.
	 */
	private function robots( int $post_id, string $name, string $value ): array {
		$post = AioseoPost::getPost( $post_id );
		if ( self::AS_COLLECTION === $value && $post->robots_default ) {
			return array();
		}
		$collection = self::collection_robots( (string) get_post_type( $post_id ) );
		$robots     = array();
		foreach ( $collection as $flag => $is_on ) {
			$robots[ $flag ] = $post->robots_default ? $is_on : (bool) $post->{'robots_' . $flag};
		}
		$robots[ $name ] = self::AS_COLLECTION === $value ? $collection[ $name ] : in_array( $value, array( 'noindex', 'nofollow' ), true );
		if ( $robots === $collection ) {
			// As AIOSEO's quick edit does: the flags are off while the defaults are used.
			return array( 'default' => true ) + array_fill_keys( array_keys( $robots ), false );
		}
		return array( 'default' => false ) + $robots;
	}

	/**
	 * The robots a post of this collection has on AIOSEO's defaults, as AIOSEO works them out: the
	 * collection's own robots, else the site's; noindex when the collection is not shown in
	 * search results at all.
	 *
	 * @return array<string, bool> Each flag (noindex, nofollow, …) and whether it is on.
	 */
	private static function collection_robots( string $post_type ): array {
		$type   = self::post_type_options( $post_type );
		$robots = array_fill_keys( array_merge( array( 'noindex', 'nofollow' ), self::OTHER_ROBOTS ), false );
		if ( null === $type ) {
			return $robots;
		}
		$meta = $type['advanced']['robotsMeta'] ?? array();
		if ( ! $meta || ! empty( $meta['default'] ) ) {
			$meta = self::options()['searchAppearance']['advanced']['globalRobotsMeta'] ?? array();
		}
		if ( empty( $meta['default'] ) ) {
			foreach ( $robots as $flag => $is_on ) {
				$robots[ $flag ] = ! empty( $meta[ $flag ] );
			}
		}
		if ( false === ( $type['show'] ?? true ) ) {
			$robots['noindex'] = true;
		}
		return $robots;
	}

	/** The focus keyphrase: in its own column since AIOSEO 5, before that in the keyphrases. */
	private static function focus_keyword( AioseoPost $post ): ?string {
		if ( method_exists( AioseoPost::class, 'getKeywordColumnsWithLegacyFallback' ) ) {
			$keyword = AioseoPost::getKeywordColumnsWithLegacyFallback( $post )['focus_keyword'];
		} else {
			$keyphrases = json_decode( (string) wp_json_encode( $post->keyphrases ), true );
			$keyword    = $keyphrases['focus']['keyphrase'] ?? '';
		}
		return is_string( $keyword ) && '' !== $keyword ? $keyword : null;
	}

	/**
	 * The data to save a new focus keyphrase, as AIOSEO's own API does: in the keyphrases, keeping
	 * the additional ones and the synonyms, and in the keyword columns that AIOSEO 5 reads.
	 */
	private static function with_focus_keyword( AioseoPost $post, string $keyword ): array {
		$keyphrases = json_decode( (string) wp_json_encode( $post->keyphrases ), true );
		$keyphrases = is_array( $keyphrases ) ? $keyphrases : array();
		$focus      = isset( $keyphrases['focus'] ) && is_array( $keyphrases['focus'] ) ? $keyphrases['focus'] : array();

		$focus['keyphrase']  = sanitize_text_field( $keyword );
		$keyphrases['focus'] = $focus;
		$data                = array( 'keyphrases' => $keyphrases );
		if ( method_exists( AioseoPost::class, 'getKeywordColumnsFromKeyphrases' ) ) {
			$columns                     = AioseoPost::getKeywordColumnsFromKeyphrases( $keyphrases );
			$data['focus_keyword']       = $columns['focus_keyword'];
			$data['additional_keywords'] = $columns['additional_keywords'];
		}
		return $data;
	}

	/** AIOSEO's Search Appearance settings of a post type, or null when it has none. */
	private static function post_type_options( string $post_type ): ?array {
		// The flattened settings, as AIOSEO reads them itself: walking its option objects loses track.
		$type = aioseo()->dynamicOptions->all()['searchAppearance']['postTypes'][ $post_type ] ?? null;
		return is_array( $type ) ? $type : null;
	}

	private static function options(): array {
		return (array) aioseo()->options->all();
	}
}
