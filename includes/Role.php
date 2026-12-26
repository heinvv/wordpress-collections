<?php

namespace CollectionsDashboard;

/**
 * The data manager role holds no WordPress editing capabilities on purpose. Everything it may do
 * goes through this plugin's own REST routes, so wp-admin, the core REST API and
 * XML-RPC stay closed for it.
 */
final class Role {

	public const NAME          = 'data_manager';
	public const ACCESS        = 'wpcollections_access';
	public const ADMINISTER    = 'wpcollections_administer';
	public const DASHBOARD_META = 'wpcollections_dashboard';
	private const DASHBOARDS    = 'wpcollections_role_dashboards';
	private const OPTION        = 'wpcollections_role_version';
	private const ROLE_VERSION = '1';
	/** Set once the default roles have had their access, so an administrator's later choice stays. */
	private const DEFAULTS     = 'wpcollections_role_defaults';
	/** The WordPress roles that work in Collections from the start, with the WordPress dashboard closed. */
	public const DEFAULT_ROLES = array( 'editor', 'author', 'contributor' );

	public static function install(): void {
		if ( false === get_option( self::DEFAULTS ) ) {
			// A new site: the people who write and edit content work in Collections, not in wp-admin.
			// Their dashboard is closed, as for every role that uses Collections until an administrator opens it.
			foreach ( self::DEFAULT_ROLES as $name ) {
				get_role( $name )?->add_cap( self::ACCESS );
			}
			add_option( self::DEFAULTS, '1', '', false );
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
		update_option( self::OPTION, self::ROLE_VERSION );
	}

	public static function ensure(): void {
		// A site that set up its roles before there were defaults keeps them as they are.
		if ( false !== get_option( self::OPTION ) && false === get_option( self::DEFAULTS ) ) {
			add_option( self::DEFAULTS, '1', '', false );
		}
		if ( get_option( self::OPTION ) !== self::ROLE_VERSION ) {
			self::install();
		}
	}

	/**
	 * The role itself stays, so people who have it do not lose their only role
	 * while the plugin is switched off for a moment. The defaults are not given again
	 * when it comes back on.
	 */
	public static function deactivate(): void {
		delete_option( self::OPTION );
	}

	/**
	 * Whether people in a role that uses Collections may still open the WordPress dashboard.
	 * Closed unless an administrator opened it; always closed for data managers.
	 */
	public static function dashboard_of_role( string $role ): string {
		$open = (array) get_option( self::DASHBOARDS, array() );
		return self::NAME !== $role && 'open' === ( $open[ $role ] ?? '' ) ? 'open' : 'closed';
	}

	/** @param string[] $open_roles Roles whose people keep the dashboard. */
	public static function set_role_dashboards( array $open_roles ): void {
		$open = array();
		foreach ( array_diff( $open_roles, array( self::NAME ) ) as $role ) {
			$open[ $role ] = 'open';
		}
		update_option( self::DASHBOARDS, $open, false );
	}

	/** One person's own choice: open, closed, or '' to follow their role. */
	public static function dashboard_of_user( \WP_User $user ): string {
		$choice = get_user_meta( $user->ID, self::DASHBOARD_META, true );
		return in_array( $choice, array( 'open', 'closed' ), true ) ? $choice : '';
	}

	/**
	 * Whether someone works in Collections only, with the WordPress dashboard, admin bar and
	 * application passwords closed. Administrators are never closed out.
	 *
	 * Someone's own choice comes first. Otherwise the dashboard is closed when any of their roles
	 * that uses Collections keeps it closed, or when they were given access without such a role.
	 */
	public static function is_locked_out_of_wordpress( \WP_User $user ): bool {
		if ( $user->has_cap( 'manage_options' ) || ! $user->has_cap( self::ACCESS ) ) {
			return false;
		}
		$own = self::dashboard_of_user( $user );
		return '' === $own ? self::is_locked_out_of_wordpress_by_role( $user ) : 'closed' === $own;
	}

	/** What someone's roles say, before their own choice. */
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
