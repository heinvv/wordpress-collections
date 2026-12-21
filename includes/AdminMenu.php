<?php

namespace WordPressCollections;

/**
 * The "Collections" menu in wp-admin: links to the app and to its Setup, and the Permissions page,
 * where administrators decide which roles and people may use the app, and what each role may do.
 *
 * One home per kind of setting: everything about content (collections, fields, the address,
 * the look) is set up in the app; everything about access is here, next to WordPress's own Users.
 */
final class AdminMenu {

	public const SLUG     = 'wordpress-collections';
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
		add_filter( 'plugin_action_links_' . plugin_basename( WORDPRESS_COLLECTIONS_FILE ), array( $this, 'add_plugin_links' ) );
	}

	public function add_menu(): void {
		global $submenu;
		add_menu_page(
			__( 'Permissions', 'wordpress-collections' ),
			__( 'Collections', 'wordpress-collections' ),
			Role::ACCESS,
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-database',
			26
		);
		add_submenu_page( self::SLUG, __( 'Permissions', 'wordpress-collections' ), __( 'Permissions', 'wordpress-collections' ), Role::ADMINISTER, self::SLUG, array( $this, 'render' ) );
		// The first items are where the top-level menu links to: the app itself, then its Setup.
		// Someone who may use the app but not set it up has no People item, so the list may be empty.
		$submenu[ self::SLUG ] = $submenu[ self::SLUG ] ?? array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		array_unshift(
			$submenu[ self::SLUG ],
			array( __( 'Open Collections', 'wordpress-collections' ), Role::ACCESS, $this->settings->url() ),
			array( __( 'Setup', 'wordpress-collections' ), Role::ADMINISTER, $this->settings->url( 'setup' ) )
		);
	}

	public function add_admin_bar_link( \WP_Admin_Bar $bar ): void {
		if ( current_user_can( Role::ACCESS ) ) {
			$bar->add_node(
				array(
					'id'     => 'wordpress-collections',
					'parent' => 'site-name',
					'title'  => __( 'Collections', 'wordpress-collections' ),
					'href'   => $this->settings->url(),
				)
			);
		}
	}

	public function add_plugin_links( array $links ): array {
		$own = array( sprintf( '<a href="%s">%s</a>', esc_url( $this->settings->url() ), esc_html__( 'Open', 'wordpress-collections' ) ) );
		if ( current_user_can( Role::ADMINISTER ) ) {
			$own[] = sprintf( '<a href="%s">%s</a>', esc_url( self::permissions_url() ), esc_html__( 'Permissions', 'wordpress-collections' ) );
		}
		return array_merge( $own, $links );
	}

	public function handle(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change who has access.', 'wordpress-collections' ), 403 );
		}
		check_admin_referer( self::ACTION );
		$do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
		if ( str_contains( $do, 'role' ) && ! current_user_can( 'promote_users' ) ) {
			wp_die( esc_html__( 'You cannot change roles.', 'wordpress-collections' ), 403 );
		}
		$role   = sanitize_key( wp_unslash( $_POST['role'] ?? '' ) );
		$result = match ( $do ) {
			'connect'     => $this->people->connect( absint( $_POST['user'] ?? 0 ) ),
			'invite'      => $this->people->invite( sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ), sanitize_email( wp_unslash( $_POST['email'] ?? '' ) ) ),
			'disconnect'  => $this->people->disconnect( absint( $_POST['user'] ?? 0 ) ),
			'roles'       => $this->roles->set_access(
				array_map( 'sanitize_key', (array) wp_unslash( $_POST['access'] ?? array() ) ),
				array_keys( array_filter( (array) wp_unslash( $_POST['dashboard'] ?? array() ), static fn( $choice ) => 'open' === $choice ) )
			),
			'role_caps'   => $this->roles->set_capabilities( $role, array_map( 'sanitize_key', (array) wp_unslash( $_POST['capabilities'] ?? array() ) ) ),
			'add_role'    => $this->roles->create( sanitize_text_field( wp_unslash( $_POST['label'] ?? '' ) ), sanitize_key( wp_unslash( $_POST['based_on'] ?? '' ) ) ),
			'delete_role' => $this->roles->delete( $role ),
			default       => new \WP_Error( 'wpcollections_person', __( 'Nothing was changed.', 'wordpress-collections' ) ),
		};
		$this->remember_notice( $do, $result );
		$back = 'role_caps' === $do || ( 'add_role' === $do && is_string( $result ) ) ? add_query_arg( 'role', is_string( $result ) ? $result : $role, self::permissions_url() ) : self::permissions_url();
		wp_safe_redirect( $back );
		exit;
	}

	private function remember_notice( string $do, array|string|true|\WP_Error $result ): void {
		if ( is_wp_error( $result ) ) {
			$notice = array( 'error', $result->get_error_message() );
		} elseif ( 'roles' === $do || 'role_caps' === $do ) {
			$notice = array( 'success', __( 'Saved. The change counts from the next thing people do.', 'wordpress-collections' ) );
		} elseif ( 'add_role' === $do ) {
			$notice = array( 'success', __( 'Role added. Choose what it may do below, then give it to people under Users.', 'wordpress-collections' ) );
		} elseif ( 'delete_role' === $do ) {
			$notice = array( 'success', __( 'Role removed.', 'wordpress-collections' ) );
		} elseif ( 'disconnect' === $do ) {
			$notice = array( 'success', __( 'Access taken away. They are signed out, and keep any other role they had, or are a subscriber now.', 'wordpress-collections' ) );
		} elseif ( 'invite' === $do && empty( $result['emailed'] ) ) {
			/* translators: %s: email address */
			$notice = array( 'warning', sprintf( __( '%s was added, but the email could not be sent. Ask them to use "Lost your password?" on the login page.', 'wordpress-collections' ), $result['email'] ) );
		} elseif ( 'invite' === $do ) {
			/* translators: %s: email address */
			$notice = array( 'success', sprintf( __( 'Invitation sent to %s.', 'wordpress-collections' ), $result['email'] ) );
		} else {
			/* translators: %s: name */
			$notice = array( 'success', sprintf( __( '%s is a data manager now, next to their own role.', 'wordpress-collections' ), $result['name'] ) );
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
			<h1><?php esc_html_e( 'Permissions & Login', 'wordpress-collections' ); ?></h1>
			<?php $this->show_notice(); ?>
			<p>
				<?php
				printf(
					/* translators: %s: address of the app */
					esc_html__( 'Everyone in a role that uses Collections works at %s. What they may change follows their role. Administrators always have access.', 'wordpress-collections' ),
					'<a href="' . esc_url( $this->settings->url() ) . '"><code>' . esc_html( preg_replace( '#^https?://#', '', $this->settings->url() ) ) . '</code></a>'
				);
				?>
			</p>
			<p>
				<?php
				printf(
					/* translators: %s: link to Setup in the app */
					esc_html__( 'Which collections and fields they see, the address and the look are set up in the app: %s.', 'wordpress-collections' ),
					'<a href="' . esc_url( $this->settings->url( 'setup' ) ) . '">' . esc_html__( 'Setup', 'wordpress-collections' ) . '</a>'
				);
				?>
			</p>

			<?php $this->render_roles(); ?>

			<h2><?php esc_html_e( 'Data managers', 'wordpress-collections' ); ?></h2>
			<p><?php esc_html_e( 'Data managers may change every entry in Collections, whatever their own role. The WordPress dashboard is closed for them.', 'wordpress-collections' ); ?></p>
			<table class="wp-list-table widefat fixed striped">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Name', 'wordpress-collections' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Email', 'wordpress-collections' ); ?></th>
					<th scope="col" class="column-actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'wordpress-collections' ); ?></span></th>
				</tr></thead>
				<tbody>
				<?php if ( ! $people ) : ?>
					<tr><td colspan="3"><?php esc_html_e( 'No data managers yet. Give access to someone below.', 'wordpress-collections' ); ?></td></tr>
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
								$question = sprintf( __( 'Take away access for %s? They are signed out and keep any other role they have, or become a subscriber. Their account and everything they published stay.', 'wordpress-collections' ), $person['name'] );
								?>
								<button type="submit" class="button-link button-link-delete" onclick="return confirm(<?php echo esc_attr( wp_json_encode( $question ) ); ?>)"><?php esc_html_e( 'Take away access', 'wordpress-collections' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'Give access', 'wordpress-collections' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wpcollections-user"><?php esc_html_e( 'Someone with an account', 'wordpress-collections' ); ?></label></th>
					<td>
						<?php $this->form_start( 'connect' ); ?>
							<?php
							wp_dropdown_users(
								array(
									'name'              => 'user',
									'id'                => 'wpcollections-user',
									'role__not_in'      => array( Role::NAME, 'administrator' ),
									'show'              => 'display_name_with_login',
									'show_option_none'  => __( 'Choose a person', 'wordpress-collections' ),
									'option_none_value' => '0',
								)
							);
							?>
							<?php submit_button( __( 'Make data manager', 'wordpress-collections' ), 'secondary', 'submit', false, array( 'id' => 'wpcollections-connect' ) ); ?>
							<p class="description"><?php esc_html_e( 'Data manager is added next to their own role. They lose the dashboard, not their role.', 'wordpress-collections' ); ?></p>
						</form>
					</td>
				</tr>
				<?php if ( current_user_can( 'create_users' ) ) : ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Someone new', 'wordpress-collections' ); ?></th>
					<td>
						<?php $this->form_start( 'invite' ); ?>
							<p><label for="wpcollections-name"><?php esc_html_e( 'Name', 'wordpress-collections' ); ?></label><br><input type="text" id="wpcollections-name" name="name" class="regular-text" autocomplete="off"></p>
							<p><label for="wpcollections-email"><?php esc_html_e( 'Email', 'wordpress-collections' ); ?></label><br><input type="email" id="wpcollections-email" name="email" class="regular-text" required autocomplete="off"></p>
							<?php submit_button( __( 'Send invitation', 'wordpress-collections' ), 'primary', 'submit', false, array( 'id' => 'wpcollections-invite' ) ); ?>
							<p class="description"><?php esc_html_e( 'They get an email with a link to choose a password.', 'wordpress-collections' ); ?></p>
						</form>
					</td>
				</tr>
				<?php endif; ?>
			</table>

			<h2><?php esc_html_e( 'Login', 'wordpress-collections' ); ?></h2>
			<p><?php esc_html_e( 'Everyone signs in on the normal WordPress login page. Data managers are sent to Collections afterwards, never to the dashboard.', 'wordpress-collections' ); ?></p>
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
		$default = Role::is_locked_out_of_wordpress_by_role( $user ) ? __( 'closed', 'wordpress-collections' ) : __( 'open', 'wordpress-collections' );
		?>
		<tr class="user-wpcollections-dashboard-wrap">
			<th scope="row"><label for="wpcollections-dashboard"><?php esc_html_e( 'WordPress dashboard', 'wordpress-collections' ); ?></label></th>
			<td>
				<select name="wpcollections_dashboard" id="wpcollections-dashboard">
					<option value="" <?php selected( '', $own ); ?>>
						<?php
						/* translators: %s: open or closed */
						echo esc_html( sprintf( __( 'Like their role (%s)', 'wordpress-collections' ), $default ) );
						?>
					</option>
					<option value="closed" <?php selected( 'closed', $own ); ?>><?php esc_html_e( 'Closed: Collections only', 'wordpress-collections' ); ?></option>
					<option value="open" <?php selected( 'open', $own ); ?>><?php esc_html_e( 'Open', 'wordpress-collections' ); ?></option>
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
		<h2><?php esc_html_e( 'Roles', 'wordpress-collections' ); ?></h2>
		<?php $this->form_start( 'roles' ); ?>
			<table class="wp-list-table widefat fixed striped">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Role', 'wordpress-collections' ); ?></th>
					<th scope="col"><?php esc_html_e( 'People', 'wordpress-collections' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Uses Collections', 'wordpress-collections' ); ?></th>
					<th scope="col"><?php esc_html_e( 'WordPress dashboard', 'wordpress-collections' ); ?></th>
					<th scope="col" class="column-actions"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'wordpress-collections' ); ?></span></th>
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
									echo esc_html( sprintf( __( '%s uses Collections', 'wordpress-collections' ), $role['label'] ) );
									?>
								</span>
							</label>
						</td>
						<td>
							<select name="dashboard[<?php echo esc_attr( $role['name'] ); ?>]" <?php disabled( $role['fixed'] ); ?> aria-label="<?php echo esc_attr( sprintf( /* translators: %s: role name */ __( 'WordPress dashboard for %s', 'wordpress-collections' ), $role['label'] ) ); ?>">
								<option value="closed" <?php selected( 'closed', $role['dashboard'] ); ?>><?php esc_html_e( 'Closed: Collections only', 'wordpress-collections' ); ?></option>
								<option value="open" <?php selected( 'open', $role['dashboard'] ); ?>><?php esc_html_e( 'Open', 'wordpress-collections' ); ?></option>
							</select>
						</td>
						<td style="text-align: right">
							<?php if ( ! $role['fixed'] ) : ?>
								<a href="<?php echo esc_url( $this->role_link( $role['name'] ) ); ?>"><?php esc_html_e( 'What it may do', 'wordpress-collections' ); ?></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description"><?php esc_html_e( 'The dashboard setting counts for roles that use Collections. With it closed, people work in Collections only: no dashboard, no toolbar, no application passwords. Change it for one person on their profile. Administrators always keep the dashboard.', 'wordpress-collections' ); ?></p>
			<?php submit_button( __( 'Save roles', 'wordpress-collections' ), 'primary', 'submit', true, array( 'id' => 'wpcollections-roles' ) ); ?>
		</form>

		<h3><?php esc_html_e( 'Add a role', 'wordpress-collections' ); ?></h3>
		<?php $this->form_start( 'add_role' ); ?>
			<p>
				<label for="wpcollections-role-label"><?php esc_html_e( 'Name', 'wordpress-collections' ); ?></label><br>
				<input type="text" id="wpcollections-role-label" name="label" class="regular-text" required autocomplete="off">
			</p>
			<p>
				<label for="wpcollections-role-base"><?php esc_html_e( 'Starts with what this role may do', 'wordpress-collections' ); ?></label><br>
				<select id="wpcollections-role-base" name="based_on">
					<?php foreach ( $roles as $role ) : ?>
						<option value="<?php echo esc_attr( $role['name'] ); ?>" <?php selected( 'author', $role['name'] ); ?>><?php echo esc_html( $role['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<?php submit_button( __( 'Add role', 'wordpress-collections' ), 'secondary', 'submit', false, array( 'id' => 'wpcollections-add-role' ) ); ?>
			<p class="description"><?php esc_html_e( 'A new role uses Collections. It can only get the content permissions below, never settings, plugins or users.', 'wordpress-collections' ); ?></p>
		</form>
		<?php
	}

	private function render_role( string $name ): void {
		$role   = $this->roles->all()[ $name ];
		$object = get_role( $name );
		?>
		<div class="wrap">
			<p><a href="<?php echo esc_url( self::permissions_url() ); ?>">&larr; <?php esc_html_e( 'Permissions & Login', 'wordpress-collections' ); ?></a></p>
			<h1>
				<?php
				/* translators: %s: role name */
				echo esc_html( sprintf( __( '%s: what this role may do', 'wordpress-collections' ), $role['label'] ) );
				?>
			</h1>
			<?php $this->show_notice(); ?>
			<p><?php esc_html_e( 'These are the WordPress permissions of the role, so they count in WordPress itself too. Other permissions of the role stay as they are.', 'wordpress-collections' ); ?></p>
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
				<?php submit_button( __( 'Save', 'wordpress-collections' ), 'primary', 'submit', false, array( 'id' => 'wpcollections-role-save' ) ); ?>
			</form>
			<?php if ( $role['custom'] ) : ?>
				<h2><?php esc_html_e( 'Remove this role', 'wordpress-collections' ); ?></h2>
				<?php $this->form_start( 'delete_role' ); ?>
					<input type="hidden" name="role" value="<?php echo esc_attr( $name ); ?>">
					<p><?php esc_html_e( 'Possible once nobody has it.', 'wordpress-collections' ); ?></p>
					<?php submit_button( __( 'Remove role', 'wordpress-collections' ), 'delete', 'submit', false, array( 'id' => 'wpcollections-role-delete' ) ); ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}
}
