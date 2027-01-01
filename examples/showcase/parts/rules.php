<?php

defined( 'ABSPATH' ) || exit;

add_filter(
	'wpcollections_entry_problems',
	static function ( array $problems, array $fields, array $values, string $kind = 'entry', $object_id = 0 ): array {
		$is_event = 'entry' === $kind && COLLECTIONS_SHOWCASE_EVENT === get_post_type( (int) $object_id );
		if ( ! $is_event && ! array_key_exists( 'meta:start_date', $values ) ) {
			return $problems;
		}
		$price = (float) ( $values['meta:price'] ?? 0 );
		$sale  = (string) ( $values['meta:sale_price'] ?? '' );
		if ( '' !== $sale && $price > 0 && (float) $sale >= $price ) {
			$problems['meta:sale_price'] = 'The sale price must be lower than the price.';
		}
		$start = (string) ( $values['meta:start_date'] ?? '' );
		$end   = (string) ( $values['meta:end_date'] ?? '' );
		if ( '' !== $end && '' !== $start && $end < $start ) {
			$problems['meta:end_date'] = 'The event cannot end before it starts.';
		}
		return $problems;
	},
	10,
	5
);

add_filter(
	'wpcollections_can',
	static function ( bool $allowed, string $action, string $kind, string $id ): bool {
		$is_removing_an_archived_event = 'remove' === $action && 'entry' === $kind
			&& COLLECTIONS_SHOWCASE_EVENT === get_post_type( (int) $id )
			&& get_post_meta( (int) $id, 'archived', true );
		if ( $is_removing_an_archived_event ) {
			return current_user_can( 'manage_options' );
		}
		return $allowed;
	},
	10,
	4
);

add_filter(
	'wpcollections_before_publish',
	static function ( ?WP_Error $error, string $kind, $object_id, array $values ): ?WP_Error {
		if ( $error || 'entry' !== $kind || COLLECTIONS_SHOWCASE_EVENT !== get_post_type( (int) $object_id ) ) {
			return $error;
		}
		$last_day        = (string) ( $values['meta:end_date'] ?? get_post_meta( (int) $object_id, 'end_date', true ) );
		$last_day        = '' !== $last_day ? $last_day : (string) ( $values['meta:start_date'] ?? get_post_meta( (int) $object_id, 'start_date', true ) );
		$has_ended       = '' !== $last_day && $last_day < wp_date( 'Y-m-d' );
		$only_archives_it = array_keys( $values ) === array( 'meta:archived' );
		if ( $has_ended && ! $only_archives_it ) {
			return new WP_Error( 'collections_showcase_ended', 'This event has ended, so changes no longer go live. Archive it instead.' );
		}
		return $error;
	},
	10,
	4
);
