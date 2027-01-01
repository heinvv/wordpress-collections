<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Entries;
use CollectionsDashboard\Entries\PreviewChanges;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\FieldTypes\FieldTypes;
use CollectionsDashboard\FieldValues;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;
use CollectionsDashboard\Sources\FieldSources;
use CollectionsDashboard\StagedChanges;

final class PreviewChangesTest extends RestTestCase {

	private const GROUP = 'group_preview_changes';

	private int $post;

	public function set_up(): void {
		parent::set_up();
		acf_add_local_field_group(
			array(
				'key'      => self::GROUP,
				'title'    => 'Preview',
				'fields'   => array(
					array( 'key' => 'field_preview_venue', 'name' => 'venue', 'label' => 'Venue', 'type' => 'text' ),
					array( 'key' => 'field_preview_room', 'name' => 'room', 'label' => 'Room', 'type' => 'text' ),
				),
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
			)
		);
		update_option( 'wpcollections_settings', array( 'collections' => array(), 'test' => $this->name() ) );
		$this->post = self::factory()->post->create( array( 'post_title' => 'Live title' ) );
		update_field( 'venue', 'Church', $this->post );
		update_field( 'room', 'Hall', $this->post );
		$this->person( Role::NAME );
		$this->call(
			'PUT',
			'/items/entry/' . $this->post,
			array(
				'values' => array(
					'core:post_title'         => 'Waiting title',
					'acf:field_preview_venue' => 'Barn',
				),
			)
		);
	}

	public function tear_down(): void {
		acf_remove_local_field_group( self::GROUP );
		delete_option( 'wpcollections_settings' );
		parent::tear_down();
	}

	private function preview(): PreviewChanges {
		$settings = new Settings();
		$sources  = FieldSources::built_in( $settings, FieldTypes::built_in() );
		$detector = new FieldDetector( $settings, $sources );
		return ( new Entries( $detector, new FieldValues( $sources, FieldTypes::built_in() ), new StagedChanges(), new Permissions( $detector ) ) )->preview_changes();
	}

	private function title_in_a_query(): string {
		return get_posts(
			array(
				'p'                => $this->post,
				'suppress_filters' => false,
			)
		)[0]->post_title;
	}

	public function test_the_page_shows_the_waiting_changes(): void {
		$this->assertTrue( $this->preview()->show_waiting_changes( $this->post ) );

		$this->assertSame( 'Waiting title', $this->title_in_a_query() );
		$this->assertSame( 'Waiting title', get_the_title( $this->post ) );
		$this->assertSame( 'Barn', get_field( 'venue', $this->post, false ) );
		$this->assertSame( 'Hall', get_field( 'room', $this->post, false ), 'A field without a change keeps its value.' );
		$this->assertSame( 'Barn', get_post_meta( $this->post )['venue'][0] );
	}

	public function test_nothing_is_written(): void {
		$this->preview()->show_waiting_changes( $this->post );

		global $wpdb;
		$stored_venue = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = 'venue'", $this->post ) );
		$stored_title = $wpdb->get_var( $wpdb->prepare( "SELECT post_title FROM {$wpdb->posts} WHERE ID = %d", $this->post ) );
		$this->assertSame( 'Church', $stored_venue );
		$this->assertSame( 'Live title', $stored_title );
	}

	public function test_only_people_who_may_change_the_entry_see_it(): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );

		$this->assertFalse( $this->preview()->show_waiting_changes( $this->post ) );
		$this->assertSame( 'Live title', $this->title_in_a_query() );
	}

	public function test_the_entry_gives_its_preview_address(): void {
		$preview = $this->call( 'GET', '/items/entry/' . $this->post )->get_data()['preview'];

		$this->assertStringContainsString( PreviewChanges::QUERY_ARG . '=' . $this->post, $preview );
		$this->assertStringContainsString( PreviewChanges::NONCE_QUERY_ARG . '=', $preview );
	}

	public function test_a_preview_address_only_works_with_its_own_check(): void {
		$_GET[ PreviewChanges::QUERY_ARG ]       = (string) $this->post;
		$_GET[ PreviewChanges::NONCE_QUERY_ARG ] = 'not-the-right-one';
		$this->preview()->show_if_asked();
		unset( $_GET[ PreviewChanges::QUERY_ARG ], $_GET[ PreviewChanges::NONCE_QUERY_ARG ] );

		$this->assertSame( 'Live title', $this->title_in_a_query() );
	}
}
