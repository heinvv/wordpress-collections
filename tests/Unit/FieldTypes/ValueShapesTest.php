<?php

namespace CollectionsDashboard\Tests\Unit\FieldTypes;

use Brain\Monkey\Functions;
use CollectionsDashboard\FieldTypes\ChoiceType;
use CollectionsDashboard\FieldTypes\ColorType;
use CollectionsDashboard\FieldTypes\DateType;
use CollectionsDashboard\FieldTypes\EmailType;
use CollectionsDashboard\FieldTypes\FallbackType;
use CollectionsDashboard\FieldTypes\FieldTypes;
use CollectionsDashboard\FieldTypes\FlexibleContentType;
use CollectionsDashboard\FieldTypes\GalleryType;
use CollectionsDashboard\FieldTypes\GroupType;
use CollectionsDashboard\FieldTypes\LinkType;
use CollectionsDashboard\FieldTypes\MediaType;
use CollectionsDashboard\FieldTypes\PageLinkType;
use CollectionsDashboard\FieldTypes\PostType;
use CollectionsDashboard\FieldTypes\RepeaterType;
use CollectionsDashboard\FieldTypes\RowsType;
use CollectionsDashboard\FieldTypes\UrlType;
use CollectionsDashboard\FieldTypes\UserType;
use CollectionsDashboard\Tests\Unit\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass( FallbackType::class )]
#[CoversClass( FlexibleContentType::class )]
#[CoversClass( RowsType::class )]
#[CoversClass( GroupType::class )]
#[CoversClass( RepeaterType::class )]
#[CoversClass( PageLinkType::class )]
#[CoversClass( LinkType::class )]
#[CoversClass( UserType::class )]
#[CoversClass( GalleryType::class )]
#[CoversClass( MediaType::class )]
#[CoversClass( ColorType::class )]
#[CoversClass( EmailType::class )]
#[CoversClass( UrlType::class )]
#[CoversClass( DateType::class )]
#[CoversClass( ChoiceType::class )]
#[CoversClass( PostType::class )]
final class ValueShapesTest extends TestCase {

	private const ATTACHMENTS = array( 10, 11, 12 );

	private const IMAGES = array( 10, 11 );

	private const PAGES = array( 5, 6 );

	private FieldTypes $types;

	protected function setUp(): void {
		parent::setUp();
		Functions\when( 'wp_check_invalid_utf8' )->returnArg();
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'absint' )->alias( static fn( $value ) => abs( (int) $value ) );
		Functions\when( 'sanitize_text_field' )->alias( static fn( $value ) => trim( strip_tags( (string) $value ) ) );
		Functions\when( 'sanitize_url' )->alias( static fn( $value ) => str_starts_with( (string) $value, 'javascript:' ) ? '' : (string) $value );
		Functions\when( 'sanitize_email' )->alias( static fn( $value ) => filter_var( $value, FILTER_VALIDATE_EMAIL ) ? $value : '' );
		Functions\when( 'get_post_type' )->alias(
			static fn( $id ) => match ( true ) {
				in_array( (int) $id, self::ATTACHMENTS, true ) => 'attachment',
				in_array( (int) $id, self::PAGES, true ) => 'page',
				default => false,
			}
		);
		Functions\when( 'wp_attachment_is_image' )->alias( static fn( $id ) => in_array( (int) $id, self::IMAGES, true ) );
		Functions\when( 'get_attached_file' )->alias( static fn( $id ) => 12 === (int) $id ? '/uploads/report.PDF' : '/uploads/photo-' . $id . '.jpg' );
		Functions\when( 'get_post_type_archive_link' )->alias( static fn( $type ) => 'page' === $type ? 'https://example.test/pages/' : false );
		Functions\when( 'get_userdata' )->alias(
			static fn( $id ) => match ( (int) $id ) {
				2 => (object) array( 'roles' => array( 'editor' ) ),
				3 => (object) array( 'roles' => array( 'subscriber' ) ),
				default => false,
			}
		);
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

	private static function blocks(): array {
		return self::field(
			'flexible_content',
			array(
				'max'     => '3',
				'layouts' => array(
					array( 'name' => 'quote', 'subFields' => array( self::field( 'text', array( 'key' => 'field_words' ) ) ) ),
					array( 'name' => 'counter', 'subFields' => array( self::field( 'number', array( 'key' => 'field_count' ) ), self::field( 'true_false', array( 'key' => 'field_on' ) ) ) ),
				),
			)
		);
	}

	public function test_a_type_nobody_knows_is_kept_as_text(): void {
		$field = self::field( 'star_rating' );

		$this->assertInstanceOf( FallbackType::class, $this->types->of( $field ) );
		$this->assertSame( array(), ( new FallbackType() )->names() );
		$this->assertSame( '4', $this->types->clean( $field, 4 ) );
		$this->assertSame( '', $this->types->clean( $field, array( 'not', 'text' ) ) );
	}

	public function test_blocks_keep_their_layout_and_each_layout_its_own_sub_fields(): void {
		$stored = array(
			array( 'acf_fc_layout' => 'quote', 'field_words' => 'Hello' ),
			array( 'acf_fc_layout' => 'counter', 'field_count' => 7, 'field_on' => '1', 'field_words' => 'not in this layout' ),
		);

		$this->assertSame(
			array(
				array( 'acf_fc_layout' => 'quote', 'field_words' => 'Hello' ),
				array( 'acf_fc_layout' => 'counter', 'field_count' => '7', 'field_on' => true ),
			),
			$this->types->for_client( self::blocks(), $stored )
		);
	}

	public function test_blocks_with_an_unknown_layout_are_left_out_when_saving(): void {
		$sent = array(
			array( 'acf_fc_layout' => 'counter', 'field_count' => '2' ),
			array( 'acf_fc_layout' => 'video', 'field_url' => 'https://example.test' ),
			'not a block',
		);

		$this->assertSame(
			array( array( 'acf_fc_layout' => 'counter', 'field_count' => '2', 'field_on' => false ) ),
			$this->types->clean( self::blocks(), $sent )
		);
		$this->assertNull( $this->types->clean( self::blocks(), array( array( 'acf_fc_layout' => 'video' ) ) ) );
		$this->assertNull( $this->types->clean( self::blocks(), 'blocks' ) );
		$this->assertNull( $this->types->of( self::blocks() )->for_client( self::blocks(), 'blocks' ) );
	}

	public function test_blocks_have_a_maximum_and_the_form_decodes_text_inside_each_block(): void {
		$this->assertSame( 3, $this->types->of( self::blocks() )->item_limit( self::blocks() ) );
		$this->assertFalse( $this->types->of( self::blocks() )->reports_invalid() );
		$this->assertSame(
			array( array( 'acf_fc_layout' => 'quote', 'field_words' => 'Tom & Jerry' ), 'not a block', array( 'acf_fc_layout' => 'gone', 'field_words' => 'Tom &amp; Jerry' ) ),
			$this->types->for_form( self::blocks(), array( array( 'acf_fc_layout' => 'quote', 'field_words' => 'Tom &amp; Jerry' ), 'not a block', array( 'acf_fc_layout' => 'gone', 'field_words' => 'Tom &amp; Jerry' ) ) )
		);
		$this->assertSame( 'text', $this->types->of( self::blocks() )->map_rows( self::blocks(), 'text', static fn() => 'changed' ) );
	}

	public function test_a_sub_field_inside_a_block_may_keep_a_value_it_has_in_a_block_of_the_same_layout(): void {
		$layouts = array(
			array(
				'name'      => 'picked',
				'subFields' => array(
					self::field( 'select', array( 'key' => 'field_colour', 'choices' => array( array( 'value' => 'red' ) ) ) ),
					self::field( 'google_map', array( 'key' => 'field_map', 'supported' => false ) ),
					self::field( 'group', array( 'key' => 'field_box', 'subFields' => array( self::field( 'select', array( 'key' => 'field_size', 'choices' => array() ) ) ) ) ),
					self::field( 'repeater', array( 'key' => 'field_rows', 'subFields' => array( self::field( 'select', array( 'key' => 'field_tone', 'choices' => array() ) ) ) ) ),
				),
			),
		);
		$field   = self::field( 'flexible_content', array( 'layouts' => $layouts ) );
		$current = array(
			array(
				'acf_fc_layout' => 'picked',
				'field_colour'  => 'blue',
				'field_map'     => array( 'lat' => 1 ),
				'field_box'     => array( 'field_size' => 'large' ),
				'field_rows'    => array( array( 'field_tone' => 'warm' ) ),
			),
			array( 'acf_fc_layout' => 'other', 'field_colour' => 'green' ),
		);
		$sent    = array(
			array(
				'acf_fc_layout' => 'picked',
				'field_colour'  => 'blue',
				'field_map'     => array( 'lat' => '1' ),
				'field_box'     => array( 'field_size' => 'large' ),
				'field_rows'    => array( array( 'field_tone' => 'warm' ) ),
			),
			array( 'acf_fc_layout' => 'picked', 'field_colour' => 'green' ),
		);

		$this->assertSame(
			array(
				array(
					'acf_fc_layout' => 'picked',
					'field_colour'  => 'blue',
					'field_map'     => array( 'lat' => 1 ),
					'field_box'     => array( 'field_size' => 'large' ),
					'field_rows'    => array( array( 'field_tone' => 'warm' ) ),
				),
				array( 'acf_fc_layout' => 'picked', 'field_colour' => null, 'field_map' => null, 'field_box' => null, 'field_rows' => null ),
			),
			$this->types->clean( $field, $sent, $current )
		);
	}

	public function test_a_group_and_a_repeater_that_get_no_rows_are_empty(): void {
		$group    = self::field( 'group', array( 'subFields' => array() ) );
		$repeater = self::field( 'repeater', array( 'subFields' => array(), 'max' => '4' ) );

		$this->assertNull( $this->types->of( $group )->clean( $group, 'text', null ) );
		$this->assertNull( $this->types->of( $repeater )->for_client( $repeater, 'text' ) );
		$this->assertNull( $this->types->of( $repeater )->clean( $repeater, 'text', null ) );
		$this->assertSame( 4, $this->types->of( $repeater )->item_limit( $repeater ) );
		$this->assertSame( 'text', $this->types->of( $repeater )->map_rows( $repeater, 'text', static fn() => 'changed' ) );
	}

	public function test_a_link_is_an_address_with_a_title_and_a_window(): void {
		$field = self::field( 'link' );

		$this->assertSame(
			array( 'title' => 'Read more', 'url' => 'https://example.test', 'target' => '_blank' ),
			$this->types->clean( $field, array( 'title' => '<b>Read more</b>', 'url' => 'https://example.test', 'target' => '_blank' ) )
		);
		$this->assertSame(
			array( 'title' => '', 'url' => 'https://example.test', 'target' => '' ),
			$this->types->clean( $field, array( 'url' => 'https://example.test', 'target' => '_parent' ) )
		);
		$this->assertNull( $this->types->clean( $field, array( 'title' => 'No address' ) ) );
		$this->assertNull( $this->types->clean( $field, array( 'url' => 'javascript:alert(1)' ) ) );
		$this->assertNull( $this->types->clean( $field, 'https://example.test' ) );
		$this->assertFalse( $this->types->of( $field )->reports_invalid() );
	}

	public function test_a_stored_link_always_has_all_three_parts(): void {
		$field = self::field( 'link' );

		$this->assertSame( array( 'title' => '', 'url' => 'https://example.test', 'target' => '' ), $this->types->for_client( $field, array( 'url' => 'https://example.test' ) ) );
		$this->assertNull( $this->types->for_client( $field, 'https://example.test' ) );
	}

	public function test_a_page_link_takes_entries_of_its_post_types_and_their_archive_when_allowed(): void {
		$one     = self::field( 'page_link', array( 'postTypes' => array( 'page' ) ) );
		$many    = self::field( 'page_link', array( 'postTypes' => array( 'page' ), 'multiple' => true, 'allowArchives' => true ) );
		$archive = 'https://example.test/pages/';

		$this->assertSame( 5, $this->types->clean( $one, '5' ) );
		$this->assertNull( $this->types->clean( $one, '10' ), 'An attachment is not a page.' );
		$this->assertNull( $this->types->clean( $one, $archive ), 'Archives only when the field allows them.' );
		$this->assertSame( array( 5, 6, $archive ), $this->types->clean( $many, array( '5', 6, '5', $archive, 'https://elsewhere.test/', array( 'nested' ), 0 ) ) );
		$this->assertSame( 'posts', $this->types->of( $one )->references() );
	}

	public function test_a_page_link_keeps_what_it_has_even_when_it_no_longer_fits(): void {
		$field = self::field( 'page_link', array( 'postTypes' => array( 'post' ), 'multiple' => true ) );

		$this->assertSame( array( 99, 'https://old.test/' ), $this->types->clean( $field, array( '99', 'https://old.test/', '98' ), array( '99', 'https://old.test/' ) ) );
	}

	public function test_a_stored_page_link_is_an_id_or_an_address(): void {
		$one  = self::field( 'page_link' );
		$many = self::field( 'page_link', array( 'multiple' => true ) );

		$this->assertSame( 5, $this->types->for_client( $one, array( '5', '6' ) ) );
		$this->assertSame( array( 5, 'https://example.test/pages/' ), $this->types->for_client( $many, array( '5', 'https://example.test/pages/' ) ) );
	}

	public function test_a_user_field_takes_people_with_one_of_its_roles(): void {
		$editors = self::field( 'user', array( 'roles' => array( 'editor' ), 'multiple' => true ) );
		$anyone  = self::field( 'user' );

		$this->assertSame( array( 2 ), $this->types->clean( $editors, array( 2, 3, 4 ) ) );
		$this->assertSame( array( 2, 3 ), $this->types->clean( $editors, array( 2, 3 ), array( 3 ) ), 'Someone already chosen may stay.' );
		$this->assertSame( 3, $this->types->clean( $anyone, '3' ) );
		$this->assertNull( $this->types->clean( $anyone, '4' ) );
		$this->assertSame( 'users', $this->types->of( $anyone )->references() );
	}

	public function test_a_stored_user_is_an_id_or_a_list_of_ids(): void {
		$this->assertSame( 2, $this->types->for_client( self::field( 'user' ), array( '2', '3' ) ) );
		$this->assertSame( array( 2, 3 ), $this->types->for_client( self::field( 'user', array( 'multiple' => true ) ), array( '2', '3' ) ) );
	}

	public function test_a_gallery_takes_images_only_and_leaves_out_deleted_files(): void {
		$gallery = self::field( 'gallery', array( 'max' => '8' ) );

		$this->assertSame( array( 10, 11 ), $this->types->clean( $gallery, array( 10, '11', 12, 99, 10 ) ) );
		$this->assertSame( array( 10, 12 ), $this->types->clean( $gallery, array( 10, 12 ), array( 12 ) ) );
		$this->assertSame( array( 10, 12 ), $this->types->for_client( $gallery, array( '10', '99', '12' ) ) );
		$this->assertNull( $this->types->for_client( $gallery, array( '99' ) ) );
		$this->assertSame( 8, $this->types->of( $gallery )->item_limit( $gallery ) );
	}

	public function test_a_file_field_with_allowed_file_types_takes_only_those(): void {
		$pdf_only = self::field( 'file', array( 'mimeTypes' => ' .pdf, doc' ) );

		$this->assertSame( 12, $this->types->clean( $pdf_only, '12' ) );
		$this->assertNull( $this->types->clean( $pdf_only, '10' ) );
		$this->assertSame( 10, $this->types->clean( self::field( 'file' ), '10' ) );
		$this->assertNull( $this->types->clean( self::field( 'image' ), '12' ), 'A PDF is not an image.' );
	}

	#[DataProvider( 'colours' )]
	public function test_a_colour_is_a_hex_or_rgb_value( mixed $sent, ?string $kept ): void {
		$this->assertSame( $kept, $this->types->clean( self::field( 'color_picker' ), $sent ) );
	}

	public static function colours(): array {
		return array(
			'short hex'    => array( '#fff', '#fff' ),
			'hex with alpha' => array( '#ff000080', '#ff000080' ),
			'rgba'         => array( 'rgba(0, 0, 0, 0.5)', 'rgba(0, 0, 0, 0.5)' ),
			'a name'       => array( 'red', null ),
			'css'          => array( '#fff; background: url(x)', null ),
			'a list'       => array( array( '#fff' ), null ),
		);
	}

	public function test_an_email_address_and_a_web_address_are_cleaned(): void {
		$this->assertSame( 'maria@example.test', $this->types->clean( self::field( 'email' ), 'maria@example.test' ) );
		$this->assertSame( '', $this->types->clean( self::field( 'email' ), 'not an address' ) );
		$this->assertSame( 'https://example.test', $this->types->clean( self::field( 'url' ), '  https://example.test ' ) );
		$this->assertSame( '', $this->types->clean( self::field( 'oembed' ), 'javascript:alert(1)' ) );
	}

	#[DataProvider( 'dates' )]
	public function test_a_date_keeps_the_format_it_is_stored_in( array $settings, string $sent, ?string $kept ): void {
		$this->assertSame( $kept, $this->types->clean( self::field( 'date_picker', $settings ), $sent ) );
	}

	public static function dates(): array {
		return array(
			'the default format'        => array( array(), '20261231', '20261231' ),
			'a day that does not exist' => array( array(), '20260231', null ),
			'a format of its own'       => array( array( 'storageFormat' => 'Y-m-d' ), '2026-12-31', '2026-12-31' ),
			'another format'            => array( array( 'storageFormat' => 'Y-m-d' ), '20261231', null ),
			'an empty format'           => array( array( 'storageFormat' => '' ), '20261231', '20261231' ),
		);
	}

	public function test_a_date_and_time_and_a_time_have_fixed_formats(): void {
		$this->assertSame( '2026-12-31 23:59:00', $this->types->clean( self::field( 'date_time_picker' ), '2026-12-31 23:59:00' ) );
		$this->assertNull( $this->types->clean( self::field( 'date_time_picker' ), '2026-12-31' ) );
		$this->assertSame( '08:30:00', $this->types->clean( self::field( 'time_picker' ), '08:30:00' ) );
	}

	public function test_a_choice_field_that_allows_its_own_values_cleans_them(): void {
		$field = self::field( 'checkbox', array( 'choices' => array( array( 'value' => 'red' ) ), 'allowCustom' => true, 'multiple' => true ) );

		$this->assertSame( array( 'red', 'teal' ), $this->types->clean( $field, array( 'red', '<i>teal</i>' ) ) );
	}

	public function test_only_a_relationship_has_a_maximum_of_posts(): void {
		$relationship = self::field( 'relationship', array( 'max' => '2' ) );
		$post_object  = self::field( 'post_object', array( 'max' => '2' ) );

		$this->assertSame( 2, $this->types->of( $relationship )->item_limit( $relationship ) );
		$this->assertSame( 0, $this->types->of( $post_object )->item_limit( $post_object ) );
	}
}
