<?php

namespace CollectionsDashboard;

/**
 * Places in the app where a site or agency adds its own content, such as its logo and a
 * support link: in the sidebar, the header and footer, the edit page, the list and the
 * review page. See docs/SLOTS.md.
 *
 * From PHP, with HTML that WordPress allows in a post (wp_kses_post):
 *
 *     wpcollections_add_to_slot( 'sidebar.bottom', '<a href="https://studio.example">Made by Studio</a>' );
 *
 * From JavaScript, with a React component: wpCollections.registerSlot( 'footer', Component ).
 */
final class Slots {

	public const NAMES = array( 'sidebar.top', 'sidebar.bottom', 'header', 'footer', 'entry.top', 'entry.aside', 'entry.actions', 'collection.top', 'review.top' );

	/** @var array<string, array<int, array{html: string, priority: int}>> */
	private static array $items = array();

	public static function add( string $slot, string $html, int $priority = 10 ): void {
		if ( ! in_array( $slot, self::NAMES, true ) ) {
			_doing_it_wrong( __METHOD__, esc_html( sprintf( 'Unknown slot "%s". Slots: %s.', $slot, implode( ', ', self::NAMES ) ) ), '0.1.0' );
			return;
		}
		self::$items[ $slot ][] = array(
			'html'     => $html,
			'priority' => $priority,
		);
	}

	/** For tests. */
	public static function reset(): void {
		self::$items = array();
	}

	/**
	 * The HTML of every slot, cleaned, in order of priority.
	 *
	 * @return array<string, string[]>
	 */
	public static function for_app(): array {
		$slots = array();
		foreach ( self::NAMES as $slot ) {
			$items = self::$items[ $slot ] ?? array();
			usort( $items, static fn( array $first, array $second ) => $first['priority'] <=> $second['priority'] );
			$html = array_values( array_filter( array_map( static fn( array $item ) => trim( wp_kses_post( $item['html'] ) ), $items ) ) );
			/**
			 * Lets a site change what goes in one slot, as a list of HTML pieces.
			 *
			 * @since 0.1.0
			 */
			$slots[ $slot ] = array_values( array_map( 'wp_kses_post', (array) apply_filters( 'wpcollections_slot', $html, $slot ) ) );
		}
		return array_filter( $slots );
	}
}
