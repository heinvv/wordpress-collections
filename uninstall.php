<?php

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( get_users( array( 'role' => 'data_manager' ) ) as $collections_dashboard_user ) {
	$collections_dashboard_user->remove_role( 'data_manager' );
	if ( ! $collections_dashboard_user->roles ) {
		$collections_dashboard_user->set_role( 'subscriber' );
	}
}
remove_role( 'data_manager' );

foreach ( array_keys( wp_roles()->roles ) as $collections_dashboard_role_name ) {
	$collections_dashboard_role_object = get_role( $collections_dashboard_role_name );
	if ( $collections_dashboard_role_object ) {
		$collections_dashboard_role_object->remove_cap( 'wpcollections_access' );
		$collections_dashboard_role_object->remove_cap( 'wpcollections_administer' );
	}
}

foreach ( array( 'wpcollections_settings', 'wpcollections_role_version', 'wpcollections_role_defaults', 'wpcollections_staged_singles', 'wpcollections_history_singles', 'wpcollections_slot_content' ) as $collections_dashboard_option ) {
	delete_option( $collections_dashboard_option );
}
delete_post_meta_by_key( '_wpcollections_staged' );
delete_post_meta_by_key( '_wpcollections_staged_at' );
delete_post_meta_by_key( '_wpcollections_history' );
delete_option( 'wpcollections_setup_guide' );
delete_option( 'wpcollections_setup_guide_open' );
delete_metadata( 'user', 0, 'wpcollections_saw_wordpress_closed_note', '', true );
delete_option( 'wpcollections_data_manager_follows_permissions' );
