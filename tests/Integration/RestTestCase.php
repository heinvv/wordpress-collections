<?php

namespace CollectionsDashboard\Tests\Integration;

use WP_REST_Request;
use WP_REST_Response;
use WP_UnitTestCase;

/**
 * Calls the plugin's REST routes as a given person, the way the app does.
 */
abstract class RestTestCase extends WP_UnitTestCase {

	protected const ROUTES = '/collections-dashboard/v1';

	public function set_up(): void {
		parent::set_up();
		$GLOBALS['wp_rest_server'] = null;
		rest_get_server();
	}

	protected function person( string $role ): int {
		$id = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $id );
		return $id;
	}

	protected function call( string $method, string $route, ?array $body = null ): WP_REST_Response {
		$request = new WP_REST_Request( $method, str_starts_with( $route, '/wp/' ) ? $route : self::ROUTES . $route );
		if ( null !== $body ) {
			$request->set_header( 'Content-Type', 'application/json' );
			$request->set_body( wp_json_encode( $body ) );
		}
		return rest_do_request( $request );
	}
}
