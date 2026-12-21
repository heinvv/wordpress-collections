<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use WP_REST_Request;
use CollectionsDashboard\Entries;

/** One entry or options page: open, save and remove. */
final class ItemRoutes extends Routes {

	public function __construct( private Entries $entries ) {}

	public function register(): void {
		$this->route( 'GET', '/items/' . self::ITEM, array( $this, 'read_item' ) );
		$this->route( 'PUT', '/items/' . self::ITEM, array( $this, 'save_item' ) );
		$this->route( 'DELETE', '/items/' . self::ITEM, array( $this, 'trash_item' ) );
	}

	public function read_item( WP_REST_Request $request ): array|WP_Error {
		return $this->entries->is_available( $request['kind'], $request['id'] )
			? $this->entries->detail( $request['kind'], $request['id'] )
			: self::not_found();
	}

	public function save_item( WP_REST_Request $request ): array|WP_Error {
		return $this->entries->is_available( $request['kind'], $request['id'] )
			? $this->entries->save( $request['kind'], $request['id'], (array) ( $request->get_json_params()['values'] ?? array() ) )
			: self::not_found();
	}

	public function trash_item( WP_REST_Request $request ): array|WP_Error {
		if ( 'entry' !== $request['kind'] || ! $this->entries->is_available( 'entry', $request['id'] ) ) {
			return self::not_found();
		}
		return self::done( $this->entries->trash( (int) $request['id'] ) );
	}
}
