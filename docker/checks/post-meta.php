<?php
/**
 * Checks how registered post meta (docker/mu-plugins/fixture-post-meta.php) is picked up.
 * Run: npm run wp -- eval-file wp-content/plugins/wordpress-collections/docker/checks/post-meta.php
 */

$detector = new WordPressCollections\FieldDetector( new WordPressCollections\Settings() );
$values   = new WordPressCollections\FieldValues();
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
$check( 'array type stays read-only', ! $fields['related_ids']['supported'] );
$check( 'non-single key stays read-only', ! $fields['keywords']['supported'] );

$post_id = wp_insert_post( array( 'post_title' => 'Meta check', 'post_status' => 'draft' ) );
$values->write( $fields['mood'], $post_id, 'bold' );
$check( 'writing stores the value', 'bold' === get_post_meta( $post_id, 'mood', true ) );
$values->write( $fields['mood'], $post_id, null );
$check( 'clearing deletes the row, so the default applies', ! metadata_exists( 'post', $post_id, 'mood' ) && 'calm' === get_post_meta( $post_id, 'mood', true ) );
wp_delete_post( $post_id, true );

$failed ? WP_CLI::error( "$failed failed" ) : WP_CLI::success( 'All passed' );
