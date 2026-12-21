<?php

namespace CollectionsDashboard;

final class Settings {

	private const OPTION       = 'wpcollections_settings';
	public const DEFAULT_PATH  = 'data';

	/** @return array{path: string, collections: array<string, array{enabled?: bool, fields?: array<string, array{form?: bool, list?: bool}>}>} */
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

	/** @return array{form: bool, list: bool} */
	public function field_visibility( string $collection, string $field_id, bool $default_form, bool $default_list ): array {
		$saved = $this->all()['collections'][ $collection ]['fields'][ $field_id ] ?? array();
		return array(
			'form' => (bool) ( $saved['form'] ?? $default_form ),
			'list' => (bool) ( $saved['list'] ?? $default_list ),
		);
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
				'name'             => $path,
				'post_type'        => array( 'page', 'post' ),
				'post_status'      => array( 'publish', 'private', 'draft', 'future', 'pending' ),
				'numberposts'      => 1,
				'suppress_filters' => true,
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

	/** @param array<string, array{form: bool, list: bool}> $fields */
	public function save_collection( string $collection, bool $enabled, array $fields ): void {
		$settings                               = $this->all();
		$settings['collections'][ $collection ] = array(
			'enabled' => $enabled,
			'fields'  => array_map(
				static fn( $visibility ) => array(
					'form' => (bool) ( $visibility['form'] ?? false ),
					'list' => (bool) ( $visibility['list'] ?? false ),
				),
				$fields
			),
		);
		update_option( self::OPTION, $settings );
	}
}
