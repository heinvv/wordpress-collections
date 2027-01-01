<?php

defined( 'ABSPATH' ) || exit;

add_action(
	'wpcollections_enqueue_scripts',
	static function (): void {
		wp_enqueue_script( 'collections-showcase', plugins_url( 'app.js', dirname( __DIR__ ) . '/showcase.php' ), array( 'collections-dashboard-react' ), COLLECTIONS_SHOWCASE_VERSION, true );
		wp_add_inline_script( 'collections-showcase', 'window.collectionsShowcase = ' . wp_json_encode( array( 'events' => COLLECTIONS_SHOWCASE_EVENT ) ) . ';', 'before' );
	}
);
