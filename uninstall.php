<?php

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( get_users( array( 'role' => 'data_manager' ) ) as $collections_dashboard_user ) {
	$collections_dashboard_user->remove_role( 'data_manager' );
	if ( ! $collections_dashboard_user->roles ) {
		$collections_dashboard_user->set_role( 'subscriber' );
	}
}
remove_role( 'data_manager' );

$collections_dashboard_administrator = get_role( 'administrator' );
if ( $collections_dashboard_administrator ) {
	$collections_dashboard_administrator->remove_cap( 'wpcollections_access' );
	$collections_dashboard_administrator->remove_cap( 'wpcollections_administer' );
}

foreach ( array( 'wpcollections_settings', 'wpcollections_role_version', 'wpcollections_staged_singles', 'wpcollections_history_singles' ) as $collections_dashboard_option ) {
	delete_option( $collections_dashboard_option );
}
delete_post_meta_by_key( '_wpcollections_staged' );
delete_post_meta_by_key( '_wpcollections_staged_at' );
delete_post_meta_by_key( '_wpcollections_history' );
