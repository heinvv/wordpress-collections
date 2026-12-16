<?php

namespace WordPressCollections;

/**
 * Serves the app on its own address, without the theme or the dashboard around it.
 */
final class Screen {

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'parse_request', array( $this, 'maybe_show' ), 0 );
	}

	public static function requested_path(): string {
		$request_path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$home_path    = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		if ( '' !== $home_path && str_starts_with( $request_path, $home_path . '/' ) ) {
			$request_path = substr( $request_path, strlen( $home_path ) );
		}
		return trim( rawurldecode( $request_path ), '/' );
	}

	public function maybe_show(): void {
		$path = $this->settings->path();
		$here = self::requested_path();
		if ( $here !== $path && ! str_starts_with( $here, $path . '/' ) ) {
			return;
		}

		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
		nocache_headers();
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Referrer-Policy: same-origin' );

		do_action( 'wpcollections_show_screen', trim( substr( $here, strlen( $path ) ), '/' ) );

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( $this->settings->url( 'sign-in' ) );
			exit;
		}
		if ( ! current_user_can( Role::ACCESS ) ) {
			status_header( 403 );
			SignIn::render(
				array(
					'view'    => 'no-access',
					'url'     => $this->settings->url(),
					'message' => '',
				)
			);
			exit;
		}

		status_header( 200 );
		$settings = $this->settings;
		require WORDPRESS_COLLECTIONS_DIRECTORY . '/templates/app.php';
		exit;
	}
}
