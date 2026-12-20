<?php
/**
 * Plugin Name:       WordPress Collections
 * Description:       A clean place to manage your site's content, outside the WordPress dashboard. Finds your post types, ACF fields and meta fields by itself.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * License:           GPL-2.0-or-later
 * Text Domain:       wordpress-collections
 */

defined( 'ABSPATH' ) || exit;

define( 'WORDPRESS_COLLECTIONS_VERSION', '0.1.0' );
define( 'WORDPRESS_COLLECTIONS_FILE', __FILE__ );
define( 'WORDPRESS_COLLECTIONS_DIRECTORY', __DIR__ );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'WordPressCollections\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}
		$file = __DIR__ . '/includes/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
);

/**
 * Changes how chosen fields look in the Collections form. Call it on `init` or earlier.
 *
 * @see WordPressCollections\FieldCustomizer::add() for every option.
 *
 * @param array $match   Which fields: collection, id, name, type and/or source.
 * @param array $changes label, instructions, width, placement, section, before, after, control, read_only, hidden.
 */
function wpcollections_customize_field( array $match, array $changes ): void {
	WordPressCollections\FieldCustomizer::add( $match, $changes );
}

/**
 * Adds HTML to a place in the Collections app: sidebar.top, sidebar.bottom, header or footer.
 * The HTML is cleaned like post content. Call it before the app page is shown, e.g. on `init`.
 */
function wpcollections_add_to_slot( string $slot, string $html, int $priority = 10 ): void {
	WordPressCollections\Slots::add( $slot, $html, $priority );
}

register_activation_hook( __FILE__, array( WordPressCollections\Role::class, 'install' ) );
register_deactivation_hook( __FILE__, array( WordPressCollections\Role::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( WordPressCollections\Plugin::class, 'start' ) );
