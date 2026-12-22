<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Appearance;
use CollectionsDashboard\Settings;
use CollectionsDashboard\SignInPage;
use WP_UnitTestCase;

/** Thrown instead of leaving, so a test can see where a redirect goes. */
final class Redirected extends \Exception {}

/**
 * People sign in on the sign-in page of Collections, unless an administrator switched it off.
 */
final class SignInPageTest extends WP_UnitTestCase {

	private SignInPage $page;

	public function set_up(): void {
		parent::set_up();
		$this->page = new SignInPage( new Settings() );
		add_filter(
			'wp_redirect',
			static function ( string $location ): never {
				throw new Redirected( $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- A test.
			}
		);
	}

	public function tear_down(): void {
		delete_option( 'wpcollections_appearance' );
		remove_all_filters( 'wp_redirect' );
		remove_all_filters( 'wpcollections_sign_in_page' );
		unset( $_POST[ SignInPage::FIELD ], $_POST['redirect_to'] );
		parent::tear_down();
	}

	private function redirect_of( callable $action ): string {
		try {
			$action();
		} catch ( Redirected $redirect ) {
			return $redirect->getMessage();
		}
		$this->fail( 'Expected a redirect.' );
	}

	public function test_it_is_on_by_default_and_keeps_the_address_asked_for(): void {
		$this->assertTrue( Appearance::has_sign_in_page() );
		$url = $this->page->url_for( home_url( '/data/content/pages' ) );

		$this->assertStringStartsWith( ( new Settings() )->url( 'sign-in' ), $url );
		$this->assertStringContainsString( rawurlencode( home_url( '/data/content/pages' ) ), $url );
	}

	public function test_switched_off_people_sign_in_on_wp_login(): void {
		Appearance::save( array(), null, null, array( 'enabled' => false ) );

		$this->assertFalse( Appearance::has_sign_in_page() );
		$this->assertStringContainsString( 'wp-login.php', $this->page->url_for( home_url( '/data' ) ) );
	}

	public function test_a_failed_sign_in_from_the_page_comes_back_to_it(): void {
		$_POST[ SignInPage::FIELD ] = '1';
		$_POST['redirect_to']       = 'https://elsewhere.example/steal';

		$location = $this->redirect_of( fn() => $this->page->back_to_page( 'maria' ) );

		$this->assertStringStartsWith( ( new Settings() )->url( 'sign-in' ), $location );
		$this->assertStringContainsString( 'failed=1', $location );
		$this->assertStringContainsString( 'login=maria', $location );
		$this->assertStringNotContainsString( 'elsewhere', $location, 'Only addresses on this site are kept.' );
	}

	public function test_a_failed_sign_in_on_wp_login_stays_there(): void {
		$this->page->back_to_page( 'maria' );
		$this->assertTrue( true, 'No redirect without the field the page sends.' );
	}

	public function test_its_settings_are_cleaned_and_css_needs_edit_css(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		Appearance::save(
			array(),
			null,
			null,
			array(
				'layout'          => 'diagonal',
				'background'      => 'color',
				'backgroundColor' => '#ABCDEF',
				'image'           => 999999,
				'heading'         => ' <b>Hello</b> ',
				'headingSize'     => 99,
				'font'            => 'typewriter',
				'css'             => 'h1 { color: red; }',
			)
		);
		$login = Appearance::stored()['login'];

		$this->assertSame( array( true, 'centred', 'color', '#abcdef', 0, 'Hello', 28, 'typewriter' ), array( $login['enabled'], $login['layout'], $login['background'], $login['backgroundColor'], $login['image'], $login['heading'], $login['headingSize'], $login['font'] ) );
		$this->assertSame( 'h1 { color: red; }', $login['css'] );

		$no_css = static fn( array $caps, string $cap ) => 'edit_css' === $cap ? array( 'do_not_allow' ) : $caps;
		add_filter( 'map_meta_cap', $no_css, 10, 2 );
		$result = Appearance::save( array(), null, null, array( 'css' => 'body { display: none; }' ) );
		remove_filter( 'map_meta_cap', $no_css, 10 );

		$this->assertWPError( $result );
		$this->assertSame( 'h1 { color: red; }', Appearance::stored()['login']['css'] );
	}

	public function test_code_can_switch_it_off(): void {
		add_filter( 'wpcollections_sign_in_page', '__return_false' );
		$this->assertFalse( Appearance::has_sign_in_page() );
	}
}
