<?php

namespace CollectionsDashboard;

/**
 * Saved but not yet published changes. They live next to the entry and leave the
 * website untouched until someone publishes them.
 *
 * A change set is: values (field id => new value), before (field id => value on the
 * website when the change was made), user and time.
 */
final class StagedChanges {

	public const POST_META       = '_wpcollections_staged';
	public const TIME_META       = '_wpcollections_staged_at';
	private const HISTORY_META   = '_wpcollections_history';
	private const OPTION         = 'wpcollections_staged_singles';
	private const HISTORY_OPTION = 'wpcollections_history_singles';
	private const HISTORY_LENGTH = 25;

	public function get( string $kind, string $id ): ?array {
		if ( 'single' === $kind ) {
			return get_option( self::OPTION, array() )[ $id ] ?? null;
		}
		$staged = get_post_meta( (int) $id, self::POST_META, true );
		return is_array( $staged ) && isset( $staged['values'] ) ? $staged : null;
	}

	public function set( string $kind, string $id, array $values, array $before ): void {
		$staged = array(
			'values' => $values,
			'before' => $before,
			'user'   => get_current_user_id(),
			'time'   => time(),
		);
		if ( 'single' === $kind ) {
			$all        = get_option( self::OPTION, array() );
			$all[ $id ] = $staged;
			update_option( self::OPTION, $all, false );
			return;
		}
		update_post_meta( (int) $id, self::POST_META, wp_slash( $staged ) );
		update_post_meta( (int) $id, self::TIME_META, gmdate( 'Y-m-d H:i:s', $staged['time'] ) );
	}

	public function clear( string $kind, string $id ): void {
		if ( 'single' === $kind ) {
			$all = get_option( self::OPTION, array() );
			unset( $all[ $id ] );
			update_option( self::OPTION, $all, false );
			return;
		}
		delete_post_meta( (int) $id, self::POST_META );
		delete_post_meta( (int) $id, self::TIME_META );
	}

	/**
	 * The saved changes of options pages, by their slug.
	 *
	 * @return array<string, array>
	 */
	public function singles(): array {
		return array_filter( (array) get_option( self::OPTION, array() ), 'is_array' );
	}

	/** @return array<int, array{kind: string, id: string}> */
	public function all( array $post_types ): array {
		$items = array();
		if ( $post_types ) {
			$post_ids = get_posts(
				array(
					'post_type'   => $post_types,
					'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'meta_key'    => self::POST_META, // phpcs:ignore WordPress.DB.SlowDBQuery
					'fields'      => 'ids',
					'numberposts' => 500, // phpcs:ignore WordPress.WP.PostsPerPage -- Only ids, and every waiting change must show.
					'orderby'     => 'modified',
				)
			);
			foreach ( $post_ids as $post_id ) {
				$items[] = array(
					'kind' => 'entry',
					'id'   => (string) $post_id,
				);
			}
		}
		foreach ( array_keys( get_option( self::OPTION, array() ) ) as $slug ) {
			$items[] = array(
				'kind' => 'single',
				'id'   => (string) $slug,
			);
		}
		return $items;
	}

	public function add_history( string $kind, string $id, string $action, array $labels ): void {
		$line = array(
			'time'   => time(),
			'user'   => get_current_user_id(),
			'action' => $action,
			'labels' => array_values( $labels ),
		);
		if ( 'single' === $kind ) {
			$all        = get_option( self::HISTORY_OPTION, array() );
			$all[ $id ] = array_slice( array_merge( array( $line ), $all[ $id ] ?? array() ), 0, self::HISTORY_LENGTH );
			update_option( self::HISTORY_OPTION, $all, false );
			return;
		}
		$history = get_post_meta( (int) $id, self::HISTORY_META, true );
		$history = array_slice( array_merge( array( $line ), is_array( $history ) ? $history : array() ), 0, self::HISTORY_LENGTH );
		update_post_meta( (int) $id, self::HISTORY_META, wp_slash( $history ) );
	}

	public function history( string $kind, string $id ): array {
		$history = 'single' === $kind
			? ( get_option( self::HISTORY_OPTION, array() )[ $id ] ?? array() )
			: get_post_meta( (int) $id, self::HISTORY_META, true );
		return array_map(
			static fn( array $line ) => array(
				'time'   => gmdate( 'c', $line['time'] ),
				'person' => get_userdata( $line['user'] )->display_name ?? __( 'Someone', 'collections-dashboard' ),
				'action' => $line['action'],
				'labels' => $line['labels'],
			),
			is_array( $history ) ? $history : array()
		);
	}
}
