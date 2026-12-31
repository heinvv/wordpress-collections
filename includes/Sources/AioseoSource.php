<?php

namespace CollectionsDashboard\Sources;

use AIOSEO\Plugin\Common\Models\Post as AioseoPost;
use CollectionsDashboard\Settings;

final class AioseoSource implements FieldSource {

	public const NAME = 'aioseo';

	public const LABEL = 'All in One SEO';

	private const PARTIAL_SAVE_POST_VERSION = '4.9.8';

	private const ROBOTS_VALUE_AS_THE_COLLECTION = 'default';

	private const OTHER_ROBOTS_FLAGS = array( 'noarchive', 'noimageindex', 'notranslate', 'nosnippet', 'noodp' );

	public function __construct( private ?Settings $settings = null ) {}

	public function name(): string {
		return self::NAME;
	}

	public function label(): string {
		return self::LABEL;
	}

	public static function is_active(): bool {
		return defined( 'AIOSEO_VERSION' ) && version_compare( AIOSEO_VERSION, self::PARTIAL_SAVE_POST_VERSION, '>=' ) && function_exists( 'aioseo' ) && class_exists( AioseoPost::class );
	}

	public static function is_available( string $post_type ): bool {
		if ( ! self::is_active() || ! is_post_type_viewable( $post_type ) ) {
			return false;
		}
		$search_appearance = self::search_appearance_of_post_type( $post_type );
		return null !== $search_appearance && ! empty( $search_appearance['advanced']['showMetaBox'] ?? true );
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		if ( ! SeoPlugins::fills_the_tab( self::class ) || ! self::is_available( $post_type ) || ! ( $this->settings ?? new Settings() )->has_seo_tab( $post_type ) ) {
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
					'preview'      => $this->search_result_preview( $post_type, $post_id ),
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

	private function field( string $aioseo_table_column, string $type, string $label, array $extra = array() ): array {
		return Field::describe(
			self::NAME . ':' . $aioseo_table_column,
			self::NAME,
			$type,
			$label,
			$aioseo_table_column,
			array(
				'tab'            => YoastSource::TAB,
				'placement'      => 'main',
				'listPreference' => null,
				'section'        => SeoPlugins::section( self::LABEL, (string) ( $extra['section'] ?? '' ) ),
			) + $extra
		);
	}

	private function robots_field( string $name, string $label, bool $is_no_for_collection, array $values_for_yes_and_no ): array {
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
						'value' => $values_for_yes_and_no[0],
						'label' => __( 'Yes', 'collections-dashboard' ),
					),
					array(
						'value' => $values_for_yes_and_no[1],
						'label' => __( 'No', 'collections-dashboard' ),
					),
				),
				'default_value'  => self::ROBOTS_VALUE_AS_THE_COLLECTION,
			)
		);
	}

	private function search_result_preview( string $post_type, int $post_id ): array {
		$post              = $post_id ? get_post( $post_id ) : null;
		$search_appearance = self::search_appearance_of_post_type( $post_type ) ?? array();
		return array(
			'descriptionField'    => self::NAME . ':description',
			'wordFormat'          => '#word',
			'titleTemplate'       => (string) ( $search_appearance['title'] ?? '#post_title #separator_sa #site_title' ),
			'descriptionTemplate' => (string) ( $search_appearance['metaDescription'] ?? '' ),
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
					return self::ROBOTS_VALUE_AS_THE_COLLECTION;
				}
				$is_no = (bool) $post->{'robots_' . $field['name']};
				return 'noindex' === $field['name'] ? ( $is_no ? 'noindex' : 'index' ) : ( $is_no ? 'nofollow' : 'follow' );
			case 'pillar_content':
				return (bool) $post->pillar_content;
			case 'focus_keyword':
				return self::focus_keyphrase( $post );
			case 'og_image':
				$id_of_an_image_of_its_own = 'custom_image' === $post->og_image_type && $post->og_image_custom_url ? attachment_url_to_postid( $post->og_image_custom_url ) : 0;
				return $id_of_an_image_of_its_own ? $id_of_an_image_of_its_own : null;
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
				$data = $this->robots_to_save( $post_id, $name, null === $value ? self::ROBOTS_VALUE_AS_THE_COLLECTION : (string) $value );
				break;
			case 'pillar_content':
				$data = array( 'pillar_content' => (bool) $value );
				break;
			case 'focus_keyword':
				$data = self::focus_keyphrase_data( AioseoPost::getPost( $post_id ), null === $value ? '' : (string) $value );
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

	private function robots_to_save( int $post_id, string $name, string $value ): array {
		$post = AioseoPost::getPost( $post_id );
		if ( self::ROBOTS_VALUE_AS_THE_COLLECTION === $value && $post->robots_default ) {
			return array();
		}
		$collection_robots = self::collection_robots( (string) get_post_type( $post_id ) );
		$robots            = array();
		foreach ( $collection_robots as $flag => $is_on ) {
			$robots[ $flag ] = $post->robots_default ? $is_on : (bool) $post->{'robots_' . $flag};
		}
		$robots[ $name ] = self::ROBOTS_VALUE_AS_THE_COLLECTION === $value ? $collection_robots[ $name ] : in_array( $value, array( 'noindex', 'nofollow' ), true );
		if ( $robots === $collection_robots ) {
			$flags_off_with_defaults = array_fill_keys( array_keys( $robots ), false );
			return array( 'default' => true ) + $flags_off_with_defaults;
		}
		return array( 'default' => false ) + $robots;
	}

	private static function collection_robots( string $post_type ): array {
		$search_appearance = self::search_appearance_of_post_type( $post_type );
		$is_on_by_flag     = array_fill_keys( array_merge( array( 'noindex', 'nofollow' ), self::OTHER_ROBOTS_FLAGS ), false );
		if ( null === $search_appearance ) {
			return $is_on_by_flag;
		}
		$robots_meta           = $search_appearance['advanced']['robotsMeta'] ?? array();
		$uses_site_robots_meta = ! $robots_meta || ! empty( $robots_meta['default'] );
		if ( $uses_site_robots_meta ) {
			$robots_meta = self::options()['searchAppearance']['advanced']['globalRobotsMeta'] ?? array();
		}
		if ( empty( $robots_meta['default'] ) ) {
			foreach ( $is_on_by_flag as $flag => $is_on ) {
				$is_on_by_flag[ $flag ] = ! empty( $robots_meta[ $flag ] );
			}
		}
		$collection_hidden_from_search = false === ( $search_appearance['show'] ?? true );
		if ( $collection_hidden_from_search ) {
			$is_on_by_flag['noindex'] = true;
		}
		return $is_on_by_flag;
	}

	private static function focus_keyphrase( AioseoPost $post ): ?string {
		$has_keyword_columns = method_exists( AioseoPost::class, 'getKeywordColumnsWithLegacyFallback' );
		if ( $has_keyword_columns ) {
			$keyword = AioseoPost::getKeywordColumnsWithLegacyFallback( $post )['focus_keyword'];
		} else {
			$keyphrases = json_decode( (string) wp_json_encode( $post->keyphrases ), true );
			$keyword    = $keyphrases['focus']['keyphrase'] ?? '';
		}
		return is_string( $keyword ) && '' !== $keyword ? $keyword : null;
	}

	private static function focus_keyphrase_data( AioseoPost $post, string $keyword ): array {
		$keyphrases = json_decode( (string) wp_json_encode( $post->keyphrases ), true );
		$keyphrases = is_array( $keyphrases ) ? $keyphrases : array();
		$focus      = isset( $keyphrases['focus'] ) && is_array( $keyphrases['focus'] ) ? $keyphrases['focus'] : array();

		$focus['keyphrase']  = sanitize_text_field( $keyword );
		$keyphrases['focus'] = $focus;
		$data                = array( 'keyphrases' => $keyphrases );
		$has_keyword_columns = method_exists( AioseoPost::class, 'getKeywordColumnsFromKeyphrases' );
		if ( $has_keyword_columns ) {
			$columns                     = AioseoPost::getKeywordColumnsFromKeyphrases( $keyphrases );
			$data['focus_keyword']       = $columns['focus_keyword'];
			$data['additional_keywords'] = $columns['additional_keywords'];
		}
		return $data;
	}

	private static function search_appearance_of_post_type( string $post_type ): ?array {
		$flattened_aioseo_settings = aioseo()->dynamicOptions->all();
		$search_appearance         = $flattened_aioseo_settings['searchAppearance']['postTypes'][ $post_type ] ?? null;
		return is_array( $search_appearance ) ? $search_appearance : null;
	}

	private static function options(): array {
		return (array) aioseo()->options->all();
	}
}
