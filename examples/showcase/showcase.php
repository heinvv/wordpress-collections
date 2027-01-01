<?php
/**
 * Plugin Name: Collections showcase
 * Description: Every way to extend Collections in one add-on, around an "Events" collection: field sources and types, field layout, rules, slots, the look, media, abilities and the sign-in page.
 * Requires Plugins: collections-dashboard
 * Version: 1.0.0
 */

defined( 'ABSPATH' ) || exit;

const COLLECTIONS_SHOWCASE_VERSION = '1.0.0';

$collections_showcase_parts = array(
	'events',
	'rating-field',
	'ticket-link-field',
	'field-layout',
	'rules',
	'activity',
	'slots',
	'look',
	'media',
	'access',
	'scripts',
);

foreach ( $collections_showcase_parts as $collections_showcase_part ) {
	require __DIR__ . '/parts/' . $collections_showcase_part . '.php';
}

register_activation_hook( __FILE__, 'collections_showcase_add_sample_events' );
