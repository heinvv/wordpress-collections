<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use CollectionsDashboard\RestController;
use CollectionsDashboard\Role;

abstract class Routes {

	protected const COLLECTION = '/collections/(?P<collection>[\w-]+)';
	protected const ITEM       = '(?P<kind>entry|single)/(?P<id>[\w\-.]+)';

	abstract public function register(): void;

	protected function route( string $method, string $path, callable $callback ): void {
		register_rest_route(
			RestController::NAMESPACE,
			$path,
			array(
				'methods'             => $method,
				'callback'            => $callback,
				'permission_callback' => static fn() => current_user_can( Role::ACCESS ),
			)
		);
	}

	protected static function not_found(): WP_Error {
		return new WP_Error( 'wpcollections_not_found', __( 'This no longer exists, or you have no access to it.', 'collections-dashboard' ), array( 'status' => 404 ) );
	}

	protected static function done( bool|WP_Error $result ): array|WP_Error {
		return is_wp_error( $result ) ? $result : array( 'done' => true );
	}
}
