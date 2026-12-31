<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

final class PickerChoicesTest extends RestTestCase {

	private const GROUP = 'group_pickers';

	public function set_up(): void {
		parent::set_up();
		acf_add_local_field_group(
			array(
				'key'      => self::GROUP,
				'title'    => 'Pickers',
				'fields'   => array(
					array( 'key' => 'field_pick_author', 'name' => 'pick_author', 'label' => 'Author', 'type' => 'user', 'role' => array( 'editor' ) ),
					array( 'key' => 'field_pick_page', 'name' => 'pick_page', 'label' => 'Page', 'type' => 'post_object', 'post_type' => array( 'page' ) ),
					array( 'key' => 'field_pick_tag', 'name' => 'pick_tag', 'label' => 'Tag', 'type' => 'taxonomy', 'taxonomy' => 'post_tag' ),
					array( 'key' => 'field_pick_note', 'name' => 'pick_note', 'label' => 'Note', 'type' => 'text' ),
					array(
						'key'        => 'field_pick_box',
						'name'       => 'pick_box',
						'label'      => 'Box',
						'type'       => 'group',
						'sub_fields' => array(
							array( 'key' => 'field_pick_inner_page', 'name' => 'inner_page', 'label' => 'Inner page', 'type' => 'page_link', 'post_type' => array( 'page' ) ),
						),
					),
				),
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
			)
		);
		update_option( 'wpcollections_settings', array( 'collections' => array(), 'test' => $this->name() ) );
		$this->person( Role::NAME );
	}

	public function tear_down(): void {
		acf_remove_local_field_group( self::GROUP );
		delete_option( 'wpcollections_settings' );
		parent::tear_down();
	}

	private function choices( string $field, string $search = '' ): \WP_REST_Response {
		$request = new \WP_REST_Request( 'GET', self::ROUTES . '/choices' );
		$request->set_query_params( array( 'field' => $field, 'search' => $search ) );
		return rest_do_request( $request );
	}

	private function labels( string $field, string $search = '' ): array {
		return array_column( $this->choices( $field, $search )->get_data(), 'label' );
	}

	public function test_a_user_field_offers_people_with_its_roles_found_by_name(): void {
		self::factory()->user->create( array( 'role' => 'editor', 'display_name' => 'Edna Editor' ) );
		self::factory()->user->create( array( 'role' => 'editor', 'display_name' => 'Ed Other' ) );
		self::factory()->user->create( array( 'role' => 'subscriber', 'display_name' => 'Edgar Subscriber' ) );

		$this->assertSame( array( 'Ed Other', 'Edna Editor' ), $this->labels( 'field_pick_author', 'Ed' ) );
		$this->assertSame( array( 'Edna Editor' ), $this->labels( 'field_pick_author', 'Edna' ) );
		$this->assertSame( '', $this->choices( 'field_pick_author', 'Edna' )->get_data()[0]['hint'] );
	}

	public function test_a_post_field_offers_entries_of_its_post_types_by_title_or_by_search(): void {
		self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Zebra crossing' ) );
		self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'About us', 'post_status' => 'draft' ) );
		self::factory()->post->create( array( 'post_type' => 'post', 'post_title' => 'A post about zebras' ) );

		$this->assertSame( array( 'About us', 'Zebra crossing' ), $this->labels( 'field_pick_page' ) );
		$this->assertSame( array( 'Zebra crossing' ), $this->labels( 'field_pick_page', 'zebra' ) );
		$this->assertSame( 'Page', $this->choices( 'field_pick_page', 'zebra' )->get_data()[0]['hint'] );
	}

	public function test_a_field_inside_a_group_is_found_too(): void {
		self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Inside' ) );

		$this->assertSame( array( 'Inside' ), $this->labels( 'field_pick_inner_page' ) );
	}

	public function test_a_terms_field_offers_terms_with_their_parent_as_a_hint(): void {
		$parent = self::factory()->category->create( array( 'name' => 'Food & Drink' ) );
		self::factory()->category->create( array( 'name' => 'Coffee', 'parent' => $parent ) );
		self::factory()->tag->create( array( 'name' => 'Coffee beans' ) );

		$coffee = array_column( $this->choices( 'taxonomy:category', 'Coffee' )->get_data(), null, 'label' );

		$this->assertSame( array( 'Coffee' ), array_keys( $coffee ) );
		$this->assertSame( 'Food & Drink', $coffee['Coffee']['hint'] );
		$this->assertSame( array( 'Coffee beans' ), $this->labels( 'field_pick_tag', 'Coffee' ) );
	}

	public function test_other_fields_and_fields_not_in_any_form_have_no_choices(): void {
		$this->assertSame( 404, $this->choices( 'field_pick_note' )->get_status() );
		$this->assertSame( 404, $this->choices( 'field_nowhere' )->get_status() );

		update_option( 'wpcollections_settings', array( 'collections' => array( 'post' => array( 'enabled' => false ) ) ) );
		$this->assertSame( 404, $this->choices( 'field_pick_author' )->get_status() );
	}
}
