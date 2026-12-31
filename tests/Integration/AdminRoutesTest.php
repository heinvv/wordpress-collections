<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\AdminScreen;
use CollectionsDashboard\Appearance;
use CollectionsDashboard\Role;
use CollectionsDashboard\Roles;
use CollectionsDashboard\SetupListPreview;

final class AdminRoutesTest extends RestTestCase {

	public function tear_down(): void {
		foreach ( ( new Roles() )->custom() as $name ) {
			remove_role( $name );
		}
		delete_option( 'wpcollections_custom_roles' );
		delete_option( 'wpcollections_appearance' );
		get_role( 'editor' )->remove_cap( Role::ACCESS );
		parent::tear_down();
	}

	public static function routes(): array {
		return array(
			array( 'GET', '/admin/setup' ),
			array( 'GET', '/admin/setup/post' ),
			array( 'PUT', '/admin/setup/address' ),
			array( 'GET', '/admin/permissions' ),
			array( 'PUT', '/admin/roles' ),
			array( 'POST', '/admin/people' ),
			array( 'POST', '/admin/invitations' ),
			array( 'GET', '/admin/appearance' ),
			array( 'PUT', '/admin/appearance' ),
			array( 'GET', '/admin/guide' ),
			array( 'PUT', '/admin/guide' ),
			array( 'PUT', '/admin/guide/people' ),
		);
	}

	#[\PHPUnit\Framework\Attributes\DataProvider( 'routes' )]
	public function test_data_managers_cannot_use_them( string $method, string $route ): void {
		$this->person( Role::NAME );

		$this->assertSame( 403, $this->call( $method, $route, array() )->get_status() );
	}

	public function test_the_pages_in_wp_admin_get_their_screen(): void {
		$this->assertSame( 'setup', AdminScreen::screen_of( 'collections_page_collections-dashboard-setup' ) );
		$this->assertSame( 'permissions', AdminScreen::screen_of( 'toplevel_page_collections-dashboard' ) );
		$this->assertSame( 'appearance', AdminScreen::screen_of( 'collections_page_collections-dashboard-appearance' ) );
		$this->assertSame( 'sign-in', AdminScreen::screen_of( 'collections_page_collections-dashboard-sign-in' ) );
		$this->assertSame( 'guide', AdminScreen::screen_of( 'admin_page_collections-dashboard-guide' ) );
		$this->assertNull( AdminScreen::screen_of( 'edit.php' ) );
	}

	public function test_setup_shows_sample_rows_of_the_list_with_short_texts(): void {
		$this->person( 'administrator' );
		self::factory()->post->create(
			array(
				'post_title'   => 'Spring menu',
				'post_excerpt' => str_repeat( 'Fresh asparagus and new potatoes ', 3 ),
			)
		);

		$sample = $this->call( 'GET', '/admin/setup/post' )->get_data()['sample'];

		$this->assertLessThanOrEqual( 3, count( $sample ) );
		$this->assertSame( 'Spring menu', $sample[0]['title'] );
		$this->assertStringEndsWith( 'ago', $sample[0]['edited'] );
		$this->assertIsObject( $sample[0]['values'] );
		$this->assertSame( 'Yes', SetupListPreview::sample_text( true ) );
		$this->assertSame( '', SetupListPreview::sample_text( null ) );
		$this->assertSame( '3 items', SetupListPreview::sample_text( array( 4, 5, 6 ) ) );
		$this->assertSame( 'red, green', SetupListPreview::sample_text( array( 'red', 'green' ) ) );
		$this->assertSame( 40, mb_strlen( SetupListPreview::sample_text( str_repeat( 'long words ', 10 ) ) ) );
	}

	public function test_setup_lists_the_collections_and_changes_the_address(): void {
		$this->person( 'administrator' );
		$names = array_column( $this->call( 'GET', '/admin/setup' )->get_data()['items'], 'name' );
		$this->assertContains( 'post', $names );

		$this->assertSame( 422, $this->call( 'PUT', '/admin/setup/address', array( 'path' => 'wp-admin' ) )->get_status() );
		$answer = $this->call( 'PUT', '/admin/setup/address', array( 'path' => 'Content Desk' ) )->get_data();
		$this->assertSame( 'content-desk', $answer['path'] );
		$this->assertSame( 404, $this->call( 'GET', '/admin/setup/not_a_type' )->get_status() );
		delete_option( 'wpcollections_settings' );
	}

	public function test_roles_change_only_for_people_who_may_change_roles(): void {
		$this->person( 'administrator' );
		$this->assertSame( 200, $this->call( 'PUT', '/admin/roles', array( 'access' => array( 'editor' ), 'open' => array() ) )->get_status() );
		$this->assertTrue( get_role( 'editor' )->has_cap( Role::ACCESS ) );

		$no_promote = static fn( array $caps, string $cap ) => 'promote_users' === $cap ? array( 'do_not_allow' ) : $caps;
		add_filter( 'map_meta_cap', $no_promote, 10, 2 );
		$this->assertSame( 403, $this->call( 'PUT', '/admin/roles', array( 'access' => array() ) )->get_status() );
		$this->assertFalse( $this->call( 'GET', '/admin/permissions' )->get_data()['canChangeRoles'] );
		remove_filter( 'map_meta_cap', $no_promote, 10 );
		$this->assertTrue( get_role( 'editor' )->has_cap( Role::ACCESS ), 'Nothing changed.' );
	}

	public function test_a_role_is_added_changed_and_removed(): void {
		$this->person( 'administrator' );
		$name = $this->call( 'POST', '/admin/roles', array( 'label' => 'Shop staff', 'basedOn' => 'author' ) )->get_data()['role'];

		$role = $this->call( 'GET', '/admin/roles/' . $name )->get_data();
		$this->assertSame( 'Shop staff', $role['label'] );
		$this->assertTrue( $role['custom'] );
		$this->assertSame( 200, $this->call( 'PUT', '/admin/roles/' . $name, array( 'capabilities' => array( 'edit_posts', 'upload_files' ) ) )->get_status() );
		$this->assertFalse( get_role( $name )->has_cap( 'publish_posts' ) );
		$this->assertSame( 200, $this->call( 'DELETE', '/admin/roles/' . $name )->get_status() );
		$this->assertNull( get_role( $name ) );
		$this->assertSame( 404, $this->call( 'GET', '/admin/roles/administrator' )->get_status(), 'The administrator role is not changed here.' );
	}

	public function test_someone_becomes_a_data_manager_and_loses_it_again(): void {
		$this->person( 'administrator' );
		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		$this->assertContains( $author, array_column( $this->call( 'GET', '/admin/permissions' )->get_data()['candidates'], 'id' ) );

		$answer = $this->call( 'POST', '/admin/people', array( 'user' => $author ) );
		$this->assertSame( 200, $answer->get_status() );
		$this->assertContains( $author, array_column( $this->call( 'GET', '/admin/permissions' )->get_data()['people'], 'id' ) );
		$this->assertSame( 200, $this->call( 'DELETE', '/admin/people/' . $author )->get_status() );
		$this->assertNotContains( Role::NAME, get_userdata( $author )->roles );
	}

	public function test_role_errors_without_a_status_answer_422(): void {
		$this->person( 'administrator' );
		$answer = $this->call( 'POST', '/admin/roles', array( 'label' => '', 'basedOn' => 'author' ) );

		$this->assertSame( 422, $answer->get_status() );
		$this->assertSame( 'Give the role a name.', $answer->get_data()['message'] );
	}

	public function test_appearance_is_saved_and_custom_css_needs_its_capability(): void {
		$this->person( 'administrator' );
		$theme = array_merge( Appearance::defaults(), array( 'preset' => 'paper', 'accent' => '#0E7490' ) );

		$this->assertSame( 200, $this->call( 'PUT', '/admin/appearance', array( 'theme' => $theme, 'css' => ':root { --wpc-ink: #111; }' ) )->get_status() );
		$state = $this->call( 'GET', '/admin/appearance' )->get_data();
		$this->assertSame( 'paper', $state['theme']['preset'] );
		$this->assertSame( '#0e7490', $state['theme']['accent'] );
		$this->assertSame( ':root { --wpc-ink: #111; }', $state['css'] );

		$no_css = static fn( array $caps, string $cap ) => 'edit_css' === $cap ? array( 'do_not_allow' ) : $caps;
		add_filter( 'map_meta_cap', $no_css, 10, 2 );
		$this->assertSame( 422, $this->call( 'PUT', '/admin/appearance', array( 'theme' => $theme, 'css' => 'body {}' ) )->get_status() );
		$this->assertSame( 200, $this->call( 'PUT', '/admin/appearance', array( 'theme' => array_merge( $theme, array( 'accent' => '' ) ) ) )->get_status(), 'Without CSS, the theme still saves.' );
		remove_filter( 'map_meta_cap', $no_css, 10 );
		$this->assertSame( ':root { --wpc-ink: #111; }', Appearance::custom_css(), 'The CSS stays as it was.' );
		$this->assertSame( '', Appearance::theme()['accent'] );
	}

	public function test_the_appearance_preview_opens_the_newest_entry(): void {
		$this->person( 'administrator' );
		self::factory()->post->create( array( 'post_type' => 'post' ) );
		self::factory()->post->create( array( 'post_type' => 'page' ) );

		$url = $this->call( 'GET', '/admin/appearance' )->get_data()['previewUrl'];
		$this->assertMatchesRegularExpression( '#/content/([a-z0-9_-]+)/(\d+)\?wpcollections_preview=1$#', $url );
		preg_match( '#/content/([a-z0-9_-]+)/(\d+)\?#', $url, $found );
		$this->assertSame( $found[1], get_post_type( (int) $found[2] ), 'The entry belongs to the collection in the address.' );
	}

	public function test_code_chooses_the_entry_the_preview_opens(): void {
		$this->person( 'administrator' );
		$about  = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'About' ) );
		$choose = static fn() => $about;
		add_filter( 'wpcollections_appearance_preview_entry', $choose );

		$url = $this->call( 'GET', '/admin/appearance' )->get_data()['previewUrl'];
		remove_filter( 'wpcollections_appearance_preview_entry', $choose );

		$this->assertStringContainsString( '/content/page/' . $about . '?', $url );
	}
}
