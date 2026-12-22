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
		// WooCommerce is optional: its tests are skipped when it is not installed.
		if ( is_readable( WP_PLUGIN_DIR . '/woocommerce/woocommerce.php' ) ) {
			define( 'WC_TAX_ROUNDING_MODE', 'auto' );
			require WP_PLUGIN_DIR . '/woocommerce/woocommerce.php';
		}
		// Elementor is optional too: its tests are skipped when it is not installed.
		if ( is_readable( WP_PLUGIN_DIR . '/elementor/elementor.php' ) ) {
			require WP_PLUGIN_DIR . '/elementor/elementor.php';
		}
		// Yoast SEO is optional as well: its tests are skipped when it is not installed.
		if ( is_readable( WP_PLUGIN_DIR . '/wordpress-seo/wp-seo.php' ) ) {
			require WP_PLUGIN_DIR . '/wordpress-seo/wp-seo.php';
		}
		require $plugin_dir . '/collections-dashboard.php';
	}
);

// WooCommerce needs its tables and its product types in the test database.
tests_add_filter(
	'setup_theme',
	static function (): void {
		if ( class_exists( 'WC_Install' ) ) {
			\WC_Install::install();
			$GLOBALS['wp_roles'] = null;
			wp_roles();
		}
	}
);

require $tests_dir . '/includes/bootstrap.php';
