<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Permissions;
use CollectionsDashboard\Role;
use CollectionsDashboard\Roles;

final class DataManagerRoleTest extends RestTestCase {

	public function tear_down(): void {
		( new Roles() )->let_data_manager_do_everything();
		parent::tear_down();
	}

	private function sign_in_as_data_manager(): int {
		$id = self::factory()->user->create( array( 'role' => Role::NAME ) );
		wp_set_current_user( 0 );
		wp_set_current_user( $id );
		return $id;
	}

	private function entry_of_someone_else(): int {
		return self::factory()->post->create( array( 'post_author' => self::factory()->user->create( array( 'role' => 'editor' ) ) ) );
	}

	public function test_a_data_manager_may_do_everything_until_the_role_is_changed(): void {
		$entry = $this->entry_of_someone_else();
		$this->sign_in_as_data_manager();
		$this->assertTrue( Permissions::has_full_access() );

		( new Roles() )->set_capabilities( Role::NAME, array( 'edit_posts' ) );

		$this->assertFalse( Permissions::has_full_access() );
		$this->assertSame( 403, $this->call( 'PUT', '/items/entry/' . $entry, array( 'values' => array( 'core:post_title' => 'Not mine' ) ) )->get_status() );
	}

	public function test_back_to_everything_takes_the_permissions_away_again(): void {
		$this->person( 'administrator' );
		$this->assertSame( 200, $this->call( 'PUT', '/admin/roles/' . Role::NAME, array( 'capabilities' => array( 'edit_posts', 'upload_files' ) ) )->get_status() );
		$changed = $this->call( 'GET', '/admin/roles/' . Role::NAME )->get_data();
		$this->assertFalse( $changed['everything'] );
		$this->assertTrue( get_role( Role::NAME )->has_cap( 'upload_files' ) );

		$this->assertSame( 200, $this->call( 'POST', '/admin/roles/' . Role::NAME . '/everything' )->get_status() );

		$this->assertFalse( get_role( Role::NAME )->has_cap( 'upload_files' ) );
		$this->assertTrue( get_role( Role::NAME )->has_cap( Role::ACCESS ) );
		$this->assertTrue( $this->call( 'GET', '/admin/roles/' . Role::NAME )->get_data()['everything'] );
	}

	public function test_the_role_page_of_the_data_manager_shows_everything_ticked_while_unchanged(): void {
		$this->person( 'administrator' );
		$role = $this->call( 'GET', '/admin/roles/' . Role::NAME )->get_data();

		$this->assertTrue( $role['isDataManager'] );
		$this->assertTrue( $role['everything'] );
		$ticked = array_merge( ...array_map( static fn( array $group ) => array_column( $group['capabilities'], 'granted' ), $role['groups'] ) );
		$this->assertNotContains( false, $ticked );
	}

	public function test_the_overview_compares_what_each_role_may_do(): void {
		$this->person( 'administrator' );
		$overview = $this->call( 'GET', '/admin/permissions' )->get_data();
		$roles    = array_column( $overview['roles'], null, 'name' );

		$this->assertSame( 'edit_posts', $overview['permissions'][0]['capabilities'][0]['name'] );
		$this->assertContains( 'edit_others_posts', $roles['editor']['granted'] );
		$this->assertNotContains( 'edit_others_posts', $roles['author']['granted'] );
		$this->assertSame( Roles::offered_capabilities(), $roles[ Role::NAME ]['granted'] );
		$this->assertTrue( $roles[ Role::NAME ]['everything'] );
	}

	public function test_only_people_who_may_change_roles_give_data_managers_everything_again(): void {
		$this->person( 'editor' );
		$this->assertSame( 403, $this->call( 'POST', '/admin/roles/' . Role::NAME . '/everything' )->get_status() );
	}
}
