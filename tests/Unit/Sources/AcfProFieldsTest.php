<?php

namespace CollectionsDashboard\Tests\Unit\Sources;

use Brain\Monkey\Functions;
use CollectionsDashboard\Sources\AcfSource;
use CollectionsDashboard\Tests\Unit\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass( AcfSource::class )]
final class AcfProFieldsTest extends TestCase {

	private AcfSource $source;

	protected function setUp(): void {
		parent::setUp();
		defined( 'MB_IN_BYTES' ) || define( 'MB_IN_BYTES', 1024 * 1024 );
		Functions\when( 'wp_slash' )->returnArg();
		Functions\when( 'wp_strip_all_tags' )->alias( static fn( $text ) => strip_tags( (string) $text ) );
		Functions\when( 'acf_get_field_type' )->justReturn( true );
		Functions\when( 'get_post_types' )->justReturn( array( 'post' => 'post', 'page' => 'page', 'attachment' => 'attachment' ) );
		$this->source = new AcfSource();
	}

	private static function acf_field( string $type, array $settings = array() ): array {
		return $settings + array(
			'key'   => 'field_' . $type,
			'name'  => $type,
			'label' => ucfirst( $type ),
			'type'  => $type,
		);
	}

	private function describe( string $type, array $settings = array() ): array {
		return $this->source->describe_acf_field( self::acf_field( $type, $settings ) );
	}

	public function test_flexible_content_lists_its_layouts_with_their_sub_fields(): void {
		$field = $this->describe(
			'flexible_content',
			array(
				'button_label' => 'Add block',
				'layouts'      => array(
					'layout_1' => array(
						'name'       => 'quote',
						'label'      => 'Quote',
						'sub_fields' => array(
							self::acf_field( 'text', array( 'key' => 'field_words' ) ),
							self::acf_field( 'message', array( 'key' => 'field_hint' ) ),
							self::acf_field( 'tab', array( 'key' => 'field_tab' ) ),
						),
					),
					'layout_2' => array( 'name' => 'divider', 'label' => 'Divider' ),
				),
			)
		);

		$this->assertSame( 'Add block', $field['buttonLabel'] );
		$this->assertSame( array( 'quote', 'divider' ), array_column( $field['layouts'], 'name' ) );
		$this->assertSame( array( 'field_words' ), array_column( $field['layouts'][0]['subFields'], 'key' ) );
		$this->assertSame( array(), $field['layouts'][1]['subFields'] );
	}

	public function test_a_repeater_has_its_sub_fields_and_the_label_of_its_button(): void {
		$field = $this->describe( 'repeater', array( 'button_label' => 'Add row', 'min' => 1, 'max' => '', 'sub_fields' => array( self::acf_field( 'number', array( 'key' => 'field_count', 'step' => '5', 'append' => 'kg' ) ) ) ) );

		$this->assertSame( 'Add row', $field['buttonLabel'] );
		$this->assertSame( 1, $field['min'] );
		$this->assertArrayNotHasKey( 'max', $field );
		$this->assertSame( array( 'key' => 'field_count', 'step' => '5', 'append' => 'kg' ), array_intersect_key( $field['subFields'][0], array_flip( array( 'key', 'step', 'append' ) ) ) );
	}

	public function test_a_clone_shown_as_a_group_is_a_group(): void {
		$field = $this->describe( 'clone', array( 'display' => 'group', 'sub_fields' => array( self::acf_field( 'text' ) ) ) );

		$this->assertSame( 'group', $field['type'] );
		$this->assertTrue( $field['supported'] );
		$this->assertSame( 'clone', $this->describe( 'clone', array( 'display' => 'seamless', 'sub_fields' => array() ) )['type'] );
	}

	public function test_a_field_without_a_label_is_called_by_its_name_and_instructions_lose_their_html(): void {
		$field = $this->describe( 'text', array( 'label' => '', 'name' => 'subtitle', 'instructions' => '<b>Short</b> please', 'required' => 1 ) );

		$this->assertSame( 'subtitle', $field['label'] );
		$this->assertSame( 'Short please', $field['instructions'] );
		$this->assertTrue( $field['required'] );
	}

	public function test_choices_say_whether_people_may_add_their_own_or_choose_nothing(): void {
		$checkbox = $this->describe( 'checkbox', array( 'choices' => array( 'red' => 'Red', 'Warm' => array( 'orange' => '<i>Orange</i>' ) ), 'default_value' => 'red', 'allow_custom' => 1 ) );
		$select   = $this->describe( 'select', array( 'choices' => array( 'a' => 'A' ), 'allow_null' => 1, 'multiple' => 1 ) );
		$radio    = $this->describe( 'radio', array( 'choices' => array( 'a' => 'A' ), 'other_choice' => 1 ) );

		$this->assertSame( array( array( 'value' => 'red', 'label' => 'Red' ), array( 'value' => 'orange', 'label' => 'Orange' ) ), $checkbox['choices'] );
		$this->assertSame( array( 'red' ), $checkbox['default_value'] );
		$this->assertTrue( $checkbox['allowCustom'] );
		$this->assertTrue( $checkbox['multiple'] );
		$this->assertTrue( $select['allowNothing'] );
		$this->assertFalse( $select['allowCustom'] );
		$this->assertTrue( $select['multiple'] );
		$this->assertTrue( $radio['allowCustom'] );
	}

	public function test_a_taxonomy_field_takes_several_terms_only_as_checkboxes_or_a_multi_select(): void {
		$this->assertTrue( $this->describe( 'taxonomy', array( 'taxonomy' => 'category', 'field_type' => 'checkbox' ) )['multiple'] );
		$this->assertTrue( $this->describe( 'taxonomy', array( 'taxonomy' => 'category', 'field_type' => 'multi_select' ) )['multiple'] );
		$radio = $this->describe( 'taxonomy', array( 'taxonomy' => 'category', 'field_type' => 'radio' ) );
		$this->assertFalse( $radio['multiple'] );
		$this->assertSame( 'category', $radio['taxonomy'] );
	}

	public function test_people_entries_and_links_know_what_they_may_point_to(): void {
		$this->assertSame( array( 'editor' ), $this->describe( 'user', array( 'role' => array( '', 'editor' ) ) )['roles'] );
		$this->assertSame( array( 'page' ), $this->describe( 'post_object', array( 'post_type' => array( 'page' ) ) )['postTypes'] );
		$this->assertSame( array( 'post', 'page' ), $this->describe( 'relationship', array( 'post_type' => '' ) )['postTypes'] );
		$link = $this->describe( 'page_link', array( 'allow_archives' => 1 ) );
		$this->assertTrue( $link['allowArchives'] );
		$this->assertSame( array( 'post', 'page' ), $link['postTypes'] );
		$this->assertTrue( $this->describe( 'gallery' )['multiple'] );
	}

	public function test_files_know_their_types_and_limits(): void {
		$file = $this->describe( 'file', array( 'mime_types' => 'pdf', 'max_size' => '1' ) );

		$this->assertSame( 'pdf', $file['mimeTypes'] );
		$this->assertSame( array( 'maxSize' => MB_IN_BYTES ), $file['limits'] );
		$this->assertSame( '', $this->describe( 'image' )['mimeTypes'] );
	}

	public function test_a_type_without_an_acf_field_type_or_an_app_type_cannot_be_edited(): void {
		Functions\when( 'acf_get_field_type' )->justReturn( false );

		$this->assertFalse( $this->describe( 'text' )['supported'] );
		$this->assertFalse( ( new AcfSource() )->describe_acf_field( self::acf_field( 'star_rating' ) )['supported'] );
	}

	public function test_the_settings_of_a_field_from_a_seamless_clone_come_from_the_clone(): void {
		Functions\when( 'acf_get_field' )->alias(
			static fn( string $key ) => 'field_clone' === $key
				? array( 'key' => 'field_clone', 'sub_fields' => array( array( 'key' => 'field_title', 'required' => 1 ) ) )
				: array( 'key' => $key )
		);

		$this->assertSame( array( 'key' => 'field_title', 'required' => 1 ), AcfSource::settings_of( array( 'key' => 'field_title', 'cloneOf' => 'field_clone' ) ) );
		$this->assertFalse( AcfSource::settings_of( array( 'key' => 'field_gone', 'cloneOf' => 'field_clone' ) ) );
		$this->assertSame( array( 'key' => 'field_plain' ), AcfSource::settings_of( array( 'key' => 'field_plain' ) ) );
	}

	public function test_a_group_and_blocks_are_stored_by_field_key_with_switches_as_numbers(): void {
		$switch = array( 'key' => 'field_on', 'type' => 'true_false' );
		$group  = array( 'key' => 'field_box', 'type' => 'group', 'subFields' => array( $switch ) );
		$blocks = array(
			'key'     => 'field_blocks',
			'type'    => 'flexible_content',
			'layouts' => array(
				array( 'name' => 'toggle', 'subFields' => array( $switch ) ),
				array( 'name' => 'quote', 'subFields' => array( array( 'key' => 'field_words', 'type' => 'text' ) ) ),
			),
		);
		Functions\when( 'acf_get_field' )->alias( static fn( string $key ) => array( 'key' => $key ) );
		Functions\when( 'acf_get_valid_post_id' )->returnArg();
		$stored = array();
		Functions\when( 'acf_update_value' )->alias(
			static function ( $value, $post_id, array $acf_field ) use ( &$stored ): void {
				$stored[ $acf_field['key'] ] = $value;
			}
		);

		$this->source->write( $group, 'options', array( 'field_on' => true ) );
		$this->source->write( $blocks, 'options', array( array( 'acf_fc_layout' => 'toggle', 'field_on' => false ), array( 'acf_fc_layout' => 'quote', 'field_words' => null ), array( 'acf_fc_layout' => 'gone', 'field_on' => true ) ) );
		$this->source->write( $switch, 'options', null );

		$this->assertSame(
			array(
				'field_box'    => array( 'field_on' => 1 ),
				'field_blocks' => array(
					array( 'acf_fc_layout' => 'toggle', 'field_on' => 0 ),
					array( 'acf_fc_layout' => 'quote', 'field_words' => '' ),
					array( 'acf_fc_layout' => 'gone', 'field_on' => true ),
				),
				'field_on'     => '',
			),
			$stored
		);
	}
}
