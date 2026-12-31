<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use WP_REST_Request;
use CollectionsDashboard\Role;
use CollectionsDashboard\Roles;
use CollectionsDashboard\Settings;
use CollectionsDashboard\SetupAdmin;
use CollectionsDashboard\SetupGuide;

final class SetupGuideRoutes extends AdminRoutes {

	private const ENTRY_STATUSES_TO_COUNT = array( 'publish', 'draft', 'pending', 'future', 'private' );

	public function __construct(
		private Settings $settings,
		private SetupAdmin $setup,
		private Roles $roles
	) {}

	public function register(): void {
		$this->admin_route( 'GET', '/admin/guide', array( $this, 'guide' ) );
		$this->admin_route( 'PUT', '/admin/guide', array( $this, 'save' ) );
		$this->admin_route( 'PUT', '/admin/guide/people', array( $this, 'save_people' ), true );
	}

	public function guide(): array {
		$roles        = array();
		$data_manager = null;
		foreach ( $this->roles->all() as $role ) {
			if ( $role['fixed'] ) {
				$data_manager = array(
					'label'  => $role['label'],
					'people' => $role['people'],
				);
				continue;
			}
			$roles[] = array(
				'name'      => $role['name'],
				'label'     => $role['label'],
				'people'    => $role['people'],
				'worksIn'   => SetupGuide::where_role_works( $role ),
				'byDefault' => SetupGuide::where_role_works_by_default( $role['name'] ),
			);
		}
		$collections = array();
		foreach ( $this->setup->items() as $name => $item ) {
			$collections[] = array(
				'name'    => $name,
				'label'   => $item['label'],
				'enabled' => $item['enabled'],
				'entries' => self::entry_count( $name ),
			);
		}
		return SetupGuide::state() + array(
			'roles'          => $roles,
			'dataManager'    => $data_manager,
			'collections'    => $collections,
			'path'           => $this->settings->path(),
			'home'           => preg_replace( '#^https?://#', '', home_url( '/' ) ),
			'canChangeRoles' => current_user_can( 'promote_users' ),
		);
	}

	private static function entry_count( string $name ): ?int {
		if ( ! post_type_exists( $name ) ) {
			return null;
		}
		$counts = (array) wp_count_posts( $name );
		return (int) array_sum( array_intersect_key( $counts, array_flip( self::ENTRY_STATUSES_TO_COUNT ) ) );
	}

	public function save_people( WP_REST_Request $request ): array|WP_Error {
		$where_roles_work = (array) $request['roles'];
		$with_access      = array();
		$with_wordpress   = array();
		foreach ( $this->roles->all() as $role ) {
			if ( $role['fixed'] ) {
				continue;
			}
			$works_in = (string) ( $where_roles_work[ $role['name'] ] ?? SetupGuide::where_role_works( $role ) );
			if ( SetupGuide::NO_COLLECTIONS === $works_in ) {
				continue;
			}
			$with_access[] = $role['name'];
			if ( SetupGuide::COLLECTIONS_AND_WORDPRESS === $works_in ) {
				$with_wordpress[] = $role['name'];
			}
		}
		$this->roles->set_access( $with_access, $with_wordpress );
		SetupGuide::remember_step( 2 );
		return self::told( array( 'success', __( 'Saved. The change counts from the next thing people do.', 'collections-dashboard' ) ), $this->guide() );
	}

	public function save( WP_REST_Request $request ): array|WP_Error {
		if ( isset( $request['collections'] ) ) {
			$switched_on = array_map( 'strval', (array) $request['collections'] );
			foreach ( array_keys( $this->setup->items() ) as $name ) {
				$this->settings->switch_collection( $name, in_array( $name, $switched_on, true ) );
			}
		}
		if ( isset( $request['path'] ) ) {
			$notice = $this->setup->save(
				array(
					'do'   => 'address',
					'path' => (string) $request['path'],
				)
			);
			if ( 'error' === $notice[0] ) {
				return self::told( $notice );
			}
		}
		if ( ! empty( $request['finished'] ) ) {
			SetupGuide::finish();
		} elseif ( isset( $request['step'] ) ) {
			SetupGuide::remember_step( (int) $request['step'] );
		}
		return self::told( array( 'success', __( 'Saved.', 'collections-dashboard' ) ), $this->guide() + array( 'url' => $this->settings->url() ) );
	}
}
