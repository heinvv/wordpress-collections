<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

final class AccessTest extends RestTestCase {

	public function test_administrators_may_use_and_set_up_the_plugin(): void {
		$administrator = get_role( 'administrator' );

		$this->assertTrue( $administrator->has_cap( Role::ACCESS ) );
		$this->assertTrue( $administrator->has_cap( Role::ADMINISTER ) );
	}

	public function test_a_subscriber_gets_no_data(): void {
		$this->person( 'subscriber' );

		$this->assertSame( 403, $this->call( 'GET', '/start' )->get_status() );
	}

	public function test_someone_who_uses_collections_opens_the_app_but_not_its_settings(): void {
		$this->person( 'editor' );

		$this->assertSame( 200, $this->call( 'GET', '/start' )->get_status() );
		$this->assertFalse( current_user_can( Role::ADMINISTER ), 'Setup, Appearance and Permissions in wp-admin need this capability.' );
	}

	public function test_someone_who_works_in_collections_only_is_kept_out_of_the_dashboard(): void {
		$user = get_user_by( 'id', $this->person( 'editor' ) );

		$this->assertTrue( Role::is_locked_out_of_wordpress( $user ) );
		$this->assertFalse( wp_is_application_passwords_available_for_user( $user ) );
		$this->assertFalse( apply_filters( 'show_admin_bar', true ) );
	}

	public function test_a_role_that_uses_collections_works_there_only_until_its_dashboard_is_opened(): void {
		$editor = get_user_by( 'id', self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->assertTrue( Role::is_locked_out_of_wordpress( $editor ), 'Closed by default.' );

		Role::set_role_dashboards( array( 'editor' ) );
		$this->assertFalse( Role::is_locked_out_of_wordpress( $editor ) );

		update_user_meta( $editor->ID, Role::DASHBOARD_META, 'closed' );
		$this->assertTrue( Role::is_locked_out_of_wordpress( $editor ), 'Their own setting comes first.' );
	}

	public function test_an_administrator_cannot_be_closed_out(): void {
		$user = get_user_by( 'id', $this->person( 'administrator' ) );
		update_user_meta( $user->ID, Role::DASHBOARD_META, 'closed' );

		$this->assertFalse( Role::is_locked_out_of_wordpress( $user ) );
	}
}
