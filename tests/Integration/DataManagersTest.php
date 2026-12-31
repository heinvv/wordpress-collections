<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

final class DataManagersTest extends RestTestCase {

	public function tear_down(): void {
		reset_phpmailer_instance();
		parent::tear_down();
	}

	private function connect( int $user ): \WP_REST_Response {
		return $this->call( 'POST', '/admin/people', array( 'user' => $user ) );
	}

	private function invite( string $name, string $email ): \WP_REST_Response {
		return $this->call( 'POST', '/admin/invitations', array( 'name' => $name, 'email' => $email ) );
	}

	private function no( string $capability ): void {
		add_filter( 'map_meta_cap', static fn( array $caps, string $cap ) => $capability === $cap ? array( 'do_not_allow' ) : $caps, 10, 2 );
	}

	public function test_someone_must_be_chosen_and_must_still_exist(): void {
		$this->person( 'administrator' );

		$this->assertSame( 'Choose a person first.', $this->connect( 0 )->get_data()['message'] );
		$this->assertSame( 'This person no longer exists.', $this->connect( 999999 )->get_data()['message'] );
	}

	public function test_administrators_and_yourself_are_not_made_data_managers(): void {
		$me    = $this->person( 'administrator' );
		$other = self::factory()->user->create( array( 'role' => 'administrator' ) );

		$this->assertSame( 403, $this->connect( $other )->get_status() );
		$this->assertSame( 403, $this->connect( $me )->get_status() );
		$this->assertNotContains( Role::NAME, get_userdata( $other )->roles );
	}

	public function test_a_data_manager_keeps_their_own_role_and_is_listed_with_both(): void {
		$this->person( 'administrator' );
		$author = self::factory()->user->create( array( 'role' => 'author', 'display_name' => 'Ada' ) );

		$answer = $this->connect( $author )->get_data();
		$people = $this->call( 'GET', '/admin/permissions' )->get_data()['people'];

		$this->assertSame( 'success', $answer['kind'] );
		$this->assertStringStartsWith( 'Ada is a data manager now', $answer['message'] );
		$this->assertSame( array( 'author', Role::NAME ), array_values( get_userdata( $author )->roles ) );
		$listed = array_values( array_filter( $people, static fn( array $person ) => $author === $person['id'] ) )[0];
		$this->assertSame( 'Author, Data manager', $listed['role'] );
		$this->assertStringContainsString( 'user-edit.php?user_id=' . $author, $listed['editUrl'] );
	}

	public function test_a_data_manager_without_another_role_becomes_a_subscriber_and_is_signed_out(): void {
		$this->person( 'administrator' );
		$user     = self::factory()->user->create( array( 'role' => Role::NAME ) );
		$sessions = \WP_Session_Tokens::get_instance( $user );
		$sessions->create( time() + HOUR_IN_SECONDS );

		$this->assertSame( 200, $this->call( 'DELETE', '/admin/people/' . $user )->get_status() );

		$this->assertSame( array( 'subscriber' ), array_values( get_userdata( $user )->roles ) );
		$this->assertSame( array(), $sessions->get_all() );
	}

	public function test_only_data_managers_lose_the_role(): void {
		$this->person( 'administrator' );
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );

		$this->assertSame( 404, $this->call( 'DELETE', '/admin/people/' . $editor )->get_status() );
		$this->assertSame( 404, $this->call( 'DELETE', '/admin/people/999999' )->get_status() );
	}

	public function test_an_invitation_makes_a_data_manager_and_emails_a_link_to_choose_a_password(): void {
		$this->person( 'administrator' );

		$answer = $this->invite( 'Maria Lopez', 'maria@example.test' )->get_data();

		$this->assertSame( array( 'success', 'Invitation sent to maria@example.test.' ), array( $answer['kind'], $answer['message'] ) );
		$user = get_user_by( 'email', 'maria@example.test' );
		$this->assertSame( array( Role::NAME ), $user->roles );
		$this->assertSame( 'Maria Lopez', $user->display_name );
		$this->assertSame( 'false', get_user_meta( $user->ID, 'show_admin_bar_front', true ) );
		$mail = tests_retrieve_phpmailer_instance()->get_sent();
		$this->assertSame( 'maria@example.test', $mail->to[0][0] );
		$this->assertStringContainsString( 'Hello Maria Lopez', $mail->body );
		$this->assertStringContainsString( 'wp-login.php?action=rp&key=', $mail->body );
		$this->assertStringContainsString( ( new \CollectionsDashboard\Settings() )->url(), $mail->body );
	}

	public function test_someone_invited_without_a_name_is_named_after_their_address(): void {
		$this->person( 'administrator' );

		$this->invite( '', 'noname@example.test' );

		$this->assertSame( 'noname@example.test', get_user_by( 'email', 'noname@example.test' )->display_name );
	}

	public function test_the_administrator_is_warned_when_the_invitation_could_not_be_sent(): void {
		$this->person( 'administrator' );
		add_filter( 'pre_wp_mail', '__return_false' );

		$answer = $this->invite( 'Sam', 'sam@example.test' )->get_data();

		$this->assertSame( 'warning', $answer['kind'] );
		$this->assertStringContainsString( 'Lost your password?', $answer['message'] );
	}

	public function test_no_email_is_sent_when_the_site_allows_no_password_links(): void {
		$this->person( 'administrator' );
		add_filter( 'allow_password_reset', '__return_false' );

		$this->assertSame( 'warning', $this->invite( 'Sam', 'sam@example.test' )->get_data()['kind'] );
		$this->assertFalse( tests_retrieve_phpmailer_instance()->get_sent() );
	}

	public function test_an_invitation_needs_a_new_valid_address(): void {
		$this->person( 'administrator' );
		self::factory()->user->create( array( 'user_email' => 'taken@example.test' ) );
		self::factory()->user->create( array( 'user_login' => 'login@example.test', 'user_email' => 'other@example.test' ) );

		$this->assertSame( 422, $this->invite( 'Bad', 'not an address' )->get_status() );
		$this->assertSame( 'This person already has an account. Find them under "Existing user".', $this->invite( 'Taken', 'taken@example.test' )->get_data()['message'] );
		$this->assertSame( 409, $this->invite( 'Login', 'login@example.test' )->get_status() );
	}

	public function test_an_invitation_that_wordpress_refuses_says_why(): void {
		$this->person( 'administrator' );
		add_filter( 'pre_user_login', '__return_empty_string' );

		$this->assertSame( 422, $this->invite( 'Sam', 'sam@example.test' )->get_status() );
		$this->assertFalse( email_exists( 'sam@example.test' ) );
	}

	public function test_only_people_who_may_add_users_invite(): void {
		$this->person( 'administrator' );
		$this->no( 'create_users' );

		$this->assertSame( 403, $this->invite( 'Sam', 'sam@example.test' )->get_status() );
		$this->assertSame( 403, ( new \CollectionsDashboard\People( new \CollectionsDashboard\Settings() ) )->invite( 'Sam', 'sam@example.test' )->get_error_data()['status'] );
	}

	public function test_people_are_only_made_data_managers_by_someone_who_may_promote_them(): void {
		$this->person( 'administrator' );
		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		$this->no( 'promote_user' );

		$this->assertSame( 403, $this->connect( $author )->get_status() );
	}
}
