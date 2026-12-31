<?php

namespace CollectionsDashboard\Tests\Unit;

use CollectionsDashboard\Media;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass( Media::class )]
final class MediaHoldsTest extends TestCase {

	private const FILE = 42;

	private static function field( string $type, array $settings = array() ): array {
		return $settings + array( 'key' => 'field_' . $type, 'type' => $type );
	}

	private static function photo_in_a_group(): array {
		return self::field( 'group', array( 'subFields' => array( self::field( 'image', array( 'key' => 'field_photo' ) ) ) ) );
	}

	public static function values(): array {
		$repeater = self::field( 'repeater', array( 'subFields' => array( self::field( 'gallery', array( 'key' => 'field_pictures' ) ) ) ) );
		$blocks   = self::field(
			'flexible_content',
			array(
				'layouts' => array(
					array( 'name' => 'hero', 'subFields' => array( self::field( 'file', array( 'key' => 'field_download' ) ) ) ),
					array( 'name' => 'quote', 'subFields' => array( self::field( 'text', array( 'key' => 'field_download' ) ) ) ),
				),
			)
		);
		return array(
			'an image field with the file'         => array( self::field( 'image' ), '42', true ),
			'an image field with another file'     => array( self::field( 'image' ), 43, false ),
			'a file field with a list'             => array( self::field( 'file' ), array( 42 ), false ),
			'a gallery with the file'              => array( self::field( 'gallery' ), array( 7, '42' ), true ),
			'a gallery without it'                 => array( self::field( 'gallery' ), array( 7, array( 42 ) ), false ),
			'text with the image'                  => array( self::field( 'wysiwyg' ), '<img class="wp-image-42" src="a.jpg">', true ),
			'text with an image whose id begins so' => array( self::field( 'wysiwyg' ), '<img class="wp-image-421" src="a.jpg">', false ),
			'a group with the image'               => array( self::photo_in_a_group(), array( 'field_photo' => 42 ), true ),
			'a group that is not a row'            => array( self::photo_in_a_group(), 'text', false ),
			'a row of a repeater with the file'    => array( $repeater, array( array( 'field_pictures' => array( 1 ) ), array( 'field_pictures' => array( 42 ) ) ), true ),
			'a repeater without it'                => array( $repeater, array( array( 'field_pictures' => array( 1 ) ), 'not a row' ), false ),
			'a block whose layout has the file'    => array( $blocks, array( array( 'acf_fc_layout' => 'hero', 'field_download' => 42 ) ), true ),
			'a block whose layout has text'        => array( $blocks, array( array( 'acf_fc_layout' => 'quote', 'field_download' => 42 ) ), false ),
			'a block of a layout that is gone'     => array( $blocks, array( array( 'field_download' => 42 ) ), false ),
			'a text field'                         => array( self::field( 'text' ), '42', false ),
		);
	}

	#[DataProvider( 'values' )]
	public function test_a_value_holds_the_file_only_where_the_field_points_to_files( array $field, mixed $value, bool $holds ): void {
		$this->assertSame( $holds, Media::holds( $field, $value, self::FILE ) );
	}
}
