<?php

namespace WordPressCollections\Tests\Integration;

use WordPressCollections\People;
use WordPressCollections\Role;
use WordPressCollections\Roles;
use WordPressCollections\Settings;

/**
 * "Fully manageable": an administrator picks which roles use the app, what each role may do,
 * and adds roles of their own. The administrator role and anything beyond content stay out of reach.
 */
final class RolesTest extends RestTestCase {

	private Roles $roles;

	public function set_up(): void {
		parent::set_up();
		$this->roles = new Roles();
		$this->person( 'administrator' );
	}

	public function tear_down(): void {
		foreach ( $this->roles->custom() as $name ) {
			remove_role( $name );
		}
		delete_option( 'wpcollections_custom_roles' );
		get_role( 'editor' )->remove_cap( Role::ACCESS );
		get_role( 'author' )->remove_cap( Role::ACCESS );
		get_role( 'contributor' )->add_cap( 'edit_posts' );
		parent::tear_down();
	}

	public function test_a_ticked_role_opens_the_app(): void {
		$this->roles->set_access( array( 'editor', 'administrator' ) );

		$this->assertTrue( get_role( 'editor' )->has_cap( Role::ACCESS ) );
		$this->assertFalse( get_role( 'author' )->has_cap( Role::ACCESS ) );
		$this->assertTrue( get_role( 'administrator' )->has_cap( Role::ACCESS ), 'Administrators keep access.' );
		$this->assertTrue( get_role( Role::NAME )->has_cap( Role::ACCESS ), 'Data managers keep access.' );

		$this->person( 'editor' );
		$this->assertSame( 200, $this->call( 'GET', '/start' )->get_status() );
	}

	public function test_only_content_capabilities_change(): void {
		$this->roles->set_capabilities( 'contributor', array( 'read', 'manage_options', 'upload_files' ) );

		$contributor = get_role( 'contributor' );
		$this->assertTrue( $contributor->has_cap( 'upload_files' ) );
		$this->assertFalse( $contributor->has_cap( 'edit_posts' ) );
		$this->assertFalse( $contributor->has_cap( 'manage_options' ) );
		$this->assertTrue( $contributor->has_cap( 'read' ), 'Capabilities that are not offered stay.' );
		$contributor->remove_cap( 'upload_files' );
	}

	public function test_the_administrator_role_cannot_be_changed(): void {
		$this->assertWPError( $this->roles->set_capabilities( 'administrator', array() ) );
		$this->assertTrue( get_role( 'administrator' )->has_cap( 'edit_others_posts' ) );
	}

	public function test_a_new_role_starts_from_another_and_uses_the_app(): void {
		$name = $this->roles->create( 'Shop staff', 'editor' );

		$this->assertSame( 'shop_staff', $name );
		$role = get_role( $name );
		$this->assertTrue( $role->has_cap( Role::ACCESS ) );
		$this->assertTrue( $role->has_cap( 'edit_others_posts' ) );
		$this->assertFalse( $role->has_cap( 'unfiltered_html' ), 'Editors may place scripts; a new role may not.' );
		$this->assertFalse( $role->has_cap( 'moderate_comments' ) );
		$this->assertWPError( $this->roles->create( 'Shop staff', 'author' ) );
	}

	public function test_a_role_is_only_removed_once_nobody_has_it(): void {
		$name = $this->roles->create( 'Reviewer', 'contributor' );
		$user = self::factory()->user->create( array( 'role' => $name ) );

		$this->assertWPError( $this->roles->delete( $name ) );

		wp_delete_user( $user );
		$this->assertTrue( $this->roles->delete( $name ) );
		$this->assertNull( get_role( $name ) );
		$this->assertWPError( $this->roles->delete( 'editor' ), 'WordPress roles stay.' );
	}

	public function test_a_data_manager_keeps_their_own_role(): void {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );

		( new People( new Settings() ) )->connect( $editor );

		$this->assertEqualsCanonicalizing( array( 'editor', Role::NAME ), get_userdata( $editor )->roles );
	}
}
