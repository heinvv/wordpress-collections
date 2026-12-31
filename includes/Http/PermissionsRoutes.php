<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use WP_REST_Request;
use CollectionsDashboard\AdminMenu;
use CollectionsDashboard\People;
use CollectionsDashboard\Role;
use CollectionsDashboard\Roles;
use CollectionsDashboard\Settings;

/** The Permissions screen in wp-admin: which roles use Collections, their capabilities, and the people. The rules live in Roles and People. */
final class PermissionsRoutes extends AdminRoutes {

	private const ROLE = '(?P<role>[a-z0-9_-]+)';

	public function __construct(
		private Settings $settings,
		private People $people,
		private Roles $roles
	) {}

	public function register(): void {
		$this->admin_route( 'GET', '/admin/permissions', array( $this, 'permissions' ) );
		$this->admin_route( 'PUT', '/admin/roles', array( $this, 'save_roles' ), true );
		$this->admin_route( 'POST', '/admin/roles', array( $this, 'add_role' ), true );
		$this->admin_route( 'GET', '/admin/roles/' . self::ROLE, array( $this, 'role' ) );
		$this->admin_route( 'PUT', '/admin/roles/' . self::ROLE, array( $this, 'save_role' ), true );
		$this->admin_route( 'DELETE', '/admin/roles/' . self::ROLE, array( $this, 'delete_role' ), true );
		$this->admin_route( 'POST', '/admin/people', array( $this, 'connect' ) );
		$this->admin_route( 'POST', '/admin/invitations', array( $this, 'invite' ) );
		$this->admin_route( 'DELETE', '/admin/people/(?P<user>\d+)', array( $this, 'disconnect' ) );
	}

	public function permissions(): array {
		$roles      = array_values(
			array_map(
				static fn( array $role ) => array(
					'name'      => $role['name'],
					'label'     => $role['label'],
					'people'    => $role['people'],
					'access'    => $role['access'],
					'dashboard' => $role['dashboard'],
					'fixed'     => $role['fixed'],
					'custom'    => $role['custom'],
				),
				$this->roles->all()
			)
		);
		$candidates = array_map(
			static fn( \WP_User $user ) => array(
				'id'    => $user->ID,
				'name'  => $user->display_name,
				'login' => $user->user_login,
			),
			get_users(
				array(
					'role__not_in' => array( Role::NAME, 'administrator' ),
					'orderby'      => 'display_name',
					'number'       => 500,
				)
			)
		);
		return array(
			'url'            => $this->settings->url(),
			'address'        => preg_replace( '#^https?://#', '', $this->settings->url() ),
			'roles'          => $roles,
			'people'         => array_values(
				array_map(
					static fn( array $person ) => $person + array( 'editUrl' => get_edit_user_link( $person['id'] ) ),
					$this->people->all()
				)
			),
			'candidates'     => $candidates,
			'canChangeRoles' => current_user_can( 'promote_users' ),
			'canCreateUsers' => current_user_can( 'create_users' ),
		);
	}

	/** Expects roles: the names of the roles that use Collections, and open: those that keep the WordPress dashboard. */
	public function save_roles( WP_REST_Request $request ): array|WP_Error {
		$result = $this->roles->set_access(
			array_map( 'sanitize_key', (array) ( $request['access'] ?? array() ) ),
			array_map( 'sanitize_key', (array) ( $request['open'] ?? array() ) )
		);
		return self::told( AdminMenu::notice( 'roles', $result ) );
	}

	public function add_role( WP_REST_Request $request ): array|WP_Error {
		$result = $this->roles->create( sanitize_text_field( (string) $request['label'] ), sanitize_key( (string) $request['basedOn'] ) );
		return self::told( AdminMenu::notice( 'add_role', $result ), is_string( $result ) ? array( 'role' => $result ) : array() );
	}

	public function role( WP_REST_Request $request ): array|WP_Error {
		$name = (string) $request['role'];
		$role = $this->roles->all()[ $name ] ?? null;
		if ( ! $role || $role['fixed'] ) {
			return self::not_found();
		}
		$object = get_role( $name );
		$groups = array();
		foreach ( Roles::capability_groups() as $group => $capabilities ) {
			$groups[] = array(
				'label'        => $group,
				'capabilities' => array_map(
					static fn( string $capability, string $label ) => array(
						'name'    => $capability,
						'label'   => $label,
						'granted' => (bool) $object?->has_cap( $capability ),
					),
					array_keys( $capabilities ),
					$capabilities
				),
			);
		}
		return array(
			'name'   => $name,
			'label'  => $role['label'],
			'custom' => $role['custom'],
			'people' => $role['people'],
			'groups' => $groups,
		);
	}

	public function save_role( WP_REST_Request $request ): array|WP_Error {
		$result = $this->roles->set_capabilities( (string) $request['role'], array_map( 'sanitize_key', (array) ( $request['capabilities'] ?? array() ) ) );
		return self::told( AdminMenu::notice( 'role_caps', $result ) );
	}

	public function delete_role( WP_REST_Request $request ): array|WP_Error {
		return self::told( AdminMenu::notice( 'delete_role', $this->roles->delete( (string) $request['role'] ) ) );
	}

	public function connect( WP_REST_Request $request ): array|WP_Error {
		return self::told( AdminMenu::notice( 'connect', $this->people->connect( absint( $request['user'] ) ) ) );
	}

	public function invite( WP_REST_Request $request ): array|WP_Error {
		if ( ! current_user_can( 'create_users' ) ) {
			return new WP_Error( 'wpcollections_admin', __( 'You cannot add people to this site.', 'collections-dashboard' ), array( 'status' => 403 ) );
		}
		$result = $this->people->invite( sanitize_text_field( (string) $request['name'] ), sanitize_email( (string) $request['email'] ) );
		return self::told( AdminMenu::notice( 'invite', $result ) );
	}

	public function disconnect( WP_REST_Request $request ): array|WP_Error {
		return self::told( AdminMenu::notice( 'disconnect', $this->people->disconnect( absint( $request['user'] ) ) ) );
	}
}
