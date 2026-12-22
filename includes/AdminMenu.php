<?php

namespace CollectionsDashboard;

/**
 * The "Collections" menu in wp-admin: a link to the app, and the Permissions page, where
 * administrators decide which roles and people may use the app, and what each role may do.
 *
 * Every setting of the plugin lives in wp-admin, under this menu (Setup is in SetupAdmin);
 * the app is for working with content.
 */
final class AdminMenu {

	public const SLUG = 'collections-dashboard';

	public function __construct( private Settings $settings ) {}

	public static function permissions_url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_link' ), 80 );
		add_action( 'personal_options', array( $this, 'render_user_dashboard' ) );
		add_action( 'personal_options_update', array( $this, 'save_user_dashboard' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save_user_dashboard' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( COLLECTIONS_DASHBOARD_FILE ), array( $this, 'add_plugin_links' ) );
	}

	public function add_menu(): void {
		global $submenu;
		add_menu_page(
			__( 'Permissions', 'collections-dashboard' ),
			__( 'Collections', 'collections-dashboard' ),
			Role::ACCESS,
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-database',
			26
		);
		add_submenu_page( self::SLUG, __( 'Permissions', 'collections-dashboard' ), __( 'Permissions', 'collections-dashboard' ), Role::ADMINISTER, self::SLUG, array( $this, 'render' ) );
		// The first item is where the top-level menu links to: the app itself.
		// Someone who may use the app but not set it up has no other items, so the list may be empty.
		$submenu[ self::SLUG ] = $submenu[ self::SLUG ] ?? array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		array_unshift( $submenu[ self::SLUG ], array( __( 'Open Collections', 'collections-dashboard' ), Role::ACCESS, $this->settings->url() ) );
	}

	public function add_admin_bar_link( \WP_Admin_Bar $bar ): void {
		if ( current_user_can( Role::ACCESS ) ) {
			$bar->add_node(
				array(
					'id'     => 'collections-dashboard',
					'parent' => 'site-name',
					'title'  => __( 'Collections', 'collections-dashboard' ),
					'href'   => $this->settings->url(),
				)
			);
		}
	}

	public function add_plugin_links( array $links ): array {
		$own = array( sprintf( '<a href="%s">%s</a>', esc_url( $this->settings->url() ), esc_html__( 'Open', 'collections-dashboard' ) ) );
		if ( current_user_can( Role::ADMINISTER ) ) {
			$own[] = sprintf( '<a href="%s">%s</a>', esc_url( self::permissions_url() ), esc_html__( 'Permissions', 'collections-dashboard' ) );
		}
		return array_merge( $own, $links );
	}

	/**
	 * What to tell an administrator after a change on the Permissions screen: its kind
	 * (success, warning or error) and text.
	 */
	public static function notice( string $do, array|string|bool|\WP_Error $result ): array {
		if ( is_wp_error( $result ) ) {
			return array( 'error', $result->get_error_message() );
		}
		if ( 'roles' === $do || 'role_caps' === $do ) {
			return array( 'success', __( 'Saved. The change counts from the next thing people do.', 'collections-dashboard' ) );
		}
		if ( 'add_role' === $do ) {
			return array( 'success', __( 'Role added. Choose what it may do, then give it to people under Users.', 'collections-dashboard' ) );
		}
		if ( 'delete_role' === $do ) {
			return array( 'success', __( 'Role removed.', 'collections-dashboard' ) );
		}
		if ( 'disconnect' === $do ) {
			return array( 'success', __( 'Access taken away. They are signed out, and keep any other role they had, or are a subscriber now.', 'collections-dashboard' ) );
		}
		if ( 'invite' === $do && empty( $result['emailed'] ) ) {
			/* translators: %s: email address */
			return array( 'warning', sprintf( __( '%s was added, but the email could not be sent. Ask them to use "Lost your password?" on the login page.', 'collections-dashboard' ), $result['email'] ) );
		}
		if ( 'invite' === $do ) {
			/* translators: %s: email address */
			return array( 'success', sprintf( __( 'Invitation sent to %s.', 'collections-dashboard' ), $result['email'] ) );
		}
		/* translators: %s: name */
		return array( 'success', sprintf( __( '%s is a data manager now, next to their own role.', 'collections-dashboard' ), $result['name'] ) );
	}

	/** The Permissions screen, and the screen of one role (?role=), both made in src/admin. */
	public function render(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_safe_redirect( $this->settings->url() );
			exit;
		}
		AdminScreen::render( 'permissions' );
	}

	private static function can_choose_dashboard( \WP_User $user ): bool {
		return current_user_can( Role::ADMINISTER ) && current_user_can( 'edit_user', $user->ID ) && $user->has_cap( Role::ACCESS ) && ! $user->has_cap( 'manage_options' );
	}

	/** A row on Edit User, next to "Show Toolbar": this person's own dashboard setting. */
	public function render_user_dashboard( \WP_User $user ): void {
		if ( ! self::can_choose_dashboard( $user ) ) {
			return;
		}
		$own     = Role::dashboard_of_user( $user );
		$default = Role::is_locked_out_of_wordpress_by_role( $user ) ? __( 'closed', 'collections-dashboard' ) : __( 'open', 'collections-dashboard' );
		?>
		<tr class="user-wpcollections-dashboard-wrap">
			<th scope="row"><label for="wpcollections-dashboard"><?php esc_html_e( 'WordPress dashboard', 'collections-dashboard' ); ?></label></th>
			<td>
				<select name="wpcollections_dashboard" id="wpcollections-dashboard">
					<option value="" <?php selected( '', $own ); ?>>
						<?php
						/* translators: %s: open or closed */
						echo esc_html( sprintf( __( 'Like their role (%s)', 'collections-dashboard' ), $default ) );
						?>
					</option>
					<option value="closed" <?php selected( 'closed', $own ); ?>><?php esc_html_e( 'Closed: Collections only', 'collections-dashboard' ); ?></option>
					<option value="open" <?php selected( 'open', $own ); ?>><?php esc_html_e( 'Open', 'collections-dashboard' ); ?></option>
				</select>
				<?php wp_nonce_field( 'wpcollections_dashboard_' . $user->ID, 'wpcollections_dashboard_nonce' ); ?>
			</td>
		</tr>
		<?php
	}

	public function save_user_dashboard( int $user_id ): void {
		$user = get_userdata( $user_id );
		if ( ! $user || ! self::can_choose_dashboard( $user ) || ! isset( $_POST['wpcollections_dashboard'] ) ) {
			return;
		}
		check_admin_referer( 'wpcollections_dashboard_' . $user_id, 'wpcollections_dashboard_nonce' );
		$choice = sanitize_key( wp_unslash( $_POST['wpcollections_dashboard'] ) );
		if ( in_array( $choice, array( 'open', 'closed' ), true ) ) {
			update_user_meta( $user_id, Role::DASHBOARD_META, $choice );
		} else {
			delete_user_meta( $user_id, Role::DASHBOARD_META );
		}
	}
}
