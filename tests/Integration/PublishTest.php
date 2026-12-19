<?php

namespace WordPressCollections\Tests\Integration;

use WordPressCollections\Role;

/**
 * "Nothing goes live by accident": saving keeps a change aside until it is published.
 */
final class PublishTest extends RestTestCase {

	private int $post;

	public function set_up(): void {
		parent::set_up();
		$this->post = self::factory()->post->create( array( 'post_title' => 'Live title', 'post_status' => 'publish' ) );
		$this->person( Role::NAME );
	}

	private function save_title( string $title ): void {
		$response = $this->call( 'PUT', '/items/entry/' . $this->post, array( 'values' => array( 'core:post_title' => $title ) ) );
		$this->assertSame( 200, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
	}

	public function test_saving_does_not_change_the_website(): void {
		$this->save_title( 'Saved title' );

		$this->assertSame( 'Live title', get_post( $this->post )->post_title );
		$this->assertCount( 1, $this->call( 'GET', '/changes' )->get_data() );
		$this->assertSame( 1, $this->call( 'GET', '/start' )->get_data()['waiting'] );
	}

	public function test_publishing_puts_the_change_on_the_website(): void {
		$this->save_title( 'Published title' );

		$response = $this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $this->post ) ) ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( 'Published title', get_post( $this->post )->post_title );
		$this->assertSame( 0, $this->call( 'GET', '/start' )->get_data()['waiting'] );
	}

	public function test_discarding_keeps_the_website_as_it_was(): void {
		$this->save_title( 'Discarded title' );

		$this->call( 'DELETE', '/changes/entry/' . $this->post );

		$this->assertSame( 'Live title', get_post( $this->post )->post_title );
		$this->assertSame( array(), $this->call( 'GET', '/changes' )->get_data() );
	}
}
