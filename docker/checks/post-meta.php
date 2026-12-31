<?php
/**
 * Checks how registered post meta (docker/mu-plugins/fixture-post-meta.php) is picked up.
 * Run: npm run wp -- eval-file wp-content/plugins/collections-dashboard/docker/checks/post-meta.php
 */

$detector = new CollectionsDashboard\FieldDetector( new CollectionsDashboard\Settings() );
$values   = new CollectionsDashboard\FieldValues();
$fields   = array_column( array_filter( $detector->fields( 'post' ), static fn( $field ) => 'meta' === $field['source'] ), null, 'name' );
$failed   = 0;
$check    = static function ( string $what, bool $passed ) use ( &$failed ): void {
	$failed += $passed ? 0 : 1;
	WP_CLI::line( ( $passed ? 'ok    ' : 'FAIL  ' ) . $what );
};

$check( 'label comes from register_post_meta()', 'Subtitle' === $fields['subtitle']['label'] );
$check( 'description becomes the help text', 'Shown under the title on the website.' === $fields['subtitle']['instructions'] );
$check( 'integer is a number field', 'number' === $fields['reading_minutes']['type'] );
$check( 'default is passed on', 5 === $fields['reading_minutes']['default_value'] );
$check( 'boolean is a switch', 'true_false' === $fields['is_sponsored']['type'] );
$check( 'REST schema enum becomes a select', 'select' === $fields['mood']['type'] && array( 'calm', 'bold', 'playful' ) === array_column( $fields['mood']['choices'], 'value' ) );
$check( 'a value outside the enum is rejected', null !== $values->rejection( $fields['mood'], 'angry', $values->clean( $fields['mood'], 'angry' ) ) );
$check( 'protected key registered for REST is in the form', $fields['_editor_note']['inForm'] );
$check( 'array of ids with a relation is a relationship', 'relationship' === $fields['related_ids']['type'] && array( 'post' ) === $fields['related_ids']['postTypes'] && $fields['related_ids']['supported'] );
$check( 'non-single key is a list that keeps no order', 'repeater' === $fields['keywords']['type'] && false === $fields['keywords']['isOrdered'] && 'text' === $fields['keywords']['subFields'][0]['type'] );

$post_id = wp_insert_post( array( 'post_title' => 'Meta check', 'post_status' => 'draft' ) );
$values->write( $fields['mood'], $post_id, 'bold' );
$check( 'writing stores the value', 'bold' === get_post_meta( $post_id, 'mood', true ) );
$values->write( $fields['mood'], $post_id, null );
$check( 'clearing deletes the row, so the default applies', ! metadata_exists( 'post', $post_id, 'mood' ) && 'calm' === get_post_meta( $post_id, 'mood', true ) );

$values->write( $fields['keywords'], $post_id, array( array( 'value' => 'green' ), array( 'value' => '' ), array( 'value' => 'blue' ) ) );
$check( 'a list is stored as one row per value, empty ones left out', array( 'green', 'blue' ) === get_post_meta( $post_id, 'keywords', false ) );
$check( 'a list reads back as rows', array( array( 'value' => 'green' ), array( 'value' => 'blue' ) ) === $values->read( $fields['keywords'], $post_id ) );
$values->write( $fields['related_ids'], $post_id, array( $post_id ) );
$check( 'a relationship is stored as an array of ids', array( $post_id ) === get_post_meta( $post_id, 'related_ids', true ) );

$data_manager = get_user_by( 'login', 'data_manager' );
$editor       = get_users( array( 'role' => 'editor', 'number' => 1 ) )[0] ?? null;
$previous     = get_current_user_id();
wp_set_current_user( $data_manager->ID );
$check( "a data manager is held to the key's own auth_callback", '' !== CollectionsDashboard\Sources\MetaSource::read_only_reason( $fields['_editor_note'], $post_id, 'post' ) );
$check( 'a data manager may change a key without its own auth_callback', '' === CollectionsDashboard\Sources\MetaSource::read_only_reason( $fields['subtitle'], $post_id, 'post' ) );
if ( $editor ) {
	wp_set_current_user( $editor->ID );
	$check( 'an editor is asked through edit_post_meta', '' === CollectionsDashboard\Sources\MetaSource::read_only_reason( $fields['_editor_note'], $post_id, 'post' ) );
}
wp_set_current_user( $previous );
wp_delete_post( $post_id, true );

$failed ? WP_CLI::error( "$failed failed" ) : WP_CLI::success( 'All passed' );
