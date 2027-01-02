<?php

namespace CollectionsDashboard\Tests\Unit\Sources;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\CoversClass;
use CollectionsDashboard\Role;
use CollectionsDashboard\Sources\MetaSource;
use CollectionsDashboard\Tests\Unit\TestCase;

#[CoversClass( MetaSource::class )]
final class MetaSourceTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'wp_slash' )->returnArg();
		Functions\when( 'get_post_type' )->justReturn( 'post' );
	}

	public function test_a_switch_is_stored_as_one_or_zero(): void {
		Functions\expect( 'update_post_meta' )->once()->with( 7, 'is_sponsored', '0' );

		( new MetaSource() )->write( array( 'name' => 'is_sponsored', 'type' => 'true_false' ), 7, null );
	}

	public function test_clearing_a_registered_key_deletes_it_so_the_default_applies(): void {
		Functions\when( 'registered_meta_key_exists' )->justReturn( true );
		Functions\expect( 'delete_post_meta' )->once()->with( 7, 'mood' );

		( new MetaSource() )->write( array( 'name' => 'mood', 'type' => 'select' ), 7, null );
	}

	public function test_clearing_a_key_that_is_not_registered_keeps_an_empty_row(): void {
		Functions\when( 'registered_meta_key_exists' )->justReturn( false );
		Functions\when( 'metadata_exists' )->justReturn( true );
		Functions\expect( 'update_post_meta' )->once()->with( 7, 'subtitle', '' );

		( new MetaSource() )->write( array( 'name' => 'subtitle', 'type' => 'text' ), 7, null );
	}

	public function test_a_structured_value_is_not_read(): void {
		Functions\expect( 'get_post_meta' )->never();

		$this->assertNull( ( new MetaSource() )->read( array( 'name' => 'related', 'type' => 'structured' ), 7 ) );
	}

	public function test_a_list_is_written_again_as_one_row_per_value(): void {
		Functions\expect( 'delete_post_meta' )->once()->with( 7, 'keywords' );
		Functions\expect( 'add_post_meta' )->twice()->withArgs( static fn( $id, $key, $value ) => 7 === $id && 'keywords' === $key && in_array( $value, array( 'green', 'blue' ), true ) );

		( new MetaSource() )->write( array( 'name' => 'keywords', 'type' => 'repeater' ), 7, array( array( 'value' => 'green' ), array( 'value' => '' ), array( 'value' => 'blue' ) ) );
	}

	public function test_a_list_is_read_as_rows(): void {
		Functions\expect( 'get_post_meta' )->once()->with( 7, 'keywords', false )->andReturn( array( 'green', 'blue' ) );

		$this->assertSame( array( array( 'value' => 'green' ), array( 'value' => 'blue' ) ), ( new MetaSource() )->read( array( 'name' => 'keywords', 'type' => 'repeater' ), 7 ) );
	}

	public function test_an_empty_relationship_deletes_the_row(): void {
		Functions\expect( 'delete_post_meta' )->once()->with( 7, 'related_ids' );

		( new MetaSource() )->write( array( 'name' => 'related_ids', 'type' => 'relationship' ), 7, array() );
	}

	public function test_a_relationship_is_stored_as_ids(): void {
		Functions\expect( 'update_post_meta' )->once()->with( 7, 'related_ids', array( 3, 4 ) );

		( new MetaSource() )->write( array( 'name' => 'related_ids', 'type' => 'relationship' ), 7, array( '3', 4 ) );
	}

	public function test_an_administrator_is_held_to_a_keys_own_auth_callback(): void {
		$this->as_administrator();
		$this->registered( 'note', static fn( bool $allowed, string $key, int $post_id ) => 99 === $post_id );

		$this->assertNotSame( '', MetaSource::read_only_reason( array( 'name' => 'note' ), 7, 'post' ) );
		$this->assertSame( '', MetaSource::read_only_reason( array( 'name' => 'note' ), 99, 'post' ) );
	}

	public function test_an_administrator_skips_the_default_auth_callback_of_a_protected_key(): void {
		$this->as_administrator();
		$this->registered( '_note', '__return_false' );

		$this->assertSame( '', MetaSource::read_only_reason( array( 'name' => '_note' ), 7, 'post' ) );
	}

	public function test_someone_with_a_role_is_asked_through_edit_post_meta(): void {
		Functions\when( 'wp_get_current_user' )->justReturn( (object) array( 'roles' => array( 'editor' ) ) );
		Functions\when( 'current_user_can' )->alias( static fn( string $capability, ...$args ) => 'edit_post_meta' === $capability && array( 7, 'note' ) !== $args );

		$this->assertNotSame( '', MetaSource::read_only_reason( array( 'name' => 'note' ), 7, 'post' ) );
		$this->assertSame( '', MetaSource::read_only_reason( array( 'name' => 'note' ), 8, 'post' ) );
	}

	private function as_administrator(): void {
		Functions\when( 'current_user_can' )->alias( static fn( string $capability ) => Role::ADMINISTER === $capability );
		Functions\when( 'wp_get_current_user' )->justReturn( (object) array( 'roles' => array( 'administrator' ) ) );
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'get_current_user_id' )->justReturn( 5 );
	}

	private function registered( string $meta_key, callable|string $auth_callback ): void {
		Functions\when( 'get_registered_meta_keys' )->alias( static fn( string $type, string $subtype = '' ): array => array( 'post' => array( $meta_key => array( 'auth_callback' => $auth_callback ) ) )[ $subtype ] ?? array() );
		Functions\when( 'is_protected_meta' )->alias( static fn( string $key ) => str_starts_with( $key, '_' ) );
	}
}
