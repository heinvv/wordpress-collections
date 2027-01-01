<?php

defined( 'ABSPATH' ) || exit;

add_filter(
	'wpcollections_theme',
	static function ( array $theme ): array {
		$theme['preset']                     = 'ocean';
		$theme['colors']['light']['primary'] = '#0e7490';
		$theme['colors']['dark']['primary']  = '#67c6dc';
		return $theme;
	}
);

add_filter(
	'wpcollections_custom_css',
	static fn( string $css ): string => $css . '[data-collection="' . COLLECTIONS_SHOWCASE_EVENT . '"] [data-field="erp_code"] input { font-family: ui-monospace, monospace; }'
);

add_action(
	'wpcollections_enqueue_scripts',
	static function (): void {
		wp_enqueue_style( 'collections-showcase', plugins_url( 'collections.css', dirname( __DIR__ ) . '/showcase.php' ), array(), COLLECTIONS_SHOWCASE_VERSION );
	}
);

add_filter(
	'wpcollections_appearance_preview_entry',
	static function ( int $post_id ): int {
		$newest_event = get_posts(
			array(
				'post_type'   => COLLECTIONS_SHOWCASE_EVENT,
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		);
		return $newest_event ? (int) $newest_event[0] : $post_id;
	}
);
