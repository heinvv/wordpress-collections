<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

/**
 * "A closed door is a feature": data managers reach their content through this plugin only.
 */
final class AccessTest extends RestTestCase {

	public function test_the_data_manager_role_can_only_read_and_use_this_plugin(): void {
		$role = get_role( Role::NAME );

		$this->assertNotNull( $role );
		$this->assertSame( array( 'read' => true, Role::ACCESS => true ), $role->capabilities );
	}

	public function test_administrators_may_use_and_set_up_the_plugin(): void {
		$administrator = get_role( 'administrator' );

		$this->assertTrue( $administrator->has_cap( Role::ACCESS ) );
		$this->assertTrue( $administrator->has_cap( Role::ADMINISTER ) );
	}

	public function test_a_subscriber_gets_no_data(): void {
		$this->person( 'subscriber' );

		$this->assertSame( 403, $this->call( 'GET', '/start' )->get_status() );
	}

	public function test_a_data_manager_opens_the_app_but_not_its_settings(): void {
		$this->person( Role::NAME );

		$this->assertSame( 200, $this->call( 'GET', '/start' )->get_status() );
		$this->assertFalse( current_user_can( Role::ADMINISTER ), 'Setup, Appearance and Permissions in wp-admin need this capability.' );
	}

	public function test_a_data_manager_cannot_edit_through_the_core_rest_api(): void {
		$this->person( Role::NAME );
		$post = self::factory()->post->create( array( 'post_title' => 'Live title' ) );

		$response = $this->call( 'POST', '/wp/v2/posts/' . $post, array( 'title' => 'Changed behind our back' ) );

		$this->assertSame( 403, $response->get_status() );
		$this->assertSame( 'Live title', get_post( $post )->post_title );
	}

	public function test_a_data_manager_is_kept_out_of_the_dashboard(): void {
		$user = get_user_by( 'id', $this->person( Role::NAME ) );

		$this->assertTrue( Role::is_locked_out_of_wordpress( $user ) );
		$this->assertFalse( wp_is_application_passwords_available_for_user( $user ) );
		$this->assertFalse( apply_filters( 'show_admin_bar', true ) );
	}

	public function test_a_role_that_uses_collections_works_there_only_until_its_dashboard_is_opened(): void {
		get_role( 'editor' )->add_cap( Role::ACCESS );
		$editor = get_user_by( 'id', self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertTrue( Role::is_locked_out_of_wordpress( $editor ), 'Closed by default.' );

		Role::set_role_dashboards( array( 'editor' ) );
		$this->assertFalse( Role::is_locked_out_of_wordpress( $editor ) );

		update_user_meta( $editor->ID, Role::DASHBOARD_META, 'closed' );
		$this->assertTrue( Role::is_locked_out_of_wordpress( $editor ), 'Their own setting comes first.' );

		get_role( 'editor' )->remove_cap( Role::ACCESS );
	}

	public function test_an_administrator_cannot_be_closed_out(): void {
		$user = get_user_by( 'id', $this->person( 'administrator' ) );
		update_user_meta( $user->ID, Role::DASHBOARD_META, 'closed' );

		$this->assertFalse( Role::is_locked_out_of_wordpress( $user ) );
	}
}
