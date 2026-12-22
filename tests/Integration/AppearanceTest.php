<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Appearance;
use CollectionsDashboard\AppearanceAdmin;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;

/**
 * Administrators choose a theme and custom CSS under Collections → Appearance in wp-admin.
 */
final class AppearanceTest extends RestTestCase {

	public function tear_down(): void {
		delete_option( 'wpcollections_appearance' );
		remove_all_filters( 'wpcollections_theme' );
		parent::tear_down();
	}

	private function save( array $sent ): array {
		return ( new AppearanceAdmin( new Settings() ) )->save( $sent );
	}

	public function test_only_administrators_change_it(): void {
		$this->person( Role::NAME );
		$this->assertFalse( current_user_can( Role::ADMINISTER ), 'The page and its form need this capability.' );
		$this->assertSame( 404, $this->call( 'GET', '/appearance' )->get_status(), 'Appearance is only under /admin, for administrators.' );

		$this->person( 'administrator' );
		$this->assertSame( Appearance::defaults(), Appearance::stored()['theme'] );
	}

	public function test_unknown_values_fall_back_to_the_default(): void {
		$this->person( 'administrator' );
		$notice = $this->save(
			array(
				'preset'     => 'slate',
				'corners'    => 'pointy',
				'density'    => 'compact',
				'font'       => 'Comic Sans',
				'use_accent' => '1',
				'accent'     => '#2563EB',
			)
		);

		$this->assertSame( 'success', $notice[0] );
		$this->assertSame(
			array(
				'preset'  => 'slate',
				'corners' => 'default',
				'density' => 'compact',
				'font'    => 'geist',
				'accent'  => '#2563eb',
			),
			Appearance::theme()
		);
	}

	public function test_the_accent_is_only_kept_when_it_is_switched_on(): void {
		$this->person( 'administrator' );
		$this->save( array( 'preset' => 'paper', 'accent' => '#2563eb' ) );

		$this->assertSame( '', Appearance::theme()['accent'] );
	}

	public function test_custom_css_needs_the_edit_css_capability(): void {
		$this->person( 'administrator' );
		// As on a site with DISALLOW_UNFILTERED_HTML, or a multisite where only super admins edit CSS.
		$no_css = static fn( array $caps, string $cap ) => 'edit_css' === $cap ? array( 'do_not_allow' ) : $caps;
		add_filter( 'map_meta_cap', $no_css, 10, 2 );
		$notice = $this->save( array( 'css' => 'body { color: red; }' ) );
		remove_filter( 'map_meta_cap', $no_css, 10 );

		$this->assertSame( 'error', $notice[0] );
		$this->assertSame( '', Appearance::custom_css() );
	}

	public function test_custom_css_is_saved_without_html(): void {
		$this->person( 'administrator' );

		$this->assertSame( 'error', $this->save( array( 'css' => 'a{}</style><script>alert(1)</script>' ) )[0] );
		$this->assertSame( 'success', $this->save( array( 'css' => ':root { --wpc-sidebar: #f4f1ec; }' ) )[0] );
		$this->assertSame( ':root { --wpc-sidebar: #f4f1ec; }', Appearance::custom_css() );
	}

	public function test_code_can_set_the_theme(): void {
		add_filter( 'wpcollections_theme', static fn( array $theme ) => array_merge( $theme, array( 'accent' => '#0E7490', 'preset' => 'unknown' ) ) );

		$this->assertSame( '#0e7490', Appearance::theme()['accent'] );
		$this->assertSame( 'repository', Appearance::theme()['preset'] );
	}
}
