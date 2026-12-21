<?php
/**
 * Checks giving and taking away access on the People page.
 * Run: npm run wp -- eval-file wp-content/plugins/collections-dashboard/docker/checks/people.php
 */

use CollectionsDashboard\People;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;

$failed = 0;
$check  = static function ( string $what, bool $passed ) use ( &$failed ): void {
	$failed += $passed ? 0 : 1;
	WP_CLI::line( ( $passed ? 'ok    ' : 'FAIL  ' ) . $what );
};
$make = static function ( string $login, array $roles ): WP_User {
	$id   = wp_insert_user( array( 'user_login' => $login, 'user_email' => $login . '@example.com', 'user_pass' => $login, 'role' => array_shift( $roles ) ) );
	$user = get_userdata( $id );
	foreach ( $roles as $role ) {
		$user->add_role( $role );
	}
	return get_userdata( $id );
};
foreach ( array( 'check-editor', 'check-both', 'check-admin', 'check-new@example.com' ) as $login ) {
	$old = get_user_by( 'login', $login );
	if ( $old ) {
		require_once ABSPATH . 'wp-admin/includes/user.php';
		wp_delete_user( $old->ID );
	}
}

$people = new People( new Settings() );
wp_set_current_user( get_user_by( 'login', 'admin' )->ID );

$editor = $make( 'check-editor', array( 'editor' ) );
$both   = $make( 'check-both', array( 'editor', Role::NAME ) );
$admin  = $make( 'check-admin', array( 'administrator' ) );

$result = $people->connect( 0 );
$check( 'Nothing chosen asks to choose someone', is_wp_error( $result ) && str_contains( $result->get_error_message(), 'Choose' ) );

$check( 'Another administrator cannot be made data manager', is_wp_error( $people->connect( $admin->ID ) ) && in_array( 'administrator', get_userdata( $admin->ID )->roles, true ) );
$check( 'You cannot change yourself', is_wp_error( $people->connect( get_current_user_id() ) ) );

$result = $people->connect( $editor->ID );
$roles = get_userdata( $editor->ID )->roles;
sort( $roles );
$check( 'An editor becomes data manager and stays an editor', ! is_wp_error( $result ) && array( Role::NAME, 'editor' ) === $roles );
$check( 'They are closed out of the dashboard', Role::is_locked_out_of_wordpress( get_userdata( $editor->ID ) ) );
$check( 'They show up in the list', in_array( $editor->ID, array_column( $people->all(), 'id' ), true ) );

WP_Session_Tokens::get_instance( $editor->ID )->create( time() + HOUR_IN_SECONDS );
$check( 'Taking away access leaves their own role', true === $people->disconnect( $editor->ID ) && array_values( get_userdata( $editor->ID )->roles ) === array( 'editor' ) );
$check( 'They are signed out everywhere', ! WP_Session_Tokens::get_instance( $editor->ID )->get_all() );
$check( 'Someone who is no longer a data manager cannot be "taken away"', is_wp_error( $people->disconnect( $editor->ID ) ) );

$check( 'Someone with two roles is listed', in_array( $both->ID, array_column( $people->all(), 'id' ), true ) );
$people->disconnect( $both->ID );
$check( 'Taking away access keeps their other role', in_array( 'editor', get_userdata( $both->ID )->roles, true ) );
$check( 'They are not closed out of the dashboard any more', ! Role::is_locked_out_of_wordpress( get_userdata( $both->ID ) ) );

$check( 'An invalid email is refused', is_wp_error( $people->invite( 'X', 'not-an-email' ) ) );
$check( 'An email that already has an account is refused', is_wp_error( $people->invite( 'X', 'check-editor@example.com' ) ) );
$result = $people->invite( 'New Person', 'check-new@example.com' );
$new    = get_user_by( 'email', 'check-new@example.com' );
$check( 'Inviting creates a data manager', ! is_wp_error( $result ) && $new && $new->roles === array( Role::NAME ) );
$check( 'The invitation email was sent', ! is_wp_error( $result ) && ! empty( $result['emailed'] ) );
$check( 'An invited person has no admin bar', $new && 'false' === get_user_meta( $new->ID, 'show_admin_bar_front', true ) );

wp_set_current_user( get_user_by( 'login', 'editor' )->ID );
$check( 'An editor cannot give access', is_wp_error( $people->connect( get_user_by( 'login', 'author' )->ID ) ) || ! current_user_can( Role::ADMINISTER ) );
$check( 'An editor cannot manage People', ! current_user_can( Role::ADMINISTER ) );

require_once ABSPATH . 'wp-admin/includes/user.php';
foreach ( array( $editor->ID, $both->ID, $admin->ID, $new ? $new->ID : 0 ) as $id ) {
	$id && wp_delete_user( $id );
}

WP_CLI::line( $failed ? "$failed failed" : 'All passed' );
