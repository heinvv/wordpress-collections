<?php

namespace CollectionsDashboard;

final class Appearance {

	private const OPTION_NAME = 'wpcollections_appearance';

	private const LOGIN_HEADING_MAX_LENGTH = 80;

	private const LOGIN_TEXT_MAX_LENGTH = 200;

	public const PRESETS    = array( 'repository', 'paper', 'slate', 'contrast', 'compact', 'ocean', 'typewriter', 'material', 'night', 'signal', 'terracotta', 'playground', 'broadsheet', 'ledger' );
	public const CORNERS    = array( 'square', 'default', 'round' );
	public const DENSITY    = array( 'comfortable', 'compact' );
	public const FONTS      = array( 'geist', 'system', 'humanist', 'serif', 'typewriter', 'roboto' );
	public const TEXT_SIZES = array( 15, 16, 17, 18 );
	public const HEADINGS   = array( 'regular', 'bold' );
	public const STYLES     = array( 'flat', 'material' );
	public const LAYOUTS    = array( 'sidebar-left', 'sidebar-right', 'top-bar', 'icon-rail' );
	public const PHONE_MENUS = array( 'menu-button', 'tab-bar' );
	public const MENU_ICONS  = array( 'shown', 'hidden' );
	public const MENU_GROUPS = array( 'open', 'collapsible' );
	public const SIDEBAR_WIDTHS = array( 'narrow', 'default', 'wide' );
	public const HEADERS = array( 'plain', 'tinted', 'line' );
	public const SIDEBAR_COLORS = array( 'page', 'own' );
	public const MENU_SEARCH    = array( 'hidden', 'top' );
	public const SIDEBAR_SHAPES = array( 'attached', 'floating' );

	public const COLOR_TOKENS = array( 'ink', 'inkHover', 'inkSoft', 'textSecondary', 'dot', 'dashed', 'lineHover', 'lineStrong', 'line', 'hover', 'selected', 'sidebar', 'sidebarText', 'sidebarSelected', 'subtle', 'background', 'error', 'waiting', 'waitingText', 'waitingBackground', 'primary', 'primaryHover', 'primaryText' );

	public const TEMPLATE_FORMAT = 'collections-dashboard-template';

	public static function preset_details(): array {
		$geist_flat_regular = array( 'geist', 'flat', 'regular' );
		return array(
			'repository' => array( __( 'Repository', 'collections-dashboard' ), __( 'Neutral greys and quiet lines. The default.', 'collections-dashboard' ), 'default', 'comfortable', ...$geist_flat_regular ),
			'paper'      => array( __( 'Paper', 'collections-dashboard' ), __( 'Warm, paper-like greys and rounder corners.', 'collections-dashboard' ), 'round', 'comfortable', ...$geist_flat_regular ),
			'slate'      => array( __( 'Slate', 'collections-dashboard' ), __( 'Cool blue-greys, a little more technical.', 'collections-dashboard' ), 'default', 'comfortable', ...$geist_flat_regular ),
			'contrast'   => array( __( 'Contrast', 'collections-dashboard' ), __( 'Darker text and lines that stand out, and square corners.', 'collections-dashboard' ), 'square', 'comfortable', ...$geist_flat_regular ),
			'compact'    => array( __( 'Compact', 'collections-dashboard' ), __( 'The default colours with smaller controls, so more rows fit.', 'collections-dashboard' ), 'default', 'compact', ...$geist_flat_regular ),
			'ocean'      => array( __( 'Ocean', 'collections-dashboard' ), __( 'Blue from top to bottom: sky-blue surfaces, deep blue buttons.', 'collections-dashboard' ), 'round', 'comfortable', ...$geist_flat_regular ),
			'typewriter' => array( __( 'Typewriter', 'collections-dashboard' ), __( 'Courier on cream paper, ink-black lines and square corners.', 'collections-dashboard' ), 'square', 'comfortable', 'typewriter', 'flat', 'bold' ),
			'material'   => array( __( 'Material', 'collections-dashboard' ), __( 'The MUI look: Roboto, blue, raised cards and buttons in capitals.', 'collections-dashboard' ), 'default', 'comfortable', 'roboto', 'material', 'regular' ),
			'night'      => array( __( 'Night shift', 'collections-dashboard' ), __( 'A near-black sidebar beside a white page, with electric blue.', 'collections-dashboard' ), 'default', 'comfortable', ...$geist_flat_regular ),
			'signal'     => array( __( 'Signal', 'collections-dashboard' ), __( 'Bold violet from top to bottom, round corners and a bar across the top.', 'collections-dashboard' ), 'round', 'comfortable', 'geist', 'flat', 'bold' ),
			'terracotta' => array( __( 'Terracotta', 'collections-dashboard' ), __( 'Cream paper, a sand sidebar and clay buttons. Warm and calm.', 'collections-dashboard' ), 'round', 'comfortable', 'humanist', 'flat', 'regular' ),
			'playground' => array( __( 'Playground', 'collections-dashboard' ), __( 'Mint and raspberry, very round, with the icon rail and a tab bar on phones.', 'collections-dashboard' ), 'round', 'comfortable', 'humanist', 'flat', 'bold' ),
			'broadsheet' => array( __( 'Broadsheet', 'collections-dashboard' ), __( 'Serif headings, black on white, square corners and one newspaper red.', 'collections-dashboard' ), 'square', 'comfortable', 'serif', 'flat', 'bold' ),
			'ledger'     => array( __( 'Ledger', 'collections-dashboard' ), __( 'Small type, tight rows, square corners and the icon rail: as many entries as fit.', 'collections-dashboard' ), 'square', 'compact', 'system', 'flat', 'regular' ),
		);
	}

	public const LAYOUT_SETTINGS = array( 'layout', 'phoneMenu', 'menuIcons', 'menuGroups', 'sidebarWidth', 'header', 'sidebarColors', 'menuSearch', 'sidebarShape' );

	public const LAYOUT_A_TEMPLATE_SETS = array(
		'night'      => array( 'layout' => 'sidebar-left', 'sidebarColors' => 'own', 'menuGroups' => 'open' ),
		'signal'     => array( 'layout' => 'top-bar', 'sidebarColors' => 'own', 'menuGroups' => 'open' ),
		'terracotta' => array( 'layout' => 'sidebar-left', 'sidebarColors' => 'page', 'menuGroups' => 'collapsible' ),
		'playground' => array( 'layout' => 'icon-rail', 'phoneMenu' => 'tab-bar', 'sidebarColors' => 'own', 'menuGroups' => 'open' ),
		'broadsheet' => array( 'layout' => 'top-bar', 'sidebarColors' => 'page', 'header' => 'line', 'menuGroups' => 'open' ),
		'ledger'     => array( 'layout' => 'icon-rail', 'sidebarColors' => 'page', 'menuGroups' => 'collapsible' ),
	);

	public static function theme_of_preset( string $preset, array $current ): array {
		[ , , $corners, $density, $font, $style, $headings ] = self::preset_details()[ $preset ];
		$defaults        = self::defaults();
		$layout_kept     = array_intersect_key( $current + $defaults, array_flip( self::LAYOUT_SETTINGS ) );
		$text_size_kept  = array( 'textSize' => $current['textSize'] ?? $defaults['textSize'] );
		$from_the_preset = array( 'preset' => $preset ) + compact( 'corners', 'density', 'font', 'style', 'headings' );
		return array_merge( $defaults, $layout_kept, $text_size_kept, $from_the_preset, self::LAYOUT_A_TEMPLATE_SETS[ $preset ] ?? array() );
	}

	public static function defaults(): array {
		return array(
			'preset'   => 'repository',
			'corners'  => 'default',
			'density'  => 'comfortable',
			'font'     => 'geist',
			'textSize' => 16,
			'headings' => 'regular',
			'style'    => 'flat',
			'layout'   => 'sidebar-left',
			'phoneMenu' => 'menu-button',
			'menuIcons' => 'shown',
			'menuGroups' => 'open',
			'sidebarWidth' => 'default',
			'header' => 'plain',
			'sidebarColors' => 'page',
			'menuSearch' => 'hidden',
			'sidebarShape' => 'attached',
			'accent'   => '',
			'colors'   => array(
				'light' => array(),
				'dark'  => array(),
			),
		);
	}

	private static function lowercase_six_digit_hex_or_empty( mixed $value ): string {
		return is_string( $value ) && preg_match( '/^#[0-9a-f]{6}$/i', $value ) ? strtolower( $value ) : '';
	}

	private static function known_color_tokens( mixed $colors ): array {
		$colors = is_array( $colors ) ? $colors : array();
		$clean  = array();
		foreach ( array( 'light', 'dark' ) as $mode ) {
			$values = is_array( $colors[ $mode ] ?? null ) ? $colors[ $mode ] : array();
			$kept   = array();
			foreach ( self::COLOR_TOKENS as $token ) {
				$hex = self::lowercase_six_digit_hex_or_empty( $values[ $token ] ?? null );
				if ( '' !== $hex ) {
					$kept[ $token ] = $hex;
				}
			}
			$clean[ $mode ] = $kept;
		}
		return $clean;
	}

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
			'layout'   => $pick( 'layout', self::LAYOUTS ),
			'phoneMenu' => $pick( 'phoneMenu', self::PHONE_MENUS ),
			'menuIcons' => $pick( 'menuIcons', self::MENU_ICONS ),
			'menuGroups' => $pick( 'menuGroups', self::MENU_GROUPS ),
			'sidebarWidth' => $pick( 'sidebarWidth', self::SIDEBAR_WIDTHS ),
			'header' => $pick( 'header', self::HEADERS ),
			'sidebarColors' => $pick( 'sidebarColors', self::SIDEBAR_COLORS ),
			'menuSearch' => $pick( 'menuSearch', self::MENU_SEARCH ),
			'sidebarShape' => $pick( 'sidebarShape', self::SIDEBAR_SHAPES ),
			'accent'   => self::lowercase_six_digit_hex_or_empty( $theme['accent'] ?? null ),
			'colors'   => self::known_color_tokens( $theme['colors'] ?? null ),
		);
	}

	public static function clean_brand( mixed $brand ): array {
		$brand                       = is_array( $brand ) ? $brand : array();
		$image_attachment_id_or_zero = static fn( mixed $id ): int => is_numeric( $id ) && wp_attachment_is_image( (int) $id ) ? (int) $id : 0;
		return array(
			'logo'     => $image_attachment_id_or_zero( $brand['logo'] ?? 0 ),
			'logoDark' => $image_attachment_id_or_zero( $brand['logoDark'] ?? 0 ),
			'name'     => is_string( $brand['name'] ?? null ) ? sanitize_text_field( $brand['name'] ) : '',
		);
	}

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

	public static function login_defaults(): array {
		return array(
			'enabled'         => true,
			'layout'          => 'centred',
			'background'      => 'theme',
			'backgroundColor' => '',
			'image'           => 0,
			'heading'         => '',
			'text'            => '',
			'headingSize'     => 28,
			'font'            => '',
			'css'             => '',
		);
	}

	public const LOGIN_LAYOUTS       = array( 'centred', 'split' );
	public const LOGIN_BACKGROUNDS   = array( 'theme', 'color', 'image' );
	public const LOGIN_HEADING_SIZES = array( 22, 28, 36, 44 );

	public static function clean_login( mixed $login ): array {
		$login                 = is_array( $login ) ? $login : array();
		$defaults              = self::login_defaults();
		$size                  = (int) ( $login['headingSize'] ?? 0 );
		$image                 = $login['image'] ?? 0;
		$sanitized_text_cut_to = static fn( string $key, int $max_length ): string => is_string( $login[ $key ] ?? null ) ? mb_substr( sanitize_text_field( $login[ $key ] ), 0, $max_length ) : '';
		return array(
			'enabled'         => (bool) ( $login['enabled'] ?? $defaults['enabled'] ),
			'layout'          => in_array( $login['layout'] ?? null, self::LOGIN_LAYOUTS, true ) ? $login['layout'] : $defaults['layout'],
			'background'      => in_array( $login['background'] ?? null, self::LOGIN_BACKGROUNDS, true ) ? $login['background'] : $defaults['background'],
			'backgroundColor' => self::lowercase_six_digit_hex_or_empty( $login['backgroundColor'] ?? null ),
			'image'           => is_numeric( $image ) && wp_attachment_is_image( (int) $image ) ? (int) $image : 0,
			'heading'         => $sanitized_text_cut_to( 'heading', self::LOGIN_HEADING_MAX_LENGTH ),
			'text'            => $sanitized_text_cut_to( 'text', self::LOGIN_TEXT_MAX_LENGTH ),
			'headingSize'     => in_array( $size, self::LOGIN_HEADING_SIZES, true ) ? $size : $defaults['headingSize'],
			'font'            => in_array( $login['font'] ?? null, self::FONTS, true ) ? $login['font'] : '',
			'css'             => is_string( $login['css'] ?? null ) ? $login['css'] : '',
		);
	}

	public static function has_sign_in_page(): bool {
		return (bool) apply_filters( 'wpcollections_sign_in_page', self::stored()['login']['enabled'] );
	}

	public static function stored(): array {
		$saved = get_option( self::OPTION_NAME, array() );
		$saved = is_array( $saved ) ? $saved : array();
		return array(
			'theme'     => self::clean_theme( $saved['theme'] ?? array() ),
			'css'       => is_string( $saved['css'] ?? null ) ? $saved['css'] : '',
			'brand'     => self::clean_brand( $saved['brand'] ?? array() ),
			'login'     => self::clean_login( $saved['login'] ?? array() ),
			'templates' => array_values( array_filter( array_map( array( self::class, 'clean_template' ), is_array( $saved['templates'] ?? null ) ? $saved['templates'] : array() ) ) ),
		);
	}

	public static function brand(): array {
		$brand                 = self::stored()['brand'];
		$thumbnail_url_or_null = static fn( int $id ): ?string => $id ? ( wp_get_attachment_image_url( $id, 'thumbnail' ) ?: null ) : null;
		$icon                  = $thumbnail_url_or_null( $brand['logo'] ) ?? ( get_site_icon_url( 96 ) ?: null );
		return array(
			'name'     => '' !== $brand['name'] ? $brand['name'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'icon'     => $icon,
			'iconDark' => $thumbnail_url_or_null( $brand['logoDark'] ) ?? $icon,
		);
	}

	public static function save_template( string $name, mixed $theme, string $css ): bool|\WP_Error {
		$name = sanitize_text_field( $name );
		if ( '' === $name ) {
			return new \WP_Error( 'wpcollections_template', __( 'Give the template a name.', 'collections-dashboard' ) );
		}
		if ( '' !== $css && ! self::can_edit_css() ) {
			$css = '';
		}
		if ( self::contains_html_tag( $css ) ) {
			return new \WP_Error( 'wpcollections_css', __( 'Custom CSS cannot contain HTML tags.', 'collections-dashboard' ) );
		}
		$stored              = self::stored();
		$templates           = array_values( array_filter( $stored['templates'], static fn( array $template ) => $template['name'] !== $name ) );
		$templates[]         = array(
			'id'    => sanitize_key( wp_generate_uuid4() ),
			'name'  => $name,
			'theme' => self::clean_theme( $theme ),
			'css'   => $css,
		);
		$stored['templates'] = $templates;
		update_option( self::OPTION_NAME, $stored );
		return true;
	}

	public static function delete_template( string $id ): bool {
		$stored    = self::stored();
		$templates = array_values( array_filter( $stored['templates'], static fn( array $template ) => $template['id'] !== $id ) );
		if ( count( $templates ) === count( $stored['templates'] ) ) {
			return false;
		}
		$stored['templates'] = $templates;
		update_option( self::OPTION_NAME, $stored );
		return true;
	}

	public static function theme(): array {
		return self::clean_theme( apply_filters( 'wpcollections_theme', self::stored()['theme'] ) );
	}

	public static function custom_css(): string {
		return (string) apply_filters( 'wpcollections_custom_css', self::stored()['css'] );
	}

	public static function can_edit_css(): bool {
		return current_user_can( 'edit_css' );
	}

	private static function css_replacement_problem( ?string $css, string $saved ): ?\WP_Error {
		if ( null === $css || $css === $saved ) {
			return null;
		}
		if ( ! self::can_edit_css() ) {
			return new \WP_Error( 'wpcollections_css', __( 'You may not change the custom CSS of this site.', 'collections-dashboard' ) );
		}
		if ( self::contains_html_tag( $css ) ) {
			return new \WP_Error( 'wpcollections_css', __( 'Custom CSS cannot contain HTML tags.', 'collections-dashboard' ) );
		}
		return null;
	}

	private static function contains_html_tag( string $css ): bool {
		return str_contains( $css, '</' );
	}

	public static function save( mixed $theme, ?string $css, mixed $brand = null, mixed $login = null ): bool|\WP_Error {
		$stored  = self::stored();
		$problem = self::css_replacement_problem( $css, $stored['css'] );
		if ( $problem ) {
			return $problem;
		}
		if ( null !== $css ) {
			$stored['css'] = $css;
		}
		if ( null !== $login ) {
			$login   = self::clean_login( $login );
			$problem = self::css_replacement_problem( $login['css'], $stored['login']['css'] );
			if ( $problem ) {
				return $problem;
			}
			$stored['login'] = $login;
		}
		$stored['theme'] = self::clean_theme( $theme );
		if ( null !== $brand ) {
			$stored['brand'] = self::clean_brand( $brand );
		}
		update_option( self::OPTION_NAME, $stored );
		return true;
	}
}
