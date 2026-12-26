<?php

namespace CollectionsDashboard\Tests\Unit;

use Brain\Monkey\Functions;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use CollectionsDashboard\Role;

#[CoversClass( Role::class )]
final class RoleTest extends TestCase {

	private static function user( array $roles, bool $manages_options = false, bool $has_access = true ): \WP_User {
		$user        = Mockery::mock( 'WP_User' );
		$user->ID    = 7;
		$user->roles = $roles;
		$user->allows( 'has_cap' )->with( 'manage_options' )->andReturn( $manages_options );
		$user->allows( 'has_cap' )->with( Role::ACCESS )->andReturn( $has_access );
		return $user;
	}

	/** Roles that use Collections, and roles whose dashboard an administrator left open. */
	private static function site( array $roles_with_access, array $open_dashboards = array(), string $own_choice = '' ): void {
		Functions\when( 'get_role' )->alias(
			static function ( string $name ) use ( $roles_with_access ) {
				$role = Mockery::mock( 'WP_Role' );
				$role->allows( 'has_cap' )->with( Role::ACCESS )->andReturn( in_array( $name, $roles_with_access, true ) );
				return $role;
			}
		);
		Functions\when( 'get_option' )->justReturn( array_fill_keys( $open_dashboards, 'open' ) );
		Functions\when( 'get_user_meta' )->justReturn( $own_choice );
	}

	public function test_the_role_gets_only_reading_and_this_plugin(): void {
		$administrator = Mockery::mock( 'WP_Role' );
		$administrator->expects( 'add_cap' )->with( Role::ACCESS );
		$administrator->expects( 'add_cap' )->with( Role::ADMINISTER );

		Functions\expect( 'add_role' )->once()->with( Role::NAME, 'Data manager', array( 'read' => true, Role::ACCESS => true ) );
		Functions\when( 'get_role' )->justReturn( $administrator );
		Functions\when( 'get_option' )->justReturn( '1' ); // The default roles had their access before (see RolesTest).
		Functions\expect( 'update_option' )->once()->with( 'wpcollections_role_version', '1' );

		Role::install();
	}

	public function test_ensure_installs_only_when_the_role_version_changed(): void {
		Functions\when( 'get_option' )->justReturn( '1' );
		Functions\expect( 'add_role' )->never();

		Role::ensure();
	}

	public function test_a_data_manager_is_kept_out_of_wordpress(): void {
		self::site( array( 'data_manager' ), array( 'data_manager' ) );

		$this->assertTrue( Role::is_locked_out_of_wordpress( self::user( array( 'data_manager' ) ) ), 'The data manager dashboard cannot be opened per role.' );
	}

	public function test_an_administrator_is_never_locked_out(): void {
		self::site( array( 'data_manager' ), array(), 'closed' );

		$this->assertFalse( Role::is_locked_out_of_wordpress( self::user( array( 'administrator', 'data_manager' ), true ) ) );
	}

	public function test_someone_without_access_keeps_wordpress(): void {
		self::site( array() );

		$this->assertFalse( Role::is_locked_out_of_wordpress( self::user( array( 'editor' ), false, false ) ) );
	}

	public function test_a_role_that_uses_collections_closes_the_dashboard_unless_opened(): void {
		self::site( array( 'editor' ) );
		$this->assertTrue( Role::is_locked_out_of_wordpress( self::user( array( 'editor' ) ) ) );

		self::site( array( 'editor' ), array( 'editor' ) );
		$this->assertFalse( Role::is_locked_out_of_wordpress( self::user( array( 'editor' ) ) ) );
	}

	public function test_an_editor_who_is_also_a_data_manager_is_closed_out(): void {
		self::site( array( 'editor', 'data_manager' ), array( 'editor' ) );

		$this->assertTrue( Role::is_locked_out_of_wordpress( self::user( array( 'editor', 'data_manager' ) ) ) );
	}

	public function test_a_persons_own_choice_comes_first(): void {
		self::site( array( 'editor' ), array(), 'open' );
		$this->assertFalse( Role::is_locked_out_of_wordpress( self::user( array( 'editor' ) ) ) );

		self::site( array( 'editor' ), array( 'editor' ), 'closed' );
		$this->assertTrue( Role::is_locked_out_of_wordpress( self::user( array( 'editor' ) ) ) );
	}
}
