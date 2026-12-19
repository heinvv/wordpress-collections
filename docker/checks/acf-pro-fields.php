<?php
/**
 * Saves and reads back the Pro field types, and the options page.
 * Needs ACF Pro or Secure Custom Fields, and docker/mu-plugins/fixture-acf-*.php.
 * Run: npm run wp -- eval-file wp-content/plugins/wordpress-collections/docker/checks/acf-pro-fields.php
 */

use WordPressCollections\FieldDetector;
use WordPressCollections\FieldValues;
use WordPressCollections\Settings;

require_once ABSPATH . 'wp-admin/includes/image.php';

if ( ! acf_get_setting( 'pro' ) ) {
	WP_CLI::error( 'ACF Pro or Secure Custom Fields must be active.' );
}

$failed = 0;
$check  = static function ( string $what, bool $passed, string $detail = '' ) use ( &$failed ): void {
	$failed += $passed ? 0 : 1;
	WP_CLI::line( ( $passed ? 'ok    ' : 'FAIL  ' ) . $what . ( $passed || '' === $detail ? '' : "\n      $detail" ) );
};

wp_set_current_user( get_user_by( 'login', 'data_manager' )->ID );

$detector = new FieldDetector( new Settings() );
$values   = new FieldValues();
$fields   = array();
foreach ( $detector->fields( 'field_test' ) as $field ) {
	if ( 'Pro fields' === $field['group'] ) {
		$fields[ $field['name'] ] = $field;
	}
}
$sub = static function ( array $field ): array {
	$keys = array();
	foreach ( $field['subFields'] ?? array() as $sub_field ) {
		$keys[ $sub_field['name'] ] = $sub_field['key'];
	}
	return $keys;
};
// Saves like the app does: clean, check, write, then read back.
$save = static function ( array $field, int|string $object_id, mixed $value, mixed $current = null ) use ( $values ): array {
	$clean = $values->clean( $field, $value, $current );
	$issue = $values->problem( $field, $clean ) ?? $values->rejection( $field, $value, $clean );
	if ( null === $issue ) {
		$values->write( $field, $object_id, $clean );
		acf_flush_value_cache( $object_id, $field['name'] );
	}
	return array( $issue, $values->read( $field, $object_id ) );
};

$check( 'Repeater, flexible content and gallery are editable', $fields['repeater']['supported'] && $fields['blocks']['supported'] && $fields['gallery']['supported'] );
$check( 'A seamless clone shows the cloned fields', isset( $fields['email'], $fields['url'] ) && ! isset( $fields['clone_seamless'] ) );
$check( 'A clone shown as a group is editable as a group', 'group' === ( $fields['clone_group']['type'] ?? '' ) && $fields['clone_group']['supported'] );
$check( 'Nav menu (Secure Custom Fields only) is shown as not editable here', isset( $fields['nav_menu'] ) && ! $fields['nav_menu']['supported'] );
$check( 'The repeater knows its maximum and button text', 3 == ( $fields['repeater']['max'] ?? 0 ) && 'Add person' === $fields['repeater']['buttonLabel'] );
$check( 'Flexible content lists its layouts', array( 'text_block', 'quote_block' ) === array_column( $fields['blocks']['layouts'] ?? array(), 'name' ) );

$attach = static function ( string $name ): int {
	$upload = wp_upload_bits( $name, null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC' ) );
	$id     = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $name ), $upload['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	return $id;
};
$images = array( $attach( 'pro-1.png' ), $attach( 'pro-2.png' ), $attach( 'pro-3.png' ), $attach( 'pro-4.png' ) );
$entry  = wp_insert_post( array( 'post_title' => 'Pro fields', 'post_type' => 'field_test', 'post_status' => 'publish' ) );

// Repeater.
$r     = $sub( $fields['repeater'] );
$links = $sub( $fields['repeater']['subFields'][4] );
$rows  = array(
	array( $r['person_name'] => 'Ada', $r['person_photo'] => $images[0], $r['person_is_lead'] => true, $r['person_role'] => 'Lead', $r['person_links'] => array( array( $links['person_link'] => 'https://example.com/ada' ) ) ),
	array( $r['person_name'] => 'Grace', $r['person_photo'] => null, $r['person_is_lead'] => false, $r['person_role'] => null, $r['person_links'] => null ),
);
[ $issue, $back ] = $save( $fields['repeater'], $entry, $rows );
$check( 'Repeater rows save and read back', null === $issue && 2 === count( (array) $back ) && 'Grace' === ( $back[1][ $r['person_name'] ] ?? '' ), var_export( $issue, true ) . ' ' . wp_json_encode( $back ) );
$check( 'Nested repeater keeps its rows', 'https://example.com/ada' === ( $back[0][ $r['person_links'] ][0][ $links['person_link'] ] ?? '' ) );
$check( 'ACF reads the repeater the usual way', 'Ada' === ( get_field( 'repeater', $entry )[0]['person_name'] ?? '' ) && 2 === (int) get_post_meta( $entry, 'repeater', true ) );
$check( 'Image inside a repeater row is kept', $images[0] === ( $back[0][ $r['person_photo'] ] ?? 0 ) );

[ $issue ] = $save( $fields['repeater'], $entry, array_fill( 0, 4, array( $r['person_name'] => 'Too many' ) ), $back );
$check( 'More rows than the maximum are refused', null !== $issue );
$people_links = $fields['repeater']['subFields'][4];
$people_links_limited = array_replace( $fields['repeater'], array( 'subFields' => array_replace( $fields['repeater']['subFields'], array( 4 => array_replace( $people_links, array( 'max' => 1 ) ) ) ) ) );
$issue = $values->problem( $people_links_limited, array( array( $r['person_name'] => 'Ada', $r['person_links'] => array( array( $links['person_link'] => 'https://a.example' ), array( $links['person_link'] => 'https://b.example' ) ) ) ) );
$check( 'The maximum of a repeater inside a row is checked', null !== $issue, var_export( $issue, true ) );
[ $issue ] = $save( $fields['repeater'], $entry, array( array( $r['person_name'] => '' ) ), $back );
$check( 'A required field inside a row is checked', null !== $issue );
[ $issue ] = $save( $fields['repeater'], $entry, array( array( $r['person_name'] => 'Hidden role', $r['person_is_lead'] => false, $r['person_role'] => '' ) ), $back );
$check( 'A sub field hidden by its condition is not checked', null === $issue, var_export( $issue, true ) );
[ $issue, $back ] = $save( $fields['repeater'], $entry, array( array( $r['person_name'] => 'Grace' ) ), $back );
acf_flush_value_cache( $entry, 'repeater' );
$check( 'Removing rows removes them in WordPress', 1 === (int) get_post_meta( $entry, 'repeater', true ) && '' === (string) get_post_meta( $entry, 'repeater_1_person_name', true ) );
[ $issue, $back ] = $save( $fields['repeater'], $entry, null, $back );
$check( 'A repeater can be emptied', null === $issue && ! $back );

// Flexible content.
$text_fields  = $fields['blocks']['layouts'][0]['subFields'];
$quote_fields = $fields['blocks']['layouts'][1]['subFields'];
$blocks       = array(
	array( 'acf_fc_layout' => 'quote_block', $quote_fields[0]['key'] => 'Simple is hard.', $quote_fields[1]['key'] => 'Someone' ),
	array( 'acf_fc_layout' => 'text_block', $text_fields[0]['key'] => '<p>Body</p>' ),
	array( 'acf_fc_layout' => 'not_a_layout', 'x' => 'y' ),
);
[ $issue, $back ] = $save( $fields['blocks'], $entry, $blocks );
$check( 'Flexible content saves its blocks in order', null === $issue && array( 'quote_block', 'text_block' ) === array_column( (array) $back, 'acf_fc_layout' ), var_export( $issue, true ) . ' ' . wp_json_encode( $back ) );
$check( 'Unknown layouts are dropped', 2 === count( (array) $back ) );
$check( 'ACF reads the flexible content the usual way', 'Simple is hard.' === ( get_field( 'blocks', $entry )[0]['block_quote'] ?? '' ) );

// Gallery.
[ $issue, $back ] = $save( $fields['gallery'], $entry, array( $images[2], $images[0] ) );
$check( 'Gallery saves in the chosen order', null === $issue && array( $images[2], $images[0] ) === $back );
[ $issue ] = $save( $fields['gallery'], $entry, $images, $back );
$check( 'Gallery above its maximum is refused', null !== $issue );

// Clone shown as a group.
$c = $sub( $fields['clone_group'] );
[ $issue, $back ] = $save( $fields['clone_group'], $entry, array( $c['clone_group_email'] ?? array_values( $c )[0] => 'clone@example.com' ) );
$check( 'A clone shown as a group saves', null === $issue && 'clone@example.com' === ( array_values( (array) $back )[0] ?? '' ), var_export( $issue, true ) . ' ' . wp_json_encode( $back ) );
$check( 'ACF reads the clone the usual way', 'clone@example.com' === ( get_field( 'clone_group', $entry )['clone_group_email'] ?? get_field( 'clone_group', $entry )['email'] ?? '' ), wp_json_encode( get_field( 'clone_group', $entry ) ) );

// Seamless clone: its fields are saved under the cloned field's name.
[ $issue, $back ] = $save( $fields['email'], $entry, 'seamless@example.com' );
$check( 'A field from a seamless clone saves and reads back', null === $issue && 'seamless@example.com' === $back, var_export( $issue, true ) . ' ' . wp_json_encode( $back ) );
$check( 'ACF reads it under the cloned field\'s name', 'seamless@example.com' === get_field( 'email', $entry ) );
[ $issue ] = $save( $fields['email'], $entry, 'not an email' );
$check( 'A field from a seamless clone is still checked', null !== $issue );
[ , $back ] = $save( $fields['url'], $entry, 'https://example.com/seamless' );
acf_flush_value_cache( $entry, 'email' );
$check( 'Saving one cloned field leaves the other alone', 'https://example.com/seamless' === $back && 'seamless@example.com' === get_field( 'email', $entry ) );

// Options page.
$single = array();
foreach ( $detector->single_fields( 'ftp-site-settings' ) as $field ) {
	$single[ $field['name'] ] = $field;
}
$check( 'The options page shows up as a single entry', in_array( 'ftp-site-settings', array_column( $detector->singles(), 'name' ), true ) );
[ $issue, $back ] = $save( $single['phone'], 'options', '+31 20 123 4567' );
$check( 'Options page text saves', null === $issue && '+31 20 123 4567' === $back && '+31 20 123 4567' === get_field( 'phone', 'option' ) );
$h = $sub( $single['opening_hours'] );
[ $issue ] = $save( $single['opening_hours'], 'options', array( array( $h['day'] => 'Monday', $h['hours'] => '9-17' ) ) );
$check( 'Options page repeater saves', null === $issue && 'Monday' === ( get_field( 'opening_hours', 'option' )[0]['day'] ?? '' ) );

wp_delete_post( $entry, true );
foreach ( $images as $image ) {
	wp_delete_attachment( $image, true );
}
delete_field( 'phone', 'option' );
delete_field( 'opening_hours', 'option' );

WP_CLI::line( $failed ? "$failed failed" : 'All passed' );
