<?php

namespace WordPressCollections;

/**
 * Keeps people with the data manager role out of the WordPress dashboard.
 */
final class Access {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'admin_init', array( $this, 'leave_dashboard' ), 1 );
		add_action( 'admin_page_access_denied', array( $this, 'leave_dashboard' ), 1 );
		add_filter( 'show_admin_bar', array( $this, 'hide_admin_bar' ), 99 );
		add_filter( 'login_redirect', array( $this, 'after_sign_in' ), 99, 3 );
		add_filter( 'wp_is_application_passwords_available_for_user', array( $this, 'application_passwords' ), 99, 2 );
		add_action( 'admin_menu', array( $this, 'add_dashboard_link' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WORDPRESS_COLLECTIONS_FILE ), array( $this, 'add_plugin_link' ) );
	}

	public function leave_dashboard(): void {
		if ( wp_doing_ajax() || ! Role::is_locked_out_of_wordpress( wp_get_current_user() ) ) {
			return;
		}
		wp_safe_redirect( $this->settings->url() );
		exit;
	}

	public function hide_admin_bar( bool $show ): bool {
		return $show && ! Role::is_locked_out_of_wordpress( wp_get_current_user() );
	}

	public function after_sign_in( string $redirect_to, string $requested, $user ): string {
		if ( ! $user instanceof \WP_User || ! Role::is_locked_out_of_wordpress( $user ) ) {
			return $redirect_to;
		}
		// Keep a link into the app, such as an entry someone was sent; anything else goes to the app's start.
		$app = $this->settings->url();
		return $redirect_to === $app || str_starts_with( $redirect_to, $app . '/' ) ? $redirect_to : $app;
	}

	public function application_passwords( bool $available, \WP_User $user ): bool {
		return $available && ! Role::is_locked_out_of_wordpress( $user );
	}

	public function add_dashboard_link(): void {
		global $menu;
		if ( current_user_can( Role::ACCESS ) ) {
			$menu[] = array( __( 'Collections', 'wordpress-collections' ), Role::ACCESS, $this->settings->url(), '', 'menu-top', 'menu-wordpress-collections', 'dashicons-database' );
		}
	}

	public function add_plugin_link( array $links ): array {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( $this->settings->url() ), esc_html__( 'Open', 'wordpress-collections' ) ) );
		return $links;
	}
}
