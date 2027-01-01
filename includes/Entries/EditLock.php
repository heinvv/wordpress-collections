<?php

namespace CollectionsDashboard\Entries;

final class EditLock {

	public function holder( int $post_id ): ?array {
		self::load_wordpress_lock_functions();
		$holder_id = wp_check_post_lock( $post_id );
		$holder    = $holder_id ? get_userdata( $holder_id ) : false;
		return $holder ? array(
			'id'   => $holder->ID,
			'name' => $holder->display_name,
		) : null;
	}

	public function hold( int $post_id, bool $takes_over ): ?array {
		$holder = $this->holder( $post_id );
		if ( $holder && ! $takes_over ) {
			return $holder;
		}
		wp_set_post_lock( $post_id );
		return null;
	}

	private static function load_wordpress_lock_functions(): void {
		if ( ! function_exists( 'wp_check_post_lock' ) ) {
			require_once ABSPATH . 'wp-admin/includes/post.php';
		}
	}
}
