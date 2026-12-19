<?php
/**
 * Repeaters: minimum, order, removing rows, many rows, special characters, sub fields that
 * cannot be edited here, and repeaters inside flexible content.
 * Saves through the REST API, as the app does. Needs ACF Pro or Secure Custom Fields and
 * docker/mu-plugins/fixture-acf-*.php.
 * Run: npm run wp -- eval-file wp-content/plugins/wordpress-collections/docker/checks/acf-repeaters.php
 */

use WordPressCollections\FieldDetector;
use WordPressCollections\Settings;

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
$walk   = static function ( array $list ) use ( &$walk, &$keys ): void {
	foreach ( $list as $field ) {
		$keys[ $field['name'] ] = $field['key'];
		$walk( $field['subFields'] ?? array() );
		foreach ( $field['layouts'] ?? array() as $layout ) {
			$walk( $layout['subFields'] );
		}
	}
};
foreach ( ( new FieldDetector( new Settings() ) )->fields( 'field_test' ) as $field ) {
	if ( 'Repeaters' === $field['group'] ) {
		$fields[ $field['name'] ] = $field;
	}
}
$walk( $fields );
$id = static fn( string $name ): string => $fields[ $name ]['id'];

$request = static function ( string $method, string $path, array $body = array() ) {
	$request = new WP_REST_Request( $method, '/wordpress-collections/v1' . $path );
	if ( $body ) {
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( wp_json_encode( $body ) );
	}
	return rest_do_request( $request );
};
$post     = wp_insert_post( array( 'post_title' => 'A stop post', 'post_status' => 'publish' ) );
$page     = wp_insert_post( array( 'post_title' => 'A page', 'post_type' => 'page', 'post_status' => 'publish' ) );
$entry    = wp_insert_post( array( 'post_title' => 'Repeaters', 'post_type' => 'field_test', 'post_status' => 'publish' ) );
$save     = static fn( array $values ) => $request( 'PUT', "/items/entry/$entry", array( 'values' => $values ) );
$publish  = static function () use ( $request, $entry ): void {
	$request( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $entry ) ) ) );
	acf_get_store( 'values' )->reset();
	wp_cache_flush();
};
$read     = static function ( string $name ) use ( $request, $entry, $id ) {
	return json_decode( wp_json_encode( $request( 'GET', "/items/entry/$entry" )->get_data()['values'] ), true )[ $id( $name ) ] ?? null;
};
$problems = static fn( $response ): array => $response->is_error() ? (array) ( $response->as_error()->get_error_data()['fields'] ?? array() ) : array();
$stop     = static fn( string $name, ?string $day = null, ?int $post_id = null ) => array( $keys['stop_name'] => $name, $keys['stop_day'] => $day, $keys['stop_map'] => null, $keys['stop_post'] => $post_id );

$check( 'The repeater knows its minimum and collapsed title field', 1 == ( $fields['stops']['min'] ?? 0 ) );
$check( 'Google Map inside a row is not editable here', false === ( array_column( $fields['stops']['subFields'], 'supported', 'name' )['stop_map'] ?? true ) );

$response = $save( array( $id( 'stops' ) => array( $stop( 'A', 'mon', $post ), $stop( 'B', 'tue' ), $stop( 'C' ) ) ) );
$check( 'Three rows save', ! $response->is_error(), wp_json_encode( $response->get_data() ) );
$publish();
$response = $save( array( $id( 'stops' ) => null ) );
$check( 'Fewer rows than the minimum are refused', isset( $problems( $response )[ $id( 'stops' ) ] ), wp_json_encode( $problems( $response ) ) );
$check( 'ACF reads three rows', array( 'A', 'B', 'C' ) === array_column( (array) get_field( 'stops', $entry ), 'stop_name' ) );

// A map that only WordPress can edit, set on row B.
$map = array( 'address' => 'Dam, Amsterdam', 'lat' => 52.373, 'lng' => 4.893, 'zoom' => 14 );
update_post_meta( $entry, 'stops_1_stop_map', $map );
acf_get_store( 'values' )->reset();
$rows = $read( 'stops' );
$check( 'The app reads the map in row B as it is', ( $rows[1][ $keys['stop_map'] ]['address'] ?? '' ) === 'Dam, Amsterdam', wp_json_encode( $rows[1] ?? null ) );

$response = $save( array( $id( 'stops' ) => array( $rows[2], $rows[1], $rows[0] ) ) );
$check( 'Reordering rows saves', ! $response->is_error(), wp_json_encode( $response->get_data() ) );
$publish();
$stored = (array) get_field( 'stops', $entry );
$check( 'The rows are in the new order', array( 'C', 'B', 'A' ) === array_column( $stored, 'stop_name' ) );
$check( 'The map moved along with its row', 'Dam, Amsterdam' === ( $stored[1]['stop_map']['address'] ?? '' ) && empty( $stored[0]['stop_map'] ), wp_json_encode( array_column( $stored, 'stop_map' ) ) );
$check( 'Post object kept with its row', $post === (int) ( is_object( $stored[2]['stop_post'] ?? null ) ? $stored[2]['stop_post']->ID : ( $stored[2]['stop_post'] ?? 0 ) ) );

$rows   = $read( 'stops' );
$forged = $rows;
$forged[0][ $keys['stop_map'] ] = array( 'address' => 'Forged', 'lat' => 1, 'lng' => 1 );
$save( array( $id( 'stops' ) => $forged ) );
$publish();
$check( 'A value for the map that was not there is not saved', ! in_array( 'Forged', array_column( array_column( (array) get_field( 'stops', $entry ), 'stop_map' ), 'address' ), true ) );

$rows = $read( 'stops' );
$response = $save( array( $id( 'stops' ) => array( $rows[0], $rows[2] ) ) );
$publish();
$check( 'Removing the middle row works', array( 'C', 'A' ) === array_column( (array) get_field( 'stops', $entry ), 'stop_name' ) && 2 === (int) get_post_meta( $entry, 'stops', true ) );
$check( 'No meta of the removed row is left behind', '' === get_post_meta( $entry, 'stops_2_stop_name', true ) );
$check( 'The removed row took its map with it', ! in_array( 'Dam, Amsterdam', array_column( array_column( (array) get_field( 'stops', $entry ), 'stop_map' ), 'address' ), true ) );

$response = $save( array( $id( 'stops' ) => array( $stop( 'Page stop', null, $page ) ) ) );
$check( 'A post of the wrong type inside a row is refused or dropped', $response->is_error() || null === ( $read( 'stops' )[0][ $keys['stop_post'] ] ?? null ) );

$tricky   = 'Quote " and \\ backslash, <b>bold</b> & é';
$response = $save( array( $id( 'stops' ) => array( $stop( $tricky ) ) ) );
$publish();
$check( 'Quotes, backslashes and accents survive in a row', str_replace( '&amp;', '&', (string) ( get_field( 'stops', $entry )[0]['stop_name'] ?? '' ) ) === $tricky, wp_json_encode( get_field( 'stops', $entry )[0]['stop_name'] ?? null ) );
$check( 'The form shows the text as it was typed, not with &amp;', ( $read( 'stops' )[0][ $keys['stop_name'] ] ?? '' ) === $tricky, wp_json_encode( $read( 'stops' )[0][ $keys['stop_name'] ] ?? null ) );
$rows = $read( 'stops' );
$save( array( $id( 'stops' ) => $rows ) );
$check( 'Saving it again unchanged is not a change', 'unchanged' === $request( 'GET', "/items/entry/$entry" )->get_data()['state'] );

$items    = array_map( static fn( int $n ) => array( $keys['item'] => "Item $n" ), range( 1, 23 ) );
$response = $save( array( $id( 'long_list' ) => $items ) );
$publish();
$check( 'A paginated repeater saves all 23 rows', 23 === count( (array) get_field( 'long_list', $entry ) ) );
$check( 'The app reads all 23 rows back', 23 === count( (array) $read( 'long_list' ) ) );
$less     = array_slice( $read( 'long_list' ), 0, 20 );
$save( array( $id( 'long_list' ) => $less ) );
$publish();
$check( 'Shortening a paginated repeater keeps the rest', 20 === count( (array) get_field( 'long_list', $entry ) ) && 'Item 20' === ( get_field( 'long_list', $entry )[19]['item'] ?? '' ) );

// "Publish all": two entries in one request, both with a paginated repeater.
$second = wp_insert_post( array( 'post_title' => 'Second', 'post_type' => 'field_test', 'post_status' => 'publish' ) );
foreach ( array( $entry, $second ) as $item ) {
	$request( 'PUT', "/items/entry/$item", array( 'values' => array( $id( 'long_list' ) => array_map( static fn( int $n ) => array( $keys['item'] => "Row $n" ), range( 1, 7 ) ) ) ) );
}
$request( 'POST', '/changes/publish', array( 'items' => array( array( 'kind' => 'entry', 'id' => (string) $entry ), array( 'kind' => 'entry', 'id' => (string) $second ) ) ) );
acf_get_store( 'values' )->reset();
$check( 'Publishing several entries at once keeps each paginated repeater whole', 7 === (int) get_post_meta( $entry, 'long_list', true ) && 7 === (int) get_post_meta( $second, 'long_list', true ), get_post_meta( $entry, 'long_list', true ) . ' / ' . get_post_meta( $second, 'long_list', true ) );
wp_delete_post( $second, true );

$response = $save(
	array(
		$id( 'sections' ) => array(
			array( 'acf_fc_layout' => 'list', $keys['list_title'] => 'Steps', $keys['list_items'] => array( array( $keys['list_item'] => 'One' ), array( $keys['list_item'] => 'Two' ) ) ),
			array( 'acf_fc_layout' => 'list', $keys['list_title'] => 'More', $keys['list_items'] => null ),
		),
	)
);
$publish();
$sections = (array) get_field( 'sections', $entry );
$check( 'A repeater inside flexible content saves', array( 'One', 'Two' ) === array_column( (array) ( $sections[0]['list_items'] ?? array() ), 'list_item' ), wp_json_encode( $sections ) );
$check( 'An empty repeater inside a block saves as empty', empty( $sections[1]['list_items'] ) );

$response = $save( array( $id( 'stops' ) => array( $stop( 'Waiting' ) ) ) );
$check( 'A saved change waits until it is published', str_replace( '&amp;', '&', (string) ( get_field( 'stops', $entry )[0]['stop_name'] ?? '' ) ) === $tricky && 'Waiting' === ( $read( 'stops' )[0][ $keys['stop_name'] ] ?? '' ) );
$request( 'DELETE', "/changes/entry/$entry" );
acf_get_store( 'values' )->reset();
$check( 'Discarding it leaves the published rows', ( $read( 'stops' )[0][ $keys['stop_name'] ] ?? '' ) === $tricky );

wp_delete_post( $entry, true );
wp_delete_post( $post, true );
wp_delete_post( $page, true );

WP_CLI::line( $failed ? "$failed failed" : 'All passed' );
