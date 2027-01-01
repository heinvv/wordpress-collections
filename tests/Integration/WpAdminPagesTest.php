<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\AdminMenu;
use CollectionsDashboard\AdminScreen;
use CollectionsDashboard\AppearanceAdmin;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\FieldTypes\FieldTypes;
use CollectionsDashboard\Role;
use CollectionsDashboard\Settings;
use CollectionsDashboard\SetupAdmin;
use CollectionsDashboard\Sources\FieldSources;
use CollectionsDashboard\Tests\Integration\Support\FollowsThePage;
use WPDieException;

final class WpAdminPagesTest extends RestTestCase {

	use FollowsThePage;

	private const SETUP_HOOK = 'collections_page_collections-dashboard-setup';

	private Settings $settings;

	private AdminMenu $menu;

	private SetupAdmin $setup;

	private AppearanceAdmin $appearance;

	private AdminScreen $screen;

	private array $roles_given_access = array();

	public static function set_up_before_class(): void {
		parent::set_up_before_class();
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-screen.php';
		require_once ABSPATH . 'wp-admin/includes/screen.php';
		require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
	}

	public function set_up(): void {
		parent::set_up();
		$this->settings   = new Settings();
		$this->menu       = new AdminMenu( $this->settings );
		$this->setup      = new SetupAdmin( $this->settings, new FieldDetector( $this->settings, FieldSources::built_in( $this->settings, FieldTypes::built_in() ) ) );
		$this->appearance = new AppearanceAdmin( $this->settings );
		$this->screen     = new AdminScreen( $this->settings );
		$this->stop_at_redirects();
	}

	public function tear_down(): void {
		foreach ( $this->roles_given_access as $role ) {
			get_role( $role )->remove_cap( Role::ACCESS );
		}
		unset( $GLOBALS['submenu'], $GLOBALS['menu'], $GLOBALS['current_screen'], $_POST['wpcollections_dashboard'], $_REQUEST['wpcollections_dashboard_nonce'], $_REQUEST['_wp_http_referer'] );
		foreach ( array( 'collections-dashboard-react', 'collections-dashboard-fonts', 'collections-dashboard-admin' ) as $handle ) {
			wp_dequeue_script( $handle );
			wp_deregister_script( $handle );
			wp_dequeue_style( $handle );
			wp_deregister_style( $handle );
		}
		parent::tear_down();
	}

	private function build_menu(): array {
		$this->menu->add_menu();
		$this->setup->add_menu();
		$this->appearance->add_menu();
		return array_column( $GLOBALS['submenu'][ AdminMenu::SLUG ], 2 );
	}

	private function drawn( callable $render ): string {
		ob_start();
		try {
			$render();
		} finally {
			$drawn = (string) ob_get_clean();
		}
		return $drawn;
	}

	private function give_the_role_access( string $role ): void {
		if ( ! get_role( $role )->has_cap( Role::ACCESS ) ) {
			get_role( $role )->add_cap( Role::ACCESS );
			$this->roles_given_access[] = $role;
		}
	}

	private function data_manager_with_an_own_role(): \WP_User {
		$user = get_user_by( 'id', self::factory()->user->create( array( 'role' => 'author' ) ) );
		$user->add_role( Role::NAME );
		return $user;
	}

	public function test_the_menu_opens_the_app_first_then_setup_appearance_and_permissions(): void {
		$this->person( 'administrator' );

		$this->assertSame(
			array( $this->settings->url(), SetupAdmin::SLUG, AppearanceAdmin::SLUG, AppearanceAdmin::SIGN_IN, AdminMenu::SLUG ),
			$this->build_menu()
		);
	}

	public function test_the_menu_of_someone_who_only_uses_the_app_just_opens_it(): void {
		$this->person( Role::NAME );

		$this->assertSame( array( $this->settings->url() ), $this->build_menu() );
	}

	public function test_the_hooks_of_the_pages_are_registered_in_the_order_the_menu_needs(): void {
		$this->menu->register();
		$this->setup->register();
		$this->appearance->register();
		$this->screen->register();

		$this->assertSame( 10, has_action( 'admin_menu', array( $this->menu, 'add_menu' ) ) );
		$this->assertSame( 11, has_action( 'admin_menu', array( $this->setup, 'add_menu' ) ) );
		$this->assertSame( 12, has_action( 'admin_menu', array( $this->appearance, 'add_menu' ) ) );
		$this->assertSame( 10, has_filter( 'admin_body_class', array( $this->screen, 'body_class' ) ) );
		$this->assertSame( 10, has_filter( 'plugin_action_links_' . plugin_basename( COLLECTIONS_DASHBOARD_FILE ), array( $this->menu, 'add_plugin_links' ) ) );
	}

	public function test_the_toolbar_links_to_the_app_for_people_who_use_it(): void {
		$this->person( 'administrator' );
		$bar = new \WP_Admin_Bar();
		$this->menu->add_admin_bar_link( $bar );
		$this->assertSame( $this->settings->url(), $bar->get_node( 'collections-dashboard' )->href );

		$this->person( 'subscriber' );
		$bar = new \WP_Admin_Bar();
		$this->menu->add_admin_bar_link( $bar );
		$this->assertNull( $bar->get_node( 'collections-dashboard' ) );
	}

	public function test_the_plugins_screen_links_to_the_app_and_to_permissions_for_administrators(): void {
		$this->person( 'administrator' );
		$links = $this->menu->add_plugin_links( array( 'deactivate' => '<a>Deactivate</a>' ) );
		$this->assertCount( 3, $links );
		$this->assertStringContainsString( esc_url( $this->settings->url() ), $links[0] );
		$this->assertStringContainsString( esc_url( AdminMenu::permissions_url() ), $links[1] );

		$this->person( 'editor' );
		$this->assertCount( 2, $this->menu->add_plugin_links( array( 'deactivate' => '<a>Deactivate</a>' ) ) );
	}

	public function test_each_page_draws_its_screen_for_administrators(): void {
		$this->person( 'administrator' );

		$this->assertStringContainsString( 'data-screen="permissions"', $this->drawn( fn() => $this->menu->render() ) );
		$this->assertStringContainsString( 'data-screen="setup"', $this->drawn( fn() => $this->setup->render() ) );
		$this->assertStringContainsString( 'data-screen="appearance"', $this->drawn( fn() => $this->appearance->render() ) );
		$this->assertStringContainsString( 'data-screen="sign-in"', $this->drawn( fn() => $this->appearance->render_sign_in() ) );
		$this->assertStringContainsString( '<noscript>', $this->drawn( fn() => AdminScreen::render( 'setup' ) ) );
	}

	public function test_someone_who_may_not_set_up_collections_is_sent_from_permissions_to_the_app(): void {
		$this->person( Role::NAME );

		$this->assertSame( $this->settings->url(), $this->where_it_goes( fn() => $this->menu->render() ) );
	}

	public function test_someone_who_may_not_set_up_collections_is_stopped_on_the_other_pages(): void {
		$this->person( Role::NAME );
		$stopped = 0;
		foreach ( array( fn() => $this->setup->render(), fn() => $this->appearance->render(), fn() => $this->appearance->render_sign_in() ) as $render ) {
			try {
				$this->drawn( $render );
			} catch ( WPDieException ) {
				++$stopped;
			}
		}

		$this->assertSame( 3, $stopped );
	}

	public function test_the_screen_script_gets_what_the_screen_needs(): void {
		$this->person( 'administrator' );

		$this->screen->enqueue( self::SETUP_HOOK );

		$this->assertTrue( wp_script_is( 'collections-dashboard-react', 'enqueued' ) );
		$this->assertTrue( wp_style_is( 'collections-dashboard-admin', 'enqueued' ) );
		$config = implode( "\n", wp_scripts()->get_data( 'collections-dashboard-react', 'before' ) );
		preg_match( '/window\.collectionsDashboard = (.*);\n/', $config, $found );
		$app = json_decode( $found[1], true );
		$this->assertSame( 'setup', $app['screen'] );
		$this->assertSame( '/data', $app['root'] );
		$this->assertSame( SetupAdmin::url(), $app['urls']['setup'] );
		$this->assertSame( AppearanceAdmin::sign_in_url(), $app['urls']['signIn'] );
		$this->assertStringContainsString( 'window.collectionsDashboardTheme = ', $config );
		$this->assertContains( 'wp-i18n', wp_scripts()->query( 'collections-dashboard-react' )->deps );
	}

	public function test_other_wp_admin_pages_get_no_screen_script(): void {
		$this->screen->enqueue( 'edit.php' );

		$this->assertFalse( wp_script_is( 'collections-dashboard-react', 'enqueued' ) );
	}

	public function test_the_appearance_pages_get_the_media_library(): void {
		$this->person( 'administrator' );

		$this->appearance->enqueue( 'edit.php' );
		$this->assertFalse( did_action( 'wp_enqueue_media' ) > 0 );

		$this->appearance->enqueue( 'collections_page_' . AppearanceAdmin::SIGN_IN );
		$this->assertSame( 1, did_action( 'wp_enqueue_media' ) );
	}

	public function test_the_pages_of_collections_get_a_body_class_of_their_own(): void {
		set_current_screen( 'edit.php' );
		$this->assertSame( 'folded', $this->screen->body_class( 'folded' ) );

		set_current_screen( self::SETUP_HOOK );
		$this->assertSame( 'folded wpcollections-admin-page', $this->screen->body_class( 'folded' ) );
	}

	public function test_the_pages_of_collections_leave_out_the_notices_of_others(): void {
		$notice_of_another_plugin = static function (): void {};
		add_action( 'admin_notices', $notice_of_another_plugin );
		add_action( 'all_admin_notices', $notice_of_another_plugin );

		set_current_screen( 'edit.php' );
		$this->screen->hide_notices_of_others();
		$this->assertNotFalse( has_action( 'admin_notices', $notice_of_another_plugin ), 'Other pages keep them.' );

		set_current_screen( self::SETUP_HOOK );
		$this->screen->hide_notices_of_others();
		$this->assertFalse( has_action( 'admin_notices', $notice_of_another_plugin ) );
		$this->assertFalse( has_action( 'all_admin_notices', $notice_of_another_plugin ) );
	}

	public function test_a_site_can_keep_the_notices_on_the_pages_of_collections(): void {
		$notice_of_another_plugin = static function (): void {};
		add_action( 'admin_notices', $notice_of_another_plugin );
		add_filter( 'wpcollections_hide_admin_notices', '__return_false' );

		set_current_screen( self::SETUP_HOOK );
		$this->screen->hide_notices_of_others();

		$this->assertNotFalse( has_action( 'admin_notices', $notice_of_another_plugin ) );
		remove_filter( 'wpcollections_hide_admin_notices', '__return_false' );
		remove_action( 'admin_notices', $notice_of_another_plugin );
	}

	public function test_an_administrator_chooses_the_dashboard_of_one_data_manager_on_edit_user(): void {
		$this->person( 'administrator' );
		$user = $this->data_manager_with_an_own_role();

		$row = $this->drawn( fn() => $this->menu->render_user_dashboard( $user ) );

		$this->assertStringContainsString( 'name="wpcollections_dashboard"', $row );
		$this->assertStringContainsString( 'Like their role (closed)', $row );
		$this->assertMatchesRegularExpression( '/<option value=""\s+selected/', $row );
	}

	public function test_edit_user_shows_the_dashboard_choice_only_for_people_who_use_the_app(): void {
		$this->person( 'administrator' );
		$subscriber = get_user_by( 'id', self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
		$admin      = get_user_by( 'id', self::factory()->user->create( array( 'role' => 'administrator' ) ) );

		$this->assertSame( '', $this->drawn( fn() => $this->menu->render_user_dashboard( $subscriber ) ) );
		$this->assertSame( '', $this->drawn( fn() => $this->menu->render_user_dashboard( $admin ) ) );
	}

	public function test_edit_user_says_when_the_role_keeps_the_dashboard_open(): void {
		$this->person( 'administrator' );
		$this->give_the_role_access( 'author' );
		Role::set_role_dashboards( array( 'author' ) );
		$author = get_user_by( 'id', self::factory()->user->create( array( 'role' => 'author' ) ) );
		update_user_meta( $author->ID, Role::DASHBOARD_META, 'closed' );

		$row = $this->drawn( fn() => $this->menu->render_user_dashboard( $author ) );

		$this->assertStringContainsString( 'Like their role (open)', $row );
		$this->assertMatchesRegularExpression( '/<option value="closed"\s+selected/', $row );
	}

	public function test_saving_edit_user_keeps_the_dashboard_choice_or_goes_back_to_the_role(): void {
		$this->person( 'administrator' );
		$user                                       = $this->data_manager_with_an_own_role();
		$_REQUEST['wpcollections_dashboard_nonce'] = wp_create_nonce( 'wpcollections_dashboard_' . $user->ID );

		$_POST['wpcollections_dashboard'] = 'open';
		$this->menu->save_user_dashboard( $user->ID );
		$this->assertSame( 'open', Role::dashboard_of_user( $user ) );

		$_POST['wpcollections_dashboard'] = 'anything else';
		$this->menu->save_user_dashboard( $user->ID );
		$this->assertSame( '', Role::dashboard_of_user( $user ) );
	}

	public function test_saving_edit_user_without_the_choice_or_without_the_right_changes_nothing(): void {
		$user = $this->data_manager_with_an_own_role();
		update_user_meta( $user->ID, Role::DASHBOARD_META, 'closed' );

		$this->person( 'administrator' );
		$this->menu->save_user_dashboard( $user->ID );
		$this->menu->save_user_dashboard( 999999 );

		$this->person( 'editor' );
		$_POST['wpcollections_dashboard'] = 'open';
		$this->menu->save_user_dashboard( $user->ID );

		$this->assertSame( 'closed', Role::dashboard_of_user( $user ) );
	}

	public function test_saving_edit_user_needs_the_form_of_the_page(): void {
		$this->person( 'administrator' );
		$user                             = $this->data_manager_with_an_own_role();
		$_POST['wpcollections_dashboard'] = 'open';
		$_REQUEST['wpcollections_dashboard_nonce'] = 'forged';

		$this->expectException( WPDieException::class );
		$this->menu->save_user_dashboard( $user->ID );
	}

	public function test_the_administrator_is_told_what_each_change_on_permissions_did(): void {
		$this->assertSame( 'error', AdminMenu::notice( 'roles', new \WP_Error( 'no', 'Nope' ) )[0] );
		$this->assertStringContainsString( 'Role added', AdminMenu::notice( 'add_role', 'shop_staff' )[1] );
		$this->assertSame( array( 'success', 'Role removed.' ), AdminMenu::notice( 'delete_role', true ) );
		$this->assertStringContainsString( 'Access taken away', AdminMenu::notice( 'disconnect', true )[1] );
		$this->assertSame( 'warning', AdminMenu::notice( 'invite', array( 'email' => 'maria@example.test', 'emailed' => false ) )[0] );
		$this->assertSame( array( 'success', 'Invitation sent to maria@example.test.' ), AdminMenu::notice( 'invite', array( 'email' => 'maria@example.test', 'emailed' => true ) ) );
		$this->assertSame( array( 'success', 'Maria is a data manager now, next to their own role.' ), AdminMenu::notice( 'connect', array( 'name' => 'Maria' ) ) );
	}

	public function test_saving_appearance_tells_whether_it_worked(): void {
		$this->person( 'administrator' );

		$this->assertSame( 'success', $this->appearance->save( array( 'theme' => array(), 'css' => 'a { color: red; }' ) )[0] );

		$no_css = static fn( array $caps, string $cap ) => 'edit_css' === $cap ? array( 'do_not_allow' ) : $caps;
		add_filter( 'map_meta_cap', $no_css, 10, 2 );
		$this->assertSame( 'error', $this->appearance->save( array( 'css' => 'a { color: blue; }' ) )[0] );
		delete_option( 'wpcollections_appearance' );
	}
}
