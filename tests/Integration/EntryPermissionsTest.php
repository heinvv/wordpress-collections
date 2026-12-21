<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

/**
 * "WordPress's own rules": editors change every entry, authors their own, contributors
 * their own drafts, which they send for review. Data managers keep changing every entry.
 */
final class EntryPermissionsTest extends RestTestCase {

	private int $someone_else;

	public function set_up(): void {
		parent::set_up();
		$this->someone_else = self::factory()->user->create( array( 'role' => 'editor', 'display_name' => 'Ada' ) );
	}

	/** Someone with a WordPress role who was given access to this plugin. */
	private function member( string $role ): int {
		$id = self::factory()->user->create( array( 'role' => $role ) );
		get_user_by( 'id', $id )->add_cap( Role::ACCESS );
		wp_set_current_user( 0 );
		wp_set_current_user( $id );
		return $id;
	}

	private function entry( int $author, string $status = 'publish' ): int {
		return self::factory()->post->create(
			array(
				'post_title'  => 'Live title',
				'post_status' => $status,
				'post_author' => $author,
			)
		);
	}

	private function save_title( int $post, string $title ): int {
		return $this->call( 'PUT', '/items/entry/' . $post, array( 'values' => array( 'core:post_title' => $title ) ) )->get_status();
	}

	private function publish( int $post ): array {
		return $this->call( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $post ) ) ) )->get_data()[0];
	}

	public function test_an_author_changes_their_own_entry_but_only_views_someone_elses(): void {
		$me     = $this->member( 'author' );
		$mine   = $this->entry( $me );
		$theirs = $this->entry( $this->someone_else );

		$this->assertSame( 200, $this->save_title( $mine, 'My title' ) );
		$this->assertSame( 'published', $this->publish( $mine )['status'] );
		$this->assertSame( 'My title', get_post( $mine )->post_title );

		$detail = $this->call( 'GET', '/items/entry/' . $theirs )->get_data();
		$this->assertFalse( $detail['can']['edit'] );
		$this->assertStringContainsString( 'Ada', $detail['readOnly'] );
		$this->assertSame( 403, $this->save_title( $theirs, 'Not mine' ) );
		$this->assertSame( 403, $this->call( 'DELETE', '/items/entry/' . $theirs )->get_status() );
		$this->assertSame( 'publish', get_post_status( $theirs ) );
	}

	public function test_an_editor_changes_and_removes_every_entry(): void {
		$this->member( 'editor' );
		$theirs = $this->entry( $this->someone_else );

		$this->assertTrue( $this->call( 'GET', '/items/entry/' . $theirs )->get_data()['can']['remove'] );
		$this->assertSame( 200, $this->save_title( $theirs, 'Edited' ) );
		$this->assertSame( 200, $this->call( 'DELETE', '/items/entry/' . $theirs )->get_status() );
		$this->assertSame( 'trash', get_post_status( $theirs ) );
	}

	public function test_a_contributor_sends_a_new_entry_for_review(): void {
		$this->member( 'contributor' );

		$created = $this->call( 'POST', '/collections/post/entries', array( 'values' => array( 'core:post_title' => 'My idea' ) ) );
		$this->assertSame( 200, $created->get_status(), (string) wp_json_encode( $created->get_data() ) );
		$this->assertFalse( $created->get_data()['can']['publish'] );

		$result = $this->publish( $created->get_data()['id'] );

		$this->assertSame( 'sent', $result['status'] );
		$this->assertSame( 'pending', get_post_status( $created->get_data()['id'] ) );
	}

	public function test_a_contributor_cannot_change_their_entry_once_it_is_published(): void {
		$me   = $this->member( 'contributor' );
		$mine = $this->entry( $me );

		$this->assertSame( 403, $this->save_title( $mine, 'Changed after review' ) );
		$this->assertNotNull( $this->call( 'GET', '/items/entry/' . $mine )->get_data()['readOnly'] );
	}

	public function test_other_peoples_drafts_stay_out_of_the_list(): void {
		$me = $this->member( 'author' );
		$this->entry( $me, 'draft' );
		$hidden = $this->entry( $this->someone_else, 'draft' );
		$this->entry( $this->someone_else );

		$list = $this->call( 'GET', '/collections/post/entries' )->get_data();

		$this->assertSame( 2, $list['total'] );
		$this->assertSame( 404, $this->call( 'GET', '/items/entry/' . $hidden )->get_status() );
	}

	public function test_someone_only_sees_the_waiting_changes_they_may_publish(): void {
		$theirs = $this->entry( $this->someone_else );
		get_user_by( 'id', $this->someone_else )->add_cap( Role::ACCESS );
		wp_set_current_user( $this->someone_else );
		$this->save_title( $theirs, 'Waiting' );

		$this->member( 'author' );

		$this->assertSame( array(), $this->call( 'GET', '/changes' )->get_data() );
		$this->assertSame( 'failed', $this->publish( $theirs )['status'] );
		$this->assertSame( 'Live title', get_post( $theirs )->post_title );
	}

	public function test_a_contributor_cannot_upload_files(): void {
		$this->member( 'contributor' );

		$this->assertFalse( $this->call( 'GET', '/start' )->get_data()['canUpload'] );
		$this->assertSame( 403, $this->call( 'POST', '/media' )->get_status() );
	}

	public function test_a_data_manager_still_changes_every_entry(): void {
		$theirs = $this->entry( $this->someone_else );
		$this->person( Role::NAME );

		$detail = $this->call( 'GET', '/items/entry/' . $theirs )->get_data();

		$this->assertSame( array( 'read' => true, 'edit' => true, 'publish' => true, 'remove' => true ), $detail['can'] );
		$this->assertNull( $detail['readOnly'] );
		$this->assertSame( 200, $this->save_title( $theirs, 'Edited' ) );
	}
}
