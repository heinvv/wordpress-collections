<?php
/**
 * Integration tests run inside the Docker site (`composer test:integration`), on the WordPress
 * test library from wp-phpunit, with ACF and this plugin loaded as on a real site.
 */

$plugin_dir = dirname( __DIR__, 2 );

require_once $plugin_dir . '/vendor/autoload.php';

putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $plugin_dir . '/vendor/yoast/phpunit-polyfills' );

$tests_dir = getenv( 'WP_PHPUNIT__DIR' );
require_once $tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $plugin_dir ): void {
		require WP_PLUGIN_DIR . '/advanced-custom-fields/acf.php';
		require $plugin_dir . '/wordpress-collections.php';
	}
);

require $tests_dir . '/includes/bootstrap.php';
