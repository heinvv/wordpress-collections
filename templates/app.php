<?php
/**
 * @var CollectionsDashboard\Settings $settings
 */

defined( 'ABSPATH' ) || exit;

$build_url = plugins_url( 'build/', COLLECTIONS_DASHBOARD_FILE );
$build_dir = COLLECTIONS_DASHBOARD_DIRECTORY . '/build/';
$version   = static fn( string $file ): string => $build_url . $file . '?v=' . ( file_exists( $build_dir . $file ) ? filemtime( $build_dir . $file ) : COLLECTIONS_DASHBOARD_VERSION );
$config    = array(
	'root'       => (string) wp_parse_url( $settings->url(), PHP_URL_PATH ),
	'api'        => esc_url_raw( rest_url( CollectionsDashboard\RestController::NAMESPACE ) ),
	'nonce'      => wp_create_nonce( 'wp_rest' ),
	'nonceUrl'   => admin_url( 'admin-ajax.php?action=rest-nonce' ),
	'signOutUrl' => html_entity_decode( wp_logout_url( $settings->url() ), ENT_QUOTES ),
	'editorCss'  => $version( 'editor.css' ),
	'version'    => COLLECTIONS_DASHBOARD_VERSION,
	'slots'      => (object) CollectionsDashboard\Slots::for_app(),
);

wp_enqueue_editor();

/**
 * Add-ons enqueue their scripts and styles for the app here, with wp_enqueue_script() and
 * wp_enqueue_style(). Scripts can call window.wpCollections.registerFieldControl() and registerFieldType().
 */
do_action( 'wpcollections_enqueue_scripts' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="color-scheme" content="light dark">
	<script>
		/* Apply the chosen light or dark mode before the app loads, so the page does not flash. Same key as src/theme.ts. */
		( function () {
			var mode = 'system';
			try { mode = localStorage.getItem( 'collections-dashboard-mode' ) || mode; } catch ( e ) {}
			var dark = 'dark' === mode || ( 'light' !== mode && window.matchMedia( '(prefers-color-scheme: dark)' ).matches );
			document.documentElement.setAttribute( 'data-color-scheme', dark ? 'dark' : 'light' );
		} )();
	</script>
	<title><?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
	<?php wp_site_icon(); ?>
	<script>window.collectionsDashboardTheme = <?php echo wp_json_encode( CollectionsDashboard\Appearance::theme(), JSON_HEX_TAG | JSON_HEX_AMP ); ?>;</script>
	<?php // phpcs:ignore WordPress.WP.EnqueuedResources -- The app has its own page, without the theme's head and footer. ?>
	<link rel="stylesheet" href="<?php echo esc_url( $version( 'app.css' ) ); ?>">
</head>
<body>
	<div id="collections-dashboard"></div>
	<noscript><?php esc_html_e( 'Turn on JavaScript to manage your content.', 'collections-dashboard' ); ?></noscript>
	<script>window.collectionsDashboard = <?php echo wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ); ?>;</script>
	<script>
		// Add-on scripts run before the app. Until it starts, registrations wait in this queue.
		window.wpCollections = window.wpCollections || {
			queue: [],
			slotQueue: [],
			typeQueue: [],
			registerFieldControl: function ( registration ) { window.wpCollections.queue.push( registration ); },
			registerFieldType: function ( type, registration ) { window.wpCollections.typeQueue.push( { type: type, registration: registration } ); },
			registerSlot: function ( slot, render, options ) { window.wpCollections.slotQueue.push( { slot: slot, render: render, priority: ( options || {} ).priority } ); }
		};
	</script>
	<?php do_action( 'wp_print_footer_scripts' ); ?>
	<?php // phpcs:ignore WordPress.WP.EnqueuedResources -- See the stylesheet above. ?>
	<script type="module" src="<?php echo esc_url( $version( 'app.js' ) ); ?>"></script>
	<?php
	// Custom CSS from the Appearance page, after the app's own styles so it wins. See docs/THEMES.md.
	$custom_css = CollectionsDashboard\Appearance::custom_css();
	if ( '' !== trim( $custom_css ) ) {
		echo '<style id="wpcollections-custom-css">' . wp_strip_all_tags( $custom_css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS, tags stripped as for Additional CSS.
	}
	?>
</body>
</html>
