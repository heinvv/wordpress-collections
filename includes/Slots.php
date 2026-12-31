<?php

namespace CollectionsDashboard;

final class Slots {

	public const NAMES = array( 'sidebar.top', 'sidebar.bottom', 'header', 'footer', 'entry.top', 'entry.aside', 'entry.actions', 'collection.top', 'review.top' );

	private static array $html_items_with_priority_by_slot = array();

	public static function add( string $slot, string $html, int $priority = 10 ): void {
		if ( ! in_array( $slot, self::NAMES, true ) ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Unknown slot "%s". Slots: %s.', $slot, implode( ', ', self::NAMES ) ) ), '0.1.0' );
			return;
		}
		self::$html_items_with_priority_by_slot[ $slot ][] = array(
			'html'     => $html,
			'priority' => $priority,
		);
	}

	public static function reset(): void {
		self::$html_items_with_priority_by_slot = array();
	}

	public static function for_app(): array {
		$cleaned_html_pieces_by_slot = array();
		foreach ( self::NAMES as $slot ) {
			$items = self::$html_items_with_priority_by_slot[ $slot ] ?? array();
			usort( $items, static fn( array $first, array $second ) => $first['priority'] <=> $second['priority'] );
			$html_pieces                          = array_values( array_filter( array_map( static fn( array $item ) => trim( wp_kses_post( $item['html'] ) ), $items ) ) );
			$cleaned_html_pieces_by_slot[ $slot ] = array_values( array_map( 'wp_kses_post', (array) apply_filters( 'wpcollections_slot', $html_pieces, $slot ) ) );
		}
		return array_filter( $cleaned_html_pieces_by_slot );
	}
}
