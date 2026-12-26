<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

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

	public function test_an_entry_with_a_change_also_tells_what_is_on_the_website(): void {
		$this->assertSame( array(), (array) $this->call( 'GET', '/items/entry/' . $this->post )->get_data()['website'] );

		$this->save_title( 'Saved title' );
		$detail = $this->call( 'GET', '/items/entry/' . $this->post )->get_data();
		$this->assertSame( 'Saved title', ( (array) $detail['values'] )['core:post_title'] );
		$this->assertSame( array( 'core:post_title' => 'Live title' ), (array) $detail['website'] );

		$this->publish();
		$this->assertSame( array(), (array) $this->call( 'GET', '/items/entry/' . $this->post )->get_data()['website'] );
	}

	public function test_a_changed_image_comes_with_the_old_and_the_new_file(): void {
		$old = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		$new = self::factory()->attachment->create_upload_object( DIR_TESTDATA . '/images/canola.jpg' );
		set_post_thumbnail( $this->post, $old );
		$this->call( 'PUT', '/items/entry/' . $this->post, array( 'values' => array( 'core:featured_image' => $new ) ) );

		$detail = $this->call( 'GET', '/items/entry/' . $this->post )->get_data();
		$this->assertSame( $old, ( (array) $detail['website'] )['core:featured_image'] );
		$this->assertEqualsCanonicalizing( array( $old, $new ), array_keys( (array) $detail['references']['media'] ) );
	}

	public function test_a_new_entry_is_not_compared_with_the_website(): void {
		$detail = $this->call( 'POST', '/collections/post/entries', array( 'values' => array( 'core:post_title' => 'Brand new' ) ) )->get_data();
		$this->assertSame( array(), (array) $detail['website'] );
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

	private function publish( bool $overwrite = false ): array {
		return $this->call(
			'POST',
			'/changes/publish',
			array(
				'items'     => array( array( 'kind' => 'entry', 'id' => (string) $this->post ) ),
				'overwrite' => $overwrite,
			)
		)->get_data()[0];
	}

	public function test_a_change_made_in_wordpress_in_the_meantime_is_not_overwritten_unasked(): void {
		$this->save_title( 'Mine' );
		wp_update_post( array( 'ID' => $this->post, 'post_title' => 'Theirs' ) );

		$result = $this->publish();
		$this->assertSame( 'conflict', $result['status'] );
		$this->assertStringContainsString( 'Title', $result['message'] );
		$this->assertSame( 'Theirs', get_post( $this->post )->post_title );
		$this->assertCount( 1, $this->call( 'GET', '/changes' )->get_data(), 'the change is still waiting' );

		$this->assertSame( 'published', $this->publish( true )['status'] );
		$this->assertSame( 'Mine', get_post( $this->post )->post_title );
	}

	public function test_a_field_that_became_read_only_after_saving_is_not_published(): void {
		$this->save_title( 'Mine' );
		$archived = static fn( string $reason, array $field ) => 'core:post_title' === $field['id'] ? 'This event is archived.' : $reason;
		add_filter( 'wpcollections_read_only_reason', $archived, 10, 2 );

		$result = $this->publish();
		remove_filter( 'wpcollections_read_only_reason', $archived, 10 );

		$this->assertSame( 'failed', $result['status'] );
		$this->assertStringContainsString( 'This event is archived.', $result['message'] );
		$this->assertSame( 'Live title', get_post( $this->post )->post_title );
		$this->assertCount( 1, $this->call( 'GET', '/changes' )->get_data(), 'the change is still waiting' );
	}

	public function test_a_check_on_several_fields_runs_again_when_publishing(): void {
		$this->save_title( 'Mine' );
		$check = static fn( array $problems, array $fields, array $values ) => 'Mine' === ( $values['core:post_title'] ?? null )
			? $problems + array( 'core:post_title' => 'Not now.' )
			: $problems;
		add_filter( 'wpcollections_entry_problems', $check, 10, 3 );

		$result = $this->publish();
		remove_filter( 'wpcollections_entry_problems', $check, 10 );

		$this->assertSame( 'failed', $result['status'] );
		$this->assertSame( 'Live title', get_post( $this->post )->post_title );
		$this->assertSame( 'published', $this->publish()['status'] );
	}

	public function test_publishing_without_changes_does_nothing(): void {
		$this->assertSame( 'unchanged', $this->publish()['status'] );
	}

	public function test_changing_a_value_back_leaves_nothing_waiting(): void {
		$this->save_title( 'Other' );
		$this->save_title( 'Live title' );
		$this->assertSame( array(), $this->call( 'GET', '/changes' )->get_data() );
	}

	public function test_discarding_a_new_entry_moves_it_to_the_trash(): void {
		$id = $this->call( 'POST', '/collections/post/entries', array( 'values' => array( 'core:post_title' => 'Brand new' ) ) )->get_data()['id'];
		$this->assertSame( 'draft', get_post_status( $id ) );

		$this->call( 'DELETE', '/changes/entry/' . $id );

		$this->assertSame( 'trash', get_post_status( $id ) );
	}

	public function test_a_plugin_can_stop_a_publish_until_it_is_approved(): void {
		$this->save_title( 'Mine' );
		$seen    = array();
		$approve = static function ( $error, string $kind, $object_id, array $values ) use ( &$seen ) {
			$seen = array( $kind, $object_id, $values );
			return new \WP_Error( 'needs_approval', 'Waiting for approval by the editor.' );
		};
		add_filter( 'wpcollections_before_publish', $approve, 10, 4 );

		$result = $this->publish();
		remove_filter( 'wpcollections_before_publish', $approve, 10 );

		$this->assertSame( 'failed', $result['status'] );
		$this->assertSame( 'Waiting for approval by the editor.', $result['message'] );
		$this->assertSame( array( 'entry', $this->post, array( 'core:post_title' => 'Mine' ) ), $seen );
		$this->assertSame( 'Live title', get_post( $this->post )->post_title );
		$this->assertCount( 1, $this->call( 'GET', '/changes' )->get_data(), 'the change is still waiting' );
		$this->assertSame( 'published', $this->publish()['status'] );
	}

	public function test_saving_publishing_and_discarding_tell_plugins(): void {
		$heard  = array();
		$listen = static function ( string $hook ) use ( &$heard ) {
			return static function ( ...$arguments ) use ( $hook, &$heard ) {
				$heard[] = array_merge( array( $hook ), $arguments );
			};
		};
		add_action( 'wpcollections_saved', $listen( 'saved' ), 10, 3 );
		add_action( 'wpcollections_published', $listen( 'published' ), 10, 2 );
		add_action( 'wpcollections_discarded', $listen( 'discarded' ), 10, 3 );

		$this->save_title( 'Mine' );
		$this->publish();
		$this->save_title( 'Next' );
		$this->call( 'DELETE', '/changes/entry/' . $this->post );

		$this->assertSame(
			array(
				array( 'saved', 'entry', $this->post, array( 'core:post_title' => 'Mine' ) ),
				array( 'published', 'entry', $this->post ),
				array( 'saved', 'entry', $this->post, array( 'core:post_title' => 'Next' ) ),
				array( 'discarded', 'entry', $this->post, false ),
			),
			$heard
		);
	}
}
