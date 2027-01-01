<?php

namespace CollectionsDashboard;

final class Role {

	public const NAME                             = 'data_manager';
	public const ACCESS                           = 'wpcollections_access';
	public const ADMINISTER                       = 'wpcollections_administer';
	public const DASHBOARD_META                   = 'wpcollections_dashboard';
	private const ROLE_DASHBOARDS_OPTION          = 'wpcollections_role_dashboards';
	private const ROLE_VERSION_OPTION             = 'wpcollections_role_version';
	private const ROLE_VERSION                    = '1';
	private const DEFAULT_ROLES_GOT_ACCESS_OPTION = 'wpcollections_role_defaults';
	public const DEFAULT_ROLES                    = array( 'editor', 'author', 'contributor' );
	private const FOLLOWS_ITS_PERMISSIONS_OPTION  = 'wpcollections_data_manager_follows_permissions';

	public static function install(): void {
		$is_new_site = false === get_option( self::DEFAULT_ROLES_GOT_ACCESS_OPTION );
		if ( $is_new_site ) {
			SetupGuide::start();
			add_option( self::DEFAULT_ROLES_GOT_ACCESS_OPTION, '1', '', false );
		}
		add_role(
			self::NAME,
			__( 'Data manager', 'collections-dashboard' ),
			array(
				'read'       => true,
				self::ACCESS => true,
			)
		);
		$administrator = get_role( 'administrator' );
		if ( $administrator ) {
			$administrator->add_cap( self::ACCESS );
			$administrator->add_cap( self::ADMINISTER );
		}
		update_option( self::ROLE_VERSION_OPTION, self::ROLE_VERSION );
	}

	public static function ensure(): void {
		$roles_set_up_before_defaults = false !== get_option( self::ROLE_VERSION_OPTION ) && false === get_option( self::DEFAULT_ROLES_GOT_ACCESS_OPTION );
		if ( $roles_set_up_before_defaults ) {
			add_option( self::DEFAULT_ROLES_GOT_ACCESS_OPTION, '1', '', false );
		}
		if ( get_option( self::ROLE_VERSION_OPTION ) !== self::ROLE_VERSION ) {
			self::install();
		}
	}

	public static function deactivate(): void {
		delete_option( self::ROLE_VERSION_OPTION );
	}

	public static function data_manager_may_do_everything(): bool {
		return '1' !== get_option( self::FOLLOWS_ITS_PERMISSIONS_OPTION );
	}

	public static function let_data_manager_follow_its_permissions( bool $follows ): void {
		if ( $follows ) {
			update_option( self::FOLLOWS_ITS_PERMISSIONS_OPTION, '1', false );
		} else {
			delete_option( self::FOLLOWS_ITS_PERMISSIONS_OPTION );
		}
	}

	public static function dashboard_of_role( string $role ): string {
		$dashboard_by_role = (array) get_option( self::ROLE_DASHBOARDS_OPTION, array() );
		return self::NAME !== $role && 'open' === ( $dashboard_by_role[ $role ] ?? '' ) ? 'open' : 'closed';
	}

	public static function set_role_dashboards( array $open_roles ): void {
		$open = array();
		foreach ( array_diff( $open_roles, array( self::NAME ) ) as $role ) {
			$open[ $role ] = 'open';
		}
		update_option( self::ROLE_DASHBOARDS_OPTION, $open, false );
	}

	public static function dashboard_of_user( \WP_User $user ): string {
		$choice = get_user_meta( $user->ID, self::DASHBOARD_META, true );
		return in_array( $choice, array( 'open', 'closed' ), true ) ? $choice : '';
	}

	public static function is_locked_out_of_wordpress( \WP_User $user ): bool {
		if ( $user->has_cap( 'manage_options' ) || ! $user->has_cap( self::ACCESS ) ) {
			return false;
		}
		$own_choice = self::dashboard_of_user( $user );
		return '' === $own_choice ? self::is_locked_out_of_wordpress_by_role( $user ) : 'closed' === $own_choice;
	}

	public static function is_locked_out_of_wordpress_by_role( \WP_User $user ): bool {
		$roles_with_access = array_filter( (array) $user->roles, static fn( string $role ) => get_role( $role )?->has_cap( self::ACCESS ) ?? false );
		if ( ! $roles_with_access ) {
			return true;
		}
		foreach ( $roles_with_access as $role ) {
			if ( 'closed' === self::dashboard_of_role( $role ) ) {
				return true;
			}
		}
		return false;
	}
}
