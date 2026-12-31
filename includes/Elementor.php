<?php

namespace CollectionsDashboard;

use Elementor\Core\Base\Document;

final class Elementor {

	public static function is_active(): bool {
		return defined( 'ELEMENTOR_VERSION' ) && class_exists( Document::class );
	}

	public function register(): void {
		add_action( 'wpcollections_published', array( $this, 'clear_cache' ) );
	}

	public function clear_cache(): void {
		if ( self::is_active() ) {
			delete_post_meta_by_key( Document::CACHE_META_KEY );
		}
	}
}
