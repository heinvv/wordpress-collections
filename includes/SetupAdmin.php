<?php

namespace CollectionsDashboard;

use CollectionsDashboard\Sources\YoastSource;

/**
 * Collections → Setup in wp-admin: the address of the app, which collections and single
 * entries it shows, and which fields are in their form and list.
 */
final class SetupAdmin {

	public const SLUG = 'collections-dashboard-setup';

	public function __construct( private Settings $settings, private FieldDetector $detector ) {}

	public static function url( string $collection = '' ): string {
		$url = admin_url( 'admin.php?page=' . self::SLUG );
		return '' === $collection ? $url : add_query_arg( 'collection', rawurlencode( $collection ), $url );
	}

	public function register(): void {
		// After AdminMenu, so Setup can take its place right under "Open Collections".
		add_action( 'admin_menu', array( $this, 'add_menu' ), 11 );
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
	public function items(): array {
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

	/** Whether the SEO tab can be turned on for a collection: Yoast SEO is active and has its box for it. */
	public function offers_seo_tab( string $name ): bool {
		return ! str_starts_with( $name, 'options:' ) && YoastSource::is_available( $name );
	}

	public function fields_of( string $name ): array {
		return str_starts_with( $name, 'options:' ) ? $this->detector->single_fields( substr( $name, 8 ) ) : $this->detector->fields( $name );
	}

	/**
	 * Saves the address (do: address) or one collection (do: collection), and returns the
	 * notice to show: its kind and text. The Setup screen sends it through AdminRoutes.
	 *
	 * @param array $sent What to save, unslashed.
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
			if ( isset( $field['tab'] ) ) {
				continue; // A tab of its own, such as SEO, is turned on or off as a whole.
			}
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
		$seo = isset( $sent['seo'] ) && $this->offers_seo_tab( $name ) ? (bool) $sent['seo'] : null;
		$this->settings->save_collection( $name, ! empty( $sent['enabled'] ), $choice, $order, $seo );
		return array( 'success', __( 'Setup saved.', 'collections-dashboard' ) );
	}

	/** The collections and single entries that can be set up, with whether each is on, by name. */
	public function switches(): array {
		return array_map( static fn( array $item ) => $item['enabled'], $this->items() );
	}

	/** The Setup screen, made in src/admin. */
	public function render(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change the setup of Collections.', 'collections-dashboard' ), 403 );
		}
		AdminScreen::render( 'setup' );
	}
}
