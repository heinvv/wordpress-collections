<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Access;
use CollectionsDashboard\Plugin;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;
use CollectionsDashboard\Tests\Integration\Support\FollowsThePage;

final class DashboardDoorTest extends RestTestCase {

	use FollowsThePage;

	private Access $access;

	private Settings $settings;

	public function set_up(): void {
		parent::set_up();
		$this->settings = new Settings();
		$this->access   = new Access( $this->settings );
		$this->stop_at_redirects();
	}

	private function data_manager(): \WP_User {
		return get_user_by( 'id', $this->person( Role::NAME ) );
	}

	public function test_a_data_manager_who_opens_wp_admin_is_sent_to_the_app(): void {
		$this->data_manager();

		$this->assertSame( $this->settings->url(), $this->where_it_goes( fn() => $this->access->leave_dashboard() ) );
	}

	public function test_administrators_and_background_requests_stay_in_wp_admin(): void {
		$this->person( 'administrator' );
		$this->access->leave_dashboard();

		$this->data_manager();
		add_filter( 'wp_doing_ajax', '__return_true' );
		$this->access->leave_dashboard();

		$this->assertTrue( true, 'Nobody was sent away.' );
	}

	public function test_after_signing_in_a_data_manager_goes_to_the_app_or_the_page_of_it_they_were_sent(): void {
		$user  = $this->data_manager();
		$entry = $this->settings->url( 'content/page/5' );

		$this->assertSame( $this->settings->url(), $this->access->after_sign_in( admin_url(), '', $user ) );
		$this->assertSame( $entry, $this->access->after_sign_in( $entry, '', $user ) );
		$this->assertSame( $this->settings->url(), $this->access->after_sign_in( $this->settings->url(), '', $user ) );
		$this->assertSame( $this->settings->url(), $this->access->after_sign_in( $this->settings->url() . 'base/attack', '', $user ) );
	}

	public function test_after_signing_in_others_and_failed_attempts_go_where_wordpress_sends_them(): void {
		$editor = get_user_by( 'id', self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$this->assertSame( admin_url(), $this->access->after_sign_in( admin_url(), '', $editor ) );
		$this->assertSame( admin_url(), $this->access->after_sign_in( admin_url(), '', new \WP_Error( 'incorrect_password' ) ) );
	}

	public function test_a_data_manager_has_no_toolbar_and_no_application_passwords(): void {
		$user = $this->data_manager();

		$this->assertFalse( $this->access->hide_admin_bar( true ) );
		$this->assertFalse( $this->access->application_passwords( true, $user ) );

		$admin = get_user_by( 'id', $this->person( 'administrator' ) );
		$this->assertTrue( $this->access->hide_admin_bar( true ) );
		$this->assertTrue( $this->access->application_passwords( true, $admin ) );
		$this->assertFalse( $this->access->application_passwords( false, $admin ) );
	}

	public function test_the_door_is_watched_where_wordpress_signs_in_and_opens_wp_admin(): void {
		$this->access->register();

		$this->assertSame( 1, has_action( 'admin_init', array( $this->access, 'leave_dashboard' ) ) );
		$this->assertSame( 1, has_action( 'admin_page_access_denied', array( $this->access, 'leave_dashboard' ) ) );
		$this->assertSame( 99, has_filter( 'login_redirect', array( $this->access, 'after_sign_in' ) ) );
		$this->assertSame( 99, has_filter( 'show_admin_bar', array( $this->access, 'hide_admin_bar' ) ) );
		$this->assertSame( 99, has_filter( 'wp_is_application_passwords_available_for_user', array( $this->access, 'application_passwords' ) ) );
	}

	public function test_starting_the_plugin_hooks_the_app_its_routes_and_its_roles_into_wordpress(): void {
		remove_all_actions( 'rest_api_init' );
		remove_all_actions( 'parse_request' );
		remove_all_actions( 'admin_menu' );

		Plugin::start();

		$this->assertTrue( has_action( 'rest_api_init' ) );
		$this->assertTrue( has_action( 'parse_request' ) );
		$this->assertTrue( has_action( 'admin_menu' ) );
		$this->assertSame( 10, has_action( 'init', array( Role::class, 'ensure' ) ) );

		$GLOBALS['wp_rest_server'] = null;
		$this->person( 'administrator' );
		$this->assertSame( 200, $this->call( 'GET', '/start' )->get_status() );
		$this->assertSame( 200, $this->call( 'GET', '/admin/permissions' )->get_status() );
	}
}
