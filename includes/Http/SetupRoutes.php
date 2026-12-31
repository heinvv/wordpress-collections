<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use WP_REST_Request;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\Settings;
use CollectionsDashboard\SetupAdmin;
use CollectionsDashboard\Sources\SeoPlugins;

/** The Setup screen in wp-admin: the app's address, and per collection whether it is on and its fields. The rules live in SetupAdmin. */
final class SetupRoutes extends AdminRoutes {

	/** How many entries Setup offers to show the form of. */
	private const SETUP_ENTRIES = 100;

	public function __construct(
		private Settings $settings,
		private FieldDetector $detector,
		private SetupAdmin $setup
	) {}

	public function register(): void {
		$this->admin_route( 'GET', '/admin/setup', array( $this, 'setup' ) );
		$this->admin_route( 'PUT', '/admin/setup/address', array( $this, 'save_address' ) );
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
				// A field on a tab of its own, such as SEO, stays on that tab.
				'place'    => isset( $field['tab'] ) ? (string) $field['tab'] : ( FieldDetector::is_aside( $field ) ? 'aside' : 'main' ),
				'fixed'    => 'core:post_title' === $field['id'],
				// The field group it comes from, such as an ACF field group, and which entries that is for.
				'group'    => (string) ( $field['group'] ?? '' ),
				'where'    => (string) ( $field['groupWhere'] ?? '' ),
			) + self::inside( $field );
		}
		return array(
			'name'      => $name,
			'label'     => $items[ $name ]['label'],
			'enabled'   => $items[ $name ]['enabled'],
			'single'    => str_starts_with( $name, 'options:' ),
			// Null when the SEO tab cannot be offered: no SEO plugin is active, or it has no box for this collection.
			'seo'       => $this->setup->offers_seo_tab( $name ) ? $this->settings->has_seo_tab( $name ) : null,
			// The SEO plugin whose fields are on the tab, for the switch.
			'seoPlugin' => SeoPlugins::label(),
			'fields'    => $fields,
			// Entries to show the form of, as each gets only the field groups that apply to it.
			'entries'   => str_starts_with( $name, 'options:' ) ? array() : $this->entries_of( $name ),
		);
	}

	/**
	 * The fields inside a group, repeater or flexible content field, and the layouts of flexible content,
	 * with only what the Setup screen draws: their label, type and own fields.
	 */
	private static function inside( array $field, int $depth = 0 ): array {
		$inner = array();
		if ( $depth > 3 ) {
			return $inner;
		}
		$describe = static fn( array $sub_field ) => array(
			'label' => (string) $sub_field['label'],
			'type'  => str_replace( '_', ' ', (string) $sub_field['type'] ),
		) + self::inside( $sub_field, $depth + 1 );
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

	/** @return array<int, array{id: int, title: string}> */
	private function entries_of( string $post_type ): array {
		$ids = get_posts(
			array(
				'post_type'      => $post_type,
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page' => self::SETUP_ENTRIES,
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

	/**
	 * The fields one entry gets: ACF groups apply to some entries only, such as one page or
	 * one template, the same way the WordPress editor decides it.
	 */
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

	/** Expects enabled, optionally seo, and fields in the order of the form, each with id, form, list, label and place. */
	public function save_setup_collection( WP_REST_Request $request ): array|WP_Error {
		$fields = array();
		foreach ( (array) ( $request['fields'] ?? array() ) as $field ) {
			if ( is_array( $field ) && is_string( $field['id'] ?? null ) ) {
				$fields[ $field['id'] ] = array(
					'form'  => ! empty( $field['form'] ),
					'list'  => ! empty( $field['list'] ),
					'label' => (string) ( $field['label'] ?? '' ),
					'place' => (string) ( $field['place'] ?? '' ),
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
