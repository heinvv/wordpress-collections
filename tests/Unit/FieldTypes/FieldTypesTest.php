<?php

namespace CollectionsDashboard\Tests\Unit\FieldTypes;

use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\CoversClass;
use CollectionsDashboard\FieldTypes\BasicType;
use CollectionsDashboard\FieldTypes\FieldTypes;
use CollectionsDashboard\FieldTypes\GroupType;
use CollectionsDashboard\FieldTypes\RepeaterType;
use CollectionsDashboard\Tests\Unit\TestCase;

#[CoversClass( FieldTypes::class )]
#[CoversClass( GroupType::class )]
#[CoversClass( RepeaterType::class )]
final class FieldTypesTest extends TestCase {

	private FieldTypes $types;

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'wp_check_invalid_utf8' )->returnArg();
		Functions\when( 'current_user_can' )->justReturn( true );
		$this->types = FieldTypes::built_in();
	}

	private static function field( string $type, array $settings = array() ): array {
		return $settings + array(
			'key'       => 'field_' . $type,
			'type'      => $type,
			'label'     => ucfirst( $type ),
			'supported' => true,
			'multiple'  => false,
		);
	}

	public function test_an_empty_switch_is_off_and_other_empty_fields_are_null(): void {
		$this->assertFalse( $this->types->for_client( self::field( 'true_false' ), '' ) );
		$this->assertFalse( $this->types->clean( self::field( 'true_false' ), null ) );
		$this->assertNull( $this->types->for_client( self::field( 'number' ), array() ) );
		$this->assertNull( $this->types->clean( self::field( 'select' ), '' ) );
	}

	public function test_each_type_cleans_its_own_values(): void {
		$this->assertSame( '12.5', $this->types->clean( self::field( 'number' ), 12.5 ) );
		$this->assertNull( $this->types->clean( self::field( 'range' ), 'twelve' ) );
		$this->assertSame( '20261221', $this->types->clean( self::field( 'date_picker' ), '20261221' ) );
		$this->assertNull( $this->types->clean( self::field( 'time_picker' ), '25:00:00' ) );
		$this->assertSame( '#ff0000', $this->types->clean( self::field( 'color_picker' ), '#ff0000' ) );
		$this->assertSame( 'One line', $this->types->clean( self::field( 'text' ), "One\nline" ) );
		$this->assertSame( "Two\nlines", $this->types->clean( self::field( 'textarea' ), "Two\nlines" ) );
	}

	public function test_a_choice_must_be_offered_or_already_in_use(): void {
		$field = self::field( 'select', array( 'choices' => array( array( 'value' => 'red' ) ) ) );
		$this->assertSame( 'red', $this->types->clean( $field, 'red' ) );
		$this->assertNull( $this->types->clean( $field, 'blue' ) );
		$this->assertSame( 'blue', $this->types->clean( $field, 'blue', 'blue' ) );
		$this->assertSame( array( 'red' ), $this->types->for_client( self::field( 'checkbox' ), 'red' ) );
	}

	public function test_a_field_the_app_cannot_edit_only_keeps_a_value_it_has(): void {
		$field = self::field( 'google_map', array( 'supported' => false ) );
		$this->assertSame( array( 'lat' => 1 ), $this->types->clean( $field, array( 'lat' => '1' ), array( array( 'lat' => 1 ) ) ) );
		$this->assertNull( $this->types->clean( $field, array( 'lat' => 2 ), array( array( 'lat' => 1 ) ) ) );
		$this->assertSame( array( 'lat' => 1 ), $this->types->for_client( $field, array( 'lat' => 1 ) ) );
	}

	public function test_rows_are_read_and_cleaned_through_their_sub_fields(): void {
		$repeater = self::field(
			'repeater',
			array(
				'subFields' => array(
					self::field( 'true_false', array( 'key' => 'field_on' ) ),
					self::field( 'number', array( 'key' => 'field_count' ) ),
				),
			)
		);
		$this->assertSame(
			array( array( 'field_on' => true, 'field_count' => '3' ), array( 'field_on' => false, 'field_count' => null ) ),
			$this->types->for_client( $repeater, array( array( 'field_on' => '1', 'field_count' => 3 ), array() ) )
		);
		$this->assertSame(
			array( array( 'field_on' => false, 'field_count' => null ) ),
			$this->types->clean( $repeater, array( array( 'field_count' => 'many' ) ) )
		);
	}

	public function test_the_form_decodes_plain_text_also_inside_a_group(): void {
		$group = self::field( 'group', array( 'subFields' => array( self::field( 'text', array( 'key' => 'field_name' ) ) ) ) );
		$this->assertSame( array( 'field_name' => 'Tom & Jerry' ), $this->types->for_form( $group, array( 'field_name' => 'Tom &amp; Jerry' ) ) );
		$this->assertSame( '<b>&amp;</b>', $this->types->for_form( self::field( 'wysiwyg' ), '<b>&amp;</b>' ) );
	}

	public function test_types_say_what_they_point_to_and_how_many_items_they_take(): void {
		$this->assertSame( 'media', $this->types->of( self::field( 'gallery' ) )->references() );
		$this->assertSame( 'posts', $this->types->of( self::field( 'page_link' ) )->references() );
		$this->assertNull( $this->types->of( self::field( 'text' ) )->references() );
		$this->assertSame( 5, $this->types->of( self::field( 'relationship' ) )->item_limit( self::field( 'relationship', array( 'max' => '5' ) ) ) );
		$this->assertSame( 0, $this->types->of( self::field( 'post_object' ) )->item_limit( self::field( 'post_object', array( 'max' => '5' ) ) ) );
	}

	public function test_an_add_on_can_add_a_type_or_replace_one(): void {
		$stars = new class() extends BasicType {
			public function names(): array {
				return array( 'stars', 'number' );
			}

			public function clean( array $field, mixed $value, mixed $current ): mixed {
				return max( 1, min( 5, (int) $value ) );
			}
		};
		Actions\expectDone( 'wpcollections_register_field_types' )->once()->whenHappen( static fn( FieldTypes $types ) => $types->add( $stars ) );
		$types = FieldTypes::built_in();
		$this->assertTrue( $types->has( 'stars' ) );
		$this->assertSame( 5, $types->clean( self::field( 'stars' ), '9' ) );
		$this->assertSame( 1, $types->clean( self::field( 'number' ), '0' ) );
		$this->assertFalse( $types->has( 'google_map' ) );
	}
}
