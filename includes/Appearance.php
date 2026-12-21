<?php

namespace WordPressCollections;

use WP_REST_Request;

/**
 * How the app looks: a theme (colours, corners, density, font, accent) and custom CSS.
 * Administrators change both on the Appearance page; code can change the theme with the
 * `wpcollections_theme` filter. The presets themselves live in src/design/themes.ts.
 */
final class Appearance {

	private const OPTION = 'wpcollections_appearance';

	public const PRESETS = array( 'repository', 'paper', 'slate', 'contrast', 'compact' );
	public const CORNERS = array( 'square', 'default', 'round' );
	public const DENSITY = array( 'comfortable', 'compact' );
	public const FONTS   = array( 'geist', 'system' );

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	public function register_routes(): void {
		$permission = static fn() => current_user_can( Role::ADMINISTER );
		register_rest_route(
			RestController::NAMESPACE,
			'/appearance',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'read' ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => 'PUT',
					'callback'            => array( $this, 'save' ),
					'permission_callback' => $permission,
				),
			)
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
	private static function stored(): array {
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
	private static function can_edit_css(): bool {
		return current_user_can( 'edit_css' );
	}

	public function read(): array {
		$stored = self::stored();
		return array(
			'theme'      => $stored['theme'],
			'css'        => $stored['css'],
			'canEditCss' => self::can_edit_css(),
		);
	}

	public function save( WP_REST_Request $request ): array|\WP_Error {
		$stored = self::stored();
		$css    = $request->get_param( 'css' );
		if ( is_string( $css ) && $css !== $stored['css'] ) {
			if ( ! self::can_edit_css() ) {
				return new \WP_Error( 'wpcollections_css', __( 'You may not change the custom CSS of this site.', 'wordpress-collections' ), array( 'status' => 403 ) );
			}
			if ( str_contains( $css, '</' ) ) {
				return new \WP_Error( 'wpcollections_css', __( 'Custom CSS cannot contain HTML tags.', 'wordpress-collections' ), array( 'status' => 422 ) );
			}
			$stored['css'] = $css;
		}
		if ( null !== $request->get_param( 'theme' ) ) {
			$stored['theme'] = self::clean_theme( $request->get_param( 'theme' ) );
		}
		update_option( self::OPTION, $stored );
		return $this->read();
	}
}
