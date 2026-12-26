<?php

namespace CollectionsDashboard;

/**
 * The pages of Collections in wp-admin (Permissions, Setup, Appearance) are screens of their
 * own, made with the same parts and theme as the app (src/admin). WordPress keeps its menu
 * and toolbar around them. The screens read and save through the admin REST routes.
 */
final class AdminScreen {

	/** The page slugs, by the screen they show. */
	public const SCREENS = array(
		'permissions' => AdminMenu::SLUG,
		'setup'       => SetupAdmin::SLUG,
		'appearance'  => AppearanceAdmin::SLUG,
		'sign-in'     => AppearanceAdmin::SIGN_IN,
	);

	private const ROOT = 'wpcollections-admin';

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
	}

	/** The screen a wp-admin page hook belongs to, such as "setup" for collections_page_collections-dashboard-setup. */
	public static function screen_of( string $hook ): ?string {
		foreach ( self::SCREENS as $screen => $slug ) {
			if ( str_ends_with( $hook, '_page_' . $slug ) ) {
				return $screen;
			}
		}
		return null;
	}

	private static function current(): ?string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen ? self::screen_of( $screen->id ) : null;
	}

	/** Where a screen starts: an empty element, filled by the script once it runs. */
	public static function render( string $screen ): void {
		printf(
			'<div id="%1$s" class="wpcollections-admin" data-screen="%2$s"></div><noscript><p>%3$s</p></noscript>',
			esc_attr( self::ROOT ),
			esc_attr( $screen ),
			esc_html__( 'Turn on JavaScript to change the settings of Collections.', 'collections-dashboard' )
		);
	}

	public function body_class( string $classes ): string {
		return self::current() ? $classes . ' wpcollections-admin-page' : $classes;
	}

	public function enqueue( string $hook ): void {
		$screen = self::screen_of( $hook );
		if ( ! $screen ) {
			return;
		}
		$build   = plugins_url( 'build/', COLLECTIONS_DASHBOARD_FILE );
		$version = static fn( string $file ): string => (string) ( @filemtime( COLLECTIONS_DASHBOARD_DIRECTORY . '/build/' . $file ) ?: COLLECTIONS_DASHBOARD_VERSION ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- No build yet: the version will do.
		// The app's fonts, and how the wp-admin page around the screen looks.
		wp_enqueue_style( 'collections-dashboard-fonts', $build . 'app.css', array(), $version( 'app.css' ) );
		wp_enqueue_style( 'collections-dashboard-admin', $build . 'admin.css', array(), $version( 'admin.css' ) );
		wp_enqueue_script( 'collections-dashboard-react', $build . 'react.js', array(), $version( 'react.js' ), true );
		wp_add_inline_script( 'collections-dashboard-react', $this->config( $screen ), 'before' );
		Translations::attach( 'collections-dashboard-react' );
		wp_enqueue_script_module( 'collections-dashboard-admin', $build . 'admin.js', array(), $version( 'admin.js' ) );
	}

	/** What the screens need to know, as for the app (templates/app.php), and the light or dark mode chosen there. */
	private function config( string $screen ): string {
		$config = array(
			'root'       => (string) wp_parse_url( $this->settings->url(), PHP_URL_PATH ),
			'api'        => esc_url_raw( rest_url( RestController::NAMESPACE ) ),
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			'nonceUrl'   => admin_url( 'admin-ajax.php?action=rest-nonce' ),
			'signOutUrl' => html_entity_decode( wp_logout_url( $this->settings->url() ), ENT_QUOTES ),
			'editorCss'  => '',
			'version'    => COLLECTIONS_DASHBOARD_VERSION,
			'screen'     => $screen,
			'adminUrl'   => admin_url(),
			'appUrl'     => $this->settings->url(),
			'urls'       => array(
				'permissions' => AdminMenu::permissions_url(),
				'setup'       => SetupAdmin::url(),
				'appearance'  => AppearanceAdmin::url(),
				'signIn'      => AppearanceAdmin::sign_in_url(),
				'users'       => admin_url( 'users.php' ),
			),
		);
		return 'window.collectionsDashboard = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ";\n"
			. 'window.collectionsDashboardTheme = ' . wp_json_encode( Appearance::theme(), JSON_HEX_TAG | JSON_HEX_AMP ) . ";\n"
			// Same key as src/theme.ts, so the screen does not flash in the other mode.
			. "(function () { var mode = 'system'; try { mode = localStorage.getItem('collections-dashboard-mode') || mode; } catch (e) {}"
			. " var dark = mode === 'dark' || (mode !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);"
			. " document.documentElement.setAttribute('data-color-scheme', dark ? 'dark' : 'light'); })();";
	}
}
