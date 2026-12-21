<?php

namespace CollectionsDashboard;

/**
 * Collections → Setup in wp-admin: the address of the app, which collections and single
 * entries it shows, and which fields are in their form and list.
 */
final class SetupAdmin {

	public const SLUG    = 'collections-dashboard-setup';
	private const ACTION = 'wpcollections_setup';
	private const NOTICE = 'wpcollections_setup_notice_';

	public function __construct( private Settings $settings, private FieldDetector $detector ) {}

	public static function url( string $collection = '' ): string {
		$url = admin_url( 'admin.php?page=' . self::SLUG );
		return '' === $collection ? $url : add_query_arg( 'collection', rawurlencode( $collection ), $url );
	}

	public function register(): void {
		// After AdminMenu, so Setup can take its place right under "Open Collections".
		add_action( 'admin_menu', array( $this, 'add_menu' ), 11 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	public function enqueue( string $hook ): void {
		if ( ! str_ends_with( $hook, '_page_' . self::SLUG ) ) {
			return;
		}
		// Vite copies public/ into build/, like the editor's CSS. Without a build the arrows and dragging are missing; saving still works.
		$url     = plugins_url( 'build/', COLLECTIONS_DASHBOARD_FILE );
		$version = static fn( string $file ): string => (string) ( @filemtime( COLLECTIONS_DASHBOARD_DIRECTORY . '/build/' . $file ) ?: COLLECTIONS_DASHBOARD_VERSION ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		wp_enqueue_style( 'wpcollections-setup', $url . 'setup.css', array(), $version( 'setup.css' ) );
		wp_enqueue_script( 'wpcollections-setup', $url . 'setup.js', array( 'wp-a11y' ), $version( 'setup.js' ), true );
	}

	public function add_menu(): void {
		global $submenu;
		add_submenu_page( AdminMenu::SLUG, __( 'Setup', 'collections-dashboard' ), __( 'Setup', 'collections-dashboard' ), Role::ADMINISTER, self::SLUG, array( $this, 'render' ) );
		$items = $submenu[ AdminMenu::SLUG ] ?? array();
		$setup = array_filter( $items, static fn( array $item ) => self::SLUG === $item[2] );
		$rest  = array_diff_key( $items, $setup );
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$submenu[ AdminMenu::SLUG ] = array_merge( array_slice( $rest, 0, 1 ), $setup, array_slice( $rest, 1 ) );
	}

	/** The collections and single entries that can be set up, by name. Singles are named "options:<slug>". */
	private function items(): array {
		$items = array();
		foreach ( $this->detector->collections( true ) as $collection ) {
			$items[ $collection['name'] ] = array(
				'label'   => $collection['label'],
				'enabled' => $collection['enabled'],
			);
		}
		foreach ( $this->detector->singles( true ) as $single ) {
			$items[ 'options:' . $single['name'] ] = array(
				'label'   => $single['label'],
				'enabled' => $single['enabled'],
			);
		}
		return $items;
	}

	private function fields_of( string $name ): array {
		return str_starts_with( $name, 'options:' ) ? $this->detector->single_fields( substr( $name, 8 ) ) : $this->detector->fields( $name );
	}

	public function handle(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change the setup of Collections.', 'collections-dashboard' ), 403 );
		}
		check_admin_referer( self::ACTION );
		$name = sanitize_text_field( wp_unslash( $_POST['collection'] ?? '' ) );
		set_transient( self::NOTICE . get_current_user_id(), $this->save( wp_unslash( $_POST ) ), MINUTE_IN_SECONDS );
		wp_safe_redirect( self::url( $name ) );
		exit;
	}

	/**
	 * Saves what one of the page's forms sent, and returns the notice to show: its kind and text.
	 *
	 * @param array $sent The form's fields, unslashed.
	 */
	public function save( array $sent ): array {
		$do   = sanitize_key( $sent['do'] ?? '' );
		$name = sanitize_text_field( $sent['collection'] ?? '' );
		if ( 'address' === $do ) {
			$result = $this->settings->save_path( sanitize_text_field( $sent['path'] ?? '' ) );
			return is_wp_error( $result ) ? array( 'error', $result->get_error_message() ) : array( 'success', __( 'Address changed.', 'collections-dashboard' ) );
		}
		if ( 'collection' !== $do || ! isset( $this->items()[ $name ] ) ) {
			return array( 'error', __( 'Nothing was changed.', 'collections-dashboard' ) );
		}
		$chosen = (array) ( $sent['fields'] ?? array() );
		$fields = $this->fields_of( $name );
		$ids    = array_column( $fields, 'id' );
		$order  = array_values( array_intersect( array_map( 'strval', (array) ( $sent['order'] ?? array() ) ), $ids ) );
		$choice = array();
		foreach ( $fields as $field ) {
			$sent_field = (array) ( $chosen[ $field['id'] ] ?? array() );
			$label      = mb_substr( sanitize_text_field( (string) ( $sent_field['label'] ?? '' ) ), 0, 100 );
			$choice[ $field['id'] ] = array(
				'form'  => 'core:post_title' === $field['id'] || ! empty( $sent_field['form'] ),
				'list'  => ! empty( $sent_field['list'] ),
				// The field's own name needs no saving: it is shown when there is no label.
				'label' => ( $field['defaultLabel'] ?? $field['label'] ) === $label ? '' : $label,
				'place' => sanitize_key( (string) ( $sent_field['place'] ?? '' ) ),
			);
		}
		$this->settings->save_collection( $name, ! empty( $sent['enabled'] ), $choice, $order );
		return array( 'success', __( 'Setup saved.', 'collections-dashboard' ) );
	}

	/** The collections and single entries that can be set up, with whether each is on, by name. */
	public function switches(): array {
		return array_map( static fn( array $item ) => $item['enabled'], $this->items() );
	}

	private function show_notice(): void {
		$notice = get_transient( self::NOTICE . get_current_user_id() );
		if ( ! $notice ) {
			return;
		}
		delete_transient( self::NOTICE . get_current_user_id() );
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $notice[0] ), esc_html( $notice[1] ) );
	}

	public function render(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change the setup of Collections.', 'collections-dashboard' ), 403 );
		}
		$items = $this->items();
		$name  = sanitize_text_field( wp_unslash( $_GET['collection'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $items[ $name ] ) ) {
			$name = (string) array_key_first( $items );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Setup', 'collections-dashboard' ); ?></h1>
			<?php $this->show_notice(); ?>
			<p>
				<?php
				printf(
					/* translators: %s: link to Permissions */
					esc_html__( 'What people see in Collections, and where. Who can use Collections is set in %s.', 'collections-dashboard' ),
					'<a href="' . esc_url( AdminMenu::permissions_url() ) . '">' . esc_html__( 'Permissions', 'collections-dashboard' ) . '</a>'
				);
				?>
			</p>

			<h2><?php esc_html_e( 'Address', 'collections-dashboard' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( self::ACTION ); ?>
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<input type="hidden" name="do" value="address">
				<input type="hidden" name="collection" value="<?php echo esc_attr( $name ); ?>">
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="wpcollections-path"><?php esc_html_e( 'Address of Collections', 'collections-dashboard' ); ?></label></th>
						<td>
							<code><?php echo esc_html( preg_replace( '#^https?://#', '', home_url( '/' ) ) ); ?></code>
							<input type="text" id="wpcollections-path" name="path" class="regular-text" value="<?php echo esc_attr( $this->settings->path() ); ?>" required>
							<?php submit_button( __( 'Change address', 'collections-dashboard' ), 'secondary', 'submit', false ); ?>
							<p class="description">
								<?php
								printf(
									/* translators: %s: address of the app */
									esc_html__( 'Now at %s. Links people saved to the old address stop working.', 'collections-dashboard' ),
									'<a href="' . esc_url( $this->settings->url() ) . '">' . esc_html( preg_replace( '#^https?://#', '', $this->settings->url() ) ) . '</a>'
								);
								?>
							</p>
						</td>
					</tr>
				</table>
			</form>

			<h2><?php esc_html_e( 'What data managers see', 'collections-dashboard' ); ?></h2>
			<p><?php esc_html_e( 'New fields appear by themselves as soon as they exist in ACF or on an entry.', 'collections-dashboard' ); ?></p>
			<?php if ( ! $items ) : ?>
				<p><?php esc_html_e( 'There is no content to set up yet.', 'collections-dashboard' ); ?></p>
			<?php else : ?>
				<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Collections to set up', 'collections-dashboard' ); ?>">
					<?php foreach ( $items as $item_name => $item ) : ?>
						<a href="<?php echo esc_url( self::url( $item_name ) ); ?>" class="nav-tab<?php echo $item_name === $name ? ' nav-tab-active' : ''; ?>"<?php echo $item_name === $name ? ' aria-current="page"' : ''; ?>>
							<?php echo esc_html( $item['label'] ); ?>
							<?php if ( ! $item['enabled'] ) : ?>
								<span class="description">(<?php esc_html_e( 'off', 'collections-dashboard' ); ?>)</span>
							<?php endif; ?>
						</a>
					<?php endforeach; ?>
				</nav>
				<?php $this->render_collection( $name, $items[ $name ] ); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_collection( string $name, array $item ): void {
		$is_single = str_starts_with( $name, 'options:' );
		$fields    = $this->fields_of( $name );
		// Single entries have no column beside the form.
		$sections = $is_single
			? array( 'main' => array( '', $fields ) )
			: array(
				'main'  => array( __( 'Form', 'collections-dashboard' ), array_filter( $fields, static fn( array $field ) => ! FieldDetector::is_aside( $field ) ) ),
				'aside' => array( __( 'Side column', 'collections-dashboard' ), array_filter( $fields, array( FieldDetector::class, 'is_aside' ) ) ),
			);
		$columns  = $is_single ? 7 : 8;
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( self::ACTION ); ?>
			<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
			<input type="hidden" name="do" value="collection">
			<input type="hidden" name="collection" value="<?php echo esc_attr( $name ); ?>">
			<p>
				<label>
					<input type="checkbox" name="enabled" value="1" <?php checked( $item['enabled'] ); ?>>
					<?php
					/* translators: %s: name of a collection */
					echo esc_html( sprintf( __( 'Show %s in Collections', 'collections-dashboard' ), $item['label'] ) );
					?>
				</label>
			</p>
			<p class="description">
				<?php
				echo esc_html(
					$is_single
						? __( 'Drag the fields into the order of the form, or use the arrows. A label replaces the field’s name for data managers.', 'collections-dashboard' )
						: __( 'Drag the fields into the order of the form, or use the arrows. Drag a field to the side column to show it beside the form. A label replaces the field’s name for data managers.', 'collections-dashboard' )
				);
				?>
			</p>
			<table class="wp-list-table widefat fixed striped wpcollections-setup-fields">
				<thead><tr>
					<th scope="col" class="wpcollections-setup-move"><span class="screen-reader-text"><?php esc_html_e( 'Order', 'collections-dashboard' ); ?></span></th>
					<th scope="col"><?php esc_html_e( 'Field', 'collections-dashboard' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Label for data managers', 'collections-dashboard' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Key', 'collections-dashboard' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Source', 'collections-dashboard' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'collections-dashboard' ); ?></th>
					<th scope="col" class="wpcollections-setup-tick"><?php esc_html_e( 'In form', 'collections-dashboard' ); ?></th>
					<?php if ( ! $is_single ) : ?>
						<th scope="col" class="wpcollections-setup-tick"><?php esc_html_e( 'In list', 'collections-dashboard' ); ?></th>
					<?php endif; ?>
				</tr></thead>
				<?php foreach ( $sections as $place => list( $title, $section_fields ) ) : ?>
					<tbody data-place="<?php echo esc_attr( $place ); ?>" data-title="<?php echo esc_attr( $title ); ?>">
						<?php if ( '' !== $title ) : ?>
							<tr class="wpcollections-setup-section">
								<th scope="rowgroup" colspan="<?php echo esc_attr( (string) $columns ); ?>"><?php echo esc_html( $title ); ?></th>
							</tr>
						<?php endif; ?>
						<?php foreach ( $section_fields as $field ) : ?>
							<?php $this->render_field( $field, $is_single, $place ); ?>
						<?php endforeach; ?>
					</tbody>
				<?php endforeach; ?>
			</table>
			<?php submit_button( __( 'Save setup', 'collections-dashboard' ) ); ?>
		</form>
		<?php
	}

	private function render_field( array $field, bool $is_single, string $place ): void {
		$is_title = 'core:post_title' === $field['id'];
		$own      = $field['defaultLabel'] ?? $field['label'];
		$input    = 'fields[' . $field['id'] . ']';
		?>
		<tr class="wpcollections-setup-field" data-label="<?php echo esc_attr( $own ); ?>">
			<td class="wpcollections-setup-move">
				<input type="hidden" name="order[]" value="<?php echo esc_attr( $field['id'] ); ?>">
				<input type="hidden" name="<?php echo esc_attr( $input ); ?>[place]" value="<?php echo esc_attr( $place ); ?>" data-place>
				<span class="wpcollections-setup-handle dashicons dashicons-menu" aria-hidden="true"></span>
				<button type="button" class="button-link" data-move="up" aria-label="<?php /* translators: %s: field label */ echo esc_attr( sprintf( __( 'Move %s up', 'collections-dashboard' ), $own ) ); ?>"><span class="dashicons dashicons-arrow-up-alt2" aria-hidden="true"></span></button>
				<button type="button" class="button-link" data-move="down" aria-label="<?php /* translators: %s: field label */ echo esc_attr( sprintf( __( 'Move %s down', 'collections-dashboard' ), $own ) ); ?>"><span class="dashicons dashicons-arrow-down-alt2" aria-hidden="true"></span></button>
			</td>
			<th scope="row">
				<strong><?php echo esc_html( $own ); ?></strong>
				<?php if ( ! $field['supported'] ) : ?>
					<br><span class="description"><?php esc_html_e( 'Read-only here', 'collections-dashboard' ); ?></span>
				<?php endif; ?>
			</th>
			<td>
				<input type="text" class="widefat" name="<?php echo esc_attr( $input ); ?>[label]" maxlength="100" value="<?php echo esc_attr( $field['label'] === $own ? '' : $field['label'] ); ?>" placeholder="<?php echo esc_attr( $own ); ?>"
					aria-label="<?php /* translators: %s: field label */ echo esc_attr( sprintf( __( 'Label of %s for data managers', 'collections-dashboard' ), $own ) ); ?>">
			</td>
			<td><code><?php echo esc_html( $field['name'] ); ?></code></td>
			<td><?php echo esc_html( $this->detector->source_label( $field['source'] ) ); ?></td>
			<td><?php echo esc_html( str_replace( '_', ' ', $field['type'] ) ); ?></td>
			<td class="wpcollections-setup-tick">
				<input type="checkbox" name="<?php echo esc_attr( $input ); ?>[form]" value="1" <?php checked( $field['inForm'] || $is_title ); ?> <?php disabled( $is_title ); ?>
					aria-label="<?php /* translators: %s: field label */ echo esc_attr( sprintf( __( 'Show %s in the form', 'collections-dashboard' ), $own ) ); ?>">
			</td>
			<?php if ( ! $is_single ) : ?>
				<td class="wpcollections-setup-tick">
					<?php if ( $field['listable'] ) : ?>
						<input type="checkbox" name="<?php echo esc_attr( $input ); ?>[list]" value="1" <?php checked( $field['inList'] ); ?>
							aria-label="<?php /* translators: %s: field label */ echo esc_attr( sprintf( __( 'Show %s in the list', 'collections-dashboard' ), $own ) ); ?>">
					<?php endif; ?>
				</td>
			<?php endif; ?>
		</tr>
		<?php
	}
}
