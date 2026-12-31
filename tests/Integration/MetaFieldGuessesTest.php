<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;

final class MetaFieldGuessesTest extends RestTestCase {

	private const TYPE = 'gadget';

	private array $registered = array();

	public function set_up(): void {
		parent::set_up();
		register_post_type( self::TYPE, array( 'public' => true, 'show_ui' => true, 'label' => 'Gadgets', 'supports' => array( 'title', 'custom-fields' ) ) );
	}

	public function tear_down(): void {
		foreach ( $this->registered as $key ) {
			unregister_post_meta( self::TYPE, $key );
		}
		unregister_post_type( self::TYPE );
		parent::tear_down();
	}

	private function gadget_with( array $meta ): int {
		$id = self::factory()->post->create( array( 'post_type' => self::TYPE ) );
		foreach ( $meta as $key => $value ) {
			add_post_meta( $id, $key, $value );
		}
		return $id;
	}

	private function register( string $key, array $arguments ): void {
		register_post_meta( self::TYPE, $key, $arguments );
		$this->registered[] = $key;
	}

	private function field( string $key ): array {
		$fields = array_column( ( new FieldDetector( new Settings() ) )->fields( self::TYPE ), null, 'id' );
		$this->assertArrayHasKey( 'meta:' . $key, $fields );
		return $fields[ 'meta:' . $key ];
	}

	private function type_of( string $key ): string {
		return $this->field( $key )['type'];
	}

	public function test_the_type_of_a_loose_key_is_guessed_from_its_values(): void {
		$this->gadget_with(
			array(
				'launch_day'   => '2026-12-31',
				'acf_day'      => '20261231',
				'weight'       => '12.5',
				'contact'      => 'shop@example.test',
				'website'      => 'https://example.test/gadget',
				'story'        => "Line one\nLine two",
				'html_note'    => '<p>Hello</p>',
				'nickname'     => 'Gizmo',
				'in_stock'     => '1',
				'settings'     => array( 'a' => 1 ),
				'json_config'  => '{"a":1}',
			)
		);

		$this->assertSame( 'date_picker', $this->type_of( 'launch_day' ) );
		$this->assertSame( 'Y-m-d', $this->field( 'launch_day' )['storageFormat'] );
		$this->assertSame( 'Ymd', $this->field( 'acf_day' )['storageFormat'] );
		$this->assertSame( 'number', $this->type_of( 'weight' ) );
		$this->assertSame( 'email', $this->type_of( 'contact' ) );
		$this->assertSame( 'url', $this->type_of( 'website' ) );
		$this->assertSame( 'textarea', $this->type_of( 'story' ) );
		$this->assertSame( 'textarea', $this->type_of( 'html_note' ) );
		$this->assertSame( 'text', $this->type_of( 'nickname' ) );
		$this->assertSame( 'true_false', $this->type_of( 'in_stock' ) );
		$this->assertSame( 'structured', $this->type_of( 'settings' ) );
		$this->assertSame( 'structured', $this->type_of( 'json_config' ) );
		$this->assertFalse( $this->field( 'settings' )['supported'] );
		$this->assertSame( 'Launch day', $this->field( 'launch_day' )['label'] );
	}

	public function test_a_registered_key_says_its_label_type_choices_default_and_description(): void {
		$this->register( 'size', array( 'type' => 'string', 'single' => true, 'label' => 'Size of the box', 'description' => '<b>Pick one</b>', 'default' => 'm', 'show_in_rest' => array( 'schema' => array( 'enum' => array( 's', 'm', 'l' ) ) ) ) );
		$this->register( 'stock', array( 'type' => 'integer', 'single' => true ) );
		$this->register( 'options', array( 'type' => 'object', 'single' => true ) );
		$this->register( 'wired', array( 'type' => 'boolean', 'single' => true ) );

		$size = $this->field( 'size' );
		$this->assertSame( 'Size of the box', $size['label'] );
		$this->assertSame( 'select', $size['type'] );
		$this->assertSame( array( 's', 'm', 'l' ), array_column( $size['choices'], 'value' ) );
		$this->assertSame( 'm', $size['default_value'] );
		$this->assertSame( 'Pick one', $size['instructions'] );
		$this->assertSame( 'number', $this->type_of( 'stock' ) );
		$this->assertSame( 'structured', $this->type_of( 'options' ) );
		$this->assertSame( 'true_false', $this->type_of( 'wired' ) );
	}

	public function test_a_registered_key_with_several_rows_of_text_is_a_list(): void {
		$this->register( 'colours', array( 'type' => 'string', 'single' => false ) );
		$this->register( 'sizes', array( 'type' => 'number', 'single' => false ) );

		$colours = $this->field( 'colours' );
		$this->assertSame( 'repeater', $colours['type'] );
		$this->assertSame( 'text', $colours['subFields'][0]['type'] );
		$this->assertFalse( $colours['isOrdered'] );
		$this->assertSame( 'number', $this->field( 'sizes' )['subFields'][0]['type'] );
	}

	public function test_several_rows_of_a_key_that_is_not_registered_cannot_be_changed(): void {
		$id = $this->gadget_with( array( 'tag' => 'one' ) );
		add_post_meta( $id, 'tag', 'two' );

		$this->assertSame( 'structured', $this->type_of( 'tag' ) );
	}

	public function test_a_registered_list_of_ids_is_a_relationship_when_a_plugin_says_to_what(): void {
		$this->register( 'related', array( 'type' => 'array', 'single' => true, 'show_in_rest' => array( 'schema' => array( 'items' => array( 'type' => 'integer' ), 'maxItems' => 3 ) ) ) );

		$this->assertSame( 'structured', $this->type_of( 'related' ) );

		add_filter( 'wpcollections_meta_relation', static fn( array $types, string $key ) => 'related' === $key ? array( 'page', 'no_such_type' ) : $types, 10, 2 );
		$related = $this->field( 'related' );
		$this->assertSame( 'relationship', $related['type'] );
		$this->assertSame( array( 'page' ), $related['postTypes'] );
		$this->assertSame( 3, $related['max'] );
	}

	public function test_a_relationship_in_meta_is_saved_as_a_list_of_ids(): void {
		$this->register( 'related', array( 'type' => 'array', 'single' => true, 'show_in_rest' => array( 'schema' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ) ) ) ) );
		add_filter( 'wpcollections_meta_relation', static fn() => array( 'page' ) );
		$this->person( Role::NAME );
		$gadget = $this->gadget_with( array() );
		$page   = self::factory()->post->create( array( 'post_type' => 'page' ) );

		$this->assertSame( 200, $this->call( 'PUT', '/items/entry/' . $gadget, array( 'values' => array( 'meta:related' => array( $page ) ) ) )->get_status() );
		$this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $gadget ) ) ) );

		$this->assertSame( array( $page ), get_post_meta( $gadget, 'related', true ) );
	}

	public function test_the_rows_of_an_acf_repeater_are_left_to_acf(): void {
		acf_add_local_field_group(
			array(
				'key'      => 'group_gadget_steps',
				'title'    => 'Steps',
				'fields'   => array( array( 'key' => 'field_steps', 'name' => 'steps', 'label' => 'Steps', 'type' => 'text' ) ),
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => self::TYPE ) ) ),
			)
		);
		$this->gadget_with(
			array(
				'steps'          => '1',
				'_steps'         => 'field_steps',
				'steps_0_name'   => 'First',
				'_steps_0_name'  => 'field_step_name',
			)
		);

		$ids = array_column( ( new FieldDetector( new Settings() ) )->fields( self::TYPE ), 'id' );

		$this->assertNotContains( 'meta:steps', $ids );
		$this->assertNotContains( 'meta:steps_0_name', $ids );
		$this->assertNotContains( 'meta:_steps_0_name', $ids );
		acf_remove_local_field_group( 'group_gadget_steps' );
	}
}
