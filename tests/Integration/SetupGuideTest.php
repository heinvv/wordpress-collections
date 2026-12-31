<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Http\StartRoutes;
use CollectionsDashboard\Role;
use CollectionsDashboard\Roles;
use CollectionsDashboard\SetupGuide;

final class SetupGuideTest extends RestTestCase {

	private array $roles_before = array();

	public function set_up(): void {
		parent::set_up();
		foreach ( array( 'editor', 'author', 'contributor', 'subscriber' ) as $name ) {
			$this->roles_before[ $name ] = get_role( $name )->has_cap( Role::ACCESS );
		}
		SetupGuide::forget();
		SetupGuide::start();
	}

	public function tear_down(): void {
		foreach ( $this->roles_before as $name => $had_access ) {
			$had_access ? get_role( $name )->add_cap( Role::ACCESS ) : get_role( $name )->remove_cap( Role::ACCESS );
		}
		Role::set_role_dashboards( array() );
		SetupGuide::forget();
		delete_option( 'wpcollections_settings' );
		parent::tear_down();
	}

	private function role_in_the_guide( string $name ): array {
		$this->person( 'administrator' );
		return array_column( $this->call( 'GET', '/admin/guide' )->get_data()['roles'], null, 'name' )[ $name ];
	}

	public function test_the_guide_offers_the_defaults_and_shows_the_data_manager_apart(): void {
		$this->person( 'administrator' );
		$guide = $this->call( 'GET', '/admin/guide' )->get_data();
		$roles = array_column( $guide['roles'], null, 'name' );

		$this->assertSame( 0, $guide['step'] );
		$this->assertFalse( $guide['finished'] );
		$this->assertSame( SetupGuide::COLLECTIONS_ONLY, $roles['editor']['byDefault'] );
		$this->assertSame( SetupGuide::NO_COLLECTIONS, $roles['subscriber']['byDefault'] );
		$this->assertArrayNotHasKey( Role::NAME, $roles, 'The data manager is shown apart, as an addition.' );
		$this->assertSame( 'Data manager', $guide['dataManager']['label'] );
		$this->assertNotEmpty( array_filter( $guide['collections'], static fn( array $collection ) => 'post' === $collection['name'] && is_int( $collection['entries'] ) ) );
	}

	public function test_confirming_the_people_step_applies_where_roles_work(): void {
		$this->person( 'administrator' );
		$answer = $this->call(
			'PUT',
			'/admin/guide/people',
			array(
				'roles' => array(
					'editor'      => SetupGuide::COLLECTIONS_ONLY,
					'author'      => SetupGuide::COLLECTIONS_AND_WORDPRESS,
					'contributor' => SetupGuide::NO_COLLECTIONS,
				),
			)
		)->get_data();

		$this->assertSame( 2, $answer['step'] );
		$this->assertTrue( get_role( 'editor' )->has_cap( Role::ACCESS ) );
		$this->assertSame( 'closed', Role::dashboard_of_role( 'editor' ) );
		$this->assertTrue( get_role( 'author' )->has_cap( Role::ACCESS ) );
		$this->assertSame( 'open', Role::dashboard_of_role( 'author' ) );
		$this->assertFalse( get_role( 'contributor' )->has_cap( Role::ACCESS ) );
		$this->assertFalse( get_role( 'subscriber' )->has_cap( Role::ACCESS ), 'A role not sent keeps where it works.' );
		$this->assertSame( SetupGuide::COLLECTIONS_AND_WORDPRESS, $this->role_in_the_guide( 'author' )['worksIn'] );
	}

	public function test_the_content_and_address_steps_save_and_the_last_step_finishes(): void {
		$this->person( 'administrator' );
		$names_switched_on = array( 'post' );

		$this->call(
			'PUT',
			'/admin/guide',
			array(
				'collections' => $names_switched_on,
				'step'        => 3,
			)
		);
		$this->assertSame( 422, $this->call( 'PUT', '/admin/guide', array( 'path' => 'wp-admin' ) )->get_status() );
		$answer = $this->call(
			'PUT',
			'/admin/guide',
			array(
				'path' => 'desk',
				'step' => 4,
			)
		)->get_data();

		$collections = array_column( $answer['collections'], 'enabled', 'name' );
		$this->assertTrue( $collections['post'] );
		$this->assertFalse( $collections['page'] );
		$this->assertSame( 'desk', $answer['path'] );
		$this->assertStringEndsWith( '/desk', $answer['url'] );
		$this->assertTrue( $answer['finished'] );
		$this->assertFalse( SetupGuide::is_unfinished() );
	}

	public function test_a_step_never_goes_back_and_setting_it_up_yourself_finishes_it(): void {
		SetupGuide::remember_step( 2 );
		SetupGuide::remember_step( 1 );
		$this->assertSame( 2, SetupGuide::state()['step'] );

		$this->person( 'administrator' );
		$this->call( 'PUT', '/admin/guide', array( 'finished' => true ) );

		$this->assertFalse( SetupGuide::is_unfinished() );
	}

	public function test_a_site_without_the_guide_counts_as_set_up(): void {
		SetupGuide::forget();

		$this->assertTrue( SetupGuide::state()['finished'] );
	}

	public function test_only_people_who_may_change_roles_confirm_the_people_step(): void {
		$settings_manager = self::factory()->user->create_and_get( array( 'role' => 'subscriber' ) );
		$settings_manager->add_cap( Role::ACCESS );
		$settings_manager->add_cap( Role::ADMINISTER );
		wp_set_current_user( $settings_manager->ID );

		$status = $this->call( 'PUT', '/admin/guide/people', array( 'roles' => array( 'subscriber' => SetupGuide::COLLECTIONS_ONLY ) ) )->get_status();

		$this->assertSame( 403, $status );
		$this->assertFalse( get_role( 'subscriber' )->has_cap( Role::ACCESS ) );
		$this->assertFalse( $this->call( 'GET', '/admin/guide' )->get_data()['canChangeRoles'] );
	}

	public function test_permissions_shows_each_role_as_it_comes(): void {
		$this->person( 'administrator' );
		$roles = array_column( $this->call( 'GET', '/admin/permissions' )->get_data()['roles'], null, 'name' );

		$this->assertSame( SetupGuide::COLLECTIONS_ONLY, $roles['author']['byDefault'] );
		$this->assertSame( SetupGuide::NO_COLLECTIONS, $roles['subscriber']['byDefault'] );
	}

	public function test_people_whose_wordpress_is_closed_see_the_note_once(): void {
		( new Roles() )->set_access( array( 'editor' ) );
		$editor = $this->person( 'editor' );

		$this->assertTrue( $this->call( 'GET', '/start' )->get_data()['wordpressClosedNote'] );
		$this->call( 'POST', '/start/wordpress-closed-note' );

		$this->assertFalse( $this->call( 'GET', '/start' )->get_data()['wordpressClosedNote'] );
		delete_user_meta( $editor, StartRoutes::SAW_THE_WORDPRESS_CLOSED_NOTE_META );
	}

	public function test_people_who_keep_wordpress_get_no_note(): void {
		( new Roles() )->set_access( array( 'editor' ), array( 'editor' ) );
		$this->person( 'editor' );

		$this->assertFalse( $this->call( 'GET', '/start' )->get_data()['wordpressClosedNote'] );
	}
}
