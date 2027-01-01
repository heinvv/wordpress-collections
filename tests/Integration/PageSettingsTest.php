<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;

final class PageSettingsTest extends RestTestCase {

	private int $page;

	public function set_up(): void {
		parent::set_up();
		$this->page = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_title'  => 'About',
				'post_status' => 'publish',
			)
		);
		$this->person( Role::NAME );
	}

	private function save_and_publish( int $post_id, array $values ): array {
		$saved = $this->call( 'PUT', '/items/entry/' . $post_id, array( 'values' => $values ) );
		$this->assertSame( 200, $saved->get_status(), (string) wp_json_encode( $saved->get_data() ) );
		return $this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $post_id ) ) ) )->get_data()[0];
	}

	private function get( string $route, array $query ): \WP_REST_Response {
		$request = new \WP_REST_Request( 'GET', self::ROUTES . $route );
		$request->set_query_params( $query );
		return rest_do_request( $request );
	}

	private function fields( int $post_id ): array {
		return array_column( $this->call( 'GET', '/items/entry/' . $post_id )->get_data()['fields'], null, 'id' );
	}

	private static function turn_on_fields( string $collection, string ...$field_ids ): void {
		( new Settings() )->save_collection( $collection, true, array_fill_keys( $field_ids, array( 'form' => true ) ) );
	}

	public function test_a_page_can_get_a_parent(): void {
		$parent = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'publish' ) );

		$this->assertSame( 'published', $this->save_and_publish( $this->page, array( 'core:post_parent' => $parent ) )['status'] );

		$this->assertSame( $parent, get_post( $this->page )->post_parent );
		$this->assertSame( $parent, ( (array) $this->call( 'GET', '/items/entry/' . $this->page )->get_data()['values'] )['core:post_parent'] );

		$this->save_and_publish( $this->page, array( 'core:post_parent' => null ) );
		$this->assertSame( 0, get_post( $this->page )->post_parent );
	}

	public function test_a_page_cannot_sit_below_itself_or_its_children(): void {
		$child = self::factory()->post->create( array( 'post_type' => 'page', 'post_parent' => $this->page ) );

		$this->assertEqualsCanonicalizing( array( $this->page, $child ), $this->fields( $this->page )['core:post_parent']['excluded'] );

		$this->call( 'PUT', '/items/entry/' . $this->page, array( 'values' => array( 'core:post_parent' => $child ) ) );
		$this->assertSame( array(), $this->call( 'GET', '/changes' )->get_data(), 'A child is not a parent to choose.' );
	}

	public function test_the_parent_choices_come_from_the_same_collection(): void {
		self::factory()->post->create( array( 'post_title' => 'A blog post' ) );
		self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Contact' ) );

		$choices = $this->get( '/choices', array( 'field' => 'core:post_parent:page' ) )->get_data();

		$this->assertContains( 'Contact', array_column( $choices, 'label' ) );
		$this->assertNotContains( 'A blog post', array_column( $choices, 'label' ) );
	}

	public function test_a_date_in_the_future_schedules_the_entry(): void {
		$date = gmdate( 'Y-m-d H:i:00', strtotime( '+3 days' ) );

		$this->save_and_publish( $this->page, array( 'core:post_date' => $date ) );

		$this->assertSame( 'future', get_post_status( $this->page ) );
		$this->assertSame( $date, get_post( $this->page )->post_date );
		$detail = $this->call( 'GET', '/items/entry/' . $this->page )->get_data();
		$this->assertSame( 'future', $detail['status'] );
		$this->assertSame( 'publish', ( (array) $detail['values'] )['core:post_status'], 'Scheduled is visible, from its date.' );
	}

	public function test_a_new_entry_can_be_scheduled_right_away(): void {
		$date = gmdate( 'Y-m-d H:i:00', strtotime( '+1 week' ) );
		$id   = $this->call( 'POST', '/collections/page/entries', array( 'values' => array( 'core:post_title' => 'Launch', 'core:post_date' => $date ) ) )->get_data()['id'];

		$this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $id ) ) ) );

		$this->assertSame( 'future', get_post_status( $id ) );
	}

	public function test_a_draft_without_a_date_goes_live_when_it_is_published(): void {
		$draft = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'draft' ) );
		$this->assertNull( ( (array) $this->call( 'GET', '/items/entry/' . $draft )->get_data()['values'] )['core:post_date'] );

		$this->save_and_publish( $draft, array( 'core:post_status' => 'publish' ) );

		$this->assertSame( 'publish', get_post_status( $draft ) );
	}

	public function test_a_private_entry_stays_private_and_says_so(): void {
		wp_update_post( array( 'ID' => $this->page, 'post_status' => 'private' ) );
		$detail = $this->call( 'GET', '/items/entry/' . $this->page )->get_data();
		$this->assertSame( 'private', ( (array) $detail['values'] )['core:post_status'] );
		$this->assertSame( 'private', $detail['status'] );

		$this->save_and_publish( $this->page, array( 'core:post_title' => 'About us' ) );

		$this->assertSame( 'private', get_post_status( $this->page ) );
	}

	public function test_order_slug_and_comments_can_be_changed_once_shown(): void {
		self::turn_on_fields( 'page', 'core:menu_order', 'core:post_name', 'core:comment_status' );

		$this->save_and_publish(
			$this->page,
			array(
				'core:menu_order'     => 4,
				'core:post_name'      => 'about-us',
				'core:comment_status' => false,
			)
		);

		$page = get_post( $this->page );
		$this->assertSame( 4, $page->menu_order );
		$this->assertSame( 'about-us', $page->post_name );
		$this->assertSame( 'closed', $page->comment_status );
	}

	public function test_fields_that_are_off_by_default_are_not_in_the_form(): void {
		$fields = $this->fields( $this->page );

		$this->assertArrayHasKey( 'core:post_parent', $fields );
		$this->assertArrayHasKey( 'core:post_date', $fields );
		$this->assertArrayNotHasKey( 'core:post_name', $fields );
		$this->assertArrayNotHasKey( 'core:menu_order', $fields );
	}

	public function test_a_post_can_be_made_sticky(): void {
		$post = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		self::turn_on_fields( 'post', 'core:sticky' );

		$this->save_and_publish( $post, array( 'core:sticky' => true ) );
		$this->assertTrue( is_sticky( $post ) );

		$this->save_and_publish( $post, array( 'core:sticky' => false ) );
		$this->assertFalse( is_sticky( $post ) );
	}

	public function test_a_list_can_be_sorted_by_publish_date(): void {
		$older = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'Older', 'post_date' => '2020-01-01 10:00:00' ) );
		( new Settings() )->save_collection( 'page', true, array( 'core:post_date' => array( 'form' => true, 'list' => true ) ) );

		$entries = $this->get( '/collections/page/entries', array( 'sort' => 'core:post_date', 'direction' => 'asc' ) )->get_data()['entries'];

		$this->assertSame( $older, $entries[0]['id'] );
	}

	public function test_the_author_can_be_changed_once_shown(): void {
		$writer = self::factory()->user->create( array( 'role' => 'editor' ) );
		self::turn_on_fields( 'page', 'core:post_author' );

		$this->save_and_publish( $this->page, array( 'core:post_author' => $writer ) );

		$this->assertSame( $writer, (int) get_post( $this->page )->post_author );
		$this->assertSame( $writer, ( (array) $this->call( 'GET', '/items/entry/' . $this->page )->get_data()['values'] )['core:post_author'] );
	}

	public function test_the_author_choices_are_people_who_can_write(): void {
		self::factory()->user->create( array( 'role' => 'author', 'display_name' => 'Ada Writer' ) );
		self::factory()->user->create( array( 'role' => 'subscriber', 'display_name' => 'Sam Reader' ) );
		self::turn_on_fields( 'post', 'core:post_author' );

		$labels = array_column( $this->get( '/choices', array( 'field' => 'core:post_author:post' ) )->get_data(), 'label' );

		$this->assertContains( 'Ada Writer', $labels );
		$this->assertNotContains( 'Sam Reader', $labels );
	}

	public function test_only_people_who_may_change_everyones_entries_choose_the_author(): void {
		self::turn_on_fields( 'post', 'core:post_author' );
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		$author = $this->person( 'author' );
		$post   = self::factory()->post->create( array( 'post_author' => $author, 'post_status' => 'draft' ) );

		$this->assertNotEmpty( $this->fields( $post )['core:post_author']['notice'] );

		$this->call( 'PUT', '/items/entry/' . $post, array( 'values' => array( 'core:post_author' => $editor ) ) );
		$this->assertSame( array(), $this->call( 'GET', '/changes' )->get_data(), 'The author is not a change this person can make.' );
		$this->assertSame( $author, (int) get_post( $post )->post_author );
	}

	public function test_people_who_cannot_write_pages_are_not_their_author(): void {
		$author_of_posts_only = self::factory()->user->create( array( 'role' => 'author' ) );
		self::turn_on_fields( 'page', 'core:post_author' );

		$saved = $this->call( 'PUT', '/items/entry/' . $this->page, array( 'values' => array( 'core:post_author' => $author_of_posts_only ) ) );

		$this->assertSame( 422, $saved->get_status() );
	}

	public function test_a_new_entry_without_an_author_is_written_by_whoever_made_it(): void {
		$me = get_current_user_id();
		self::turn_on_fields( 'post', 'core:post_author' );

		$id = $this->call( 'POST', '/collections/post/entries', array( 'values' => array( 'core:post_title' => 'Hello', 'core:post_author' => null ) ) )->get_data()['id'];
		$this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $id ) ) ) );

		$this->assertSame( $me, (int) get_post( $id )->post_author );
	}
}
