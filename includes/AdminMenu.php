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

	public const SLUG     = 'collections-dashboard';
	private const ACTION  = 'wpcollections_people';
	private const NOTICE  = 'wpcollections_notice_';

	public function __construct( private Settings $settings, private People $people, private Roles $roles ) {}

	public static function permissions_url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_link' ), 80 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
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

	public function handle(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change who has access.', 'collections-dashboard' ), 403 );
		}
		check_admin_referer( self::ACTION );
		$do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
		if ( str_contains( $do, 'role' ) && ! current_user_can( 'promote_users' ) ) {
			wp_die( esc_html__( 'You cannot change roles.', 'collections-dashboard' ), 403 );
		}
		$role   = sanitize_key( wp_unslash( $_POST['role'] ?? '' ) );
		$result = match ( $do ) {
			'connect'     => $this->people->connect( absint( $_POST['user'] ?? 0 ) ),
			'invite'      => $this->people->invite( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ), sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ) ),
			'disconnect'  => $this->people->disconnect( absint( $_POST['user'] ?? 0 ) ),
			'roles'       => $this->roles->set_access(
				array_map( 'sanitize_key', (array) wp_unslash( $_POST['access'] ?? array() ) ),
				array_keys( array_filter( array_map( 'sanitize_key', (array) wp_unslash( $_POST['dashboard'] ?? array() ) ), static fn( $choice ) => 'open' === $choice ) )
			),
			'role_caps'   => $this->roles->set_capabilities( $role, array_map( 'sanitize_key', (array) wp_unslash( $_POST['capabilities'] ?? array() ) ) ),
			'add_role'    => $this->roles->create( sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) ), sanitize_key( wp_unslash( $_POST['based_on'] ?? '' ) ) ),
			'delete_role' => $this->roles->delete( $role ),
			default       => new \WP_Error( 'wpcollections_person', __( 'Nothing was changed.', 'collections-dashboard' ) ),
		};
		$this->remember_notice( $do, $result );
		$back = 'role_caps' === $do || ( 'add_role' === $do && is_string( $result ) ) ? add_query_arg( 'role', is_string( $result ) ? $result : $role, self::permissions_url() ) : self::permissions_url();
		wp_safe_redirect( $back );
		exit;
	}

	private function remember_notice( string $do, array|string|bool|\WP_Error $result ): void {
		if ( is_wp_error( $result ) ) {
			$notice = array( 'error', $result->get_error_message() );
		} elseif ( 'roles' === $do || 'role_caps' === $do ) {
			$notice = array( 'success', __( 'Saved. The change counts from the next thing people do.', 'collections-dashboard' ) );
		} elseif ( 'add_role' === $do ) {
			$notice = array( 'success', __( 'Role added. Choose what it may do below, then give it to people under Users.', 'collections-dashboard' ) );
		} elseif ( 'delete_role' === $do ) {
			$notice = array( 'success', __( 'Role removed.', 'collections-dashboard' ) );
		} elseif ( 'disconnect' === $do ) {
			$notice = array( 'success', __( 'Access taken away. They are signed out, and keep any other role they had, or are a subscriber now.', 'collections-dashboard' ) );
		} elseif ( 'invite' === $do && empty( $result['emailed'] ) ) {
			/* translators: %s: email address */
			$notice = array( 'warning', sprintf( __( '%s was added, but the email could not be sent. Ask them to use "Lost your password?" on the login page.', 'collections-dashboard' ), $result['email'] ) );
		} elseif ( 'invite' === $do ) {
			/* translators: %s: email address */
			$notice = array( 'success', sprintf( __( 'Invitation sent to %s.', 'collections-dashboard' ), $result['email'] ) );
		} else {
			/* translators: %s: name */
			$notice = array( 'success', sprintf( __( '%s is a data manager now, next to their own role.', 'collections-dashboard' ), $result['name'] ) );
		}
		set_transient( self::NOTICE . get_current_user_id(), $notice, MINUTE_IN_SECONDS );
	}

	private function show_notice(): void {
		$notice = get_transient( self::NOTICE . get_current_user_id() );
		if ( ! is_array( $notice ) ) {
			return;
		}
		delete_transient( self::NOTICE . get_current_user_id() );
		wp_admin_notice( esc_html( $notice[1] ), array( 'type' => $notice[0], 'dismissible' => true ) );
	}

	private function form_start( string $do ): void {
		printf( '<form method="post" action="%s">', esc_url( admin_url( 'admin-post.php' ) ) );
		printf( '<input type="hidden" name="action" value="%s"><input type="hidden" name="do" value="%s">', esc_attr( self::ACTION ), esc_attr( $do ) );
		wp_nonce_field( self::ACTION );
	}

	public function render(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_safe_redirect( $this->settings->url() );
			exit;
		}
		$role = sanitize_key( wp_unslash( $_GET['role'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $role && isset( $this->roles->all()[ $role ] ) && Role::NAME !== $role ) {
			$this->render_role( $role );
			return;
		}
		$people = $this->people->all();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Permissions & Login', 'collections-dashboard' ); ?></h1>
			<?php $this->show_notice(); ?>
			<p>
				<?php
				printf(
					/* translators: %s: address of the app */
					esc_html__( 'Everyone in a role that uses Collections works at %s. What they may change follows their role. Administrators always have access.', 'collections-dashboard' ),
					'<a href="' . esc_url( $this->settings->url() ) . '"><code>' . esc_html( preg_replace( '#^https?://#', '', $this->settings->url() ) ) . '</code></a>'
				);
				?>
			</p>
			<p>
				<?php
				printf(
					/* translators: %s: link to Setup */
					esc_html__( 'Which collections and fields they see, and the address, are set up under %s.', 'collections-dashboard' ),
					'<a href="' . esc_url( SetupAdmin::url() ) . '">' . esc_html__( 'Setup', 'collections-dashboard' ) . '</a>'
				);
				?>
			</p>

			<?php $this->render_roles(); ?>

			<h2><?php esc_html_e( 'Data managers', 'collections-dashboard' ); ?></h2>
			<p><?php esc_html_e( 'Data managers may change every entry in Collections, whatever their own role. The WordPress dashboard is closed for them.', 'collections-dashboard' ); ?></p>
			<table class="wp-list-table widefat fixed striped">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Name', 'collections-dashboard' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Email', 'collections-dashboard' ); ?></th>
					<th scope="col" class="column-actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'collections-dashboard' ); ?></span></th>
				</tr></thead>
				<tbody>
				<?php if ( ! $people ) : ?>
					<tr><td colspan="3"><?php esc_html_e( 'No data managers yet. Give access to someone below.', 'collections-dashboard' ); ?></td></tr>
				<?php endif; ?>
				<?php foreach ( $people as $person ) : ?>
					<tr>
						<td><strong><a href="<?php echo esc_url( get_edit_user_link( $person['id'] ) ); ?>"><?php echo esc_html( $person['name'] ); ?></a></strong></td>
						<td><?php echo esc_html( $person['email'] ); ?></td>
						<td style="text-align: right">
							<?php $this->form_start( 'disconnect' ); ?>
								<input type="hidden" name="user" value="<?php echo esc_attr( (string) $person['id'] ); ?>">
								<?php
								/* translators: %s: name */
								$question = sprintf( __( 'Take away access for %s? They are signed out and keep any other role they have, or become a subscriber. Their account and everything they published stay.', 'collections-dashboard' ), $person['name'] );
								?>
								<button type="submit" class="button-link button-link-delete" onclick="return confirm(<?php echo esc_attr( wp_json_encode( $question ) ); ?>)"><?php esc_html_e( 'Take away access', 'collections-dashboard' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'Give access', 'collections-dashboard' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wpcollections-user"><?php esc_html_e( 'Someone with an account', 'collections-dashboard' ); ?></label></th>
					<td>
						<?php $this->form_start( 'connect' ); ?>
							<?php
							wp_dropdown_users(
								array(
									'name'              => 'user',
									'id'                => 'wpcollections-user',
									'role__not_in'      => array( Role::NAME, 'administrator' ),
									'show'              => 'display_name_with_login',
									'show_option_none'  => __( 'Choose a person', 'collections-dashboard' ),
									'option_none_value' => '0',
								)
							);
							?>
							<?php submit_button( __( 'Make data manager', 'collections-dashboard' ), 'secondary', 'submit', false, array( 'id' => 'wpcollections-connect' ) ); ?>
							<p class="description"><?php esc_html_e( 'Data manager is added next to their own role. They lose the dashboard, not their role.', 'collections-dashboard' ); ?></p>
						</form>
					</td>
				</tr>
				<?php if ( current_user_can( 'create_users' ) ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Someone new', 'collections-dashboard' ); ?></th>
					<td>
						<?php $this->form_start( 'invite' ); ?>
							<p><label for="wpcollections-name"><?php esc_html_e( 'Name', 'collections-dashboard' ); ?></label><br><input type="text" id="wpcollections-name" name="name" class="regular-text" autocomplete="off"></p>
							<p><label for="wpcollections-email"><?php esc_html_e( 'Email', 'collections-dashboard' ); ?></label><br><input type="email" id="wpcollections-email" name="email" class="regular-text" required autocomplete="off"></p>
							<?php submit_button( __( 'Send invitation', 'collections-dashboard' ), 'primary', 'submit', false, array( 'id' => 'wpcollections-invite' ) ); ?>
							<p class="description"><?php esc_html_e( 'They get an email with a link to choose a password.', 'collections-dashboard' ); ?></p>
						</form>
					</td>
				</tr>
				<?php endif; ?>
			</table>

			<h2><?php esc_html_e( 'Login', 'collections-dashboard' ); ?></h2>
			<p><?php esc_html_e( 'Everyone signs in on the normal WordPress login page. Data managers are sent to Collections afterwards, never to the dashboard.', 'collections-dashboard' ); ?></p>
		</div>
		<?php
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

	private function role_link( string $role ): string {
		return add_query_arg( 'role', $role, self::permissions_url() );
	}

	private function render_roles(): void {
		$roles = $this->roles->all();
		?>
		<h2><?php esc_html_e( 'Roles', 'collections-dashboard' ); ?></h2>
		<?php $this->form_start( 'roles' ); ?>
			<table class="wp-list-table widefat fixed striped">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Role', 'collections-dashboard' ); ?></th>
					<th scope="col"><?php esc_html_e( 'People', 'collections-dashboard' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Uses Collections', 'collections-dashboard' ); ?></th>
					<th scope="col"><?php esc_html_e( 'WordPress dashboard', 'collections-dashboard' ); ?></th>
					<th scope="col" class="column-actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'collections-dashboard' ); ?></span></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $roles as $role ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $role['label'] ); ?></strong></td>
						<td><a href="<?php echo esc_url( admin_url( 'users.php?role=' . $role['name'] ) ); ?>"><?php echo esc_html( number_format_i18n( $role['people'] ) ); ?></a></td>
						<td>
							<label>
								<input type="checkbox" name="access[]" value="<?php echo esc_attr( $role['name'] ); ?>" <?php checked( $role['access'] ); ?> <?php disabled( $role['fixed'] ); ?>>
								<span class="screen-reader-text">
									<?php
									/* translators: %s: role name */
									echo esc_html( sprintf( __( '%s uses Collections', 'collections-dashboard' ), $role['label'] ) );
									?>
								</span>
							</label>
						</td>
						<td>
							<select name="dashboard[<?php echo esc_attr( $role['name'] ); ?>]" <?php disabled( $role['fixed'] ); ?> aria-label="<?php echo esc_attr( sprintf( /* translators: %s: role name */ __( 'WordPress dashboard for %s', 'collections-dashboard' ), $role['label'] ) ); ?>">
								<option value="closed" <?php selected( 'closed', $role['dashboard'] ); ?>><?php esc_html_e( 'Closed: Collections only', 'collections-dashboard' ); ?></option>
								<option value="open" <?php selected( 'open', $role['dashboard'] ); ?>><?php esc_html_e( 'Open', 'collections-dashboard' ); ?></option>
							</select>
						</td>
						<td style="text-align: right">
							<?php if ( ! $role['fixed'] ) : ?>
								<a href="<?php echo esc_url( $this->role_link( $role['name'] ) ); ?>"><?php esc_html_e( 'What it may do', 'collections-dashboard' ); ?></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'The dashboard setting counts for roles that use Collections. With it closed, people work in Collections only: no dashboard, no toolbar, no application passwords. Change it for one person on their profile. Administrators always keep the dashboard.', 'collections-dashboard' ); ?></p>
			<?php submit_button( __( 'Save roles', 'collections-dashboard' ), 'primary', 'submit', true, array( 'id' => 'wpcollections-roles' ) ); ?>
		</form>

		<h3><?php esc_html_e( 'Add a role', 'collections-dashboard' ); ?></h3>
		<?php $this->form_start( 'add_role' ); ?>
			<p>
				<label for="wpcollections-role-label"><?php esc_html_e( 'Name', 'collections-dashboard' ); ?></label><br>
				<input type="text" id="wpcollections-role-label" name="label" class="regular-text" required autocomplete="off">
			</p>
			<p>
				<label for="wpcollections-role-base"><?php esc_html_e( 'Starts with what this role may do', 'collections-dashboard' ); ?></label><br>
				<select id="wpcollections-role-base" name="based_on">
					<?php foreach ( $roles as $role ) : ?>
						<option value="<?php echo esc_attr( $role['name'] ); ?>" <?php selected( 'author', $role['name'] ); ?>><?php echo esc_html( $role['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<?php submit_button( __( 'Add role', 'collections-dashboard' ), 'secondary', 'submit', false, array( 'id' => 'wpcollections-add-role' ) ); ?>
			<p class="description"><?php esc_html_e( 'A new role uses Collections. It can only get the content permissions below, never settings, plugins or users.', 'collections-dashboard' ); ?></p>
		</form>
		<?php
	}

	private function render_role( string $name ): void {
		$role   = $this->roles->all()[ $name ];
		$object = get_role( $name );
		?>
		<div class="wrap">
			<p><a href="<?php echo esc_url( self::permissions_url() ); ?>">&larr; <?php esc_html_e( 'Permissions & Login', 'collections-dashboard' ); ?></a></p>
			<h1>
				<?php
				/* translators: %s: role name */
				echo esc_html( sprintf( __( '%s: what this role may do', 'collections-dashboard' ), $role['label'] ) );
				?>
			</h1>
			<?php $this->show_notice(); ?>
			<p><?php esc_html_e( 'These are the WordPress permissions of the role, so they count in WordPress itself too. Other permissions of the role stay as they are.', 'collections-dashboard' ); ?></p>
			<?php $this->form_start( 'role_caps' ); ?>
				<input type="hidden" name="role" value="<?php echo esc_attr( $name ); ?>">
				<table class="form-table" role="presentation">
				<?php foreach ( Roles::capability_groups() as $group => $capabilities ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $group ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php echo esc_html( $group ); ?></legend>
								<?php foreach ( $capabilities as $capability => $label ) : ?>
									<label style="display: block; margin-bottom: 6px">
										<input type="checkbox" name="capabilities[]" value="<?php echo esc_attr( $capability ); ?>" <?php checked( $object->has_cap( $capability ) ); ?>>
										<?php echo esc_html( $label ); ?>
										<code style="font-size: 11px; opacity: .7"><?php echo esc_html( $capability ); ?></code>
									</label>
								<?php endforeach; ?>
							</fieldset>
						</td>
					</tr>
				<?php endforeach; ?>
				</table>
				<?php submit_button( __( 'Save', 'collections-dashboard' ), 'primary', 'submit', false, array( 'id' => 'wpcollections-role-save' ) ); ?>
			</form>
			<?php if ( $role['custom'] ) : ?>
				<h2><?php esc_html_e( 'Remove this role', 'collections-dashboard' ); ?></h2>
				<?php $this->form_start( 'delete_role' ); ?>
					<input type="hidden" name="role" value="<?php echo esc_attr( $name ); ?>">
					<p><?php esc_html_e( 'Possible once nobody has it.', 'collections-dashboard' ); ?></p>
					<?php submit_button( __( 'Remove role', 'collections-dashboard' ), 'delete', 'submit', false, array( 'id' => 'wpcollections-role-delete' ) ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
