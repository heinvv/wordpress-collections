<?php

namespace CollectionsDashboard;

use CollectionsDashboard\Sources\SeoPlugins;

final class SetupAdmin {

	public const SLUG = 'collections-dashboard-setup';

	private const MENU_PRIORITY_AFTER_ADMIN_MENU = 11;

	private const SINGLE_NAME_PREFIX = 'options:';

	private const FIELD_LABEL_MAX_LENGTH = 100;

	public function __construct( private Settings $settings, private FieldDetector $detector ) {}

	public static function url( string $collection = '' ): string {
		$url = admin_url( 'admin.php?page=' . self::SLUG );
		return '' === $collection ? $url : add_query_arg( 'collection', rawurlencode( $collection ), $url );
	}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ), self::MENU_PRIORITY_AFTER_ADMIN_MENU );
	}

	public function add_menu(): void {
		global $submenu;
		add_submenu_page( AdminMenu::SLUG, __( 'Setup', 'collections-dashboard' ), __( 'Setup', 'collections-dashboard' ), Role::ADMINISTER, self::SLUG, array( $this, 'render' ) );
		$items                 = $submenu[ AdminMenu::SLUG ] ?? array();
		$setup_items           = array_filter( $items, static fn( array $item ) => self::SLUG === $item[2] );
		$other_items           = array_diff_key( $items, $setup_items );
		$open_collections_item = array_slice( $other_items, 0, 1 );
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$submenu[ AdminMenu::SLUG ] = array_merge( $open_collections_item, $setup_items, array_slice( $other_items, 1 ) );
	}

	public function items(): array {
		$items = array();
		foreach ( $this->detector->collections( true ) as $collection ) {
			$items[ $collection['name'] ] = array(
				'label'   => $collection['label'],
				'enabled' => $collection['enabled'],
			);
		}
		foreach ( $this->detector->singles( true ) as $single ) {
			$items[ self::SINGLE_NAME_PREFIX . $single['name'] ] = array(
				'label'   => $single['label'],
				'enabled' => $single['enabled'],
			);
		}
		return $items;
	}

	public function offers_seo_tab( string $name ): bool {
		return ! str_starts_with( $name, self::SINGLE_NAME_PREFIX ) && SeoPlugins::is_available( $name );
	}

	public function fields_of( string $name ): array {
		$is_single = str_starts_with( $name, self::SINGLE_NAME_PREFIX );
		return $is_single ? $this->detector->single_fields( substr( $name, strlen( self::SINGLE_NAME_PREFIX ) ) ) : $this->detector->fields( $name );
	}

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
			$sent_field             = (array) ( $chosen[ $field['id'] ] ?? array() );
			$label                  = mb_substr( sanitize_text_field( (string) ( $sent_field['label'] ?? '' ) ), 0, self::FIELD_LABEL_MAX_LENGTH );
			$custom_label           = ( $field['defaultLabel'] ?? $field['label'] ) === $label ? '' : $label;
			$choice[ $field['id'] ] = array(
				'form'  => 'core:post_title' === $field['id'] || ! empty( $sent_field['form'] ),
				'list'  => ! empty( $sent_field['list'] ),
				'label' => $custom_label,
				'place' => sanitize_key( (string) ( $sent_field['place'] ?? '' ) ),
				'width' => sanitize_key( (string) ( $sent_field['width'] ?? '' ) ),
			);
			if ( isset( $sent_field['section'] ) && is_string( $sent_field['section'] ) ) {
				$choice[ $field['id'] ]['section'] = mb_substr( sanitize_text_field( $sent_field['section'] ), 0, self::FIELD_LABEL_MAX_LENGTH );
			}
		}
		$seo = isset( $sent['seo'] ) && $this->offers_seo_tab( $name ) ? (bool) $sent['seo'] : null;
		$icon = isset( $sent['icon'] ) && ! str_starts_with( $name, 'options:' ) ? CollectionIcons::chosen_or_empty( $sent['icon'] ) : null;
		$this->settings->save_collection( $name, ! empty( $sent['enabled'] ), $choice, $order, $seo, $icon );
		return array( 'success', __( 'Setup saved.', 'collections-dashboard' ) );
	}

	public function switches(): array {
		return array_map( static fn( array $item ) => $item['enabled'], $this->items() );
	}

	public function render(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change the setup of Collections.', 'collections-dashboard' ), 403 );
		}
		AdminScreen::render( 'setup' );
	}
}
