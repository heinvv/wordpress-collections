<?php

namespace CollectionsDashboard;

/**
 * Serves the app on its own address, without the theme or the dashboard around it.
 */
final class Screen {

	private SignInPage $sign_in;

	public function __construct( private Settings $settings ) {
		$this->sign_in = new SignInPage( $settings );
	}

	public function register(): void {
		add_action( 'parse_request', array( $this, 'maybe_show' ), 0 );
		$this->sign_in->register();
	}

	public static function requested_path(): string {
		$request_path = (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		$home_path    = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		if ( '' !== $home_path && str_starts_with( $request_path, $home_path . '/' ) ) {
			$request_path = substr( $request_path, strlen( $home_path ) );
		}
		return trim( rawurldecode( $request_path ), '/' );
	}

	/**
	 * Forgotten passwords used to live on the app's own address. Links in older emails and
	 * bookmarks go to WordPress's screens for them instead.
	 */
	private function send_old_addresses_to_wordpress( string $view ): void {
		$target = match ( $view ) {
			'sign-out'            => wp_login_url( $this->settings->url() ),
			'forgot-password'     => wp_lostpassword_url( $this->settings->url() ),
			'choose-password'     => add_query_arg(
				array(
					'action' => 'rp',
					'key'    => rawurlencode( sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) ) ), // phpcs:ignore WordPress.Security.NonceVerification
					'login'  => rawurlencode( sanitize_user( wp_unslash( $_GET['login'] ?? '' ) ) ), // phpcs:ignore WordPress.Security.NonceVerification
				),
				network_site_url( 'wp-login.php', 'login' )
			),
			default               => null,
		};
		if ( $target ) {
			wp_safe_redirect( $target );
			exit;
		}
	}

	public function maybe_show(): void {
		$path = $this->settings->path();
		$here = self::requested_path();
		if ( $here !== $path && ! str_starts_with( $here, $path . '/' ) ) {
			return;
		}

		defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The name that caching plugins look for.
		nocache_headers();
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Referrer-Policy: same-origin' );

		$view = trim( substr( $here, strlen( $path ) ), '/' );
		if ( 'sign-in' === $view ) {
			$this->sign_in->show();
		}
		$this->send_old_addresses_to_wordpress( $view );

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( $this->sign_in->url_for( home_url( '/' . $here ) ) );
			exit;
		}
		if ( ! current_user_can( Role::ACCESS ) ) {
			wp_die(
				sprintf(
					'<p>%s</p><p><a href="%s">%s</a></p>',
					esc_html(
						sprintf(
							/* translators: %s: name */
							__( 'You are signed in as %s. Ask the administrator of this site for access.', 'collections-dashboard' ),
							wp_get_current_user()->display_name
						)
					),
					esc_url( wp_logout_url( $this->settings->url() ) ),
					esc_html__( 'Sign in as someone else', 'collections-dashboard' )
				),
				esc_html__( 'You have no access here', 'collections-dashboard' ),
				array( 'response' => 403 )
			);
		}

		status_header( 200 );
		$settings = $this->settings;
		require COLLECTIONS_DASHBOARD_DIRECTORY . '/templates/app.php';
		exit;
	}
}
