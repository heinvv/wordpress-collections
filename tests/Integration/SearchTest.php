<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;
use WP_REST_Request;

final class SearchTest extends RestTestCase {

	private function found( string $words ): array {
		$request = new WP_REST_Request( 'GET', self::ROUTES . '/search' );
		$request->set_query_params( array( 'words' => $words ) );
		return rest_do_request( $request )->get_data()['entries'];
	}

	private function entry( string $title, string $post_type = 'post', string $status = 'publish', int $author = 0 ): int {
		return self::factory()->post->create(
			array(
				'post_title'  => $title,
				'post_type'   => $post_type,
				'post_status' => $status,
				'post_author' => $author,
			)
		);
	}

	public function test_it_finds_entries_in_every_collection(): void {
		$this->person( 'administrator' );
		$post = $this->entry( 'Harbour festival' );
		$page = $this->entry( 'Harbour opening hours', 'page' );
		$this->entry( 'Something else' );

		$found = $this->found( 'harbour' );

		$this->assertEqualsCanonicalizing(
			array(
				array( 'id' => $post, 'collection' => 'post', 'title' => 'Harbour festival', 'state' => 'unchanged' ),
				array( 'id' => $page, 'collection' => 'page', 'title' => 'Harbour opening hours', 'state' => 'unchanged' ),
			),
			$found
		);
	}

	public function test_it_shows_at_most_five_from_one_collection(): void {
		$this->person( 'administrator' );
		foreach ( range( 1, 7 ) as $number ) {
			$this->entry( 'Concert ' . $number );
		}

		$this->assertCount( 5, $this->found( 'concert' ) );
	}

	public function test_it_looks_at_titles_only(): void {
		$this->person( 'administrator' );
		self::factory()->post->create(
			array(
				'post_title'   => 'Opening hours',
				'post_content' => 'Harbour',
			)
		);

		$this->assertSame( array(), $this->found( 'harbour' ) );
	}

	public function test_it_needs_two_letters(): void {
		$this->person( 'administrator' );
		$this->entry( 'A' );

		$this->assertSame( array(), $this->found( 'a' ) );
	}

	public function test_it_leaves_out_the_drafts_of_others_that_a_contributor_may_not_read(): void {
		$someone_else = self::factory()->user->create( array( 'role' => 'editor' ) );
		$me           = self::factory()->user->create( array( 'role' => 'contributor' ) );
		get_user_by( 'id', $me )->add_cap( Role::ACCESS );
		wp_set_current_user( $me );
		$mine = $this->entry( 'Lantern draft', 'post', 'draft', $me );
		$this->entry( 'Lantern secret', 'post', 'draft', $someone_else );

		$this->assertSame( array( $mine ), array_column( $this->found( 'lantern' ), 'id' ) );
	}

	public function test_people_without_access_find_nothing(): void {
		$this->person( 'subscriber' );
		$request = new WP_REST_Request( 'GET', self::ROUTES . '/search' );
		$request->set_query_params( array( 'words' => 'harbour' ) );

		$this->assertContains( rest_do_request( $request )->get_status(), array( 401, 403 ) );
	}
}
