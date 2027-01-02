<?php
$plugin_dir = dirname( __DIR__, 2 );

require_once $plugin_dir . '/vendor/autoload.php';

putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $plugin_dir . '/vendor/yoast/phpunit-polyfills' );

function wpc_test_seo_plugin_files(): array {
	$main_file_by_seo_plugin = array(
		'yoast'    => 'wordpress-seo/wp-seo.php',
		'rankmath' => 'seo-by-rank-math/rank-math.php',
		'aioseo'   => 'all-in-one-seo-pack/all_in_one_seo_pack.php',
	);
	$seo_plugins_setting     = getenv( 'WPC_SEO_PLUGINS' );
	$seo_plugins_setting     = false === $seo_plugins_setting || '' === $seo_plugins_setting ? 'yoast' : $seo_plugins_setting;
	return 'all' === $seo_plugins_setting ? array_values( $main_file_by_seo_plugin ) : array_values( array_intersect_key( $main_file_by_seo_plugin, array_flip( array_map( 'trim', explode( ',', $seo_plugins_setting ) ) ) ) );
}

$tests_dir = getenv( 'WP_PHPUNIT__DIR' );
require_once $tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $plugin_dir ): void {
		require WP_PLUGIN_DIR . '/advanced-custom-fields/acf.php';
		$optional_woocommerce = WP_PLUGIN_DIR . '/woocommerce/woocommerce.php';
		if ( is_readable( $optional_woocommerce ) ) {
			define( 'WC_TAX_ROUNDING_MODE', 'auto' );
			require $optional_woocommerce;
		}
		$optional_elementor = WP_PLUGIN_DIR . '/elementor/elementor.php';
		if ( is_readable( $optional_elementor ) ) {
			require $optional_elementor;
		}
		foreach ( wpc_test_seo_plugin_files() as $file ) {
			$optional_seo_plugin = WP_PLUGIN_DIR . '/' . $file;
			if ( is_readable( $optional_seo_plugin ) ) {
				require $optional_seo_plugin;
			}
		}
		require $plugin_dir . '/collections-dashboard.php';
	}
);

$install_woocommerce = static function (): void {
	if ( class_exists( 'WC_Install' ) ) {
		\WC_Install::install();
		$GLOBALS['wp_roles'] = null;
		wp_roles();
	}
};
tests_add_filter( 'setup_theme', $install_woocommerce );

require $tests_dir . '/includes/bootstrap.php';

get_role( 'editor' )->add_cap( \CollectionsDashboard\Role::ACCESS );
