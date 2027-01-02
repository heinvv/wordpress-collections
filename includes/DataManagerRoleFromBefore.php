<?php

namespace CollectionsDashboard;

final class DataManagerRoleFromBefore {

	public const NAME                            = 'data_manager';
	private const FOLLOWS_ITS_PERMISSIONS_OPTION = 'wpcollections_data_manager_follows_permissions';
	private const CUSTOM_ROLES_OPTION            = 'wpcollections_custom_roles';
	private const MADE_ORDINARY_OPTION           = 'wpcollections_data_manager_is_ordinary';

	public const CONTENT_CAPABILITIES_OF_AN_EDITOR = array(
		'edit_posts',
		'publish_posts',
		'edit_published_posts',
		'delete_posts',
		'delete_published_posts',
		'edit_others_posts',
		'delete_others_posts',
		'read_private_posts',
		'edit_private_posts',
		'delete_private_posts',
		'edit_pages',
		'publish_pages',
		'edit_published_pages',
		'delete_pages',
		'delete_published_pages',
		'edit_others_pages',
		'delete_others_pages',
		'read_private_pages',
		'edit_private_pages',
		'delete_private_pages',
		'upload_files',
		'manage_categories',
	);

	public static function make_it_an_ordinary_role(): void {
		if ( get_option( self::MADE_ORDINARY_OPTION ) ) {
			return;
		}
		$role                       = get_role( self::NAME );
		$it_could_change_everything = '1' !== get_option( self::FOLLOWS_ITS_PERMISSIONS_OPTION );
		if ( $role && $it_could_change_everything ) {
			foreach ( self::CONTENT_CAPABILITIES_OF_AN_EDITOR as $capability ) {
				$role->add_cap( $capability );
			}
		}
		delete_option( self::FOLLOWS_ITS_PERMISSIONS_OPTION );
		delete_option( self::CUSTOM_ROLES_OPTION );
		add_option( self::MADE_ORDINARY_OPTION, '1', '', false );
	}
}
