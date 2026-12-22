<?php
/**
 * The sign-in page (includes/SignInPage.php), drawn by src/sign-in in the app's theme.
 *
 * @var CollectionsDashboard\Settings $settings
 * @var array                         $page What the page shows and where its form goes.
 * @var string                        $css  Custom CSS for this page.
 */

defined( 'ABSPATH' ) || exit;

$wpcollections_build_url = plugins_url( 'build/', COLLECTIONS_DASHBOARD_FILE );
$wpcollections_build_dir = COLLECTIONS_DASHBOARD_DIRECTORY . '/build/';
$wpcollections_version   = static fn( string $file ): string => (string) ( file_exists( $wpcollections_build_dir . $file ) ? filemtime( $wpcollections_build_dir . $file ) : COLLECTIONS_DASHBOARD_VERSION );

wp_register_style( 'collections-dashboard', $wpcollections_build_url . 'app.css', array(), $wpcollections_version( 'app.css' ) );
wp_enqueue_script_module( 'collections-dashboard-sign-in', $wpcollections_build_url . 'sign-in.js', array(), $wpcollections_version( 'sign-in.js' ) );
wp_enqueue_script( 'collections-dashboard-react', $wpcollections_build_url . 'react.js', array(), $wpcollections_version( 'react.js' ), true );
CollectionsDashboard\Translations::attach( 'collections-dashboard-react' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="color-scheme" content="light dark">
	<meta name="robots" content="noindex, nofollow">
	<script>
		/* The light or dark mode chosen in the app, before the page draws. Same key as src/theme.ts. */
		( function () {
			var mode = 'system';
			try { mode = localStorage.getItem( 'collections-dashboard-mode' ) || mode; } catch ( e ) {}
			var dark = 'dark' === mode || ( 'light' !== mode && window.matchMedia( '(prefers-color-scheme: dark)' ).matches );
			document.documentElement.setAttribute( 'data-color-scheme', dark ? 'dark' : 'light' );
		} )();
	</script>
	<title><?php echo esc_html( __( 'Sign in', 'collections-dashboard' ) . ' | ' . $page['site']['name'] ); ?></title>
	<?php wp_site_icon(); ?>
	<script>window.collectionsDashboardTheme = <?php echo wp_json_encode( CollectionsDashboard\Appearance::theme(), JSON_HEX_TAG | JSON_HEX_AMP ); ?>;</script>
	<script>window.collectionsDashboardSignIn = <?php echo wp_json_encode( $page, JSON_HEX_TAG | JSON_HEX_AMP ); ?>;</script>
	<?php wp_print_styles( 'collections-dashboard' ); ?>
</head>
<body>
	<div id="collections-dashboard-sign-in"></div>
	<noscript>
		<p><a href="<?php echo esc_url( wp_login_url( $page['redirectTo'] ) ); ?>"><?php esc_html_e( 'Sign in', 'collections-dashboard' ); ?></a></p>
	</noscript>
	<?php
	do_action( 'wp_print_footer_scripts' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own hook, which prints wp-i18n and React.
	wp_script_modules()->print_import_map();
	wp_script_modules()->print_enqueued_script_modules();

	// The app's custom CSS, for its colour variables, then the page's own. See docs/THEMES.md.
	foreach ( array( 'wpcollections-custom-css' => CollectionsDashboard\Appearance::custom_css(), 'wpcollections-sign-in-css' => $css ) as $wpcollections_id => $wpcollections_css ) {
		echo '<style id="' . esc_attr( $wpcollections_id ) . '">' . wp_strip_all_tags( $wpcollections_css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS, tags stripped as for Additional CSS.
	}
	?>
</body>
</html>
