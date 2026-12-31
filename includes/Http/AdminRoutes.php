<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use CollectionsDashboard\AdminMenu;
use CollectionsDashboard\RestController;
use CollectionsDashboard\Role;

abstract class AdminRoutes extends Routes {

	protected function admin_route( string $method, string $path, callable $callback, bool $changes_roles = false ): void {
		register_rest_route(
			RestController::NAMESPACE,
			$path,
			array(
				'methods'             => $method,
				'callback'            => $callback,
				'permission_callback' => static fn() => current_user_can( Role::ADMINISTER ) && ( ! $changes_roles || current_user_can( 'promote_users' ) ),
			)
		);
	}

	protected static function told_about( string $did, array|string|bool|WP_Error $result, array $more = array() ): array|WP_Error {
		if ( is_wp_error( $result ) ) {
			return self::with_a_status( $result );
		}
		return self::told( AdminMenu::notice( $did, $result ), $more );
	}

	private static function with_a_status( WP_Error $error ): WP_Error {
		$data = $error->get_error_data();
		if ( ! is_array( $data ) || empty( $data['status'] ) ) {
			$error->add_data( array( 'status' => 422 ) + ( is_array( $data ) ? $data : array() ) );
		}
		return $error;
	}

	protected static function told( array $notice, array $more = array() ): array|WP_Error {
		if ( 'error' === $notice[0] ) {
			return new WP_Error( 'wpcollections_admin', $notice[1], array( 'status' => 422 ) );
		}
		return array(
			'message' => $notice[1],
			'kind'    => $notice[0],
		) + $more;
	}
}
