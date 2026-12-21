<?php

namespace WordPressCollections;

/**
 * Collections → Setup in wp-admin: the address of the app, which collections and single
 * entries it shows, and which fields are in their form and list.
 */
final class SetupAdmin {

	public const SLUG    = 'wordpress-collections-setup';
	private const ACTION = 'wpcollections_setup';
	private const NOTICE = 'wpcollections_setup_notice_';

	private const SOURCES = array(
		'wordpress'   => 'WordPress',
		'woocommerce' => 'WooCommerce',
		'taxonomy'    => 'Taxonomy',
		'acf'         => 'ACF',
		'metabox'     => 'Meta Box',
		'pods'        => 'Pods',
		'meta'        => 'Meta field',
	);

	public function __construct( private Settings $settings, private FieldDetector $detector ) {}

	public static function url( string $collection = '' ): string {
		$url = admin_url( 'admin.php?page=' . self::SLUG );
		return '' === $collection ? $url : add_query_arg( 'collection', rawurlencode( $collection ), $url );
	}

	public function register(): void {
		// After AdminMenu, so Setup can take its place right under "Open Collections".
		add_action( 'admin_menu', array( $this, 'add_menu' ), 11 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	public function add_menu(): void {
		global $submenu;
		add_submenu_page( AdminMenu::SLUG, __( 'Setup', 'wordpress-collections' ), __( 'Setup', 'wordpress-collections' ), Role::ADMINISTER, self::SLUG, array( $this, 'render' ) );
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
			wp_die( esc_html__( 'You cannot change the setup of Collections.', 'wordpress-collections' ), 403 );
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
			return is_wp_error( $result ) ? array( 'error', $result->get_error_message() ) : array( 'success', __( 'Address changed.', 'wordpress-collections' ) );
		}
		if ( 'collection' !== $do || ! isset( $this->items()[ $name ] ) ) {
			return array( 'error', __( 'Nothing was changed.', 'wordpress-collections' ) );
		}
		$chosen     = (array) ( $sent['fields'] ?? array() );
		$visibility = array();
		foreach ( $this->fields_of( $name ) as $field ) {
			$visibility[ $field['id'] ] = array(
				'form' => 'core:post_title' === $field['id'] || ! empty( $chosen[ $field['id'] ]['form'] ),
				'list' => ! empty( $chosen[ $field['id'] ]['list'] ),
			);
		}
		$this->settings->save_collection( $name, ! empty( $sent['enabled'] ), $visibility );
		return array( 'success', __( 'Setup saved.', 'wordpress-collections' ) );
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
			wp_die( esc_html__( 'You cannot change the setup of Collections.', 'wordpress-collections' ), 403 );
		}
		$items = $this->items();
		$name  = sanitize_text_field( wp_unslash( $_GET['collection'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $items[ $name ] ) ) {
			$name = (string) array_key_first( $items );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Setup', 'wordpress-collections' ); ?></h1>
			<?php $this->show_notice(); ?>
			<p>
				<?php
				printf(
					/* translators: %s: link to Permissions */
					esc_html__( 'What people see in Collections, and where. Who can use Collections is set in %s.', 'wordpress-collections' ),
					'<a href="' . esc_url( AdminMenu::permissions_url() ) . '">' . esc_html__( 'Permissions', 'wordpress-collections' ) . '</a>'
				);
				?>
			</p>

			<h2><?php esc_html_e( 'Address', 'wordpress-collections' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( self::ACTION ); ?>
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<input type="hidden" name="do" value="address">
				<input type="hidden" name="collection" value="<?php echo esc_attr( $name ); ?>">
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="wpcollections-path"><?php esc_html_e( 'Address of Collections', 'wordpress-collections' ); ?></label></th>
						<td>
							<code><?php echo esc_html( preg_replace( '#^https?://#', '', home_url( '/' ) ) ); ?></code>
							<input type="text" id="wpcollections-path" name="path" class="regular-text" value="<?php echo esc_attr( $this->settings->path() ); ?>" required>
							<?php submit_button( __( 'Change address', 'wordpress-collections' ), 'secondary', 'submit', false ); ?>
							<p class="description">
								<?php
								printf(
									/* translators: %s: address of the app */
									esc_html__( 'Now at %s. Links people saved to the old address stop working.', 'wordpress-collections' ),
									'<a href="' . esc_url( $this->settings->url() ) . '">' . esc_html( preg_replace( '#^https?://#', '', $this->settings->url() ) ) . '</a>'
								);
								?>
							</p>
						</td>
					</tr>
				</table>
			</form>

			<h2><?php esc_html_e( 'What data managers see', 'wordpress-collections' ); ?></h2>
			<p><?php esc_html_e( 'New fields appear by themselves as soon as they exist in ACF or on an entry.', 'wordpress-collections' ); ?></p>
			<?php if ( ! $items ) : ?>
				<p><?php esc_html_e( 'There is no content to set up yet.', 'wordpress-collections' ); ?></p>
			<?php else : ?>
				<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Collections to set up', 'wordpress-collections' ); ?>">
					<?php foreach ( $items as $item_name => $item ) : ?>
						<a href="<?php echo esc_url( self::url( $item_name ) ); ?>" class="nav-tab<?php echo $item_name === $name ? ' nav-tab-active' : ''; ?>"<?php echo $item_name === $name ? ' aria-current="page"' : ''; ?>>
							<?php echo esc_html( $item['label'] ); ?>
							<?php if ( ! $item['enabled'] ) : ?>
								<span class="description">(<?php esc_html_e( 'off', 'wordpress-collections' ); ?>)</span>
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
					echo esc_html( sprintf( __( 'Show %s in Collections', 'wordpress-collections' ), $item['label'] ) );
					?>
				</label>
			</p>
			<table class="wp-list-table widefat fixed striped">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Field', 'wordpress-collections' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Key', 'wordpress-collections' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Source', 'wordpress-collections' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Type', 'wordpress-collections' ); ?></th>
					<th scope="col"><?php esc_html_e( 'In form', 'wordpress-collections' ); ?></th>
					<?php if ( ! $is_single ) : ?>
						<th scope="col"><?php esc_html_e( 'In list', 'wordpress-collections' ); ?></th>
					<?php endif; ?>
				</tr></thead>
				<tbody>
					<?php foreach ( $this->fields_of( $name ) as $field ) : ?>
						<?php $is_title = 'core:post_title' === $field['id']; ?>
						<tr>
							<th scope="row">
								<strong><?php echo esc_html( $field['label'] ); ?></strong>
								<?php if ( ! $field['supported'] ) : ?>
									<br><span class="description"><?php esc_html_e( 'Read-only here', 'wordpress-collections' ); ?></span>
								<?php endif; ?>
							</th>
							<td><code><?php echo esc_html( $field['name'] ); ?></code></td>
							<td><?php echo esc_html( self::SOURCES[ $field['source'] ] ?? $field['source'] ); ?></td>
							<td><?php echo esc_html( str_replace( '_', ' ', $field['type'] ) ); ?></td>
							<td>
								<input type="checkbox" name="fields[<?php echo esc_attr( $field['id'] ); ?>][form]" value="1" <?php checked( $field['inForm'] || $is_title ); ?> <?php disabled( $is_title ); ?>
									aria-label="<?php /* translators: %s: field label */ echo esc_attr( sprintf( __( 'Show %s in the form', 'wordpress-collections' ), $field['label'] ) ); ?>">
							</td>
							<?php if ( ! $is_single ) : ?>
								<td>
									<?php if ( $field['listable'] ) : ?>
										<input type="checkbox" name="fields[<?php echo esc_attr( $field['id'] ); ?>][list]" value="1" <?php checked( $field['inList'] ); ?>
											aria-label="<?php /* translators: %s: field label */ echo esc_attr( sprintf( __( 'Show %s in the list', 'wordpress-collections' ), $field['label'] ) ); ?>">
									<?php endif; ?>
								</td>
							<?php endif; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php submit_button( __( 'Save setup', 'wordpress-collections' ) ); ?>
		</form>
		<?php
	}
}
