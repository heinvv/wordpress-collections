<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;
use CollectionsDashboard\Roles;

final class RolesTest extends RestTestCase {

	private Roles $roles;

	public function set_up(): void {
		parent::set_up();
		$this->roles = new Roles();
		$this->person( 'administrator' );
	}

	public function tear_down(): void {
		get_role( 'editor' )->add_cap( Role::ACCESS );
		get_role( 'author' )->remove_cap( Role::ACCESS );
		get_role( 'contributor' )->remove_cap( Role::ACCESS );
		get_role( 'contributor' )->add_cap( 'edit_posts' );
		parent::tear_down();
	}

	public function test_a_ticked_role_opens_the_app(): void {
		$this->roles->set_access( array( 'editor', 'administrator' ) );

		$this->assertTrue( get_role( 'editor' )->has_cap( Role::ACCESS ) );
		$this->assertFalse( get_role( 'author' )->has_cap( Role::ACCESS ) );
		$this->assertTrue( get_role( 'administrator' )->has_cap( Role::ACCESS ), 'Administrators keep access.' );

		$this->person( 'editor' );
		$this->assertSame( 200, $this->call( 'GET', '/start' )->get_status() );
	}

	public function test_the_overview_lists_where_each_role_works_and_nothing_more(): void {
		$overview = $this->call( 'GET', '/admin/permissions' )->get_data();
		$roles    = array_column( $overview['roles'], null, 'name' );

		$this->assertArrayNotHasKey( 'administrator', $roles );
		$this->assertSame( 'collections', $roles['editor']['byDefault'] );
		$this->assertEqualsCanonicalizing( array( 'name', 'label', 'access', 'dashboard', 'people', 'byDefault' ), array_keys( $roles['editor'] ) );
		$this->assertArrayNotHasKey( 'people', $overview );
	}

	public function test_roles_are_no_longer_made_or_changed_here(): void {
		$this->assertSame( 404, $this->call( 'POST', '/admin/roles', array( 'label' => 'Shop staff' ) )->get_status() );
		$this->assertSame( 404, $this->call( 'PUT', '/admin/roles/editor', array( 'capabilities' => array() ) )->get_status() );
	}

	public function test_a_new_site_changes_no_role(): void {
		delete_option( 'wpcollections_role_version' );
		delete_option( 'wpcollections_role_defaults' );
		foreach ( Role::DEFAULT_ROLES as $name ) {
			get_role( $name )->remove_cap( Role::ACCESS );
		}
		Role::install();

		foreach ( Role::DEFAULT_ROLES as $name ) {
			$this->assertFalse( get_role( $name )->has_cap( Role::ACCESS ), $name );
		}
	}

	public function test_switching_the_plugin_off_and_on_keeps_what_an_administrator_chose(): void {
		Role::install();
		get_role( 'editor' )->remove_cap( Role::ACCESS );
		Role::deactivate();
		Role::install();

		$this->assertFalse( get_role( 'editor' )->has_cap( Role::ACCESS ) );
	}

	public function test_a_site_from_before_the_defaults_keeps_its_roles(): void {
		update_option( 'wpcollections_role_version', '1' );
		delete_option( 'wpcollections_role_defaults' );
		get_role( 'editor' )->remove_cap( Role::ACCESS );
		Role::ensure();
		Role::deactivate();
		Role::install();

		$this->assertFalse( get_role( 'editor' )->has_cap( Role::ACCESS ) );
	}
}
