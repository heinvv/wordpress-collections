<?php

namespace WordPressCollections;

/**
 * How the app looks: a theme (colours, corners, density, font, accent) and custom CSS.
 * Administrators change both under Collections → Appearance in wp-admin (AppearanceAdmin);
 * code can change the theme with the `wpcollections_theme` filter. The presets' colours live
 * in src/design/themes.ts; their names and what they suggest are in PRESET_DETAILS too.
 */
final class Appearance {

	private const OPTION = 'wpcollections_appearance';

	public const PRESETS = array( 'repository', 'paper', 'slate', 'contrast', 'compact' );
	public const CORNERS = array( 'square', 'default', 'round' );
	public const DENSITY = array( 'comfortable', 'compact' );
	public const FONTS   = array( 'geist', 'system' );

	/** What the Appearance page shows for each preset, and the corners and density choosing it suggests. Same as src/design/themes.ts. */
	public static function preset_details(): array {
		return array(
			'repository' => array( __( 'Repository', 'wordpress-collections' ), __( 'Neutral greys and quiet lines. The default.', 'wordpress-collections' ), 'default', 'comfortable' ),
			'paper'      => array( __( 'Paper', 'wordpress-collections' ), __( 'Warm, paper-like greys and rounder corners.', 'wordpress-collections' ), 'round', 'comfortable' ),
			'slate'      => array( __( 'Slate', 'wordpress-collections' ), __( 'Cool blue-greys, a little more technical.', 'wordpress-collections' ), 'default', 'comfortable' ),
			'contrast'   => array( __( 'Contrast', 'wordpress-collections' ), __( 'Darker text and lines that stand out, and square corners.', 'wordpress-collections' ), 'square', 'comfortable' ),
			'compact'    => array( __( 'Compact', 'wordpress-collections' ), __( 'The default colours with smaller controls, so more rows fit.', 'wordpress-collections' ), 'default', 'compact' ),
		);
	}

	/** @return array{preset: string, corners: string, density: string, font: string, accent: string} */
	public static function defaults(): array {
		return array(
			'preset'  => 'repository',
			'corners' => 'default',
			'density' => 'comfortable',
			'font'    => 'geist',
			'accent'  => '',
		);
	}

	/**
	 * Keeps only known values; anything else falls back to the default.
	 *
	 * @return array{preset: string, corners: string, density: string, font: string, accent: string}
	 */
	public static function clean_theme( mixed $theme ): array {
		$theme    = is_array( $theme ) ? $theme : array();
		$defaults = self::defaults();
		$pick     = static fn( string $key, array $allowed ): string => in_array( $theme[ $key ] ?? null, $allowed, true ) ? $theme[ $key ] : $defaults[ $key ];
		$accent   = is_string( $theme['accent'] ?? null ) ? sanitize_hex_color( $theme['accent'] ) : '';
		return array(
			'preset'  => $pick( 'preset', self::PRESETS ),
			'corners' => $pick( 'corners', self::CORNERS ),
			'density' => $pick( 'density', self::DENSITY ),
			'font'    => $pick( 'font', self::FONTS ),
			'accent'  => $accent && 7 === strlen( $accent ) ? strtolower( $accent ) : '',
		);
	}

	/** @return array{theme: array, css: string} */
	public static function stored(): array {
		$saved = get_option( self::OPTION, array() );
		return array(
			'theme' => self::clean_theme( $saved['theme'] ?? array() ),
			'css'   => is_string( $saved['css'] ?? null ) ? $saved['css'] : '',
		);
	}

	/** The theme the app uses: the saved one, changed by code if a site wants to. */
	public static function theme(): array {
		/**
		 * Changes the app's theme, for example to set an agency's colours in code.
		 *
		 * @param array $theme preset, corners, density, font and accent (a hex colour or '').
		 */
		return self::clean_theme( apply_filters( 'wpcollections_theme', self::stored()['theme'] ) );
	}

	/** Custom CSS for the app, printed after its own styles. */
	public static function custom_css(): string {
		/**
		 * Changes the custom CSS of the app.
		 *
		 * @param string $css What administrators saved on the Appearance page.
		 */
		return (string) apply_filters( 'wpcollections_custom_css', self::stored()['css'] );
	}

	/** Whether this person may write CSS: the same capability as Additional CSS in the Customizer. */
	public static function can_edit_css(): bool {
		return current_user_can( 'edit_css' );
	}

	/**
	 * Saves the theme, and the custom CSS when it was sent and changed.
	 * CSS needs the same capability as Additional CSS in the Customizer.
	 */
	public static function save( mixed $theme, ?string $css ): true|\WP_Error {
		$stored = self::stored();
		if ( null !== $css && $css !== $stored['css'] ) {
			if ( ! self::can_edit_css() ) {
				return new \WP_Error( 'wpcollections_css', __( 'You may not change the custom CSS of this site.', 'wordpress-collections' ) );
			}
			if ( str_contains( $css, '</' ) ) {
				return new \WP_Error( 'wpcollections_css', __( 'Custom CSS cannot contain HTML tags.', 'wordpress-collections' ) );
			}
			$stored['css'] = $css;
		}
		$stored['theme'] = self::clean_theme( $theme );
		update_option( self::OPTION, $stored );
		return true;
	}
}
