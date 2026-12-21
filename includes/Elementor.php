<?php

namespace CollectionsDashboard;

use Elementor\Core\Base\Document;

/** Makes sure that a published change shows on pages designed in Elementor. */
final class Elementor {

	public static function is_active(): bool {
		return defined( 'ELEMENTOR_VERSION' ) && class_exists( Document::class );
	}

	public function register(): void {
		add_action( 'wpcollections_published', array( $this, 'clear_cache' ) );
	}

	/**
	 * Elementor keeps the ready-made HTML of most widgets, and clears it when someone saves in
	 * Elementor, not when a field changes. Widgets with a dynamic tag, such as an ACF field in
	 * Elementor Pro, are made again on every visit and need nothing. A field shown through a
	 * shortcode in a plain widget, such as [acf field="heading"] in a Heading, would stay old
	 * for a day. Every page is cleared, because a page can show the fields of another one or
	 * of an options page. Elementor makes the HTML again on the next visit.
	 */
	public function clear_cache(): void {
		if ( self::is_active() ) {
			delete_post_meta_by_key( Document::CACHE_META_KEY );
		}
	}
}
