<?php

namespace CollectionsDashboard;

final class AppearanceAdmin {

	public const SLUG    = 'collections-dashboard-appearance';
	public const SIGN_IN = 'collections-dashboard-sign-in';
	public const PREVIEW = 'wpcollections_preview';

	private const MENU_PRIORITY_AFTER_SETUP = 12;

	public function __construct( private Settings $settings ) {}

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public static function sign_in_url(): string {
		return admin_url( 'admin.php?page=' . self::SIGN_IN );
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ), self::MENU_PRIORITY_AFTER_SETUP );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	public function add_menu(): void {
		global $submenu;
		add_submenu_page( AdminMenu::SLUG, __( 'Appearance', 'collections-dashboard' ), __( 'Appearance', 'collections-dashboard' ), Role::ADMINISTER, self::SLUG, array( $this, 'render' ) );
		add_submenu_page( AdminMenu::SLUG, __( 'Sign-in page', 'collections-dashboard' ), __( 'Sign-in page', 'collections-dashboard' ), Role::ADMINISTER, self::SIGN_IN, array( $this, 'render_sign_in' ) );
		$items                      = $submenu[ AdminMenu::SLUG ] ?? array();
		$appearance_items           = array_filter( $items, static fn( array $item ) => in_array( $item[2], array( self::SLUG, self::SIGN_IN ), true ) );
		$setup_items                = array_filter( $items, static fn( array $item ) => SetupAdmin::SLUG === $item[2] );
		$other_items                = array_diff_key( $items, $appearance_items );
		$position_right_after_setup = $setup_items ? array_search( array_key_first( $setup_items ), array_keys( $other_items ), true ) + 1 : 1;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$submenu[ AdminMenu::SLUG ] = array_merge( array_slice( $other_items, 0, $position_right_after_setup ), $appearance_items, array_slice( $other_items, $position_right_after_setup ) );
	}

	public function save( array $sent ): array {
		$css    = isset( $sent['css'] ) && is_string( $sent['css'] ) ? $sent['css'] : null;
		$result = Appearance::save( $sent['theme'] ?? array(), $css, $sent['brand'] ?? null, $sent['login'] ?? null );
		if ( ! is_wp_error( $result ) && isset( $sent['slotContent'] ) ) {
			SlotContent::save( $sent['slotContent'] );
		}
		return is_wp_error( $result ) ? array( 'error', $result->get_error_message() ) : array( 'success', __( 'Appearance saved. Everyone sees it from the next page they open.', 'collections-dashboard' ) );
	}

	public function enqueue( string $hook ): void {
		if ( in_array( AdminScreen::screen_of( $hook ), array( 'appearance', 'sign-in' ), true ) ) {
			wp_enqueue_media();
		}
	}

	public function render(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change how Collections looks.', 'collections-dashboard' ), 403 );
		}
		AdminScreen::render( 'appearance' );
	}

	public function render_sign_in(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change how Collections looks.', 'collections-dashboard' ), 403 );
		}
		AdminScreen::render( 'sign-in' );
	}
}
