<?php

namespace CollectionsDashboard;

/** Makes sure that a published change shows on pages designed in Elementor. */
final class Elementor {

	/** Where Elementor keeps the ready-made HTML of a page. It makes it again on the next visit. */
	private const CACHE = '_elementor_element_cache';

	public function register(): void {
		add_action( 'wpcollections_published', array( $this, 'clear_cache' ) );
	}

	/**
	 * Elementor clears this cache when someone saves in Elementor, not when a field changes, so
	 * text that comes from a field through a shortcode would stay old for a day. Every page is
	 * cleared, because a page can show the fields of another one or of an options page.
	 */
	public function clear_cache(): void {
		delete_post_meta_by_key( self::CACHE );
	}
}
