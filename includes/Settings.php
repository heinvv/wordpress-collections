<?php

namespace CollectionsDashboard;

final class Settings {

	private const OPTION_NAME = 'wpcollections_settings';
	public const DEFAULT_PATH = 'data';

	public function all(): array {
		$saved = get_option( self::OPTION_NAME, array() );
		return array(
			'path'        => is_string( $saved['path'] ?? null ) && '' !== $saved['path'] ? $saved['path'] : self::DEFAULT_PATH,
			'collections' => is_array( $saved['collections'] ?? null ) ? $saved['collections'] : array(),
		);
	}

	public function path(): string {
		return $this->all()['path'];
	}

	public function url( string $suffix = '' ): string {
		return home_url( '/' . $this->path() . ( '' === $suffix ? '' : '/' . ltrim( $suffix, '/' ) ) );
	}

	public function is_enabled( string $collection, bool $by_default = true ): bool {
		return (bool) ( $this->all()['collections'][ $collection ]['enabled'] ?? $by_default );
	}

	public function has_seo_tab( string $collection ): bool {
		return (bool) ( $this->all()['collections'][ $collection ]['seo'] ?? true );
	}

	public function collection_icon( string $collection ): string {
		return (string) ( $this->all()['collections'][ $collection ]['icon'] ?? '' );
	}

	public function field_visibility( string $collection, string $field_id, bool $default_form, bool $default_list ): array {
		$saved = $this->all()['collections'][ $collection ]['fields'][ $field_id ] ?? array();
		return array(
			'form' => (bool) ( $saved['form'] ?? $default_form ),
			'list' => (bool) ( $saved['list'] ?? $default_list ),
		);
	}

	public function field_order( string $collection ): array {
		$order = $this->all()['collections'][ $collection ]['order'] ?? array();
		return is_array( $order ) ? array_values( array_filter( $order, 'is_string' ) ) : array();
	}

	public function field_label( string $collection, string $field_id ): string {
		return (string) ( $this->all()['collections'][ $collection ]['fields'][ $field_id ]['label'] ?? '' );
	}

	public function field_section( string $collection, string $field_id ): ?string {
		$choice = $this->all()['collections'][ $collection ]['fields'][ $field_id ] ?? array();
		return isset( $choice['section'] ) ? (string) $choice['section'] : null;
	}

	public function field_width( string $collection, string $field_id ): string {
		return (string) ( $this->all()['collections'][ $collection ]['fields'][ $field_id ]['width'] ?? '' );
	}

	public function field_place( string $collection, string $field_id ): string {
		return (string) ( $this->all()['collections'][ $collection ]['fields'][ $field_id ]['place'] ?? '' );
	}

	public function save_path( string $path ): bool|\WP_Error {
		$path    = sanitize_title( $path );
		$problem = $this->path_problem( $path );
		if ( $problem ) {
			return new \WP_Error( 'wpcollections_path', $problem, array( 'status' => 422 ) );
		}
		$settings         = $this->all();
		$settings['path'] = $path;
		update_option( self::OPTION_NAME, $settings );
		return true;
	}

	public function path_problem( string $path ): ?string {
		if ( '' === $path ) {
			return __( 'Enter an address.', 'collections-dashboard' );
		}
		$reserved = array( 'wp-admin', 'wp-content', 'wp-includes', 'wp-json', 'wp-login', 'feed', 'embed', 'page', 'comments', 'search', 'author', 'category', 'tag' );
		if ( in_array( $path, $reserved, true ) ) {
			return __( 'WordPress uses this address itself. Choose another one.', 'collections-dashboard' );
		}
		$existing = get_posts(
			array(
				'name'        => $path,
				'post_type'   => array( 'page', 'post' ),
				'post_status' => array( 'publish', 'private', 'draft', 'future', 'pending' ),
				'numberposts' => 1,
			)
		);
		if ( $existing && 0 === (int) $existing[0]->post_parent ) {
			return sprintf(
				/* translators: %s: page title */
				__( 'The page "%s" already uses this address.', 'collections-dashboard' ),
				get_the_title( $existing[0] )
			);
		}
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $post_type ) {
			if ( is_string( $post_type->has_archive ) && $post_type->has_archive === $path ) {
				return __( 'An archive page already uses this address.', 'collections-dashboard' );
			}
		}
		return null;
	}

	public function switch_collection( string $collection, bool $enabled ): void {
		$settings = $this->all();
		$settings['collections'][ $collection ]['enabled'] = $enabled;
		update_option( self::OPTION_NAME, $settings );
	}

	public function save_collection( string $collection, bool $enabled, array $fields, array $order = array(), ?bool $seo = null, ?string $icon = null ): void {
		$settings                               = $this->all();
		$seo_tab_as_sent_or_as_it_was           = $seo ?? $settings['collections'][ $collection ]['seo'] ?? null;
		$icon_as_sent_or_as_it_was              = $icon ?? $settings['collections'][ $collection ]['icon'] ?? null;
		$settings['collections'][ $collection ] = array_filter(
			array(
				'enabled' => $enabled,
				'seo'     => $seo_tab_as_sent_or_as_it_was,
				'icon'    => '' === $icon_as_sent_or_as_it_was ? null : $icon_as_sent_or_as_it_was,
				'order'   => array_values( array_unique( array_filter( $order, 'is_string' ) ) ),
				'fields'  => array_map(
					static fn( $choice ) => self::with_section_if_chosen( $choice ) + array(
						'form'  => (bool) ( $choice['form'] ?? false ),
						'list'  => (bool) ( $choice['list'] ?? false ),
						'label' => (string) ( $choice['label'] ?? '' ),
						'place' => in_array( $choice['place'] ?? '', FieldCustomizer::PLACEMENTS, true ) ? $choice['place'] : '',
						'width' => in_array( $choice['width'] ?? '', FieldCustomizer::WIDTHS_SETUP_OFFERS, true ) ? $choice['width'] : '',
					),
					$fields
				),
			),
			static fn( $value ) => null !== $value
		);
		update_option( self::OPTION_NAME, $settings );
	}

	private static function with_section_if_chosen( array $choice ): array {
		return isset( $choice['section'] ) && is_string( $choice['section'] ) ? array( 'section' => $choice['section'] ) : array();
	}
}
