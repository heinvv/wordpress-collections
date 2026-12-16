<?php

namespace WordPressCollections;

/**
 * Sign in, forgotten password and choosing a password, all on the app's own address.
 */
final class SignIn {

	private const NONCE = 'wpcollections_sign_in';

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'wpcollections_show_screen', array( $this, 'show' ) );
		add_filter( 'retrieve_password_message', array( $this, 'reset_message' ), 99, 4 );
	}

	public function show( string $view ): void {
		if ( 'sign-out' === $view ) {
			check_admin_referer( 'wpcollections_sign_out' );
			wp_logout();
			wp_safe_redirect( $this->settings->url( 'sign-in' ) );
			exit;
		}
		if ( ! in_array( $view, array( 'sign-in', 'forgot-password', 'choose-password' ), true ) ) {
			return;
		}
		if ( 'sign-in' === $view && is_user_logged_in() && current_user_can( Role::ACCESS ) ) {
			wp_safe_redirect( $this->settings->url() );
			exit;
		}

		$state = array(
			'view'    => $view,
			'url'     => $this->settings->url(),
			'message' => '',
			'error'   => '',
			'login'   => '',
			'key'     => '',
		);

		if ( 'choose-password' === $view ) {
			$state['key']   = sanitize_text_field( wp_unslash( $_REQUEST['key'] ?? '' ) );
			$state['login'] = sanitize_user( wp_unslash( $_REQUEST['login'] ?? '' ) );
		}

		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			if ( ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ?? '' ), self::NONCE ) ) {
				$state['error'] = __( 'This page was open for too long. Try again.', 'wordpress-collections' );
			} else {
				$state = match ( $view ) {
					'sign-in'         => $this->sign_in( $state ),
					'forgot-password' => $this->send_reset_email( $state ),
					'choose-password' => $this->choose_password( $state ),
				};
			}
		} elseif ( 'choose-password' === $view && is_wp_error( check_password_reset_key( $state['key'], $state['login'] ) ) ) {
			$state['view']  = 'forgot-password';
			$state['error'] = __( 'This link no longer works. Ask for a new one below.', 'wordpress-collections' );
		} elseif ( isset( $_GET['password-set'] ) ) {
			$state['message'] = __( 'Your password is set. You can sign in now.', 'wordpress-collections' );
		}

		status_header( 200 );
		self::render( $state );
		exit;
	}

	private function sign_in( array $state ): array {
		$login = trim( sanitize_text_field( wp_unslash( $_POST['login'] ?? '' ) ) );
		$user  = wp_signon(
			array(
				'user_login'    => $login,
				'user_password' => (string) ( $_POST['password'] ?? '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- wp_signon() expects the slashed, unaltered value.
				'remember'      => ! empty( $_POST['remember'] ),
			)
		);
		if ( ! is_wp_error( $user ) ) {
			wp_safe_redirect( $this->settings->url() );
			exit;
		}
		$known_codes    = array( 'incorrect_password', 'invalid_username', 'invalid_email', 'empty_username', 'empty_password' );
		$state['login'] = $login;
		$state['error'] = in_array( $user->get_error_code(), $known_codes, true )
			? __( 'That email and password do not match. Try again, or ask for a new password.', 'wordpress-collections' )
			: wp_strip_all_tags( $user->get_error_message() );
		return $state;
	}

	private function send_reset_email( array $state ): array {
		$login = trim( sanitize_text_field( wp_unslash( $_POST['login'] ?? '' ) ) );
		if ( '' === $login ) {
			$state['error'] = __( 'Enter your email address.', 'wordpress-collections' );
			return $state;
		}
		retrieve_password( $login );
		$state['message'] = __( 'If we know this address, an email with a link is on its way.', 'wordpress-collections' );
		return $state;
	}

	private function choose_password( array $state ): array {
		$user = check_password_reset_key( $state['key'], $state['login'] );
		if ( is_wp_error( $user ) ) {
			$state['view']  = 'forgot-password';
			$state['error'] = __( 'This link no longer works. Ask for a new one below.', 'wordpress-collections' );
			return $state;
		}
		$password = trim( (string) ( $_POST['password'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- WordPress hashes passwords slashed, and wp_signon() compares them slashed.
		if ( mb_strlen( wp_unslash( $password ) ) < 12 ) {
			$state['error'] = __( 'Use at least 12 characters.', 'wordpress-collections' );
			return $state;
		}
		reset_password( $user, $password );
		wp_safe_redirect( add_query_arg( 'password-set', '1', $this->settings->url( 'sign-in' ) ) );
		exit;
	}

	public function reset_message( string $message, string $key, string $login, \WP_User $user ): string {
		if ( ! Role::is_locked_out_of_wordpress( $user ) ) {
			return $message;
		}
		return sprintf(
			/* translators: 1: site name, 2: link */
			__( "Someone asked for a new password for your account at %1\$s.\n\nChoose a new password here:\n%2\$s\n\nDid you not ask for this? Then you can ignore this email.", 'wordpress-collections' ),
			wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			$this->password_link( $key, $login )
		) . "\n";
	}

	public function password_link( string $key, string $login ): string {
		return $this->settings->url( 'choose-password' ) . '?key=' . rawurlencode( $key ) . '&login=' . rawurlencode( $login );
	}

	public static function render( array $state ): void {
		$nonce_action = self::NONCE;
		require WORDPRESS_COLLECTIONS_DIRECTORY . '/templates/sign-in.php';
	}
}
