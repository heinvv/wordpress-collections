<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use CollectionsDashboard\RestController;
use CollectionsDashboard\Role;

/**
 * The routes of a settings screen in wp-admin: Setup, Permissions or Appearance, each in a class
 * of its own. Only administrators of Collections get here.
 */
abstract class AdminRoutes extends Routes {

	/** Like route(), for administrators of Collections; changing roles also needs WordPress's promote_users. */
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

	/** The answer to a change: what to tell the person, or the problem. */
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
