<?php

namespace WordPressCollections\Tests\Integration;

use WordPressCollections\Appearance;
use WordPressCollections\Role;

/**
 * Administrators choose a theme and custom CSS on the Appearance page.
 */
final class AppearanceTest extends RestTestCase {

	public function tear_down(): void {
		delete_option( 'wpcollections_appearance' );
		remove_all_filters( 'wpcollections_theme' );
		parent::tear_down();
	}

	public function test_only_administrators_read_and_change_it(): void {
		$this->person( Role::NAME );
		$this->assertSame( 403, $this->call( 'GET', '/appearance' )->get_status() );
		$this->assertSame( 403, $this->call( 'PUT', '/appearance', array( 'theme' => array( 'preset' => 'paper' ) ) )->get_status() );

		$this->person( 'administrator' );
		$this->assertSame( Appearance::defaults(), $this->call( 'GET', '/appearance' )->get_data()['theme'] );
	}

	public function test_unknown_values_fall_back_to_the_default(): void {
		$this->person( 'administrator' );
		$theme = $this->call(
			'PUT',
			'/appearance',
			array(
				'theme' => array(
					'preset'  => 'slate',
					'corners' => 'pointy',
					'density' => 'compact',
					'font'    => 'Comic Sans',
					'accent'  => '#2563EB',
				),
			)
		)->get_data()['theme'];

		$this->assertSame(
			array(
				'preset'  => 'slate',
				'corners' => 'default',
				'density' => 'compact',
				'font'    => 'geist',
				'accent'  => '#2563eb',
			),
			$theme
		);
		$this->assertSame( $theme, Appearance::theme() );
	}

	public function test_custom_css_needs_the_edit_css_capability(): void {
		$this->person( 'administrator' );
		// As on a site with DISALLOW_UNFILTERED_HTML, or a multisite where only super admins edit CSS.
		$no_css = static fn( array $caps, string $cap ) => 'edit_css' === $cap ? array( 'do_not_allow' ) : $caps;
		add_filter( 'map_meta_cap', $no_css, 10, 2 );
		$response = $this->call( 'PUT', '/appearance', array( 'css' => 'body { color: red; }' ) );
		remove_filter( 'map_meta_cap', $no_css, 10 );

		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( '', Appearance::custom_css() );
	}

	public function test_custom_css_is_saved_without_html(): void {
		$this->person( 'administrator' );

		$this->assertSame( 422, $this->call( 'PUT', '/appearance', array( 'css' => 'a{}</style><script>alert(1)</script>' ) )->get_status() );
		$this->assertSame( 200, $this->call( 'PUT', '/appearance', array( 'css' => ':root { --wpc-sidebar: #f4f1ec; }' ) )->get_status() );
		$this->assertSame( ':root { --wpc-sidebar: #f4f1ec; }', Appearance::custom_css() );
	}

	public function test_code_can_set_the_theme(): void {
		add_filter( 'wpcollections_theme', static fn( array $theme ) => array_merge( $theme, array( 'accent' => '#0E7490', 'preset' => 'unknown' ) ) );

		$this->assertSame( '#0e7490', Appearance::theme()['accent'] );
		$this->assertSame( 'repository', Appearance::theme()['preset'] );
	}
}
