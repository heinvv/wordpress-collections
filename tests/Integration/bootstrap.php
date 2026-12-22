<?php
/**
 * Integration tests run inside the Docker site (`composer test:integration`), on the WordPress
 * test library from wp-phpunit, with ACF and this plugin loaded as on a real site.
 */

$plugin_dir = dirname( __DIR__, 2 );

require_once $plugin_dir . '/vendor/autoload.php';

putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $plugin_dir . '/vendor/yoast/phpunit-polyfills' );

/**
 * The main files of the SEO plugins to load, from WPC_SEO_PLUGINS: a comma-separated list of
 * yoast, rankmath and aioseo, or all.
 */
function wpc_test_seo_plugins(): array {
	$files  = array(
		'yoast'    => 'wordpress-seo/wp-seo.php',
		'rankmath' => 'seo-by-rank-math/rank-math.php',
		'aioseo'   => 'all-in-one-seo-pack/all_in_one_seo_pack.php',
	);
	$chosen = getenv( 'WPC_SEO_PLUGINS' );
	$chosen = false === $chosen || '' === $chosen ? 'yoast' : $chosen;
	return 'all' === $chosen ? array_values( $files ) : array_values( array_intersect_key( $files, array_flip( array_map( 'trim', explode( ',', $chosen ) ) ) ) );
}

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
		// SEO plugins are optional as well, and only one fills the SEO tab, so a run loads the ones in
		// WPC_SEO_PLUGINS (Yoast SEO by default). Their tests are skipped when theirs is not loaded.
		foreach ( wpc_test_seo_plugins() as $file ) {
			if ( is_readable( WP_PLUGIN_DIR . '/' . $file ) ) {
				require WP_PLUGIN_DIR . '/' . $file;
			}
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
