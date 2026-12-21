<?php

namespace WordPressCollections\Http;

use WP_Error;
use WP_REST_Request;
use WordPressCollections\Entries;

/** Saved changes that wait: review, publish and discard. */
final class ChangeRoutes extends Routes {

	public function __construct( private Entries $entries ) {}

	public function register(): void {
		$this->route( 'GET', '/changes', array( $this, 'review' ) );
		$this->route( 'DELETE', '/changes/' . self::ITEM, array( $this, 'discard' ) );
		$this->route( 'POST', '/changes/publish', array( $this, 'publish' ) );
	}

	public function review(): array {
		return $this->entries->review();
	}

	public function discard( WP_REST_Request $request ): array|WP_Error {
		if ( ! $this->entries->is_available( $request['kind'], $request['id'] ) ) {
			return self::not_found();
		}
		return self::done( $this->entries->discard( $request['kind'], $request['id'] ) );
	}

	public function publish( WP_REST_Request $request ): array {
		$body    = $request->get_json_params();
		$results = array();
		foreach ( (array) ( $body['items'] ?? array() ) as $item ) {
			$kind = (string) ( $item['kind'] ?? '' );
			$id   = (string) ( $item['id'] ?? '' );
			if ( ! in_array( $kind, array( 'entry', 'single' ), true ) || ! $this->entries->is_available( $kind, $id ) ) {
				continue;
			}
			$results[] = array(
				'kind' => $kind,
				'id'   => $id,
			) + $this->entries->publish( $kind, $id, ! empty( $body['overwrite'] ) );
		}
		return $results;
	}
}
