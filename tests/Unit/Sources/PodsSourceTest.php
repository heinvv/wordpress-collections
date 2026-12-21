<?php

namespace CollectionsDashboard\Tests\Unit\Sources;

use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\CoversClass;
use CollectionsDashboard\Sources\PodsSource;
use CollectionsDashboard\Tests\Unit\TestCase;

#[CoversClass( PodsSource::class )]
final class PodsSourceTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'wp_strip_all_tags' )->alias( 'strip_tags' );
	}

	public function test_a_simple_list_takes_its_choices_from_the_lines(): void {
		$field = ( new PodsSource() )->describe(
			array( 'name' => 'grade', 'type' => 'pick', 'pick_object' => 'custom-simple', 'pick_custom' => "a|Great\r\nb\n\n c | Poor ", 'pick_format_type' => 'single' )
		);

		$this->assertSame( 'select', $field['type'] );
		$this->assertSame( array( 'a', 'b', 'c' ), array_column( $field['choices'], 'value' ) );
		$this->assertSame( array( 'Great', 'b', 'Poor' ), array_column( $field['choices'], 'label' ) );
	}

	public function test_several_from_a_list_shown_as_checkboxes_are_checkboxes_and_otherwise_a_multiple_select(): void {
		$source = new PodsSource();
		$list   = array( 'name' => 'tags', 'type' => 'pick', 'pick_object' => 'custom-simple', 'pick_custom' => 'a', 'pick_format_type' => 'multi' );

		$this->assertSame( 'checkbox', $source->describe( $list + array( 'pick_format_multi' => 'checkbox' ) )['type'] );
		$select = $source->describe( $list + array( 'pick_format_multi' => 'autocomplete' ) );
		$this->assertSame( 'select', $select['type'] );
		$this->assertTrue( $select['multiple'] );
	}

	public function test_a_relationship_to_other_objects_is_read_only(): void {
		$field = ( new PodsSource() )->describe( array( 'name' => 'comment', 'type' => 'pick', 'pick_object' => 'comment' ) );

		$this->assertFalse( $field['supported'] );
		$this->assertArrayHasKey( 'notice', $field );
	}

	public function test_currency_decimals_become_the_step(): void {
		$field = ( new PodsSource() )->describe( array( 'name' => 'price', 'type' => 'currency', 'currency_decimals' => 2, 'currency_max' => '' ) );

		$this->assertSame( 'number', $field['type'] );
		$this->assertSame( 0.01, $field['step'] );
		$this->assertArrayNotHasKey( 'max', $field );
	}

	public function test_several_images_are_a_gallery_but_several_other_files_are_read_only(): void {
		$source = new PodsSource();

		$gallery = $source->describe( array( 'name' => 'photos', 'type' => 'file', 'file_type' => 'images', 'file_format_type' => 'multi', 'file_limit' => 4 ) );
		$this->assertSame( 'gallery', $gallery['type'] );
		$this->assertSame( 4, $gallery['max'] );
		$this->assertTrue( $gallery['supported'] );

		$files = $source->describe( array( 'name' => 'docs', 'type' => 'file', 'file_type' => 'any', 'file_format_type' => 'multi' ) );
		$this->assertFalse( $files['supported'] );
	}

	public function test_a_repeatable_or_read_only_field_is_read_only(): void {
		$source = new PodsSource();

		$this->assertFalse( $source->describe( array( 'name' => 'lines', 'type' => 'text', 'repeatable' => 1 ) )['supported'] );
		$this->assertFalse( $source->describe( array( 'name' => 'code', 'type' => 'text', 'read_only' => 1 ) )['supported'] );
	}
}
