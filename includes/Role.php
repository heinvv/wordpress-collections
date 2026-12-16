<?php

namespace WordPressCollections;

/**
 * The role holds no WordPress editing capabilities on purpose. Everything it may do
 * goes through this plugin's own REST routes, so wp-admin, the core REST API and
 * XML-RPC stay closed for it.
 */
final class Role {

	public const NAME          = 'data_manager';
	public const ACCESS        = 'wpcollections_access';
	public const ADMINISTER    = 'wpcollections_administer';
	private const OPTION       = 'wpcollections_role_version';
	private const ROLE_VERSION = '1';

	public static function install(): void {
		add_role(
			self::NAME,
			__( 'Data manager', 'wordpress-collections' ),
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
		if ( get_option( self::OPTION ) !== self::ROLE_VERSION ) {
			self::install();
		}
	}

	/**
	 * The role itself stays, so people who have it do not lose their only role
	 * while the plugin is switched off for a moment.
	 */
	public static function deactivate(): void {
		delete_option( self::OPTION );
	}

	public static function is_locked_out_of_wordpress( \WP_User $user ): bool {
		return in_array( self::NAME, (array) $user->roles, true ) && ! $user->has_cap( 'manage_options' );
	}
}
