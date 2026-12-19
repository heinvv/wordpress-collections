<?php

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( get_users( array( 'role' => 'data_manager' ) ) as $wordpress_collections_user ) {
	$wordpress_collections_user->remove_role( 'data_manager' );
	if ( ! $wordpress_collections_user->roles ) {
		$wordpress_collections_user->set_role( 'subscriber' );
	}
}
remove_role( 'data_manager' );

$wordpress_collections_administrator = get_role( 'administrator' );
if ( $wordpress_collections_administrator ) {
	$wordpress_collections_administrator->remove_cap( 'wpcollections_access' );
	$wordpress_collections_administrator->remove_cap( 'wpcollections_administer' );
}

foreach ( array( 'wpcollections_settings', 'wpcollections_role_version', 'wpcollections_staged_singles', 'wpcollections_history_singles' ) as $wordpress_collections_option ) {
	delete_option( $wordpress_collections_option );
}
delete_post_meta_by_key( '_wpcollections_staged' );
delete_post_meta_by_key( '_wpcollections_staged_at' );
delete_post_meta_by_key( '_wpcollections_history' );
