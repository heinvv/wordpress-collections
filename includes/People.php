<?php

namespace WordPressCollections;

/**
 * Gives people the data manager role, or takes it away again.
 */
final class People {

	public function __construct( private Settings $settings ) {}

	public function all(): array {
		return array_map( array( $this, 'describe' ), get_users( array( 'role' => Role::NAME, 'orderby' => 'display_name' ) ) );
	}

	/** Existing WordPress users who could get the role. */
	public function search( string $search ): array {
		$users = get_users(
			array(
				'search'         => '*' . $search . '*',
				'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
				'role__not_in'   => array( Role::NAME, 'administrator' ),
				'number'         => 10,
				'orderby'        => 'display_name',
			)
		);
		return array_map( array( $this, 'describe' ), $users );
	}

	public function connect( int $user_id ): array|\WP_Error {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return new \WP_Error( 'wpcollections_person', __( 'This person no longer exists.', 'wordpress-collections' ), array( 'status' => 404 ) );
		}
		if ( $user->has_cap( 'manage_options' ) || get_current_user_id() === $user->ID || ! current_user_can( 'promote_user', $user->ID ) ) {
			return new \WP_Error( 'wpcollections_person', __( 'Administrators already have access and keep their own role.', 'wordpress-collections' ), array( 'status' => 403 ) );
		}
		$user->set_role( Role::NAME );
		return $this->describe( $user );
	}

	public function invite( string $name, string $email ): array|\WP_Error {
		if ( ! current_user_can( 'create_users' ) ) {
			return new \WP_Error( 'wpcollections_person', __( 'You cannot add new people on this site.', 'wordpress-collections' ), array( 'status' => 403 ) );
		}
		$name  = sanitize_text_field( $name );
		$email = sanitize_email( $email );
		if ( ! is_email( $email ) ) {
			return new \WP_Error( 'wpcollections_person', __( 'Enter a valid email address.', 'wordpress-collections' ), array( 'status' => 422 ) );
		}
		if ( email_exists( $email ) || username_exists( $email ) ) {
			return new \WP_Error( 'wpcollections_person', __( 'This person already has an account. Find them under "Existing user".', 'wordpress-collections' ), array( 'status' => 409 ) );
		}
		$user_id = wp_insert_user(
			array(
				'user_login'           => $email,
				'user_email'           => $email,
				'display_name'         => '' === $name ? $email : $name,
				'first_name'           => $name,
				'user_pass'            => wp_generate_password( 32, true, true ),
				'role'                 => Role::NAME,
				'show_admin_bar_front' => 'false',
			)
		);
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}
		$user              = get_userdata( $user_id );
		$person            = $this->describe( $user );
		$person['emailed'] = $this->send_invitation( $user );
		return $person;
	}

	public function disconnect( int $user_id ): true|\WP_Error {
		$user = get_userdata( $user_id );
		if ( ! $user || ! in_array( Role::NAME, $user->roles, true ) || ! current_user_can( 'promote_user', $user->ID ) ) {
			return new \WP_Error( 'wpcollections_person', __( 'This person is not a data manager.', 'wordpress-collections' ), array( 'status' => 404 ) );
		}
		$user->set_role( 'subscriber' );
		\WP_Session_Tokens::get_instance( $user->ID )->destroy_all();
		return true;
	}

	private function send_invitation( \WP_User $user ): bool {
		$key = get_password_reset_key( $user );
		if ( is_wp_error( $key ) ) {
			return false;
		}
		$site_name = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$link      = network_site_url( 'wp-login.php?action=rp&key=' . rawurlencode( $key ) . '&login=' . rawurlencode( $user->user_login ), 'login' );
		return wp_mail(
			$user->user_email,
			/* translators: %s: site name */
			sprintf( __( 'You can now manage the content of %s', 'wordpress-collections' ), $site_name ),
			sprintf(
				/* translators: 1: name, 2: site name, 3: link to choose a password, 4: address of the app */
				__( "Hello %1\$s,\n\nYou have been given access to the content of %2\$s.\n\nChoose your password first:\n%3\$s\n\nAfter that you can always sign in at:\n%4\$s", 'wordpress-collections' ),
				$user->display_name,
				$site_name,
				$link,
				$this->settings->url()
			) . "\n"
		);
	}

	private function describe( \WP_User $user ): array {
		$role_names = array_map( static fn( string $role ) => translate_user_role( wp_roles()->role_names[ $role ] ?? $role ), $user->roles );
		return array(
			'id'    => $user->ID,
			'name'  => $user->display_name,
			'email' => $user->user_email,
			'role'  => implode( ', ', $role_names ),
		);
	}
}
