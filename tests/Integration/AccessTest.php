<?php

namespace WordPressCollections\Tests\Integration;

use WordPressCollections\Role;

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

	public function test_a_data_manager_opens_the_app_but_not_its_setup(): void {
		$this->person( Role::NAME );

		$this->assertSame( 200, $this->call( 'GET', '/start' )->get_status() );
		$this->assertSame( 403, $this->call( 'GET', '/setup' )->get_status() );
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
}
