<?php

namespace CollectionsDashboard;

final class Settings {

	private const OPTION       = 'wpcollections_settings';
	public const DEFAULT_PATH  = 'data';

	/** @return array{path: string, collections: array<string, array{enabled?: bool, order?: string[], fields?: array<string, array{form?: bool, list?: bool, label?: string, place?: string}>}>} */
	public function all(): array {
		$saved = get_option( self::OPTION, array() );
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

	/** Whether the entries of a collection have an SEO tab, where an SEO plugin offers one. On until an admin turns it off in Setup. */
	public function has_seo_tab( string $collection ): bool {
		return (bool) ( $this->all()['collections'][ $collection ]['seo'] ?? true );
	}

	/** @return array{form: bool, list: bool} */
	public function field_visibility( string $collection, string $field_id, bool $default_form, bool $default_list ): array {
		$saved = $this->all()['collections'][ $collection ]['fields'][ $field_id ] ?? array();
		return array(
			'form' => (bool) ( $saved['form'] ?? $default_form ),
			'list' => (bool) ( $saved['list'] ?? $default_list ),
		);
	}

	/** The order of the fields that an admin chose in Setup, as field ids. Empty until Setup is saved. */
	public function field_order( string $collection ): array {
		$order = $this->all()['collections'][ $collection ]['order'] ?? array();
		return is_array( $order ) ? array_values( array_filter( $order, 'is_string' ) ) : array();
	}

	/** What an admin chose in Setup for one field: its label and column. An empty string means no choice. */
	public function field_label( string $collection, string $field_id ): string {
		return (string) ( $this->all()['collections'][ $collection ]['fields'][ $field_id ]['label'] ?? '' );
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
		update_option( self::OPTION, $settings );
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

	/**
	 * @param array<string, array{form: bool, list: bool, label?: string, place?: string}> $fields By field id.
	 * @param string[]                                                                     $order  Field ids, in the order of the form.
	 * @param bool|null                                                                    $seo    Whether entries get an SEO tab; null keeps what it was.
	 */
	public function save_collection( string $collection, bool $enabled, array $fields, array $order = array(), ?bool $seo = null ): void {
		$settings = $this->all();
		// Left out, the SEO tab stays as it was: chosen, or the default.
		$seo                                    = $seo ?? $settings['collections'][ $collection ]['seo'] ?? null;
		$settings['collections'][ $collection ] = array_filter(
			array(
				'enabled' => $enabled,
				'seo'     => $seo,
				'order'   => array_values( array_unique( array_filter( $order, 'is_string' ) ) ),
				'fields'  => array_map(
					static fn( $choice ) => array(
						'form'  => (bool) ( $choice['form'] ?? false ),
						'list'  => (bool) ( $choice['list'] ?? false ),
						'label' => (string) ( $choice['label'] ?? '' ),
						'place' => in_array( $choice['place'] ?? '', FieldCustomizer::PLACEMENTS, true ) ? $choice['place'] : '',
					),
					$fields
				),
			),
			static fn( $value ) => null !== $value
		);
		update_option( self::OPTION, $settings );
	}
}
