<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

/** Searching, filtering and sorting a collection. */
final class ListTest extends RestTestCase {

	/** @var array<string, int> */
	private array $posts = array();
	private int $category;

	public function set_up(): void {
		parent::set_up();
		$this->category = self::factory()->category->create( array( 'name' => 'News' ) );
		foreach ( array( 'Banana' => 'publish', 'Apple' => 'draft', 'Cherry' => 'private' ) as $title => $status ) {
			$this->posts[ $title ] = self::factory()->post->create(
				array(
					'post_title'  => $title,
					'post_status' => $status,
				)
			);
		}
		wp_set_post_categories( $this->posts['Cherry'], array( $this->category ) );
		$this->person( Role::NAME );
	}

	/** @return string[] */
	private function titles( array $query ): array {
		$request = new \WP_REST_Request( 'GET', self::ROUTES . '/collections/post/entries' );
		$request->set_query_params( $query );
		$response = rest_do_request( $request );
		$this->assertSame( 200, $response->get_status() );
		return array_column( $response->get_data()['entries'], 'title' );
	}

	public function test_sorting_by_title(): void {
		$this->assertSame( array( 'Apple', 'Banana', 'Private: Cherry' ), $this->titles( array( 'sort' => 'title', 'direction' => 'asc' ) ) );
		$this->assertSame( array( 'Private: Cherry', 'Banana', 'Apple' ), $this->titles( array( 'sort' => 'title' ) ) );
	}

	public function test_an_entry_with_a_newer_waiting_change_comes_first(): void {
		$this->call( 'PUT', '/items/entry/' . $this->posts['Banana'], array( 'values' => array( 'core:post_title' => 'Blueberry' ) ) );
		update_post_meta( $this->posts['Banana'], '_wpcollections_staged_at', gmdate( 'Y-m-d H:i:s', time() + HOUR_IN_SECONDS ) );

		$this->assertSame( 'Blueberry', $this->titles( array() )[0] );
		$this->assertSame( array( 'Blueberry' ), $this->titles( array( 'state' => 'changed' ) ) );
	}

	public function test_visible_and_hidden(): void {
		$this->assertSame( array( 'Banana', 'Private: Cherry' ), $this->titles( array( 'state' => 'visible', 'sort' => 'title', 'direction' => 'asc' ) ) );
		$this->assertSame( array( 'Apple' ), $this->titles( array( 'state' => 'hidden' ) ) );
	}

	public function test_searching_and_filtering_by_term(): void {
		$this->assertSame( array( 'Apple' ), $this->titles( array( 'search' => 'appl' ) ) );

		$filters = $this->call( 'GET', '/collections/post' )->get_data()['filters'];
		$field   = array_values( array_filter( $filters, static fn( array $filter ) => str_contains( $filter['id'], 'category' ) ) )[0]['id'];
		$this->assertSame( array( 'Private: Cherry' ), $this->titles( array( 'filter' => array( $field => (string) $this->category ) ) ) );
	}
}
