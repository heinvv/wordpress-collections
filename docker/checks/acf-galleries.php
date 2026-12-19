<?php
/**
 * Galleries: order, minimum and maximum, files that are not images, deleted images, and
 * galleries inside repeater rows. Saves through the REST API, as the app does.
 * Needs ACF Pro or Secure Custom Fields and docker/mu-plugins/fixture-acf-*.php.
 * Run: npm run wp -- eval-file wp-content/plugins/wordpress-collections/docker/checks/acf-galleries.php
 */

use WordPressCollections\FieldDetector;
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

$fields = array();
$keys   = array();
foreach ( ( new FieldDetector( new Settings() ) )->fields( 'field_test' ) as $field ) {
	if ( 'Galleries' === $field['group'] ) {
		$fields[ $field['name'] ] = $field;
		$keys[ $field['name'] ]   = $field['key'];
		foreach ( $field['subFields'] ?? array() as $sub_field ) {
			$keys[ $sub_field['name'] ] = $sub_field['key'];
		}
	}
}
$id = static fn( string $name ): string => $fields[ $name ]['id'];

$request  = static function ( string $method, string $path, array $body = array() ) {
	$request = new WP_REST_Request( $method, '/wordpress-collections/v1' . $path );
	if ( $body ) {
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $body ) );
	}
	return rest_do_request( $request );
};
$attach   = static function ( string $name, string $bytes, string $mime ): int {
	$upload = wp_upload_bits( $name, null, $bytes );
	$id     = wp_insert_attachment( array( 'post_mime_type' => $mime, 'post_title' => $name ), $upload['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	return $id;
};
$png      = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC' );
$images   = array_map( static fn( int $n ) => $attach( "gallery-$n.png", $png, 'image/png' ), range( 1, 5 ) );
$pdf      = $attach( 'gallery.pdf', "%PDF-1.4\n%%EOF\n", 'application/pdf' );
$entry    = wp_insert_post( array( 'post_title' => 'Galleries', 'post_type' => 'field_test', 'post_status' => 'publish' ) );
$save     = static fn( array $values ) => $request( 'PUT', "/items/entry/$entry", array( 'values' => $values ) );
$publish  = static function () use ( $request, $entry ): void {
	$request( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $entry ) ) ) );
	acf_get_store( 'values' )->reset();
};
$detail   = static fn() => json_decode( wp_json_encode( $request( 'GET', "/items/entry/$entry" )->get_data() ), true );
$problems = static fn( $response ): array => $response->is_error() ? (array) ( $response->as_error()->get_error_data()['fields'] ?? array() ) : array();

$check( 'The gallery knows its minimum and maximum', 2 == ( $fields['photos']['min'] ?? 0 ) && 3 == ( $fields['photos']['max'] ?? 0 ) );

$response = $save( array( $id( 'photos' ) => array( $images[0] ) ) );
$check( 'Fewer photos than the minimum are refused', isset( $problems( $response )[ $id( 'photos' ) ] ), wp_json_encode( $problems( $response ) ) );
$response = $save( array( $id( 'photos' ) => array_slice( $images, 0, 4 ) ) );
$check( 'More photos than the maximum are refused', isset( $problems( $response )[ $id( 'photos' ) ] ) );
$response = $save( array( $id( 'photos' ) => array( $images[2], $images[0], $images[1] ) ) );
$check( 'Three photos save', ! $response->is_error(), wp_json_encode( $response->get_data() ) );
$publish();
$stored = get_field( 'photos', $entry );
$check( 'ACF returns them in the chosen order, as arrays', array( $images[2], $images[0], $images[1] ) === array_column( (array) $stored, 'ID' ), wp_json_encode( array_column( (array) $stored, 'ID' ) ) );
$values = $detail()['values'];
$check( 'The form gets them in the same order', array( $images[2], $images[0], $images[1] ) === $values[ $id( 'photos' ) ] );
$references = $detail()['references']['media'] ?? array();
$check( 'The form gets a thumbnail for each', 3 === count( array_intersect( array_map( 'intval', array_keys( $references ) ), $images ) ) );

$response = $save( array( $id( 'any_photos' ) => array( $images[0], $pdf ) ) );
$kept     = $response->is_error() ? null : ( $detail()['values'][ $id( 'any_photos' ) ] ?? null );
$check( 'A PDF does not end up in a gallery', $response->is_error() || ! in_array( $pdf, (array) $kept, true ), wp_json_encode( $response->is_error() ? $problems( $response ) : $kept ) );
$request( 'DELETE', "/changes/entry/$entry" );

$response = $save( array( $id( 'any_photos' ) => array( $images[3], 999999 ) ) );
$check( 'An id that is not a file is dropped', ! $response->is_error() && array( $images[3] ) === ( $detail()['values'][ $id( 'any_photos' ) ] ?? null ) );
$publish();

wp_delete_attachment( $images[3], true );
acf_get_store( 'values' )->reset();
clean_post_cache( $images[3] );
$check( 'A deleted image disappears from the gallery in the form', null === ( $detail()['values'][ $id( 'any_photos' ) ] ?? null ), wp_json_encode( $detail()['values'][ $id( 'any_photos' ) ] ?? null ) );
$check( 'ACF leaves it out too', ! get_field( 'any_photos', $entry ) );
$response = $save( array( $id( 'any_photos' ) => array( $images[4] ) ) );
$check( 'The gallery can be filled again', ! $response->is_error() );

$response = $save(
	array(
		$id( 'albums' ) => array(
			array( $keys['album_title'] => 'Summer', $keys['album_photos'] => array( $images[0], $images[1] ) ),
			array( $keys['album_title'] => 'Winter', $keys['album_photos'] => array( $images[2] ) ),
		),
	)
);
$check( 'Galleries inside repeater rows save', ! $response->is_error(), wp_json_encode( $response->get_data() ) );
$publish();
$albums = (array) get_field( 'albums', $entry );
$check( 'Each row keeps its own photos', array( $images[0], $images[1] ) === array_map( 'intval', array_column( (array) ( $albums[0]['album_photos'] ?? array() ), 'ID' ) ) && 1 === count( (array) ( $albums[1]['album_photos'] ?? array() ) ), wp_json_encode( $albums ) );
$response = $save( array( $id( 'albums' ) => array( array( $keys['album_title'] => 'Too many', $keys['album_photos'] => array( $images[0], $images[1], $images[2] ) ) ) ) );
$check( 'The maximum of a gallery inside a row is checked', isset( $problems( $response )[ $id( 'albums' ) ] ) );

$response = $save( array( $id( 'photos' ) => null ) );
$check( 'Emptying a gallery with a minimum is refused', isset( $problems( $response )[ $id( 'photos' ) ] ) );

wp_delete_post( $entry, true );
foreach ( array_merge( $images, array( $pdf ) ) as $image ) {
	wp_delete_attachment( $image, true );
}

WP_CLI::line( $failed ? "$failed failed" : 'All passed' );
