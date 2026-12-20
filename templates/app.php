<?php
/**
 * @var WordPressCollections\Settings $settings
 */

defined( 'ABSPATH' ) || exit;

$build_url = plugins_url( 'build/', WORDPRESS_COLLECTIONS_FILE );
$build_dir = WORDPRESS_COLLECTIONS_DIRECTORY . '/build/';
$version   = static fn( string $file ): string => $build_url . $file . '?v=' . ( file_exists( $build_dir . $file ) ? filemtime( $build_dir . $file ) : WORDPRESS_COLLECTIONS_VERSION );
$config    = array(
	'root'       => (string) wp_parse_url( $settings->url(), PHP_URL_PATH ),
	'api'        => esc_url_raw( rest_url( WordPressCollections\RestController::NAMESPACE ) ),
	'nonce'      => wp_create_nonce( 'wp_rest' ),
	'nonceUrl'   => admin_url( 'admin-ajax.php?action=rest-nonce' ),
	'signInUrl'  => $settings->url( 'sign-in' ),
	'signOutUrl' => html_entity_decode( wp_nonce_url( $settings->url( 'sign-out' ), 'wpcollections_sign_out' ) ),
	'editorCss'  => $version( 'editor.css' ),
	'slots'      => (object) WordPressCollections\Slots::for_app(),
);

wp_enqueue_editor();

/**
 * Add-ons enqueue their scripts and styles for the app here, with wp_enqueue_script() and
 * wp_enqueue_style(). Scripts can call window.wpCollections.registerFieldControl().
 */
do_action( 'wpcollections_enqueue_scripts' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?php echo esc_html( get_bloginfo( 'name' ) ); ?></title>
	<?php wp_site_icon(); ?>
	<link rel="stylesheet" href="<?php echo esc_url( $version( 'app.css' ) ); ?>">
</head>
<body>
	<div id="wordpress-collections"></div>
	<noscript><?php esc_html_e( 'Turn on JavaScript to manage your content.', 'wordpress-collections' ); ?></noscript>
	<script>window.wordPressCollections = <?php echo wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ); ?>;</script>
	<script>
		// Add-on scripts run before the app. Until it starts, registrations wait in this queue.
		window.wpCollections = window.wpCollections || {
			queue: [],
			slotQueue: [],
			registerFieldControl: function ( registration ) { window.wpCollections.queue.push( registration ); },
			registerSlot: function ( slot, render, options ) { window.wpCollections.slotQueue.push( { slot: slot, render: render, priority: ( options || {} ).priority } ); }
		};
	</script>
	<?php do_action( 'wp_print_footer_scripts' ); ?>
	<script type="module" src="<?php echo esc_url( $version( 'app.js' ) ); ?>"></script>
</body>
</html>
