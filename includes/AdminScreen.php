<?php

namespace CollectionsDashboard;

final class AdminScreen {

	public const SCREENS = array(
		'permissions' => AdminMenu::SLUG,
		'setup'       => SetupAdmin::SLUG,
		'appearance'  => AppearanceAdmin::SLUG,
		'sign-in'     => AppearanceAdmin::SIGN_IN,
		'guide'       => SetupGuide::SLUG,
	);

	private const ROOT_ELEMENT_ID = 'wpcollections-admin';

	private const COLOR_MODE_STORAGE_KEY = 'collections-dashboard-mode';

	private const NOTICE_HOOKS = array( 'admin_notices', 'all_admin_notices', 'network_admin_notices', 'user_admin_notices' );

	public function __construct( private Settings $settings ) {}

	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'in_admin_header', array( $this, 'hide_notices_of_others' ) );
	}

	public function hide_notices_of_others(): void {
		if ( ! self::current_screen_name() || ! apply_filters( 'wpcollections_hide_admin_notices', true ) ) {
			return;
		}
		foreach ( self::NOTICE_HOOKS as $hook ) {
			remove_all_actions( $hook );
		}
	}

	public static function screen_of( string $hook ): ?string {
		foreach ( self::SCREENS as $screen => $slug ) {
			if ( str_ends_with( $hook, '_page_' . $slug ) ) {
				return $screen;
			}
		}
		return null;
	}

	private static function current_screen_name(): ?string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen ? self::screen_of( $screen->id ) : null;
	}

	public static function render( string $screen ): void {
		printf(
			'<div id="%1$s" class="wpcollections-admin" data-screen="%2$s"></div><noscript><p>%3$s</p></noscript>',
			esc_attr( self::ROOT_ELEMENT_ID ),
			esc_attr( $screen ),
			esc_html__( 'Turn on JavaScript to change the settings of Collections.', 'collections-dashboard' )
		);
	}

	public function body_class( string $classes ): string {
		return self::current_screen_name() ? $classes . ' wpcollections-admin-page' : $classes;
	}

	public function enqueue( string $hook ): void {
		$screen = self::screen_of( $hook );
		if ( ! $screen ) {
			return;
		}
		$build                 = plugins_url( 'build/', COLLECTIONS_DASHBOARD_FILE );
		$version_of_build_file = static fn( string $file ): string => (string) ( @filemtime( COLLECTIONS_DASHBOARD_DIRECTORY . '/build/' . $file ) ?: COLLECTIONS_DASHBOARD_VERSION ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- No build yet: the version will do.
		wp_enqueue_style( 'collections-dashboard-fonts', $build . 'app.css', array(), $version_of_build_file( 'app.css' ) );
		wp_enqueue_style( 'collections-dashboard-admin', $build . 'admin.css', array(), $version_of_build_file( 'admin.css' ) );
		wp_enqueue_script( 'collections-dashboard-react', $build . 'react.js', array(), $version_of_build_file( 'react.js' ), true );
		wp_add_inline_script( 'collections-dashboard-react', $this->config_script_with_color_mode( $screen ), 'before' );
		Translations::attach( 'collections-dashboard-react' );
		wp_enqueue_script_module( 'collections-dashboard-admin', $build . 'admin.js', array(), $version_of_build_file( 'admin.js' ) );
	}

	private function config_script_with_color_mode( string $screen ): string {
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
				'guide'       => SetupGuide::url(),
			),
			'guide'      => SetupGuide::state(),
		);
		return 'window.collectionsDashboard = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ";\n"
			. 'window.collectionsDashboardTheme = ' . wp_json_encode( Appearance::theme(), JSON_HEX_TAG | JSON_HEX_AMP ) . ";\n"
			. "(function () { var mode = 'system'; try { mode = localStorage.getItem('" . self::COLOR_MODE_STORAGE_KEY . "') || mode; } catch (e) {}"
			. " var dark = mode === 'dark' || (mode !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);"
			. " document.documentElement.setAttribute('data-color-scheme', dark ? 'dark' : 'light'); })();";
	}
}
