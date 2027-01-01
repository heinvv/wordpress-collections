<?php

defined( 'ABSPATH' ) || exit;

const COLLECTIONS_SHOWCASE_EVENT        = 'showcase_event';
const COLLECTIONS_SHOWCASE_PRIVATE_NOTE = 'showcase_note';

add_action(
	'init',
	static function (): void {
		register_post_type(
			COLLECTIONS_SHOWCASE_EVENT,
			array(
				'label'        => 'Events',
				'labels'       => array( 'singular_name' => 'Event' ),
				'public'       => true,
				'show_in_rest' => true,
				'menu_icon'    => 'dashicons-calendar-alt',
				'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields' ),
			)
		);
		register_post_type(
			COLLECTIONS_SHOWCASE_PRIVATE_NOTE,
			array(
				'label'    => 'Team notes',
				'show_ui'  => true,
				'supports' => array( 'title', 'editor' ),
			)
		);

		$text_fields = array(
			'venue'      => array( 'Venue', 'Where the event takes place.' ),
			'start_date' => array( 'Starts', 'As 2027-05-31.' ),
			'end_date'   => array( 'Ends', 'As 2027-05-31. Empty for one day.' ),
			'erp_code'   => array( 'ERP code', 'Filled by the nightly import.' ),
		);
		foreach ( $text_fields as $key => list( $label, $description ) ) {
			register_post_meta(
				COLLECTIONS_SHOWCASE_EVENT,
				$key,
				array(
					'type'         => 'string',
					'single'       => true,
					'label'        => $label,
					'description'  => $description,
					'show_in_rest' => true,
				)
			);
		}
		foreach ( array(
			'price'      => 'Price',
			'sale_price' => 'Sale price',
		) as $key => $label ) {
			register_post_meta(
				COLLECTIONS_SHOWCASE_EVENT,
				$key,
				array(
					'type'         => 'number',
					'single'       => true,
					'label'        => $label,
					'show_in_rest' => true,
				)
			);
		}
		register_post_meta(
			COLLECTIONS_SHOWCASE_EVENT,
			'audience',
			array(
				'type'         => 'string',
				'single'       => true,
				'label'        => 'Audience',
				'default'      => 'everyone',
				'show_in_rest' => array(
					'schema' => array(
						'type' => 'string',
						'enum' => array( 'everyone', 'members', 'children' ),
					),
				),
			)
		);
		register_post_meta(
			COLLECTIONS_SHOWCASE_EVENT,
			'archived',
			array(
				'type'         => 'boolean',
				'single'       => true,
				'label'        => 'Archived',
				'show_in_rest' => true,
			)
		);
		register_post_meta(
			COLLECTIONS_SHOWCASE_EVENT,
			'poster_id',
			array(
				'type'         => 'integer',
				'single'       => true,
				'label'        => 'Poster',
				'show_in_rest' => true,
			)
		);
		register_post_meta(
			COLLECTIONS_SHOWCASE_EVENT,
			'related_ids',
			array(
				'type'         => 'array',
				'single'       => true,
				'label'        => 'Related events',
				'show_in_rest' => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
				),
			)
		);
	}
);

add_filter(
	'wpcollections_post_types',
	static function ( array $post_types ): array {
		unset( $post_types[ COLLECTIONS_SHOWCASE_PRIVATE_NOTE ] );
		return $post_types;
	}
);

add_filter(
	'wpcollections_enabled_by_default',
	static fn( bool $on, WP_Post_Type $post_type ): bool => COLLECTIONS_SHOWCASE_EVENT === $post_type->name ? true : $on,
	10,
	2
);

add_filter(
	'wpcollections_meta_relation',
	static fn( array $post_types, string $meta_key ): array => 'related_ids' === $meta_key ? array( COLLECTIONS_SHOWCASE_EVENT ) : $post_types,
	10,
	2
);

function collections_showcase_add_sample_events(): void {
	$has_events_already = (bool) get_posts(
		array(
			'post_type'   => COLLECTIONS_SHOWCASE_EVENT,
			'post_status' => 'any',
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	if ( $has_events_already ) {
		return;
	}
	$next_year = (int) gmdate( 'Y' ) + 1;
	$samples   = array(
		array( 'Harbour open day', 'The quay', "$next_year-05-16", '', 0, 'everyone', 'EV-1001' ),
		array( 'Sailing course for beginners', 'Sailing school', "$next_year-06-02", "$next_year-06-06", 245, 'members', 'EV-1002' ),
		array( 'Lantern walk', 'Old town', "$next_year-11-11", '', 5, 'children', 'EV-1003' ),
	);
	foreach ( $samples as list( $title, $venue, $start, $end, $price, $audience, $erp_code ) ) {
		wp_insert_post(
			array(
				'post_type'    => COLLECTIONS_SHOWCASE_EVENT,
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_excerpt' => "$title at $venue.",
				'meta_input'   => array(
					'venue'      => $venue,
					'start_date' => $start,
					'end_date'   => $end,
					'price'      => $price,
					'audience'   => $audience,
					'erp_code'   => $erp_code,
					'rating'     => 4,
				),
			)
		);
	}
}
