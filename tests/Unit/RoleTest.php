<?php

namespace WordPressCollections\Tests\Unit;

use Brain\Monkey\Functions;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use WordPressCollections\Role;

#[CoversClass( Role::class )]
final class RoleTest extends TestCase {

	private static function user( array $roles, bool $manages_options = false ): \WP_User {
		$user        = Mockery::mock( 'WP_User' );
		$user->roles = $roles;
		$user->allows( 'has_cap' )->with( 'manage_options' )->andReturn( $manages_options );
		return $user;
	}

	public function test_the_role_gets_only_reading_and_this_plugin(): void {
		$administrator = Mockery::mock( 'WP_Role' );
		$administrator->expects( 'add_cap' )->with( Role::ACCESS );
		$administrator->expects( 'add_cap' )->with( Role::ADMINISTER );

		Functions\expect( 'add_role' )->once()->with( Role::NAME, 'Data manager', array( 'read' => true, Role::ACCESS => true ) );
		Functions\when( 'get_role' )->justReturn( $administrator );
		Functions\expect( 'update_option' )->once()->with( 'wpcollections_role_version', '1' );

		Role::install();
	}

	public function test_ensure_installs_only_when_the_role_version_changed(): void {
		Functions\when( 'get_option' )->justReturn( '1' );
		Functions\expect( 'add_role' )->never();

		Role::ensure();
	}

	public function test_a_data_manager_is_kept_out_of_wordpress(): void {
		$this->assertTrue( Role::is_locked_out_of_wordpress( self::user( array( 'data_manager' ) ) ) );
	}

	public function test_an_administrator_with_the_role_is_not_locked_out(): void {
		$this->assertFalse( Role::is_locked_out_of_wordpress( self::user( array( 'administrator', 'data_manager' ), true ) ) );
	}

	public function test_an_editor_is_not_locked_out(): void {
		$this->assertFalse( Role::is_locked_out_of_wordpress( self::user( array( 'editor' ) ) ) );
	}
}
