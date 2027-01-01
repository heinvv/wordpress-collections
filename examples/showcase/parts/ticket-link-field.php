<?php

use CollectionsDashboard\Sources\Field;

defined( 'ABSPATH' ) || exit;

const COLLECTIONS_SHOWCASE_TICKET_SOURCE = 'showcase-tickets';
const COLLECTIONS_SHOWCASE_TICKET_OPTION = 'collections_showcase_ticket_links';

add_filter(
	'wpcollections_fields',
	static function ( array $fields, string $post_type ): array {
		if ( COLLECTIONS_SHOWCASE_EVENT !== $post_type ) {
			return $fields;
		}
		$fields[] = Field::describe( 'showcase-tickets:link', COLLECTIONS_SHOWCASE_TICKET_SOURCE, 'url', 'Ticket link', 'ticket_link', array( 'instructions' => 'Kept by the ticket shop, in an option of its own.' ) );
		return $fields;
	},
	10,
	2
);

add_filter(
	'wpcollections_read_value',
	static function ( $value, array $field, $object_id ) {
		if ( COLLECTIONS_SHOWCASE_TICKET_SOURCE !== ( $field['source'] ?? '' ) ) {
			return $value;
		}
		return ( (array) get_option( COLLECTIONS_SHOWCASE_TICKET_OPTION, array() ) )[ (int) $object_id ] ?? '';
	},
	10,
	3
);

add_action(
	'wpcollections_write_value',
	static function ( array $field, $object_id, $value ): void {
		if ( COLLECTIONS_SHOWCASE_TICKET_SOURCE !== ( $field['source'] ?? '' ) ) {
			return;
		}
		$links                      = (array) get_option( COLLECTIONS_SHOWCASE_TICKET_OPTION, array() );
		$links[ (int) $object_id ] = esc_url_raw( (string) $value );
		update_option( COLLECTIONS_SHOWCASE_TICKET_OPTION, array_filter( $links ), false );
	},
	10,
	3
);
