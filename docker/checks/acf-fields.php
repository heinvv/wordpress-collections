<?php
/**
 * Saves and reads back every free ACF field type, and tries values that must be refused.
 * Needs docker/mu-plugins/fixture-acf-fields.php.
 * Run: npm run wp -- eval-file wp-content/plugins/wordpress-collections/docker/checks/acf-fields.php
 */

use WordPressCollections\FieldDetector;
use WordPressCollections\FieldValues;
use WordPressCollections\Settings;

require_once ABSPATH . 'wp-admin/includes/image.php';

$failed = 0;
$check  = static function ( string $what, bool $passed, string $detail = '' ) use ( &$failed ): void {
	$failed += $passed ? 0 : 1;
	WP_CLI::line( ( $passed ? 'ok    ' : 'FAIL  ' ) . $what . ( $passed || '' === $detail ? '' : "\n      $detail" ) );
};

wp_set_current_user( get_user_by( 'login', 'data_manager' )->ID );

$fields = array();
foreach ( ( new FieldDetector( new Settings() ) )->fields( 'field_test' ) as $field ) {
	if ( 'Every field' === $field['group'] ) {
		$fields[ $field['name'] ] = $field;
	}
}
$values = new FieldValues();

$check( 'Tabs, accordions and messages are not fields', ! array_intersect( array( 'basic', 'more', 'message' ), array_keys( $fields ) ) );
$check( 'Tabs become sections', 'Choice' === ( $fields['select']['section'] ?? '' ) );
$check( 'Google Map is shown as not editable here', isset( $fields['google_map'] ) && ! $fields['google_map']['supported'] );
$check( 'Icon picker is shown as not editable here', isset( $fields['icon_picker'] ) && ! $fields['icon_picker']['supported'] );
$unsupported = array_keys( array_filter( $fields, static fn( $f ) => ! $f['supported'] ) );
$check( 'Every other type is editable', array( 'google_map', 'icon_picker' ) === array_values( $unsupported ), implode( ', ', $unsupported ) );
$check( 'Text keeps placeholder and required', 'Short text' === ( $fields['text']['placeholder'] ?? '' ) && $fields['text']['required'] );
$check( 'Number keeps min, max and suffix', 1 == ( $fields['number']['min'] ?? null ) && 10 == ( $fields['number']['max'] ?? null ) && 'kg' === ( $fields['number']['append'] ?? null ) );
$check( 'Checkbox default is a list', array( 'red' ) === ( $fields['checkbox']['default_value'] ?? null ) );
$check( 'Radio with "other" accepts own values', ! empty( $fields['radio']['allowCustom'] ) );
$check( 'Multiple select is multiple', $fields['select_multiple']['multiple'] );
$check( 'Taxonomy as checkboxes is multiple', $fields['taxonomy']['multiple'] );
$check( 'Conditional field keeps its condition', (bool) $fields['conditional']['conditions'] );
$check( 'Group has its sub fields', 2 === count( $fields['group']['subFields'] ?? array() ) );

$upload = wp_upload_bits( 'acf-check.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC' ) );
$image  = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'acf-check' ), $upload['file'] );
wp_update_attachment_metadata( $image, wp_generate_attachment_metadata( $image, $upload['file'] ) );
$post     = wp_insert_post( array( 'post_title' => 'A post', 'post_status' => 'publish' ) );
$page     = wp_insert_post( array( 'post_title' => 'A page', 'post_type' => 'page', 'post_status' => 'publish' ) );
$extra    = array(
	wp_insert_post( array( 'post_title' => 'B', 'post_status' => 'publish' ) ),
	wp_insert_post( array( 'post_title' => 'C', 'post_status' => 'publish' ) ),
);
$category = (int) get_option( 'default_category' );
$editor   = get_user_by( 'login', 'editor' )->ID;
$admin    = get_user_by( 'login', 'admin' )->ID;
$entry    = wp_insert_post( array( 'post_title' => 'Every field', 'post_type' => 'field_test', 'post_status' => 'publish' ) );

$group_key = $fields['group']['subFields'][0]['key'];
$group_tf  = $fields['group']['subFields'][1]['key'];

// name => [ value to save, value expected back, values that must be refused ]
$cases = array(
	'text'             => array( 'Hello', 'Hello', array() ),
	'textarea'         => array( "Line one\nLine two", "Line one\nLine two", array() ),
	'number'           => array( '7', '7', array( 'seven', '11', '0' ) ),
	'range'            => array( '55', '55', array( '101', 'x' ) ),
	'email'            => array( 'someone@example.com', 'someone@example.com', array( 'not an email' ) ),
	'url'              => array( 'https://example.com/a', 'https://example.com/a', array( 'javascript:alert(1)' ) ),
	'password'         => array( 'secret', 'secret', array() ),
	'image'            => array( $image, $image, array( $post ) ),
	'file'             => array( $image, $image, array( 999999 ) ),
	'wysiwyg'          => array( '<p>Hi <strong>there</strong></p>', '<p>Hi <strong>there</strong></p>', array() ),
	'oembed'           => array( 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', array() ),
	'select'           => array( 'green', 'green', array( 'purple' ) ),
	'select_multiple'  => array( array( 'red', 'blue' ), array( 'red', 'blue' ), array( array( 'purple' ) ) ),
	'checkbox'         => array( array( 'green', 'my own' ), array( 'green', 'my own' ), array() ),
	'radio'            => array( 'something else', 'something else', array() ),
	'button_group'     => array( 'blue', 'blue', array( 'purple' ) ),
	'true_false'       => array( true, true, array() ),
	'link'             => array( array( 'title' => 'Read', 'url' => 'https://example.com', 'target' => '_blank' ), array( 'title' => 'Read', 'url' => 'https://example.com', 'target' => '_blank' ), array() ),
	'post_object'      => array( $post, $post, array( $page ) ),
	'post_objects'     => array( array( $post, $page ), array( $post, $page ), array() ),
	'page_link'        => array( $page, $page, array( $post ) ),
	'relationship'     => array( array( $post ), array( $post ), array( array( $page ) ) ),
	'taxonomy'         => array( array( $category ), array( $category ), array( array( 999999 ) ) ),
	'user'             => array( $editor, $editor, array( $admin ) ),
	'date_picker'      => array( '20261219', '20261219', array( '19/12/2026', '20261340' ) ),
	'date_time_picker' => array( '2026-12-19 14:30:00', '2026-12-19 14:30:00', array( '2026-12-19' ) ),
	'time_picker'      => array( '14:30:00', '14:30:00', array( '25:00:00' ) ),
	'color_picker'     => array( '#ff0066', '#ff0066', array( 'red;}' ) ),
	'group'            => array( array( $group_key => 'Inside', $group_tf => true ), array( $group_key => 'Inside', $group_tf => true ), array() ),
);

foreach ( $cases as $name => [ $good, $expected, $bad_values ] ) {
	$field = $fields[ $name ];
	$clean = $values->clean( $field, $good, null );
	$issue = $values->problem( $field, $clean ) ?? $values->rejection( $field, $good, $clean );
	if ( null === $issue ) {
		$values->write( $field, $entry, $clean );
		acf_flush_value_cache( $entry, $field['name'] );
	}
	$back = $values->read( $field, $entry );
	$check( "$name saves and reads back", null === $issue && FieldValues::is_same( $back, $expected ), 'problem: ' . var_export( $issue, true ) . ' read: ' . wp_json_encode( $back ) );
	foreach ( $bad_values as $bad ) {
		$clean = $values->clean( $field, $bad, null );
		$issue = $values->problem( $field, $clean ) ?? $values->rejection( $field, $bad, $clean );
		$check( "$name refuses " . wp_json_encode( $bad ), null !== $issue, 'cleaned to ' . wp_json_encode( $clean ) );
	}
}

$check( 'ACF sees the saved date in its own format', '19/12/2026' === get_field( 'date_picker', $entry ) );
$check( 'ACF returns the image as an array', is_array( get_field( 'image', $entry ) ) );
$check( 'Taxonomy field does not change the entry\'s terms (save_terms off)', ! has_term( $category, 'category', $entry ) );

$text  = $fields['text'];
$issue = $values->problem( $text, $values->clean( $text, str_repeat( 'x', 30 ) ) );
$check( 'Text longer than its limit is refused', null !== $issue, var_export( $issue, true ) );
$issue = $values->problem( $text, $values->clean( $text, '' ) );
$check( 'Required text cannot be emptied', null !== $issue );
$issue = $values->problem( $fields['relationship'], $values->clean( $fields['relationship'], array( $post, $extra[0], $extra[1] ) ) );
$check( 'Relationship above its maximum is refused', null !== $issue );
$clean = $values->clean( $fields['wysiwyg'], '<p>ok</p><script>alert(1)</script>' );
$check( 'Scripts are removed from rich text for data managers', ! str_contains( (string) $clean, '<script' ) );
$values->write( $fields['true_false'], $entry, $values->clean( $fields['true_false'], false ) );
acf_flush_value_cache( $entry, 'true_false' );
$check( 'Switching off saves "0", not empty', '0' === (string) get_post_meta( $entry, 'true_false', true ) );
$values->write( $fields['select'], $entry, $values->clean( $fields['select'], null ) );
acf_flush_value_cache( $entry, 'select' );
$check( 'A select that allows nothing can be emptied', null === $values->read( $fields['select'], $entry ) );

foreach ( array_merge( array( $entry, $post, $page ), $extra ) as $id ) {
	wp_delete_post( $id, true );
}
wp_delete_attachment( $image, true );

WP_CLI::line( $failed ? "$failed failed" : 'All passed' );
