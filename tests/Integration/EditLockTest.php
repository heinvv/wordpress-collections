<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Role;

final class EditLockTest extends RestTestCase {

	private function sign_in( string $role, string $name ): int {
		$id = self::factory()->user->create(
			array(
				'role'         => $role,
				'display_name' => $name,
			)
		);
		get_user_by( 'id', $id )->add_cap( Role::ACCESS );
		wp_set_current_user( 0 );
		wp_set_current_user( $id );
		return $id;
	}

	private function editing( int $post, bool $takes_over = false ): array {
		return $this->call( 'POST', '/items/entry/' . $post . '/editing', array( 'takeOver' => $takes_over ) )->get_data();
	}

	public function test_the_second_person_sees_who_is_editing_and_can_take_over(): void {
		$ada  = $this->sign_in( 'editor', 'Ada' );
		$post = self::factory()->post->create();
		$this->assertNull( $this->editing( $post )['editing'] );

		$this->sign_in( 'editor', 'Rita' );
		$this->assertSame(
			array(
				'id'   => $ada,
				'name' => 'Ada',
			),
			$this->editing( $post )['editing']
		);
		$this->assertNull( $this->editing( $post, true )['editing'] );

		wp_set_current_user( $ada );
		$this->assertSame( 'Rita', $this->editing( $post )['editing']['name'] );
	}

	public function test_the_lock_is_the_one_wordpress_uses(): void {
		$this->sign_in( 'editor', 'Ada' );
		$post = self::factory()->post->create();
		$this->editing( $post );

		$this->sign_in( 'editor', 'Rita' );
		$this->assertNotFalse( wp_check_post_lock( $post ) );
	}

	public function test_only_people_who_may_change_the_entry_hold_it(): void {
		$author = $this->sign_in( 'author', 'Ada' );
		$theirs = self::factory()->post->create( array( 'post_author' => self::factory()->user->create( array( 'role' => 'editor' ) ) ) );
		$mine   = self::factory()->post->create( array( 'post_author' => $author ) );

		$this->assertSame( 403, $this->call( 'POST', '/items/entry/' . $theirs . '/editing', array() )->get_status() );
		$this->assertSame( 200, $this->call( 'POST', '/items/entry/' . $mine . '/editing', array() )->get_status() );
		$this->assertSame( 404, $this->call( 'POST', '/items/entry/999999/editing', array() )->get_status() );
	}
}
