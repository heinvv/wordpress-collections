<?php

namespace CollectionsDashboard\Sources;

use CollectionsDashboard\Settings;

final class YoastSource implements FieldSource {

	public const NAME = 'yoast';

	public const TAB = 'seo';

	public const LABEL = 'Yoast SEO';

	private const META_KEY_PREFIX = '_yoast_wpseo_';

	private const VALUES_AS_POST_TYPE = array(
		'meta-robots-noindex'  => '0',
		'meta-robots-nofollow' => '0',
		'is_cornerstone'       => '0',
	);

	public function __construct( private ?Settings $settings = null ) {}

	public function name(): string {
		return self::NAME;
	}

	public function label(): string {
		return self::LABEL;
	}

	public static function is_active(): bool {
		return defined( 'WPSEO_VERSION' ) && class_exists( 'WPSEO_Options' );
	}

	public static function is_available( string $post_type ): bool {
		return self::is_active() && is_post_type_viewable( $post_type ) && false !== \WPSEO_Options::get( 'display-metabox-pt-' . $post_type, true );
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		if ( ! SeoPlugins::fills_the_tab( self::class ) || ! self::is_available( $post_type ) || ! ( $this->settings ?? new Settings() )->has_seo_tab( $post_type ) ) {
			return array();
		}
		$is_indexed = ! \WPSEO_Options::get( 'noindex-' . $post_type, false );
		$fields     = array(
			$this->field(
				'title',
				'text',
				__( 'SEO title', 'collections-dashboard' ),
				array(
					'width'        => 'full',
					'instructions' => __( 'The title in search results. Empty means Yoast’s template for this collection.', 'collections-dashboard' ),
					'preview'      => $this->search_result_preview( $post_type, $post_id ),
				)
			),
			$this->field( 'metadesc', 'textarea', __( 'Meta description', 'collections-dashboard' ), array( 'instructions' => __( 'The text under the title in search results.', 'collections-dashboard' ) ) ),
			$this->field(
				'focuskw',
				'text',
				__( 'Focus keyphrase', 'collections-dashboard' ),
				array(
					'width'        => 'full',
					'instructions' => __( 'The search words this page should be found for. Yoast uses it in its analysis in WordPress.', 'collections-dashboard' ),
				)
			),
			$this->field(
				'meta-robots-noindex',
				'select',
				__( 'Show in search results', 'collections-dashboard' ),
				array(
					'shownByDefault' => false,
					'choices'        => array(
						array(
							'value' => '0',
							'label' => $is_indexed
								? __( 'As the collection: yes', 'collections-dashboard' )
								: __( 'As the collection: no', 'collections-dashboard' ),
						),
						array(
							'value' => '2',
							'label' => __( 'Yes', 'collections-dashboard' ),
						),
						array(
							'value' => '1',
							'label' => __( 'No', 'collections-dashboard' ),
						),
					),
					'default_value'  => '0',
				)
			),
			$this->field(
				'meta-robots-nofollow',
				'select',
				__( 'Search engines follow its links', 'collections-dashboard' ),
				array(
					'shownByDefault' => false,
					'choices'        => array(
						array(
							'value' => '0',
							'label' => __( 'Yes', 'collections-dashboard' ),
						),
						array(
							'value' => '1',
							'label' => __( 'No', 'collections-dashboard' ),
						),
					),
					'default_value'  => '0',
				)
			),
			$this->field(
				'canonical',
				'url',
				__( 'Canonical URL', 'collections-dashboard' ),
				array(
					'shownByDefault' => false,
					'width'          => 'full',
					'instructions'   => __( 'Only when this page copies another one: the address of the original.', 'collections-dashboard' ),
				)
			),
			$this->field( 'is_cornerstone', 'true_false', __( 'Cornerstone content', 'collections-dashboard' ), array( 'instructions' => __( 'One of the most important pages of the website.', 'collections-dashboard' ) ) ),
		);
		if ( \WPSEO_Options::get( 'opengraph', true ) ) {
			$social = __( 'Social media', 'collections-dashboard' );
			array_push(
				$fields,
				$this->field(
					'opengraph-title',
					'text',
					__( 'Social title', 'collections-dashboard' ),
					array(
						'section' => $social,
						'width'   => 'full',
					)
				),
				$this->field( 'opengraph-description', 'textarea', __( 'Social description', 'collections-dashboard' ), array( 'section' => $social ) ),
				$this->field(
					'opengraph-image-id',
					'image',
					__( 'Social image', 'collections-dashboard' ),
					array(
						'section'      => $social,
						'instructions' => __( 'Shown when the page is shared. Empty means the featured image.', 'collections-dashboard' ),
						'mimeTypes'    => 'jpg, jpeg, png, gif, webp',
					)
				)
			);
		}
		return $fields;
	}

	private function field( string $name, string $type, string $label, array $extra = array() ): array {
		return Field::describe(
			'yoast:' . $name,
			self::NAME,
			$type,
			$label,
			self::META_KEY_PREFIX . $name,
			array(
				'tab'            => self::TAB,
				'placement'      => 'main',
				'listPreference' => null,
				'section'        => SeoPlugins::section( self::LABEL, (string) ( $extra['section'] ?? '' ) ),
			) + $extra
		);
	}

	private function search_result_preview( string $post_type, int $post_id ): array {
		$post = $post_id ? get_post( $post_id ) : null;
		return array(
			'descriptionField'    => 'yoast:metadesc',
			'wordFormat'          => '%%word%%',
			'titleTemplate'       => (string) \WPSEO_Options::get( 'title-' . $post_type, '%%title%% %%page%% %%sep%% %%sitename%%' ),
			'descriptionTemplate' => (string) \WPSEO_Options::get( 'metadesc-' . $post_type, '' ),
			'words'               => array(
				'sep'      => function_exists( 'YoastSEO' ) ? html_entity_decode( YoastSEO()->helpers->options->get_title_separator(), ENT_QUOTES ) : '-',
				'sitename' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'sitedesc' => html_entity_decode( get_bloginfo( 'description' ), ENT_QUOTES ),
			),
			'url'                 => $post && 'publish' === $post->post_status ? get_permalink( $post ) : home_url( '/' ),
		);
	}

	public function read( array $field, int|string $object_id ): mixed {
		$value = get_post_meta( (int) $object_id, $field['name'], true );
		$name  = substr( $field['name'], strlen( self::META_KEY_PREFIX ) );
		if ( '' === $value ) {
			return self::VALUES_AS_POST_TYPE[ $name ] ?? null;
		}
		return 'opengraph-image-id' === $name ? (int) $value : $value;
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		$post_id = (int) $object_id;
		$name    = substr( $field['name'], strlen( self::META_KEY_PREFIX ) );
		if ( 'opengraph-image-id' === $name ) {
			$image_url_that_yoast_reads = $value ? wp_get_attachment_url( (int) $value ) : false;
			self::store_or_delete_meta_when_empty( $post_id, 'opengraph-image', $image_url_that_yoast_reads ? $image_url_that_yoast_reads : null );
			self::store_or_delete_meta_when_empty( $post_id, $name, $image_url_that_yoast_reads ? (string) (int) $value : null );
			return;
		}
		if ( is_bool( $value ) ) {
			$value = $value ? '1' : '0';
		}
		self::store_or_delete_meta_when_empty( $post_id, $name, null === $value || ( self::VALUES_AS_POST_TYPE[ $name ] ?? null ) === $value ? null : (string) $value );
	}

	private static function store_or_delete_meta_when_empty( int $post_id, string $name, ?string $value ): void {
		if ( null === $value || '' === $value ) {
			delete_post_meta( $post_id, self::META_KEY_PREFIX . $name );
		} else {
			update_post_meta( $post_id, self::META_KEY_PREFIX . $name, wp_slash( $value ) );
		}
	}
}
