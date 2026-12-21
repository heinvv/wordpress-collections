<?php

namespace CollectionsDashboard\Tests\Unit\Sources;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\CoversClass;
use CollectionsDashboard\Sources\MetaBoxSource;
use CollectionsDashboard\Tests\Unit\TestCase;

#[CoversClass( MetaBoxSource::class )]
final class MetaBoxSourceTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'wp_strip_all_tags' )->alias( 'strip_tags' );
	}

	public function test_a_date_picker_keeps_the_format_it_is_stored_in(): void {
		$field = ( new MetaBoxSource() )->describe( array( 'id' => 'when', 'type' => 'date', 'js_options' => array( 'dateFormat' => 'yymmdd' ) ) );

		$this->assertSame( 'date_picker', $field['type'] );
		$this->assertSame( 'Ymd', $field['storageFormat'] );
		$this->assertTrue( $field['supported'] );
	}

	public function test_a_timestamp_date_is_read_only(): void {
		$field = ( new MetaBoxSource() )->describe( array( 'id' => 'when', 'type' => 'date', 'timestamp' => true ) );

		$this->assertFalse( $field['supported'] );
		$this->assertStringContainsString( 'format', $field['notice'] );
	}

	public function test_a_cloned_field_is_read_only(): void {
		$field = ( new MetaBoxSource() )->describe( array( 'id' => 'lines', 'type' => 'text', 'clone' => true ) );

		$this->assertFalse( $field['supported'] );
		$this->assertStringContainsString( 'repeated', $field['notice'] );
	}

	public function test_files_are_editable_only_one_at_a_time(): void {
		$source = new MetaBoxSource();

		$this->assertTrue( $source->describe( array( 'id' => 'pdf', 'type' => 'file_advanced', 'max_file_uploads' => 1 ) )['supported'] );
		$this->assertFalse( $source->describe( array( 'id' => 'pdfs', 'type' => 'file_advanced' ) )['supported'] );
	}

	public function test_a_type_the_app_does_not_know_is_read_only(): void {
		$field = ( new MetaBoxSource() )->describe( array( 'id' => 'where', 'type' => 'map' ) );

		$this->assertFalse( $field['supported'] );
		$this->assertArrayHasKey( 'notice', $field );
	}

	public function test_one_file_is_saved_as_a_list_and_a_switch_as_a_number(): void {
		Functions\expect( 'rwmb_set_meta' )->once()->with( 7, 'pdf', array( 12 ) );
		Functions\expect( 'rwmb_set_meta' )->once()->with( 7, 'on', 0 );

		$source = new MetaBoxSource();
		$source->write( array( 'name' => 'pdf', 'type' => 'file' ), 7, 12 );
		$source->write( array( 'name' => 'on', 'type' => 'true_false' ), 7, false );
	}
}
