<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use CollectionsDashboard\RestController;
use CollectionsDashboard\Role;

/** The REST routes of one area. They translate requests and answers; the rules live elsewhere. */
abstract class Routes {

	protected const COLLECTION = '/collections/(?P<collection>[\w-]+)';
	protected const ITEM       = '(?P<kind>entry|single)/(?P<id>[\w\-.]+)';

	/** Called on rest_api_init. */
	abstract public function register(): void;

	/** Only people with access to Collections get to a route. What they may do there is up to the callback. */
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

	/** The answer for a task that has nothing else to tell. */
	protected static function done( bool|WP_Error $result ): array|WP_Error {
		return is_wp_error( $result ) ? $result : array( 'done' => true );
	}
}
