<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\DataManagerRoleFromBefore;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\Role;

final class DataManagerRoleFromBeforeTest extends RestTestCase {

	public function set_up(): void {
		parent::set_up();
		delete_option( 'wpcollections_data_manager_is_ordinary' );
		add_role(
			DataManagerRoleFromBefore::NAME,
			'Data manager',
			array(
				'read'       => true,
				Role::ACCESS => true,
			)
		);
	}

	public function tear_down(): void {
		remove_role( DataManagerRoleFromBefore::NAME );
		delete_option( 'wpcollections_data_manager_follows_permissions' );
		delete_option( 'wpcollections_data_manager_is_ordinary' );
		parent::tear_down();
	}

	public function test_a_new_site_gets_no_role_of_ours(): void {
		remove_role( DataManagerRoleFromBefore::NAME );
		Role::install();
		$this->assertNull( get_role( DataManagerRoleFromBefore::NAME ) );
	}

	public function test_data_managers_who_could_change_everything_get_the_content_permissions_of_an_editor(): void {
		Role::install();

		$role = get_role( DataManagerRoleFromBefore::NAME );
		$this->assertTrue( $role->has_cap( Role::ACCESS ), 'They keep using Collections.' );
		foreach ( DataManagerRoleFromBefore::CONTENT_CAPABILITIES_OF_AN_EDITOR as $capability ) {
			$this->assertTrue( $role->has_cap( $capability ), $capability );
		}
		$this->assertFalse( $role->has_cap( 'unfiltered_html' ) );
		$this->assertFalse( $role->has_cap( 'manage_options' ) );
	}

	public function test_they_still_change_entries_of_others_but_have_no_full_access(): void {
		Role::install();
		$entry = self::factory()->post->create( array( 'post_author' => self::factory()->user->create( array( 'role' => 'editor' ) ) ) );
		$this->person( DataManagerRoleFromBefore::NAME );

		$this->assertFalse( Permissions::has_full_access() );
		$this->assertSame( 200, $this->call( 'PUT', '/items/entry/' . $entry, array( 'values' => array( 'core:post_title' => 'Changed' ) ) )->get_status() );
	}

	public function test_a_data_manager_role_that_an_administrator_changed_keeps_its_permissions(): void {
		update_option( 'wpcollections_data_manager_follows_permissions', '1' );
		get_role( DataManagerRoleFromBefore::NAME )->add_cap( 'edit_posts' );

		Role::install();

		$role = get_role( DataManagerRoleFromBefore::NAME );
		$this->assertTrue( $role->has_cap( 'edit_posts' ) );
		$this->assertFalse( $role->has_cap( 'edit_others_posts' ) );
		$this->assertFalse( get_option( 'wpcollections_data_manager_follows_permissions' ) );
	}

	public function test_it_happens_once_so_later_changes_stay(): void {
		Role::install();
		get_role( DataManagerRoleFromBefore::NAME )->remove_cap( 'delete_others_posts' );

		Role::deactivate();
		Role::install();

		$this->assertFalse( get_role( DataManagerRoleFromBefore::NAME )->has_cap( 'delete_others_posts' ) );
	}
}
