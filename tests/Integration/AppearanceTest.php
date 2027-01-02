<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Appearance;
use CollectionsDashboard\AppearanceAdmin;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;

final class AppearanceTest extends RestTestCase {

	public function tear_down(): void {
		delete_option( 'wpcollections_appearance' );
		remove_all_filters( 'wpcollections_theme' );
		parent::tear_down();
	}

	private function save_theme_and_css_if_sent( array $sent ): array {
		$css = $sent['css'] ?? null;
		unset( $sent['css'] );
		return ( new AppearanceAdmin( new Settings() ) )->save( array( 'theme' => $sent ) + ( null === $css ? array() : array( 'css' => $css ) ) );
	}

	public function test_only_administrators_change_it(): void {
		$this->person( 'editor' );
		$this->assertFalse( current_user_can( Role::ADMINISTER ), 'The page and its form need this capability.' );
		$this->assertSame( 404, $this->call( 'GET', '/appearance' )->get_status(), 'Appearance is only under /admin, for administrators.' );

		$this->person( 'administrator' );
		$this->assertSame( Appearance::defaults(), Appearance::stored()['theme'] );
	}

	public function test_unknown_values_fall_back_to_the_default(): void {
		$this->person( 'administrator' );
		$notice = $this->save_theme_and_css_if_sent(
			array(
				'preset'   => 'slate',
				'corners'  => 'pointy',
				'density'  => 'compact',
				'font'     => 'Comic Sans',
				'textSize' => 22,
				'headings' => 'bold',
				'style'    => 'brutalist',
				'layout'   => 'sidebar-middle',
				'phoneMenu' => 'burger',
				'menuIcons' => 'sometimes',
				'menuGroups' => 'folded',
				'sidebarWidth' => 'huge',
				'header' => 'neon',
				'sidebarColors' => 'rainbow',
				'menuSearch' => 'everywhere',
				'sidebarShape' => 'blob',
				'accent'   => '#2563EB',
				'colors'   => array(
					'light' => array(
						'primary' => '#0055AA',
						'ink'     => 'red',
						'unknown' => '#000000',
					),
					'sepia' => array( 'ink' => '#000000' ),
				),
			)
		);

		$this->assertSame( 'success', $notice[0] );
		$this->assertSame(
			array(
				'preset'   => 'slate',
				'corners'  => 'default',
				'density'  => 'compact',
				'font'     => 'geist',
				'textSize' => 16,
				'headings' => 'bold',
				'style'    => 'flat',
				'layout'   => 'sidebar-left',
				'phoneMenu' => 'menu-button',
				'menuIcons' => 'shown',
				'menuGroups' => 'open',
				'sidebarWidth' => 'default',
				'header' => 'plain',
				'sidebarColors' => 'page',
				'menuSearch' => 'hidden',
				'sidebarShape' => 'attached',
				'accent'   => '#2563eb',
				'colors'   => array(
					'light' => array( 'primary' => '#0055aa' ),
					'dark'  => array(),
				),
			),
			Appearance::theme()
		);
	}

	public function test_every_template_and_font_can_be_chosen(): void {
		$this->person( 'administrator' );
		foreach ( Appearance::preset_details() as $name => [ , , $corners, $density, $font, $style, $headings ] ) {
			$this->save_theme_and_css_if_sent( compact( 'corners', 'density', 'font', 'style', 'headings' ) + array( 'preset' => $name ) );
			$this->assertSame( array( $name, $font, $style ), array( Appearance::theme()['preset'], Appearance::theme()['font'], Appearance::theme()['style'] ) );
		}
		$this->assertSame( Appearance::PRESETS, array_keys( Appearance::preset_details() ) );
	}

	public function test_every_layout_can_be_chosen(): void {
		$this->person( 'administrator' );
		foreach ( Appearance::LAYOUTS as $layout ) {
			$this->save_theme_and_css_if_sent( compact( 'layout' ) );
			$this->assertSame( $layout, Appearance::theme()['layout'] );
		}
		$this->save_theme_and_css_if_sent( array( 'phoneMenu' => 'tab-bar' ) );
		$this->assertSame( 'tab-bar', Appearance::theme()['phoneMenu'] );
		$this->save_theme_and_css_if_sent( array( 'menuSearch' => 'top' ) );
		$this->assertSame( 'top', Appearance::theme()['menuSearch'] );
		$this->save_theme_and_css_if_sent( array( 'sidebarShape' => 'floating' ) );
		$this->assertSame( 'floating', Appearance::theme()['sidebarShape'] );
		$this->save_theme_and_css_if_sent( array( 'menuIcons' => 'hidden' ) );
		$this->assertSame( 'hidden', Appearance::theme()['menuIcons'] );
		$this->save_theme_and_css_if_sent( array( 'menuGroups' => 'collapsible' ) );
		$this->assertSame( 'collapsible', Appearance::theme()['menuGroups'] );
		$this->save_theme_and_css_if_sent(
			array(
				'sidebarWidth'  => 'wide',
				'header'        => 'line',
				'sidebarColors' => 'own',
				'colors'        => array(
					'light' => array( 'sidebarText' => '#FFFFFF' ),
					'dark'  => array(),
				),
			)
		);
		$this->assertSame( array( 'wide', 'line', 'own', array( 'sidebarText' => '#ffffff' ) ), array( Appearance::theme()['sidebarWidth'], Appearance::theme()['header'], Appearance::theme()['sidebarColors'], Appearance::theme()['colors']['light'] ) );
	}

	public function test_templates_are_saved_by_name(): void {
		$this->person( 'administrator' );
		$add = fn( string $name, string $preset ) => $this->call( 'POST', '/admin/appearance/templates', array( 'name' => $name, 'theme' => array( 'preset' => $preset ), 'css' => 'a{}' ) );

		$this->assertSame( 200, $add( 'Agency', 'ocean' )->get_status() );
		$this->assertSame( 200, $add( 'Agency', 'typewriter' )->get_status(), 'The same name replaces the template.' );
		$this->assertSame( 422, $add( '  ', 'ocean' )->get_status() );

		$templates = $this->call( 'GET', '/admin/appearance' )->get_data()['templates'];
		$this->assertCount( 1, $templates );
		$this->assertSame( array( 'Agency', 'typewriter', 'a{}' ), array( $templates[0]['name'], $templates[0]['theme']['preset'], $templates[0]['css'] ) );

		$this->assertSame( 404, $this->call( 'DELETE', '/admin/appearance/templates/nope' )->get_status() );
		$this->assertSame( 200, $this->call( 'DELETE', '/admin/appearance/templates/' . $templates[0]['id'] )->get_status() );
		$this->assertSame( array(), Appearance::stored()['templates'] );
	}

	public function test_the_sidebar_shows_the_brand_or_the_site(): void {
		$this->person( 'administrator' );
		$this->assertSame( get_bloginfo( 'name' ), Appearance::brand()['name'] );

		$logo = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$this->call( 'PUT', '/admin/appearance', array( 'theme' => array(), 'brand' => array( 'name' => ' Studio <b>X</b> ', 'logo' => $logo, 'logoDark' => 999999 ) ) );

		$brand = Appearance::brand();
		$this->assertSame( 'Studio X', $brand['name'] );
		$this->assertStringContainsString( 'canola', (string) $brand['icon'] );
		$this->assertSame( $brand['icon'], $brand['iconDark'], 'Without a dark logo, the logo is used in dark mode too.' );
		$this->assertSame( 0, Appearance::stored()['brand']['logoDark'], 'Only images are kept.' );
	}

	public function test_custom_css_needs_the_edit_css_capability(): void {
		$this->person( 'administrator' );
		$deny_edit_css = static fn( array $caps, string $cap ) => 'edit_css' === $cap ? array( 'do_not_allow' ) : $caps;
		add_filter( 'map_meta_cap', $deny_edit_css, 10, 2 );
		$notice        = $this->save_theme_and_css_if_sent( array( 'css' => 'body { color: red; }' ) );
		remove_filter( 'map_meta_cap', $deny_edit_css, 10 );

		$this->assertSame( 'error', $notice[0] );
		$this->assertSame( '', Appearance::custom_css() );
	}

	public function test_custom_css_is_saved_without_html(): void {
		$this->person( 'administrator' );

		$this->assertSame( 'error', $this->save_theme_and_css_if_sent( array( 'css' => 'a{}</style><script>alert(1)</script>' ) )[0] );
		$this->assertSame( 'success', $this->save_theme_and_css_if_sent( array( 'css' => ':root { --wpc-sidebar: #f4f1ec; }' ) )[0] );
		$this->assertSame( ':root { --wpc-sidebar: #f4f1ec; }', Appearance::custom_css() );
	}

	public function test_code_can_set_the_theme(): void {
		add_filter( 'wpcollections_theme', static fn( array $theme ) => array_merge( $theme, array( 'accent' => '#0E7490', 'preset' => 'unknown' ) ) );

		$this->assertSame( '#0e7490', Appearance::theme()['accent'] );
		$this->assertSame( 'repository', Appearance::theme()['preset'] );
	}
}
