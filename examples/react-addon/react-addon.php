<?php
/**
 * Plugin Name: Collections add-on example
 * Description: A character counter under every short text field in Collections, made with React and JSX.
 * Requires Plugins: collections-dashboard
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'wpcollections_enqueue_scripts',
	static function (): void {
		$file = __DIR__ . '/build/index.js';
		if ( is_readable( $file ) ) {
			wp_enqueue_script( 'collections-react-addon', plugins_url( 'build/index.js', __FILE__ ), array( 'collections-dashboard-react' ), (string) filemtime( $file ), true );
		}
	}
);
