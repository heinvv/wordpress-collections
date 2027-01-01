<?php

defined( 'ABSPATH' ) || exit;

const COLLECTIONS_SHOWCASE_ACTIVITY_OPTION = 'collections_showcase_activity';
const COLLECTIONS_SHOWCASE_ACTIVITY_KEPT   = 5;

function collections_showcase_note_activity( string $what, string $kind, $object_id ): void {
	$title    = 'entry' === $kind ? get_the_title( (int) $object_id ) : (string) $object_id;
	$activity = (array) get_option( COLLECTIONS_SHOWCASE_ACTIVITY_OPTION, array() );
	$who      = wp_get_current_user()->display_name;
	$newest   = $activity[0] ?? array();
	$is_the_same_as_the_newest = ( $newest['what'] ?? '' ) === $what && ( $newest['title'] ?? '' ) === $title && ( $newest['who'] ?? '' ) === $who;
	if ( $is_the_same_as_the_newest ) {
		array_shift( $activity );
	}
	array_unshift(
		$activity,
		array(
			'what'  => $what,
			'title' => $title,
			'who'   => $who,
			'when'  => time(),
		)
	);
	update_option( COLLECTIONS_SHOWCASE_ACTIVITY_OPTION, array_slice( $activity, 0, COLLECTIONS_SHOWCASE_ACTIVITY_KEPT ), false );
}

function collections_showcase_activity(): array {
	return (array) get_option( COLLECTIONS_SHOWCASE_ACTIVITY_OPTION, array() );
}

add_action(
	'wpcollections_saved',
	static fn( string $kind, $object_id ) => collections_showcase_note_activity( 'saved', $kind, $object_id ),
	10,
	2
);

add_action(
	'wpcollections_published',
	static function ( string $kind, $object_id ): void {
		collections_showcase_note_activity( 'published', $kind, $object_id );
		if ( 'entry' === $kind ) {
			clean_post_cache( (int) $object_id );
		}
	},
	10,
	2
);

add_action(
	'wpcollections_discarded',
	static fn( string $kind, $object_id, bool $was_new ) => collections_showcase_note_activity( $was_new ? 'threw away a new entry' : 'discarded', $kind, $object_id ),
	10,
	3
);
