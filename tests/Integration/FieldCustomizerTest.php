<?php

namespace WordPressCollections\Tests\Integration;

use WordPressCollections\FieldCustomizer;
use WordPressCollections\Role;

/**
 * Sites change chosen fields of the form with wpcollections_customize_field().
 */
final class FieldCustomizerTest extends RestTestCase {

	private int $post;

	public function set_up(): void {
		parent::set_up();
		FieldCustomizer::reset();
		$this->post = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		update_post_meta( $this->post, 'price', '12' );
		update_post_meta( $this->post, 'price_note', 'per kilo' );
		update_post_meta( $this->post, 'internal_code', 'X1' );
		$this->person( Role::NAME );
	}

	public function tear_down(): void {
		FieldCustomizer::reset();
		parent::tear_down();
	}

	private function fields(): array {
		return $this->call( 'GET', '/items/entry/' . $this->post )->get_data()['fields'];
	}

	private function by_id(): array {
		return array_column( $this->fields(), null, 'id' );
	}

	public function test_fields_are_picked_by_collection_and_name(): void {
		wpcollections_customize_field( array( 'collection' => 'post', 'name' => 'price' ), array( 'label' => 'Price per kilo', 'width' => 'half', 'placement' => 'aside', 'section' => 'Shop', 'control' => 'Money' ) );
		wpcollections_customize_field( array( 'collection' => 'page', 'name' => 'price_note' ), array( 'label' => 'Not for posts' ) );

		$fields = $this->by_id();
		$this->assertSame( 'Price per kilo', $fields['meta:price']['label'] );
		$this->assertSame( 'half', $fields['meta:price']['width'] );
		$this->assertSame( 'aside', $fields['meta:price']['placement'] );
		$this->assertSame( 'Shop', $fields['meta:price']['section'] );
		$this->assertSame( 'money', $fields['meta:price']['control'] );
		$this->assertNotSame( 'Not for posts', $fields['meta:price_note']['label'] );
	}

	public function test_wildcards_and_lists_match_several_fields(): void {
		wpcollections_customize_field( array( 'name' => 'price*' ), array( 'width' => 'third' ) );
		wpcollections_customize_field( array( 'id' => array( 'core:post_excerpt', 'core:post_content' ) ), array( 'width' => 'full' ) );

		$fields = $this->by_id();
		$this->assertSame( 'third', $fields['meta:price']['width'] );
		$this->assertSame( 'third', $fields['meta:price_note']['width'] );
		$this->assertArrayNotHasKey( 'width', $fields['meta:internal_code'] );
		$this->assertSame( 'full', $fields['core:post_excerpt']['width'] );
	}

	public function test_unknown_values_are_ignored(): void {
		wpcollections_customize_field( array( 'name' => 'price' ), array( 'width' => 'huge', 'placement' => 'footer' ) );

		$fields = $this->by_id();
		$this->assertArrayNotHasKey( 'width', $fields['meta:price'] );
		$this->assertArrayNotHasKey( 'placement', $fields['meta:price'] );
	}

	public function test_a_field_moves_next_to_another(): void {
		wpcollections_customize_field( array( 'name' => 'internal_code' ), array( 'after' => 'core:post_title' ) );
		wpcollections_customize_field( array( 'name' => 'price_note' ), array( 'before' => 'core:post_title' ) );

		$ids = array_column( $this->fields(), 'id' );
		$this->assertSame( array( 'meta:price_note', 'core:post_title', 'meta:internal_code' ), array_slice( $ids, 0, 3 ) );
	}

	public function test_read_only_fields_cannot_be_saved(): void {
		wpcollections_customize_field( array( 'name' => 'price' ), array( 'read_only' => 'Prices come from the shop system.' ) );

		$this->assertSame( 'Prices come from the shop system.', $this->by_id()['meta:price']['notice'] );
		$this->call( 'PUT', '/items/entry/' . $this->post, array( 'values' => array( 'meta:price' => '99' ) ) );
		$this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $this->post ) ) ) );
		$this->assertSame( '12', get_post_meta( $this->post, 'price', true ) );
	}

	public function test_hidden_fields_leave_the_app_but_the_title_stays(): void {
		wpcollections_customize_field( array( 'name' => array( 'internal_code', 'post_title' ) ), array( 'hidden' => true ) );

		$fields = $this->by_id();
		$this->assertArrayNotHasKey( 'meta:internal_code', $fields );
		$this->assertArrayHasKey( 'core:post_title', $fields );
		$this->call( 'PUT', '/items/entry/' . $this->post, array( 'values' => array( 'meta:internal_code' => 'Y2' ) ) );
		$this->assertSame( array(), $this->call( 'GET', '/changes' )->get_data() );
	}
}
