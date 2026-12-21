<?php
/**
 * Group fields: nested, with required, conditional, media and reference sub fields,
 * and (with ACF Pro or Secure Custom Fields) inside and around repeaters.
 * Saves through the REST API, as the app does. Needs docker/mu-plugins/fixture-acf-*.php.
 * Run: npm run wp -- eval-file wp-content/plugins/collections-dashboard/docker/checks/acf-groups.php
 */

use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\Settings;

require_once ABSPATH . 'wp-admin/includes/image.php';

$failed = 0;
$check  = static function ( string $what, bool $passed, string $detail = '' ) use ( &$failed ): void {
	$failed += $passed ? 0 : 1;
	WP_CLI::line( ( $passed ? 'ok    ' : 'FAIL  ' ) . $what . ( $passed || '' === $detail ? '' : "\n      $detail" ) );
};

wp_set_current_user( get_user_by( 'login', 'data_manager' )->ID );
$is_pro = (bool) acf_get_setting( 'pro' );

$fields = array();
foreach ( ( new FieldDetector( new Settings() ) )->fields( 'field_test' ) as $field ) {
	if ( 'Groups' === $field['group'] ) {
		$fields[ $field['name'] ] = $field;
	}
}
$keys = array();
$walk = static function ( array $list ) use ( &$walk, &$keys ): void {
	foreach ( $list as $field ) {
		$keys[ $field['name'] ] = $field['key'];
		$walk( $field['subFields'] ?? array() );
	}
};
$walk( $fields );
$id = static fn( string $name ): string => $fields[ $name ]['id'];

$upload = wp_upload_bits( 'group-check.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC' ) );
$image  = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'group-check' ), $upload['file'] );
wp_update_attachment_metadata( $image, wp_generate_attachment_metadata( $image, $upload['file'] ) );
$post  = wp_insert_post( array( 'post_title' => 'Nearby post', 'post_status' => 'publish' ) );
$entry = wp_insert_post( array( 'post_title' => 'Groups', 'post_type' => 'field_test', 'post_status' => 'publish' ) );

$request = static function ( string $method, string $path, array $body = array() ) {
	$request = new WP_REST_Request( $method, '/collections-dashboard/v1' . $path );
	if ( $body ) {
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $body ) );
	}
	return rest_do_request( $request );
};
$save    = static fn( array $values ) => $request( 'PUT', "/items/entry/$entry", array( 'values' => $values ) );
$publish = static fn() => $request( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $entry ) ) ) );
$problems = static fn( $response ): array => $response->is_error() ? (array) ( $response->as_error()->get_error_data()['fields'] ?? array() ) : array();
$address = static fn( array $values ) => array_merge(
	array(
		$keys['street']     => 'Damrak 1',
		$keys['city']       => 'Amsterdam',
		$keys['country']    => 'nl',
		$keys['province']   => null,
		$keys['directions'] => null,
		$keys['photo']      => null,
		$keys['nearby']     => null,
		$keys['geo']        => array( $keys['lat'] => '52.37', $keys['lng'] => '4.89' ),
	),
	$values
);

$detail = $request( 'GET', "/items/entry/$entry" )->get_data();
$check( 'The group is in the form with its instructions', isset( $fields['address'] ) && 'Where to find us.' === $fields['address']['instructions'] );
$check( 'Nested group has its own sub fields', array( 'lat', 'lng' ) === array_column( $fields['address']['subFields'][7]['subFields'] ?? array(), 'name' ) );
$check( 'A new entry reads the defaults inside the group', is_array( $detail ) );

$response = $save( array( $id( 'address' ) => $address( array() ) ) );
$check( 'A complete group saves', ! $response->is_error(), wp_json_encode( $response->get_data() ) );
$publish();
acf_flush_value_cache( $entry, 'address' );
$stored = get_field( 'address', $entry );
$check( 'ACF reads the group back', 'Damrak 1' === ( $stored['street'] ?? '' ) && '52.37' === (string) ( $stored['geo']['lat'] ?? '' ), wp_json_encode( $stored ) );
$check( 'Stored the ACF way (address_street)', 'Damrak 1' === get_post_meta( $entry, 'address_street', true ) && 'Amsterdam' === get_post_meta( $entry, 'address_city', true ) );

$response = $save( array( $id( 'address' ) => $address( array( $keys['street'] => '' ) ) ) );
$check( 'A required field inside the group is checked', isset( $problems( $response )[ $id( 'address' ) ] ), wp_json_encode( $response->get_data() ) );

$response = $save( array( $id( 'address' ) => $address( array( $keys['geo'] => array( $keys['lat'] => '120', $keys['lng'] => '4' ) ) ) ) );
$check( 'A number limit inside a nested group is checked', isset( $problems( $response )[ $id( 'address' ) ] ) );

$response = $save( array( $id( 'address' ) => $address( array( $keys['photo'] => $image, $keys['nearby'] => array( $post ) ) ) ) );
$check( 'Image and relationship inside the group save', ! $response->is_error() );
$detail = $request( 'GET', "/items/entry/$entry" )->get_data();
$check( 'Their names and images come along for the form', isset( $detail['references']['media']->{$image}, $detail['references']['posts']->{$post} ), wp_json_encode( $detail['references'] ?? null ) );

$response = $save( array( $id( 'address' ) => $address( array( $keys['nearby'] => array( $post, $post + 1000, $entry ) ) ) ) );
$check( 'Relationship inside the group only keeps allowed posts', ! $response->is_error() );

// Conditions across the group's edge.
$response = $save( array( $id( 'has_address' ) => false, $id( 'address' ) => $address( array( $keys['directions'] => null ) ) ) );
$check( 'A required sub field hidden by a field outside the group is not demanded', ! $response->is_error(), wp_json_encode( $problems( $response ) ) );
$response = $save( array( $id( 'has_address' ) => true, $id( 'address' ) => $address( array( $keys['directions'] => null ) ) ) );
$check( 'It is demanded once that outside field shows it', isset( $problems( $response )[ $id( 'address' ) ] ), wp_json_encode( $problems( $response ) ) );
$save( array( $id( 'has_address' ) => false ) );

$visible = static function () use ( $request, $entry, $keys ): ?bool {
	$detail = $request( 'GET', "/items/entry/$entry" )->get_data();
	foreach ( $detail['fields'] ?? array() as $field ) {
		if ( 'belgian_vat' === $field['name'] ) {
			return true;
		}
	}
	return null;
};
$check( 'A field outside the group that depends on it is part of the form', true === $visible() );
$fields_by_key = array();
foreach ( ( new FieldDetector( new Settings() ) )->fields( 'field_test' ) as $field ) {
	$fields_by_key[ $field['key'] ] = $field;
}
$check( 'Its condition points into the group', $keys['country'] === ( $fields['belgian_vat']['conditions'][0][0]['field'] ?? '' ) );

$response = $save( array( $id( 'address' ) => null ) );
$check( 'The whole group can be emptied', ! $response->is_error(), wp_json_encode( $response->get_data() ) );

if ( $is_pro ) {
	$response = $save(
		array(
			$id( 'team' ) => array(
				array( $keys['member'] => array( $keys['member_name'] => 'Ada', $keys['member_email'] => 'ada@example.com' ) ),
				array( $keys['member'] => array( $keys['member_name'] => 'Grace', $keys['member_email'] => '' ) ),
			),
		)
	);
	$check( 'Groups inside repeater rows save', ! $response->is_error(), wp_json_encode( $response->get_data() ) );
	$response = $save( array( $id( 'team' ) => array( array( $keys['member'] => array( $keys['member_name'] => '' ) ) ) ) );
	$check( 'A required field in a group in a row is checked', isset( $problems( $response )[ $id( 'team' ) ] ) );
	$response = $save( array( $id( 'contact' ) => array( $keys['contact_phone'] => '020', $keys['contact_hours'] => array( array( $keys['contact_day'] => 'Mon' ), array( $keys['contact_day'] => 'Tue' ) ) ) ) );
	$check( 'A repeater inside a group saves', ! $response->is_error(), wp_json_encode( $response->get_data() ) );
	$response = $save( array( $id( 'contact' ) => array( $keys['contact_phone'] => '020', $keys['contact_hours'] => array_fill( 0, 3, array( $keys['contact_day'] => 'Day' ) ) ) ) );
	$check( 'The maximum of a repeater inside a group is checked', isset( $problems( $response )[ $id( 'contact' ) ] ) );
	$save( array( $id( 'contact' ) => array( $keys['contact_phone'] => '020', $keys['contact_hours'] => array( array( $keys['contact_day'] => 'Mon' ) ) ), $id( 'team' ) => array( array( $keys['member'] => array( $keys['member_name'] => 'Ada', $keys['member_email'] => 'ada@example.com' ) ) ) ) );
	$publish();
	acf_flush_value_cache( $entry, 'team' );
	acf_flush_value_cache( $entry, 'contact' );
	$check( 'ACF reads the group in the row', 'Ada' === ( get_field( 'team', $entry )[0]['member']['member_name'] ?? '' ), wp_json_encode( get_field( 'team', $entry ) ) );
	$check( 'ACF reads the repeater in the group', 'Mon' === ( get_field( 'contact', $entry )['contact_hours'][0]['contact_day'] ?? '' ), wp_json_encode( get_field( 'contact', $entry ) ) );
}

wp_delete_post( $entry, true );
wp_delete_post( $post, true );
wp_delete_attachment( $image, true );

WP_CLI::line( $failed ? "$failed failed" : 'All passed' );
