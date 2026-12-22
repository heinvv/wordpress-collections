<?php

namespace CollectionsDashboard;

/**
 * The sign-in page of Collections, at {app}/sign-in, in the app's theme with the logo and the
 * look chosen under Collections → Appearance. Its form posts to wp-login.php, so WordPress
 * signs people in as always, and two-factor and security plugins keep working. A failed
 * attempt comes back here with a message. Administrators can switch the page off; people
 * then sign in on wp-login.php. Forgotten passwords stay on WordPress's own screens.
 */
final class SignInPage {

	/** Sent with the form, so a failed sign-in knows to come back to this page. */
	public const FIELD = 'wpcollections_sign_in';

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'wp_login_failed', array( $this, 'back_to_page' ) );
	}

	/** Where someone signs in to reach this address in the app. */
	public function url_for( string $address ): string {
		return Appearance::has_sign_in_page()
			? add_query_arg( 'redirect_to', rawurlencode( $address ), $this->settings->url( 'sign-in' ) )
			: wp_login_url( $address );
	}

	/** Where to go after signing in: an address on this site, else the app's start. */
	private function redirect_to(): string {
		$requested = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- Only an address, checked below.
		return '' === $requested ? $this->settings->url() : wp_validate_redirect( $requested, $this->settings->url() );
	}

	/** After a failed sign-in from this page, back to it with what was typed as the username. */
	public function back_to_page( string $username ): void {
		// phpcs:disable WordPress.Security.NonceVerification -- wp-login.php's own form has no nonce either; this only picks where to show the problem.
		if ( empty( $_POST[ self::FIELD ] ) || ! Appearance::has_sign_in_page() ) {
			return;
		}
		$redirect = isset( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), $this->settings->url() ) : $this->settings->url();
		// phpcs:enable
		wp_safe_redirect(
			add_query_arg(
				array(
					'failed'      => '1',
					'login'       => rawurlencode( $username ),
					'redirect_to' => rawurlencode( $redirect ),
				),
				$this->settings->url( 'sign-in' )
			)
		);
		exit;
	}

	/**
	 * Shows the page, or sends people on: to wp-login.php when the page is off, to the app when
	 * they are signed in already. Administrators see it signed in, in the Appearance preview.
	 */
	public function show(): void {
		$preview = isset( $_GET[ AppearanceAdmin::PREVIEW ] ) && current_user_can( Role::ADMINISTER ); // phpcs:ignore WordPress.Security.NonceVerification -- Shows a page, changes nothing.
		if ( ! $preview && ! Appearance::has_sign_in_page() ) {
			wp_safe_redirect( wp_login_url( $this->redirect_to() ) );
			exit;
		}
		if ( ! $preview && is_user_logged_in() && current_user_can( Role::ACCESS ) ) {
			wp_safe_redirect( $this->redirect_to() );
			exit;
		}
		$login = Appearance::stored()['login'];
		$brand = Appearance::brand();
		// phpcs:disable WordPress.Security.NonceVerification -- Read to fill in the form again.
		$page = array(
			'action'          => site_url( 'wp-login.php', 'login_post' ),
			'field'           => self::FIELD,
			'redirectTo'      => $this->redirect_to(),
			'login'           => isset( $_GET['login'] ) ? sanitize_user( wp_unslash( $_GET['login'] ) ) : '',
			'failed'          => isset( $_GET['failed'] ),
			'lostPasswordUrl' => wp_lostpassword_url( $this->redirect_to() ),
			'site'            => array(
				'name'     => $brand['name'],
				'url'      => home_url( '/' ),
				'icon'     => $brand['icon'],
				'iconDark' => $brand['iconDark'],
			),
			'settings'        => array_diff_key( $login, array( 'css' => true ) ),
			'image'           => $login['image'] ? ( wp_get_attachment_image_url( $login['image'], 'full' ) ?: null ) : null,
			'preview'         => $preview,
		);
		// phpcs:enable
		status_header( 200 );
		$settings = $this->settings;
		$css      = $login['css'];
		require COLLECTIONS_DASHBOARD_DIRECTORY . '/templates/sign-in.php';
		exit;
	}
}
