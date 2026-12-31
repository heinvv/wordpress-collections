<?php

namespace CollectionsDashboard;

final class Translations {

	public const DOMAIN = 'collections-dashboard';

	public static function attach( string $handle ): void {
		$script = wp_scripts()->query( $handle );
		if ( $script && ! in_array( 'wp-i18n', $script->deps, true ) ) {
			$script->deps[] = 'wp-i18n';
		}
		$data = self::locale_data( determine_locale() );
		if ( $data ) {
			wp_add_inline_script( 'wp-i18n', sprintf( 'wp.i18n.setLocaleData( %s, %s );', wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ), wp_json_encode( self::DOMAIN ) ), 'after' );
		}
	}

	public static function locale_data( string $locale ): ?array {
		if ( 'en_US' === $locale ) {
			return null;
		}
		$merged_messages = array();
		$header          = null;
		foreach ( self::translation_json_files( $locale ) as $file ) {
			$json = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local language file.
			$data = is_array( $json ) ? ( $json['locale_data']['messages'] ?? $json['locale_data'][ self::DOMAIN ] ?? null ) : null;
			if ( ! is_array( $data ) ) {
				continue;
			}
			$header ??= $data[''] ?? null;
			unset( $data[''] );
			$merged_messages += $data;
		}
		if ( ! $merged_messages ) {
			return null;
		}
		return array( '' => (array) ( $header ?? array( 'domain' => self::DOMAIN, 'lang' => $locale ) ) ) + $merged_messages;
	}

	private static function translation_json_files( string $locale ): array {
		$directories = array( WP_LANG_DIR . '/plugins', COLLECTIONS_DASHBOARD_DIRECTORY . '/languages' );
		$directories = (array) apply_filters( 'wpcollections_translation_directories', $directories, $locale );
		$files       = array();
		foreach ( $directories as $directory ) {
			$files = array_merge( $files, glob( trailingslashit( (string) $directory ) . self::DOMAIN . '-' . $locale . '-*.json' ) ?: array() );
		}
		return $files;
	}
}
