<?php

namespace CollectionsDashboard;

/**
 * Collections → Appearance in wp-admin: the theme and custom CSS of the app. The app is shown
 * beside the options, and every change is tried on it there before it is saved, like the
 * Customizer does for the website.
 */
final class AppearanceAdmin {

	public const SLUG    = 'collections-dashboard-appearance';
	/** The sign-in page has a page of its own, right under Appearance. */
	public const SIGN_IN = 'collections-dashboard-sign-in';
	/** The app listens for preview messages only when it was opened with this query argument. */
	public const PREVIEW = 'wpcollections_preview';

	public function __construct( private Settings $settings ) {}

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public static function sign_in_url(): string {
		return admin_url( 'admin.php?page=' . self::SIGN_IN );
	}

	public function register(): void {
		// After Setup, which comes right under "Open Collections".
		add_action( 'admin_menu', array( $this, 'add_menu' ), 12 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	public function add_menu(): void {
		global $submenu;
		add_submenu_page( AdminMenu::SLUG, __( 'Appearance', 'collections-dashboard' ), __( 'Appearance', 'collections-dashboard' ), Role::ADMINISTER, self::SLUG, array( $this, 'render' ) );
		add_submenu_page( AdminMenu::SLUG, __( 'Sign-in page', 'collections-dashboard' ), __( 'Sign-in page', 'collections-dashboard' ), Role::ADMINISTER, self::SIGN_IN, array( $this, 'render_sign_in' ) );
		$items = $submenu[ AdminMenu::SLUG ] ?? array();
		$mine  = array_filter( $items, static fn( array $item ) => in_array( $item[2], array( self::SLUG, self::SIGN_IN ), true ) );
		$setup = array_filter( $items, static fn( array $item ) => SetupAdmin::SLUG === $item[2] );
		$rest  = array_diff_key( $items, $mine );
		$at    = $setup ? array_search( array_key_first( $setup ), array_keys( $rest ), true ) + 1 : 1;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$submenu[ AdminMenu::SLUG ] = array_merge( array_slice( $rest, 0, $at ), $mine, array_slice( $rest, $at ) );
	}

	/**
	 * Saves the theme, the sidebar's brand and custom CSS, and returns the notice to show: its
	 * kind and text. The Appearance screen sends it through AppearanceRoutes.
	 *
	 * @param array $sent theme (see Appearance::clean_theme), and brand, login and css when they were sent.
	 */
	public function save( array $sent ): array {
		$css    = isset( $sent['css'] ) && is_string( $sent['css'] ) ? $sent['css'] : null;
		$result = Appearance::save( $sent['theme'] ?? array(), $css, $sent['brand'] ?? null, $sent['login'] ?? null );
		return is_wp_error( $result ) ? array( 'error', $result->get_error_message() ) : array( 'success', __( 'Appearance saved. Everyone sees it from the next page they open.', 'collections-dashboard' ) );
	}

	/** The media library, for choosing a logo or the sign-in page's picture. */
	public function enqueue( string $hook ): void {
		if ( in_array( AdminScreen::screen_of( $hook ), array( 'appearance', 'sign-in' ), true ) ) {
			wp_enqueue_media();
		}
	}

	/** The Appearance screen, made in src/admin: the choices beside a preview of the app. */
	public function render(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change how Collections looks.', 'collections-dashboard' ), 403 );
		}
		AdminScreen::render( 'appearance' );
	}

	/** The sign-in page's settings beside a preview of it, made in src/admin. */
	public function render_sign_in(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change how Collections looks.', 'collections-dashboard' ), 403 );
		}
		AdminScreen::render( 'sign-in' );
	}
}
