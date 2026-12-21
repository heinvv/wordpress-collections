<?php

namespace CollectionsDashboard\Tests\Unit\Sources;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\CoversClass;
use CollectionsDashboard\Sources\AcfSource;
use CollectionsDashboard\Tests\Unit\TestCase;

#[CoversClass( AcfSource::class )]
final class AcfSourceTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		defined( 'MB_IN_BYTES' ) || define( 'MB_IN_BYTES', 1024 * 1024 );
		Functions\when( 'wp_slash' )->returnArg();
	}

	public function test_limits_that_are_set_come_in_pixels_and_bytes(): void {
		$this->assertSame(
			array(
				'minWidth' => 800,
				'maxSize'  => 2 * MB_IN_BYTES,
			),
			AcfSource::media_limits( array( 'min_width' => '800', 'max_height' => '', 'max_size' => '2' ) )
		);
	}

	public function test_a_repeater_is_stored_by_field_key_with_switches_as_numbers(): void {
		$field = array(
			'key'       => 'field_rows',
			'type'      => 'repeater',
			'subFields' => array(
				array( 'key' => 'field_on', 'type' => 'true_false' ),
				array( 'key' => 'field_name', 'type' => 'text' ),
			),
		);
		Functions\when( 'acf_get_field' )->justReturn( array( 'key' => 'field_rows', 'pagination' => 1 ) );
		Functions\when( 'acf_get_valid_post_id' )->returnArg();
		Functions\expect( 'acf_update_value' )->once()->with(
			array(
				array( 'field_on' => 1, 'field_name' => 'One' ),
				array( 'field_on' => 0, 'field_name' => '' ),
			),
			7,
			array( 'key' => 'field_rows', 'pagination' => 0 )
		);

		( new AcfSource() )->write(
			$field,
			7,
			array(
				array( 'field_on' => true, 'field_name' => 'One' ),
				array( 'field_on' => false, 'field_name' => null ),
			)
		);
	}

	public function test_a_field_from_a_seamless_clone_is_saved_through_the_clone(): void {
		Functions\expect( 'update_field' )->once()->with( 'field_clone', array( 'field_title' => 'Hello' ), 7 );

		( new AcfSource() )->write( array( 'key' => 'field_title', 'type' => 'text', 'cloneOf' => 'field_clone' ), 7, 'Hello' );
	}

	public function test_without_acf_there_are_no_fields_or_options_pages(): void {
		$source = new AcfSource();

		$this->assertSame( array(), $source->options_pages() );
		$this->assertSame( array(), $source->hidden_on_screen( 'post' ) );
	}
}
