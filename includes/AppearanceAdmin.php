<?php

namespace CollectionsDashboard;

/**
 * Collections → Appearance in wp-admin: the theme and custom CSS of the app. The app is shown
 * beside the options, and every change is tried on it there before it is saved, like the
 * Customizer does for the website.
 */
final class AppearanceAdmin {

	public const SLUG    = 'collections-dashboard-appearance';
	/** The app listens for preview messages only when it was opened with this query argument. */
	public const PREVIEW = 'wpcollections_preview';

	public function __construct( private Settings $settings ) {}

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public function register(): void {
		// After Setup, which comes right under "Open Collections".
		add_action( 'admin_menu', array( $this, 'add_menu' ), 12 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	public function add_menu(): void {
		global $submenu;
		add_submenu_page( AdminMenu::SLUG, __( 'Appearance', 'collections-dashboard' ), __( 'Appearance', 'collections-dashboard' ), Role::ADMINISTER, self::SLUG, array( $this, 'render' ) );
		$items = $submenu[ AdminMenu::SLUG ] ?? array();
		$mine  = array_filter( $items, static fn( array $item ) => self::SLUG === $item[2] );
		$setup = array_filter( $items, static fn( array $item ) => SetupAdmin::SLUG === $item[2] );
		$rest  = array_diff_key( $items, $mine );
		$at    = $setup ? array_search( array_key_first( $setup ), array_keys( $rest ), true ) + 1 : 1;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$submenu[ AdminMenu::SLUG ] = array_merge( array_slice( $rest, 0, $at ), $mine, array_slice( $rest, $at ) );
	}

	/**
	 * Saves the theme, the sidebar's brand and custom CSS, and returns the notice to show: its
	 * kind and text. The Appearance screen sends it through AdminRoutes.
	 *
	 * @param array $sent theme (see Appearance::clean_theme), and brand, login and css when they were sent.
	 */
	public function save( array $sent ): array {
		$css    = isset( $sent['css'] ) && is_string( $sent['css'] ) ? $sent['css'] : null;
		$result = Appearance::save( $sent['theme'] ?? array(), $css, $sent['brand'] ?? null, $sent['login'] ?? null );
		return is_wp_error( $result ) ? array( 'error', $result->get_error_message() ) : array( 'success', __( 'Appearance saved. Everyone sees it from the next page they open.', 'collections-dashboard' ) );
	}

	/** The media library, for choosing a logo. */
	public function enqueue( string $hook ): void {
		if ( AdminScreen::screen_of( $hook ) === 'appearance' ) {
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
}
