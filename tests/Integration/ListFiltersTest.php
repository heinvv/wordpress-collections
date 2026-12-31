<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

final class ListFiltersTest extends RestTestCase {

	private const GROUP = 'group_list_filters';

	private array $posts = array();

	public function set_up(): void {
		parent::set_up();
		acf_add_local_field_group(
			array(
				'key'      => self::GROUP,
				'title'    => 'Details',
				'fields'   => array(
					array( 'key' => 'field_list_mood', 'name' => 'mood', 'label' => 'Mood', 'type' => 'select', 'choices' => array( 'happy' => 'Happy', 'sad' => 'Sad' ) ),
					array( 'key' => 'field_list_featured', 'name' => 'featured', 'label' => 'Featured', 'type' => 'true_false' ),
					array( 'key' => 'field_list_rating', 'name' => 'rating', 'label' => 'Rating', 'type' => 'number' ),
					array( 'key' => 'field_list_motto', 'name' => 'motto', 'label' => 'Motto', 'type' => 'text' ),
				),
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
			)
		);
		$listed = static fn( bool $list ) => array( 'form' => true, 'list' => $list );
		update_option(
			'wpcollections_settings',
			array(
				'collections' => array(
					'post' => array(
						'fields' => array(
							'acf:field_list_mood'     => $listed( true ),
							'acf:field_list_featured' => $listed( true ),
							'acf:field_list_rating'   => $listed( true ),
							'acf:field_list_motto'    => $listed( false ),
							'core:post_date'          => $listed( true ),
						),
					),
				),
			)
		);
		$entries = array(
			'Ten'  => array( 'mood' => 'happy', 'featured' => '1', 'rating' => '10', 'date' => '2026-03-01 10:00:00' ),
			'Nine' => array( 'mood' => 'sad', 'featured' => '0', 'rating' => '9', 'date' => '2026-01-01 10:00:00' ),
			'Two'  => array( 'mood' => 'happy', 'rating' => '2', 'date' => '2026-02-01 10:00:00' ),
			'None' => array( 'date' => '2025-12-01 10:00:00' ),
		);
		foreach ( $entries as $title => $meta ) {
			$this->posts[ $title ] = self::factory()->post->create( array( 'post_title' => $title, 'post_date' => $meta['date'] ) );
			unset( $meta['date'] );
			foreach ( $meta as $key => $value ) {
				update_post_meta( $this->posts[ $title ], $key, $value );
			}
		}
		$this->person( Role::NAME );
	}

	public function tear_down(): void {
		acf_remove_local_field_group( self::GROUP );
		delete_option( 'wpcollections_settings' );
		parent::tear_down();
	}

	private function titles( array $query ): array {
		$request = new \WP_REST_Request( 'GET', self::ROUTES . '/collections/post/entries' );
		$request->set_query_params( $query );
		$response = rest_do_request( $request );
		$this->assertSame( 200, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
		return array_column( $response->get_data()['entries'], 'title' );
	}

	public function test_filtering_by_a_choice(): void {
		$this->assertEqualsCanonicalizing( array( 'Ten', 'Two' ), $this->titles( array( 'filter' => array( 'acf:field_list_mood' => 'happy' ) ) ) );
	}

	public function test_filtering_by_a_switch_that_is_off_includes_entries_where_it_was_never_saved(): void {
		$this->assertSame( array( 'Ten' ), $this->titles( array( 'filter' => array( 'acf:field_list_featured' => '1' ) ) ) );
		$this->assertEqualsCanonicalizing( array( 'Nine', 'Two', 'None' ), $this->titles( array( 'filter' => array( 'acf:field_list_featured' => '0' ) ) ) );
	}

	public function test_filters_that_cannot_apply_are_left_out(): void {
		$all = $this->titles( array() );

		$this->assertCount( 4, $all );
		$this->assertSame( $all, $this->titles( array( 'filter' => array( 'acf:field_list_rating' => '10' ) ) ), 'A number is not a filter.' );
		$this->assertSame( $all, $this->titles( array( 'filter' => array( 'acf:field_list_mood' => '' ) ) ) );
		$this->assertSame( $all, $this->titles( array( 'filter' => array( 'acf:field_list_mood' => array( 'happy' ) ) ) ) );
		$this->assertSame( $all, $this->titles( array( 'filter' => array( 'acf:no_such_field' => 'happy' ) ) ) );
	}

	public function test_sorting_by_a_number_sorts_as_numbers_with_empty_values_kept(): void {
		$this->assertSame( array( 'None', 'Two', 'Nine', 'Ten' ), $this->titles( array( 'sort' => 'acf:field_list_rating', 'direction' => 'asc' ) ) );
		$this->assertSame( array( 'Ten', 'Nine', 'Two', 'None' ), $this->titles( array( 'sort' => 'acf:field_list_rating' ) ) );
	}

	public function test_sorting_by_a_choice_sorts_by_its_value_then_by_title(): void {
		$this->assertSame( array( 'None', 'Ten', 'Two', 'Nine' ), $this->titles( array( 'sort' => 'acf:field_list_mood', 'direction' => 'asc' ) ) );
	}

	public function test_sorting_by_a_column_of_the_post(): void {
		$this->assertSame( array( 'None', 'Nine', 'Two', 'Ten' ), $this->titles( array( 'sort' => 'core:post_date', 'direction' => 'asc' ) ) );
	}

	public function test_a_field_that_is_not_a_column_does_not_sort(): void {
		$this->assertSame( $this->titles( array() ), $this->titles( array( 'sort' => 'acf:field_list_motto' ) ) );
	}

	public function test_someone_who_may_not_edit_the_entries_of_others_does_not_see_their_drafts(): void {
		$mine = $this->person( 'author' );
		wp_get_current_user()->add_cap( Role::ACCESS );
		self::factory()->post->create( array( 'post_title' => 'My draft', 'post_status' => 'draft', 'post_author' => $mine ) );
		self::factory()->post->create( array( 'post_title' => 'Their draft', 'post_status' => 'draft', 'post_author' => self::factory()->user->create() ) );

		$titles = $this->titles( array() );

		$this->assertContains( 'My draft', $titles );
		$this->assertNotContains( 'Their draft', $titles );
	}

	public function test_a_page_number_below_one_is_the_first_page(): void {
		$this->assertSame( $this->titles( array() ), $this->titles( array( 'page' => '-3' ) ) );
	}
}
