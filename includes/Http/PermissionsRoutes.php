<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use WP_REST_Request;
use CollectionsDashboard\Roles;
use CollectionsDashboard\Settings;
use CollectionsDashboard\WhereRolesWork;

final class PermissionsRoutes extends AdminRoutes {

	public function __construct(
		private Settings $settings,
		private Roles $roles
	) {}

	public function register(): void {
		$this->admin_route( 'GET', '/admin/permissions', array( $this, 'permissions' ) );
		$this->admin_route( 'PUT', '/admin/roles', array( $this, 'save_roles' ), true );
	}

	public function permissions(): array {
		$roles = array_values(
			array_map(
				static fn( array $role ) => $role + array( 'byDefault' => WhereRolesWork::by_default( $role['name'] ) ),
				$this->roles->all()
			)
		);
		return array(
			'url'            => $this->settings->url(),
			'address'        => preg_replace( '#^https?://#', '', $this->settings->url() ),
			'roles'          => $roles,
			'canChangeRoles' => current_user_can( 'promote_users' ),
		);
	}

	public function save_roles( WP_REST_Request $request ): array|WP_Error {
		$this->roles->set_access(
			array_map( 'sanitize_key', (array) ( $request['access'] ?? array() ) ),
			array_map( 'sanitize_key', (array) ( $request['open'] ?? array() ) )
		);
		return self::told( array( 'success', __( 'Saved. The change counts from the next thing people do.', 'collections-dashboard' ) ) );
	}
}
