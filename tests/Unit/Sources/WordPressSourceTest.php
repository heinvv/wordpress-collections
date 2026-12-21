<?php

namespace CollectionsDashboard\Tests\Unit\Sources;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\CoversClass;
use CollectionsDashboard\Sources\FieldSources;
use CollectionsDashboard\Sources\WordPressSource;
use CollectionsDashboard\Tests\Unit\TestCase;

#[CoversClass( WordPressSource::class )]
#[CoversClass( FieldSources::class )]
final class WordPressSourceTest extends TestCase {

	public function test_it_offers_the_fields_a_post_type_supports(): void {
		Functions\when( 'post_type_supports' )->alias( static fn( string $post_type, string $feature ) => in_array( $feature, array( 'title', 'thumbnail' ), true ) );

		$fields = ( new WordPressSource() )->fields( 'product' );

		$this->assertSame( array( 'core:post_title', 'core:featured_image', 'core:post_status' ), array_column( $fields, 'id' ) );
		$this->assertSame( array( 'wordpress' ), array_unique( array_column( $fields, 'source' ) ) );
		$this->assertTrue( $fields[0]['required'] );
	}

	public function test_a_scheduled_or_private_entry_reads_as_visible(): void {
		Functions\when( 'get_post_field' )->justReturn( 'future' );

		$this->assertSame( 'publish', ( new WordPressSource() )->read( array( 'name' => 'post_status' ), 7 ) );
	}

	public function test_writing_the_featured_image_sets_or_removes_it(): void {
		Functions\expect( 'set_post_thumbnail' )->once()->with( 7, 12 );
		Functions\expect( 'delete_post_thumbnail' )->once()->with( 7 );
		$source = new WordPressSource();

		$source->write( array( 'name' => '_thumbnail_id' ), 7, 12 );
		$source->write( array( 'name' => '_thumbnail_id' ), 7, null );
	}

	public function test_add_ons_are_asked_once_for_their_sources(): void {
		Functions\expect( 'do_action' )->once()->with( 'wpcollections_register_field_sources', \Mockery::type( FieldSources::class ) );
		$sources = new FieldSources( new WordPressSource() );

		$this->assertSame( array( 'wordpress' ), array_keys( $sources->all() ) );
		$this->assertInstanceOf( WordPressSource::class, $sources->get( 'wordpress' ) );
		$this->assertNull( $sources->get( 'acf' ) );
	}
}
