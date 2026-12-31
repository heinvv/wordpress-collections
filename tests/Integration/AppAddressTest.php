<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Appearance;
use CollectionsDashboard\AppearanceAdmin;
use CollectionsDashboard\Role;
use CollectionsDashboard\Screen;
use CollectionsDashboard\Settings;
use CollectionsDashboard\Tests\Integration\Support\FollowsThePage;
use WPDieException;

final class AppAddressTest extends RestTestCase {

	use FollowsThePage;

	private Screen $screen;

	private Settings $settings;

	private ?string $request_uri;

	public function set_up(): void {
		parent::set_up();
		$this->request_uri = $_SERVER['REQUEST_URI'] ?? null;
		$this->settings = new Settings();
		$this->screen   = new Screen( $this->settings );
		$this->stop_at_redirects();
	}

	public function tear_down(): void {
		if ( null === $this->request_uri ) {
			unset( $_SERVER['REQUEST_URI'] );
		} else {
			$_SERVER['REQUEST_URI'] = $this->request_uri;
		}
		unset( $_GET['key'], $_GET['login'], $_GET['redirect_to'], $_GET['failed'], $_GET[ AppearanceAdmin::PREVIEW ] );
		delete_option( 'wpcollections_appearance' );
		parent::tear_down();
	}

	private function visit( string $path ): void {
		$_SERVER['REQUEST_URI'] = (string) wp_parse_url( home_url( $path ), PHP_URL_PATH ) . '?ignored=1';
	}

	public function test_the_requested_path_has_no_slashes_query_or_encoding(): void {
		$this->visit( '/data/content/caf%C3%A9/' );

		$this->assertSame( 'data/content/café', Screen::requested_path() );
	}

	public function test_the_requested_path_leaves_out_where_the_site_lives(): void {
		$in_a_folder = static fn() => 'http://example.org/blog';
		add_filter( 'home_url', $in_a_folder );
		$_SERVER['REQUEST_URI'] = '/blog/data/content';

		$this->assertSame( 'data/content', Screen::requested_path() );
	}

	public function test_other_addresses_are_left_to_wordpress(): void {
		$this->visit( '/database/page' );

		$this->screen->maybe_show();

		$this->assertTrue( true, 'Nothing was shown and nobody was sent away.' );
	}

	public function test_someone_signed_out_is_sent_to_the_sign_in_page_with_the_address_they_asked_for(): void {
		$this->visit( '/data/content/page/5' );

		$location = $this->where_it_goes( fn() => $this->screen->maybe_show() );

		$this->assertStringStartsWith( $this->settings->url( 'sign-in' ), $location );
		$this->assertStringContainsString( rawurlencode( home_url( '/data/content/page/5' ) ), $location );
	}

	public function test_someone_without_access_is_told_so_with_a_way_to_switch_account(): void {
		$this->person( 'subscriber' );
		$this->visit( '/data' );

		try {
			$this->without_header_warnings( fn() => $this->screen->maybe_show() );
			$this->fail( 'Expected the page to stop.' );
		} catch ( WPDieException $stopped ) {
			$this->assertStringContainsString( 'Ask the administrator of this site for access.', $stopped->getMessage() );
			$this->assertStringContainsString( 'action=logout', $stopped->getMessage() );
		}
	}

	public function test_a_data_manager_gets_the_app(): void {
		$this->person( Role::NAME );
		$this->visit( '/data/content/post' );
		$this->stop_at( 'wp_print_footer_scripts' );

		$page = $this->page_drawn_by( fn() => $this->screen->maybe_show() );

		$this->assertStringContainsString( '<div id="collections-dashboard"></div>', $page );
		$this->assertStringContainsString( 'window.collectionsDashboard = ', $page );
		$this->assertStringContainsString( '"root":"\/data"', $page );
	}

	public function test_old_addresses_for_signing_out_and_passwords_go_to_wordpress(): void {
		$this->visit( '/data/sign-out' );
		$this->assertStringContainsString( 'wp-login.php', $this->where_it_goes( fn() => $this->screen->maybe_show() ) );

		$this->visit( '/data/forgot-password' );
		$this->assertSame( wp_lostpassword_url( $this->settings->url() ), $this->where_it_goes( fn() => $this->screen->maybe_show() ) );

		$this->visit( '/data/choose-password' );
		$_GET['key']   = 'abc<script>';
		$_GET['login'] = 'maria';
		$location      = $this->where_it_goes( fn() => $this->screen->maybe_show() );
		$this->assertStringContainsString( 'wp-login.php?action=rp', $location );
		$this->assertStringContainsString( 'login=maria', $location );
		$this->assertStringNotContainsString( '<script>', rawurldecode( $location ) );
	}

	public function test_the_sign_in_page_shows_a_form_that_posts_to_wp_login(): void {
		$this->visit( '/data/sign-in' );
		$_GET['redirect_to'] = home_url( '/data/content/page' );
		$_GET['login']       = 'maria';
		$_GET['failed']      = '1';
		$this->stop_at( 'wp_print_footer_scripts' );

		$page = $this->page_drawn_by( fn() => $this->screen->maybe_show() );

		preg_match( '/window\.collectionsDashboardSignIn = (.*);<\/script>/', $page, $found );
		$sign_in = json_decode( $found[1], true );
		$this->assertStringEndsWith( 'wp-login.php', $sign_in['action'] );
		$this->assertSame( home_url( '/data/content/page' ), $sign_in['redirectTo'] );
		$this->assertSame( 'maria', $sign_in['login'] );
		$this->assertTrue( $sign_in['failed'] );
		$this->assertFalse( $sign_in['preview'] );
		$this->assertArrayNotHasKey( 'css', $sign_in['settings'] );
		$this->assertNull( $sign_in['image'] );
	}

	public function test_the_sign_in_page_sends_addresses_elsewhere_back_to_the_app(): void {
		$this->visit( '/data/sign-in' );
		$_GET['redirect_to'] = 'https://elsewhere.example/steal';
		$this->stop_at( 'wp_print_footer_scripts' );

		$page = $this->page_drawn_by( fn() => $this->screen->maybe_show() );

		preg_match( '/window\.collectionsDashboardSignIn = (.*);<\/script>/', $page, $found );
		$this->assertSame( $this->settings->url(), json_decode( $found[1], true )['redirectTo'] );
	}

	public function test_the_sign_in_page_shows_its_picture(): void {
		$picture = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		Appearance::save( array(), null, null, array( 'background' => 'image', 'image' => $picture ) );
		wp_set_current_user( 0 );
		$this->visit( '/data/sign-in' );
		$this->stop_at( 'wp_print_footer_scripts' );

		$page = $this->page_drawn_by( fn() => $this->screen->maybe_show() );

		preg_match( '/window\.collectionsDashboardSignIn = (.*);<\/script>/', $page, $found );
		$this->assertSame( wp_get_attachment_image_url( $picture, 'full' ), json_decode( $found[1], true )['image'] );
		wp_delete_attachment( $picture, true );
	}

	public function test_someone_signed_in_already_skips_the_sign_in_page(): void {
		$this->person( Role::NAME );
		$this->visit( '/data/sign-in' );
		$_GET['redirect_to'] = home_url( '/data/content/page' );

		$this->assertSame( home_url( '/data/content/page' ), $this->where_it_goes( fn() => $this->screen->maybe_show() ) );
	}

	public function test_administrators_see_the_sign_in_page_signed_in_in_the_preview(): void {
		$this->person( 'administrator' );
		$this->visit( '/data/sign-in' );
		$_GET[ AppearanceAdmin::PREVIEW ] = '1';
		$this->stop_at( 'wp_print_footer_scripts' );

		$page = $this->page_drawn_by( fn() => $this->screen->maybe_show() );

		$this->assertStringContainsString( '"preview":true', $page );
	}

	public function test_with_the_sign_in_page_off_its_address_goes_to_wp_login(): void {
		Appearance::save( array(), null, null, array( 'enabled' => false ) );
		$this->visit( '/data/sign-in' );

		$location = $this->where_it_goes( fn() => $this->screen->maybe_show() );

		$this->assertStringContainsString( 'wp-login.php', $location );
		$this->assertStringContainsString( rawurlencode( $this->settings->url() ), $location );
	}

	public function test_the_address_follows_the_setup(): void {
		update_option( 'wpcollections_settings', array( 'path' => 'content-desk' ) );
		$this->visit( '/content-desk/sign-out' );

		$this->assertStringContainsString( 'wp-login.php', $this->where_it_goes( fn() => $this->screen->maybe_show() ) );

		$this->visit( '/data/sign-out' );
		$this->screen->maybe_show();
		$this->assertTrue( true, 'The old address is no longer the app.' );
	}

	public function test_the_app_answers_before_wordpress_looks_for_a_page_and_a_failed_sign_in_is_watched(): void {
		$this->screen->register();

		$this->assertSame( 0, has_action( 'parse_request', array( $this->screen, 'maybe_show' ) ) );
		$this->assertTrue( has_action( 'wp_login_failed' ) );
	}
}
