<?php

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	static function (): void {
		if ( ! function_exists( 'wpcollections_customize_field' ) ) {
			return;
		}
		$events = array( 'collection' => COLLECTIONS_SHOWCASE_EVENT );

		wpcollections_customize_field(
			$events + array( 'name' => array( 'start_date', 'end_date' ) ),
			array(
				'section' => 'When and where',
				'width'   => 'half',
			)
		);
		wpcollections_customize_field(
			$events + array( 'name' => 'start_date' ),
			array( 'before' => 'meta:end_date' )
		);
		wpcollections_customize_field(
			$events + array( 'name' => 'venue' ),
			array(
				'section' => 'When and where',
				'after'   => 'meta:end_date',
			)
		);
		wpcollections_customize_field(
			$events + array( 'name' => array( 'price', 'sale_price' ) ),
			array(
				'section' => 'Tickets',
				'width'   => 'third',
			)
		);
		wpcollections_customize_field(
			$events + array( 'name' => 'price' ),
			array( 'control' => 'price-with-vat' )
		);
		wpcollections_customize_field(
			$events + array( 'id' => 'showcase-tickets:link' ),
			array( 'section' => 'Tickets' )
		);
		wpcollections_customize_field(
			$events + array( 'name' => 'audience' ),
			array(
				'control' => 'button_group',
				'section' => 'When and where',
			)
		);
		wpcollections_customize_field(
			$events + array( 'name' => array( 'rating', 'archived' ) ),
			array( 'placement' => 'aside' )
		);
		wpcollections_customize_field(
			$events + array( 'name' => 'erp_*' ),
			array(
				'read_only' => 'This comes from the ERP. Change it there.',
				'placement' => 'aside',
			)
		);
		wpcollections_customize_field(
			$events + array( 'name' => 'poster_id' ),
			array( 'hidden' => true )
		);
	}
);

add_filter(
	'wpcollections_read_only_reason',
	static function ( string $reason, array $field, $object_id ): string {
		$is_archived_event = COLLECTIONS_SHOWCASE_EVENT === get_post_type( (int) $object_id ) && get_post_meta( (int) $object_id, 'archived', true );
		$is_the_archived_switch = 'archived' === ( $field['name'] ?? '' );
		if ( $is_archived_event && ! $is_the_archived_switch && '' === $reason ) {
			return 'This event is archived. Switch off "Archived" to change it.';
		}
		return $reason;
	},
	10,
	3
);
