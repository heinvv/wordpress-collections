<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use WP_REST_Request;
use CollectionsDashboard\FieldCustomizer;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\Settings;
use CollectionsDashboard\CollectionIcons;
use CollectionsDashboard\SetupAdmin;
use CollectionsDashboard\SetupListPreview;
use CollectionsDashboard\Sources\SeoPlugins;

final class SetupRoutes extends AdminRoutes {

	private const MAX_PREVIEW_ENTRIES = 100;

	private const DEEPEST_NESTING_SETUP_DRAWS = 3;

	public function __construct(
		private Settings $settings,
		private FieldDetector $detector,
		private SetupAdmin $setup,
		private SetupListPreview $list_preview
	) {}

	public function register(): void {
		$this->admin_route( 'GET', '/admin/setup', array( $this, 'setup' ) );
		$this->admin_route( 'PUT', '/admin/setup/address', array( $this, 'save_address' ) );
		$this->admin_route( 'PUT', '/admin/menu', array( $this, 'save_menu' ) );
		$this->admin_route( 'GET', '/admin/setup/(?P<name>[\w:-]+)', array( $this, 'setup_collection' ) );
		$this->admin_route( 'GET', '/admin/setup/(?P<name>[\w-]+)/entries/(?P<id>\d+)', array( $this, 'setup_entry' ) );
		$this->admin_route( 'PUT', '/admin/setup/(?P<name>[\w:-]+)', array( $this, 'save_setup_collection' ) );
	}

	public function setup(): array {
		$items = array();
		foreach ( $this->setup->items() as $name => $item ) {
			$items[] = array(
				'name'    => $name,
				'label'   => $item['label'],
				'enabled' => $item['enabled'],
				'single'  => str_starts_with( $name, 'options:' ),
			);
		}
		return array(
			'path'  => $this->settings->path(),
			'url'   => $this->settings->url(),
			'home'  => preg_replace( '#^https?://#', '', home_url( '/' ) ),
			'items' => $items,
			'menu'  => $this->settings->menu_groups(),
		);
	}

	public function save_menu( WP_REST_Request $request ): array {
		$collections = array_keys( array_filter( $this->setup->items(), static fn( string $name ) => ! str_starts_with( $name, 'options:' ), ARRAY_FILTER_USE_KEY ) );
		$this->settings->save_menu_groups( (array) ( $request['groups'] ?? array() ), $collections );
		return array(
			'message' => __( 'Menu saved.', 'collections-dashboard' ),
			'kind'    => 'success',
			'menu'    => $this->settings->menu_groups(),
		);
	}

	public function save_address( WP_REST_Request $request ): array|WP_Error {
		$notice = $this->setup->save(
			array(
				'do'   => 'address',
				'path' => (string) $request['path'],
			)
		);
		return self::told(
			$notice,
			array(
				'path' => $this->settings->path(),
				'url'  => $this->settings->url(),
			)
		);
	}

	public function setup_collection( WP_REST_Request $request ): array|WP_Error {
		$name  = (string) $request['name'];
		$items = $this->setup->items();
		if ( ! isset( $items[ $name ] ) ) {
			return self::not_found();
		}
		$fields = array();
		foreach ( $this->setup->fields_of( $name ) as $field ) {
			$own      = $field['defaultLabel'] ?? $field['label'];
			$fields[] = array(
				'id'       => $field['id'],
				'label'    => $own,
				'custom'   => $field['label'] === $own ? '' : $field['label'],
				'name'     => $field['name'],
				'source'   => $this->detector->source_label( $field['source'] ),
				'type'     => str_replace( '_', ' ', $field['type'] ),
				'readOnly' => ! $field['supported'],
				'inForm'   => $field['inForm'],
				'inList'   => $field['inList'],
				'listable' => $field['listable'],
				'width'    => in_array( $field['width'] ?? '', FieldCustomizer::WIDTHS_SETUP_OFFERS, true ) ? $field['width'] : '',
				'place'    => isset( $field['tab'] ) ? (string) $field['tab'] : ( FieldDetector::is_aside( $field ) ? 'aside' : 'main' ),
				'fixed'    => 'core:post_title' === $field['id'],
				'group'    => (string) ( $field['group'] ?? '' ),
				'where'    => (string) ( $field['groupWhere'] ?? '' ),
			) + self::nested_fields_for_setup( $field );
		}
		$seo_switch = $this->setup->offers_seo_tab( $name ) ? $this->settings->has_seo_tab( $name ) : null;
		return array(
			'name'      => $name,
			'label'     => $items[ $name ]['label'],
			'enabled'   => $items[ $name ]['enabled'],
			'single'    => str_starts_with( $name, 'options:' ),
			'seo'       => $seo_switch,
			'seoPlugin' => SeoPlugins::label(),
			'icon'      => str_starts_with( $name, 'options:' ) ? null : $this->settings->collection_icon( $name ),
			'wordpressIcon' => str_starts_with( $name, 'options:' ) ? null : CollectionIcons::from_wordpress( $name ),
			'iconChoices'   => CollectionIcons::CHOICES,
			'fields'    => $fields,
			'entries'   => str_starts_with( $name, 'options:' ) ? array() : $this->entries_to_show_the_form_of( $name ),
			'sample'    => str_starts_with( $name, 'options:' ) ? array() : $this->list_preview->rows( $name, $this->setup->fields_of( $name ) ),
		);
	}

	private static function nested_fields_for_setup( array $field, int $depth = 0 ): array {
		$inner = array();
		if ( $depth > self::DEEPEST_NESTING_SETUP_DRAWS ) {
			return $inner;
		}
		$describe = static fn( array $sub_field ) => array(
			'label' => (string) $sub_field['label'],
			'type'  => str_replace( '_', ' ', (string) $sub_field['type'] ),
		) + self::nested_fields_for_setup( $sub_field, $depth + 1 );
		if ( ! empty( $field['subFields'] ) ) {
			$inner['subFields'] = array_map( $describe, $field['subFields'] );
		}
		if ( ! empty( $field['layouts'] ) ) {
			$inner['layouts'] = array_map(
				static fn( array $layout ) => array(
					'label'     => (string) $layout['label'],
					'subFields' => array_map( $describe, $layout['subFields'] ?? array() ),
				),
				$field['layouts']
			);
		}
		return $inner;
	}

	private function entries_to_show_the_form_of( string $post_type ): array {
		$ids = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page' => self::MAX_PREVIEW_ENTRIES,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'fields'         => 'ids',
			)
		);
		return array_map(
			static fn( int $id ) => array(
				'id'    => $id,
				'title' => '' === get_the_title( $id ) ? sprintf( /* translators: %d: an entry's ID */ __( 'Untitled (#%d)', 'collections-dashboard' ), $id ) : html_entity_decode( get_the_title( $id ), ENT_QUOTES ),
			),
			array_map( 'intval', $ids )
		);
	}

	public function setup_entry( WP_REST_Request $request ): array|WP_Error {
		$name = (string) $request['name'];
		$id   = (int) $request['id'];
		if ( ! isset( $this->setup->items()[ $name ] ) || get_post_type( $id ) !== $name ) {
			return self::not_found();
		}
		return array(
			'id'     => $id,
			'fields' => array_column( $this->detector->fields( $name, $id ), 'id' ),
		);
	}

	public function save_setup_collection( WP_REST_Request $request ): array|WP_Error {
		$fields = array();
		$widths = (array) ( $request['widths'] ?? array() );
		foreach ( (array) ( $request['fields'] ?? array() ) as $field ) {
			if ( is_array( $field ) && is_string( $field['id'] ?? null ) ) {
				$fields[ $field['id'] ] = array(
					'form'  => ! empty( $field['form'] ),
					'list'  => ! empty( $field['list'] ),
					'label' => (string) ( $field['label'] ?? '' ),
					'place' => (string) ( $field['place'] ?? '' ),
					'width' => (string) ( $widths[ $field['id'] ] ?? '' ),
				);
			}
		}
		$notice = $this->setup->save(
			array(
				'do'         => 'collection',
				'collection' => (string) $request['name'],
				'enabled'    => ! empty( $request['enabled'] ),
				'seo'        => isset( $request['seo'] ) ? ! empty( $request['seo'] ) : null,
				'order'      => array_keys( $fields ),
				'fields'     => $fields,
			)
		);
		return self::told( $notice );
	}
}
