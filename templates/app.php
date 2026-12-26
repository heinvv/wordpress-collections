<?php
/**
 * @var CollectionsDashboard\Settings $settings
 */

defined( 'ABSPATH' ) || exit;

$wpcollections_build_url = plugins_url( 'build/', COLLECTIONS_DASHBOARD_FILE );
$wpcollections_build_dir = COLLECTIONS_DASHBOARD_DIRECTORY . '/build/';
$wpcollections_version = static fn( string $file ): string => (string) ( file_exists( $wpcollections_build_dir . $file ) ? filemtime( $wpcollections_build_dir . $file ) : COLLECTIONS_DASHBOARD_VERSION );
$wpcollections_config = array(
	'root'       => (string) wp_parse_url( $settings->url(), PHP_URL_PATH ),
	'api'        => esc_url_raw( rest_url( CollectionsDashboard\RestController::NAMESPACE ) ),
	'nonce'      => wp_create_nonce( 'wp_rest' ),
	'nonceUrl'   => admin_url( 'admin-ajax.php?action=rest-nonce' ),
	'signOutUrl' => html_entity_decode( wp_logout_url( $settings->url() ), ENT_QUOTES ),
	'editorCss'  => add_query_arg( 'ver', $wpcollections_version( 'editor.css' ), $wpcollections_build_url . 'editor.css' ),
	'version'    => COLLECTIONS_DASHBOARD_VERSION,
	'slots'      => (object) CollectionsDashboard\Slots::for_app(),
);

wp_register_style( 'collections-dashboard', $wpcollections_build_url . 'app.css', array(), $wpcollections_version( 'app.css' ) );
wp_enqueue_script_module( 'collections-dashboard', $wpcollections_build_url . 'app.js', array(), $wpcollections_version( 'app.js' ) );
// React comes first, so that add-on scripts can use it as soon as they run.
wp_enqueue_script( 'collections-dashboard-react', $wpcollections_build_url . 'react.js', array(), $wpcollections_version( 'react.js' ), true );
// The app's texts in the site's language, on wp.i18n.
CollectionsDashboard\Translations::attach( 'collections-dashboard-react' );
wp_enqueue_editor();

/**
 * Add-ons enqueue their scripts and styles for the app here, with wp_enqueue_script() and
 * wp_enqueue_style(). Give 'collections-dashboard-react' as a dependency to use React. Scripts can use window.wpCollections; see docs/DEVELOPERS.md.
 *
 * @since 0.1.0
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
	<?php wp_print_styles( 'collections-dashboard' ); ?>
</head>
<body>
	<div id="collections-dashboard"></div>
	<noscript><?php esc_html_e( 'Turn on JavaScript to manage your content.', 'collections-dashboard' ); ?></noscript>
	<script>window.collectionsDashboard = <?php echo wp_json_encode( $wpcollections_config, JSON_HEX_TAG | JSON_HEX_AMP ); ?>;</script>
	<script>
		// Add-on scripts run before the app. Until it starts, registrations wait in this queue.
		window.wpCollections = window.wpCollections || {
			queue: [],
			slotQueue: [],
			typeQueue: [],
			eventQueue: [],
			checkQueue: [],
			registerFieldControl: function ( registration ) { window.wpCollections.queue.push( registration ); },
			registerFieldType: function ( type, registration ) { window.wpCollections.typeQueue.push( { type: type, registration: registration } ); },
			registerSlot: function ( slot, render, options ) { window.wpCollections.slotQueue.push( { slot: slot, render: render, priority: ( options || {} ).priority } ); },
			registerCheck: function ( check ) {
				var item = { check: check };
				window.wpCollections.checkQueue.push( item );
				return function () { item.check = null; };
			},
			on: function ( event, handler ) {
				var item = { event: event, handler: handler };
				window.wpCollections.eventQueue.push( item );
				return function () { item.handler = null; };
			}
		};
	</script>
	<?php
	// The app has its own page, without the theme's head and footer, so it prints its scripts itself.
	do_action( 'wp_print_footer_scripts' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own hook, which prints the scripts add-ons enqueued.
	wp_script_modules()->print_import_map();
	wp_script_modules()->print_enqueued_script_modules();

	// Custom CSS from the Appearance page, after the app's own styles so it wins. See docs/THEMES.md.
	$wpcollections_custom_css = CollectionsDashboard\Appearance::custom_css();
	if ( '' !== trim( $wpcollections_custom_css ) ) {
		echo '<style id="wpcollections-custom-css">' . wp_strip_all_tags( $wpcollections_custom_css ) . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS, tags stripped as for Additional CSS.
	}
	?>
</body>
</html>
