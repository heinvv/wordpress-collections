<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\Settings;
use CollectionsDashboard\SetupAdmin;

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

	private function setup_page(): SetupAdmin {
		$settings = new Settings();
		return new SetupAdmin( $settings, new FieldDetector( $settings ) );
	}

	public function test_setup_saves_which_fields_are_in_the_form_and_always_keeps_the_title(): void {
		$this->person( 'administrator' );
		$ids   = array_column( ( new FieldDetector( new Settings() ) )->fields( 'book' ), 'id' );
		$other = current( array_diff( $ids, array( 'core:post_title' ) ) );

		$this->setup_page()->save(
			array(
				'do'         => 'collection',
				'collection' => 'book',
				'enabled'    => '1',
				'fields'     => array( $other => array( 'form' => '1' ) ),
			)
		);

		$fields = array_column( ( new FieldDetector( new Settings() ) )->fields( 'book' ), null, 'id' );
		$this->assertTrue( $fields['core:post_title']['inForm'] );
		$this->assertTrue( $fields[ $other ]['inForm'] );
		$this->setup_page()->save( array( 'do' => 'collection', 'collection' => 'book', 'enabled' => '1' ) );
		$fields = array_column( ( new FieldDetector( new Settings() ) )->fields( 'book' ), null, 'id' );
		$this->assertTrue( $fields['core:post_title']['inForm'], 'The title stays in the form.' );
		$this->assertFalse( $fields[ $other ]['inForm'] );
		$this->assertSame( 'error', $this->setup_page()->save( array( 'do' => 'collection', 'collection' => 'not_a_type' ) )[0] );
	}

	private function collection_names( string $route ): array {
		return array_column( $this->call( 'GET', $route )->get_data()['collections'], 'enabled', 'name' );
	}

	public function test_public_post_types_are_on_and_internal_ones_wait_in_setup(): void {
		$this->person( 'administrator' );

		$this->assertArrayHasKey( 'book', $this->collection_names( '/start' ) );
		$this->assertArrayNotHasKey( 'ticket', $this->collection_names( '/start' ) );

		$setup = $this->setup_page()->switches();
		$this->assertTrue( $setup['book'] );
		$this->assertFalse( $setup['ticket'] );
		$this->assertArrayNotHasKey( 'hidden_log', $setup, 'Post types without an admin screen never show up.' );
	}

	public function test_an_admin_can_turn_an_internal_post_type_on(): void {
		$this->person( 'administrator' );

		$notice = $this->setup_page()->save( array( 'do' => 'collection', 'collection' => 'ticket', 'enabled' => '1' ) );

		$this->assertSame( 'success', $notice[0] );
		$this->assertArrayHasKey( 'ticket', $this->collection_names( '/start' ) );
	}

	public function test_a_site_can_change_the_default_with_a_filter(): void {
		$this->person( 'administrator' );
		add_filter( 'wpcollections_enabled_by_default', static fn( bool $on, \WP_Post_Type $type ) => 'book' === $type->name ? false : $on, 10, 2 );

		$this->assertArrayNotHasKey( 'book', $this->collection_names( '/start' ) );
	}

	public function test_a_data_manager_cannot_open_an_internal_post_type(): void {
		$this->person( \CollectionsDashboard\Role::NAME );
		$ticket = self::factory()->post->create( array( 'post_type' => 'ticket' ) );

		$this->assertSame( 404, $this->call( 'GET', '/collections/ticket/entries' )->get_status() );
		$this->assertNotSame( 200, $this->call( 'GET', '/items/entry/' . $ticket )->get_status() );
	}
}
