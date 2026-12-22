<?php

namespace CollectionsDashboard;

/**
 * How the app looks: a theme (template, colours, type, corners, density), the logo and name
 * in the sidebar, custom CSS and the templates administrators saved themselves.
 * Administrators change them under Collections → Appearance in wp-admin (AppearanceAdmin);
 * code can change the theme with the `wpcollections_theme` filter. The presets' colours live
 * in src/design/themes.ts; their names and what they suggest are in preset_details() too.
 */
final class Appearance {

	private const OPTION = 'wpcollections_appearance';

	public const PRESETS    = array( 'repository', 'paper', 'slate', 'contrast', 'compact', 'ocean', 'typewriter', 'material' );
	public const CORNERS    = array( 'square', 'default', 'round' );
	public const DENSITY    = array( 'comfortable', 'compact' );
	public const FONTS      = array( 'geist', 'system', 'humanist', 'serif', 'typewriter', 'roboto' );
	public const TEXT_SIZES = array( 13, 14, 15, 16 );
	public const HEADINGS   = array( 'regular', 'bold' );
	public const STYLES     = array( 'flat', 'material' );
	/** The colours a template can change, as in src/design/tokens.ts. */
	public const COLOR_TOKENS = array( 'ink', 'inkHover', 'inkSoft', 'textSecondary', 'dot', 'dashed', 'lineHover', 'lineStrong', 'line', 'hover', 'selected', 'sidebar', 'subtle', 'background', 'error', 'waiting', 'waitingText', 'waitingBackground', 'primary', 'primaryHover', 'primaryText' );

	/** What a template file says it is, so an import can tell it from other JSON. */
	public const TEMPLATE_FORMAT = 'collections-dashboard-template';

	/**
	 * What the Appearance page shows for each preset, and what choosing it also sets:
	 * corners, density, font, style and headings. Same as src/design/themes.ts.
	 */
	public static function preset_details(): array {
		$plain = array( 'geist', 'flat', 'regular' );
		return array(
			'repository' => array( __( 'Repository', 'collections-dashboard' ), __( 'Neutral greys and quiet lines. The default.', 'collections-dashboard' ), 'default', 'comfortable', ...$plain ),
			'paper'      => array( __( 'Paper', 'collections-dashboard' ), __( 'Warm, paper-like greys and rounder corners.', 'collections-dashboard' ), 'round', 'comfortable', ...$plain ),
			'slate'      => array( __( 'Slate', 'collections-dashboard' ), __( 'Cool blue-greys, a little more technical.', 'collections-dashboard' ), 'default', 'comfortable', ...$plain ),
			'contrast'   => array( __( 'Contrast', 'collections-dashboard' ), __( 'Darker text and lines that stand out, and square corners.', 'collections-dashboard' ), 'square', 'comfortable', ...$plain ),
			'compact'    => array( __( 'Compact', 'collections-dashboard' ), __( 'The default colours with smaller controls, so more rows fit.', 'collections-dashboard' ), 'default', 'compact', ...$plain ),
			'ocean'      => array( __( 'Ocean', 'collections-dashboard' ), __( 'Blue from top to bottom: sky-blue surfaces, deep blue buttons.', 'collections-dashboard' ), 'round', 'comfortable', ...$plain ),
			'typewriter' => array( __( 'Typewriter', 'collections-dashboard' ), __( 'Courier on cream paper, ink-black lines and square corners.', 'collections-dashboard' ), 'square', 'comfortable', 'typewriter', 'flat', 'bold' ),
			'material'   => array( __( 'Material', 'collections-dashboard' ), __( 'The MUI look: Roboto, blue, raised cards and buttons in capitals.', 'collections-dashboard' ), 'default', 'comfortable', 'roboto', 'material', 'regular' ),
		);
	}

	public static function defaults(): array {
		return array(
			'preset'    => 'repository',
			'corners'   => 'default',
			'density'   => 'comfortable',
			'font'      => 'geist',
			'textSize'  => 14,
			'headings'  => 'regular',
			'style'     => 'flat',
			'accent'    => '',
			'colors'    => array(
				'light' => array(),
				'dark'  => array(),
			),
		);
	}

	/** A six-digit hex colour in lower case, or '' for anything else. */
	private static function hex( mixed $value ): string {
		return is_string( $value ) && preg_match( '/^#[0-9a-f]{6}$/i', $value ) ? strtolower( $value ) : '';
	}

	/** Colours set per mode: known names with a hex colour only. */
	private static function clean_colors( mixed $colors ): array {
		$colors = is_array( $colors ) ? $colors : array();
		$clean  = array();
		foreach ( array( 'light', 'dark' ) as $mode ) {
			$values = is_array( $colors[ $mode ] ?? null ) ? $colors[ $mode ] : array();
			$kept   = array();
			foreach ( self::COLOR_TOKENS as $token ) {
				$hex = self::hex( $values[ $token ] ?? null );
				if ( '' !== $hex ) {
					$kept[ $token ] = $hex;
				}
			}
			$clean[ $mode ] = $kept;
		}
		return $clean;
	}

	/**
	 * Keeps only known values; anything else falls back to the default.
	 */
	public static function clean_theme( mixed $theme ): array {
		$theme    = is_array( $theme ) ? $theme : array();
		$defaults = self::defaults();
		$pick     = static fn( string $key, array $allowed ): string => in_array( $theme[ $key ] ?? null, $allowed, true ) ? $theme[ $key ] : $defaults[ $key ];
		$size     = (int) ( $theme['textSize'] ?? 0 );
		return array(
			'preset'   => $pick( 'preset', self::PRESETS ),
			'corners'  => $pick( 'corners', self::CORNERS ),
			'density'  => $pick( 'density', self::DENSITY ),
			'font'     => $pick( 'font', self::FONTS ),
			'textSize' => in_array( $size, self::TEXT_SIZES, true ) ? $size : $defaults['textSize'],
			'headings' => $pick( 'headings', self::HEADINGS ),
			'style'    => $pick( 'style', self::STYLES ),
			'accent'   => self::hex( $theme['accent'] ?? null ),
			'colors'   => self::clean_colors( $theme['colors'] ?? null ),
		);
	}

	/**
	 * The logo and name at the top of the app's sidebar, instead of the site icon and title.
	 * Logos are attachment ids; 0 for none.
	 *
	 * @return array{logo: int, logoDark: int, name: string}
	 */
	public static function clean_brand( mixed $brand ): array {
		$brand = is_array( $brand ) ? $brand : array();
		$image = static fn( mixed $id ): int => is_numeric( $id ) && wp_attachment_is_image( (int) $id ) ? (int) $id : 0;
		return array(
			'logo'     => $image( $brand['logo'] ?? 0 ),
			'logoDark' => $image( $brand['logoDark'] ?? 0 ),
			'name'     => is_string( $brand['name'] ?? null ) ? sanitize_text_field( $brand['name'] ) : '',
		);
	}

	/** A template administrators saved: a name, a theme and the CSS that goes with it. */
	private static function clean_template( mixed $template ): ?array {
		if ( ! is_array( $template ) || ! is_string( $template['id'] ?? null ) || ! is_string( $template['name'] ?? null ) ) {
			return null;
		}
		$name = sanitize_text_field( $template['name'] );
		return '' === $name ? null : array(
			'id'    => sanitize_key( $template['id'] ),
			'name'  => $name,
			'theme' => self::clean_theme( $template['theme'] ?? array() ),
			'css'   => is_string( $template['css'] ?? null ) ? $template['css'] : '',
		);
	}

	/** @return array{theme: array, css: string, brand: array, templates: array} */
	public static function stored(): array {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'theme'     => self::clean_theme( $saved['theme'] ?? array() ),
			'css'       => is_string( $saved['css'] ?? null ) ? $saved['css'] : '',
			'brand'     => self::clean_brand( $saved['brand'] ?? array() ),
			'templates' => array_values( array_filter( array_map( array( self::class, 'clean_template' ), is_array( $saved['templates'] ?? null ) ? $saved['templates'] : array() ) ) ),
		);
	}

	/**
	 * The sidebar's name and logos for the app: the brand set on the Appearance page, else the
	 * site title and icon.
	 *
	 * @return array{name: string, icon: ?string, iconDark: ?string}
	 */
	public static function brand(): array {
		$brand = self::stored()['brand'];
		$url   = static fn( int $id ): ?string => $id ? ( wp_get_attachment_image_url( $id, 'thumbnail' ) ?: null ) : null;
		$icon  = $url( $brand['logo'] ) ?? ( get_site_icon_url( 96 ) ?: null );
		return array(
			'name'     => '' !== $brand['name'] ? $brand['name'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'icon'     => $icon,
			'iconDark' => $url( $brand['logoDark'] ) ?? $icon,
		);
	}

	/** Adds a template with this name, or replaces the one that has it. */
	public static function save_template( string $name, mixed $theme, string $css ): bool|\WP_Error {
		$name = sanitize_text_field( $name );
		if ( '' === $name ) {
			return new \WP_Error( 'wpcollections_template', __( 'Give the template a name.', 'collections-dashboard' ) );
		}
		if ( '' !== $css && ! self::can_edit_css() ) {
			$css = '';
		}
		if ( str_contains( $css, '</' ) ) {
			return new \WP_Error( 'wpcollections_css', __( 'Custom CSS cannot contain HTML tags.', 'collections-dashboard' ) );
		}
		$stored    = self::stored();
		$templates = array_values( array_filter( $stored['templates'], static fn( array $template ) => $template['name'] !== $name ) );
		$templates[] = array(
			'id'    => sanitize_key( wp_generate_uuid4() ),
			'name'  => $name,
			'theme' => self::clean_theme( $theme ),
			'css'   => $css,
		);
		$stored['templates'] = $templates;
		update_option( self::OPTION, $stored );
		return true;
	}

	public static function delete_template( string $id ): bool {
		$stored    = self::stored();
		$templates = array_values( array_filter( $stored['templates'], static fn( array $template ) => $template['id'] !== $id ) );
		if ( count( $templates ) === count( $stored['templates'] ) ) {
			return false;
		}
		$stored['templates'] = $templates;
		update_option( self::OPTION, $stored );
		return true;
	}

	/** The theme the app uses: the saved one, changed by code if a site wants to. */
	public static function theme(): array {
		/**
		 * Changes the app's theme, for example to set an agency's colours in code.
		 *
		 * @param array $theme preset, corners, density, font, textSize, headings, style, accent
		 *                     (a hex colour or '') and colors (light and dark: colour name => hex).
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
	 * Saves the theme and brand, and the custom CSS when it was sent and changed.
	 * CSS needs the same capability as Additional CSS in the Customizer.
	 */
	public static function save( mixed $theme, ?string $css, mixed $brand = null ): bool|\WP_Error {
		$stored = self::stored();
		if ( null !== $css && $css !== $stored['css'] ) {
			if ( ! self::can_edit_css() ) {
				return new \WP_Error( 'wpcollections_css', __( 'You may not change the custom CSS of this site.', 'collections-dashboard' ) );
			}
			if ( str_contains( $css, '</' ) ) {
				return new \WP_Error( 'wpcollections_css', __( 'Custom CSS cannot contain HTML tags.', 'collections-dashboard' ) );
			}
			$stored['css'] = $css;
		}
		$stored['theme'] = self::clean_theme( $theme );
		if ( null !== $brand ) {
			$stored['brand'] = self::clean_brand( $brand );
		}
		update_option( self::OPTION, $stored );
		return true;
	}
}
