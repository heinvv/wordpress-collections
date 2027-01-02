<?php

namespace CollectionsDashboard;

final class Roles {

	public function all(): array {
		$counts = count_users()['avail_roles'] ?? array();
		$roles  = array();
		foreach ( wp_roles()->roles as $name => $role ) {
			if ( 'administrator' === $name ) {
				continue;
			}
			$roles[ $name ] = array(
				'name'      => $name,
				'label'     => translate_user_role( $role['name'] ),
				'access'    => ! empty( $role['capabilities'][ Role::ACCESS ] ),
				'dashboard' => Role::dashboard_of_role( $name ),
				'people'    => (int) ( $counts[ $name ] ?? 0 ),
			);
		}
		return $roles;
	}

	public function set_access( array $names, array $open_dashboards = array() ): void {
		Role::set_role_dashboards( array_intersect( $open_dashboards, array_keys( $this->all() ) ) );
		foreach ( array_keys( $this->all() ) as $name ) {
			$role = get_role( $name );
			if ( ! $role ) {
				continue;
			}
			if ( in_array( $name, $names, true ) ) {
				$role->add_cap( Role::ACCESS );
			} else {
				$role->remove_cap( Role::ACCESS );
			}
		}
	}
}
