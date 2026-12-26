<?php

namespace CollectionsDashboard;

/**
 * The app's texts in the site's language.
 *
 * WordPress keeps the translations of a plugin's JavaScript in one JSON file per built file, named after
 * that file. The app is split into many files whose names change with every release (build/chunks), and
 * it loads them as modules, which WordPress does not translate yet. So this loads every JSON file of the
 * plugin for the language at once, and hands the texts to wp.i18n, where the app reads them
 * (scripts/wp-i18n.ts).
 */
final class Translations {

	public const DOMAIN = 'collections-dashboard';

	/** Puts wp.i18n, with the app's texts, before the given script. */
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

	/**
	 * All texts of the app in one language, in the format wp.i18n.setLocaleData() takes, or null when there are none.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function locale_data( string $locale ): ?array {
		if ( 'en_US' === $locale ) {
			return null;
		}
		$messages = array();
		$header   = null;
		foreach ( self::files( $locale ) as $file ) {
			$json = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local language file.
			$data = is_array( $json ) ? ( $json['locale_data']['messages'] ?? $json['locale_data'][ self::DOMAIN ] ?? null ) : null;
			if ( ! is_array( $data ) ) {
				continue;
			}
			$header ??= $data[''] ?? null;
			unset( $data[''] );
			// The first file wins: WordPress.org's language packs come before the plugin's own languages folder.
			$messages += $data;
		}
		if ( ! $messages ) {
			return null;
		}
		return array( '' => (array) ( $header ?? array( 'domain' => self::DOMAIN, 'lang' => $locale ) ) ) + $messages;
	}

	/**
	 * The JSON files for a language: WordPress.org's language packs, then the plugin's own languages folder.
	 *
	 * @return string[]
	 */
	private static function files( string $locale ): array {
		$directories = array( WP_LANG_DIR . '/plugins', COLLECTIONS_DASHBOARD_DIRECTORY . '/languages' );
		/**
		 * Where to look for the app's translations (JSON files named collections-dashboard-{locale}-{md5}.json).
		 *
		 * @since 0.1.0
		 *
		 * @param string[] $directories Folders, the first wins when a text is in more than one.
		 * @param string   $locale      The language, such as nl_NL.
		 */
		$directories = (array) apply_filters( 'wpcollections_translation_directories', $directories, $locale );
		$files       = array();
		foreach ( $directories as $directory ) {
			$files = array_merge( $files, glob( trailingslashit( (string) $directory ) . self::DOMAIN . '-' . $locale . '-*.json' ) ?: array() );
		}
		return $files;
	}
}
