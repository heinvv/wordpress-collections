<?php

namespace WordPressCollections\Tests\Integration;

/**
 * Custom post types become collections by themselves. Those with pages on the website
 * start on; internal ones (orders, form entries, logs) start off until an admin turns them on.
 */
final class CustomPostTypesTest extends RestTestCase {

	public function set_up(): void {
		parent::set_up();
		register_post_type(
			'book',
			array(
				'label'   => 'Books',
				'public'  => true,
				'show_ui' => true,
			)
		);
		register_post_type(
			'ticket',
			array(
				'label'   => 'Tickets',
				'public'  => false,
				'show_ui' => true,
			)
		);
		register_post_type(
			'hidden_log',
			array(
				'label'   => 'Logs',
				'public'  => false,
				'show_ui' => false,
			)
		);
	}

	public function tear_down(): void {
		unregister_post_type( 'book' );
		unregister_post_type( 'ticket' );
		unregister_post_type( 'hidden_log' );
		parent::tear_down();
	}

	private function collection_names( string $route ): array {
		return array_column( $this->call( 'GET', $route )->get_data()['collections'], 'enabled', 'name' );
	}

	public function test_public_post_types_are_on_and_internal_ones_wait_in_setup(): void {
		$this->person( 'administrator' );

		$this->assertArrayHasKey( 'book', $this->collection_names( '/start' ) );
		$this->assertArrayNotHasKey( 'ticket', $this->collection_names( '/start' ) );

		$setup = $this->collection_names( '/setup' );
		$this->assertTrue( $setup['book'] );
		$this->assertFalse( $setup['ticket'] );
		$this->assertArrayNotHasKey( 'hidden_log', $setup, 'Post types without an admin screen never show up.' );
		$this->assertFalse( $this->call( 'GET', '/setup/ticket' )->get_data()['enabled'] );
	}

	public function test_an_admin_can_turn_an_internal_post_type_on(): void {
		$this->person( 'administrator' );

		$response = $this->call( 'PUT', '/setup/ticket', array( 'enabled' => true, 'fields' => array() ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertArrayHasKey( 'ticket', $this->collection_names( '/start' ) );
	}

	public function test_a_site_can_change_the_default_with_a_filter(): void {
		$this->person( 'administrator' );
		add_filter( 'wpcollections_enabled_by_default', static fn( bool $on, \WP_Post_Type $type ) => 'book' === $type->name ? false : $on, 10, 2 );

		$this->assertArrayNotHasKey( 'book', $this->collection_names( '/start' ) );
	}

	public function test_a_data_manager_cannot_open_an_internal_post_type(): void {
		$this->person( \WordPressCollections\Role::NAME );
		$ticket = self::factory()->post->create( array( 'post_type' => 'ticket' ) );

		$this->assertSame( 404, $this->call( 'GET', '/collections/ticket/entries' )->get_status() );
		$this->assertNotSame( 200, $this->call( 'GET', '/items/entry/' . $ticket )->get_status() );
	}
}
