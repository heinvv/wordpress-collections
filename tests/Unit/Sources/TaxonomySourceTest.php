<?php

namespace CollectionsDashboard\Tests\Unit\Sources;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\CoversClass;
use CollectionsDashboard\Sources\TaxonomySource;
use CollectionsDashboard\Tests\Unit\TestCase;

#[CoversClass( TaxonomySource::class )]
final class TaxonomySourceTest extends TestCase {

	private static function taxonomy( string $name, string $label, bool $show_ui = true ): object {
		return (object) array(
			'name'    => $name,
			'show_ui' => $show_ui,
			'labels'  => (object) array( 'name' => $label ),
		);
	}

	public function test_each_visible_taxonomy_is_one_terms_field(): void {
		Functions\when( 'get_object_taxonomies' )->justReturn(
			array(
				self::taxonomy( 'category', 'Categories' ),
				self::taxonomy( 'post_format', 'Formats' ),
				self::taxonomy( 'internal', 'Internal', false ),
				self::taxonomy( 'genre', 'Genres' ),
			)
		);

		$fields = ( new TaxonomySource() )->fields( 'post' );

		$this->assertSame( array( 'taxonomy:category', 'taxonomy:genre' ), array_column( $fields, 'id' ) );
		$this->assertSame( 'terms', $fields[1]['type'] );
		$this->assertSame( 'genre', $fields[1]['taxonomy'] );
		$this->assertTrue( $fields[1]['multiple'] );
	}

	public function test_terms_are_written_as_ids(): void {
		Functions\expect( 'wp_set_object_terms' )->once()->with( 7, array( 3, 5 ), 'genre' );

		( new TaxonomySource() )->write( array( 'taxonomy' => 'genre' ), '7', array( '3', 5 ) );
	}
}
