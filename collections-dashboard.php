<?php
/**
 * Plugin Name:       Collections Dashboard
 * Description:       A clean, light way to manage your website content. Finds your post types, ACF fields and meta fields by itself.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * License:           GPL-2.0-or-later
 * Text Domain:       collections-dashboard
 * Domain Path:       /languages
 */

defined( 'ABSPATH' ) || exit;

define( 'COLLECTIONS_DASHBOARD_VERSION', '0.1.0' );
define( 'COLLECTIONS_DASHBOARD_FILE', __FILE__ );
define( 'COLLECTIONS_DASHBOARD_DIRECTORY', __DIR__ );

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'CollectionsDashboard\\';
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
 * @see CollectionsDashboard\FieldCustomizer::add() for every option.
 *
 * @param array $match   Which fields: collection, id, name, type and/or source.
 * @param array $changes label, instructions, width, placement, section, before, after, control, read_only, hidden.
 */
function wpcollections_customize_field( array $match, array $changes ): void {
	CollectionsDashboard\FieldCustomizer::add( $match, $changes );
}

/**
 * Adds HTML to a place in the Collections app: sidebar.top, sidebar.bottom, header or footer.
 * The HTML is cleaned like post content. Call it before the app page is shown, e.g. on `init`.
 */
function wpcollections_add_to_slot( string $slot, string $html, int $priority = 10 ): void {
	CollectionsDashboard\Slots::add( $slot, $html, $priority );
}

register_activation_hook( __FILE__, array( CollectionsDashboard\Role::class, 'install' ) );
register_deactivation_hook( __FILE__, array( CollectionsDashboard\Role::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( CollectionsDashboard\Plugin::class, 'start' ) );
