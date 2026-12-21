<?php

namespace CollectionsDashboard\Tests\Unit\Sources;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\CoversClass;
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
}
