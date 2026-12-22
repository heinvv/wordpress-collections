<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\Entries;
use CollectionsDashboard\Permissions;
use CollectionsDashboard\Sources\WordPressSource;
use CollectionsDashboard\StagedChanges;

/** One page of a collection from the database: searched, filtered, sorted, and only what the person may see. */
final class EntryQuery {

	public const PER_PAGE = 25;

	private const VISIBILITY = array(
		'visible' => array( 'publish', 'private', 'future' ),
		'hidden'  => array( 'draft', 'pending' ),
	);

	public function __construct( private Permissions $permissions ) {}

	/**
	 * @param array $fields  Every field of the collection.
	 * @param array $request page, search, state, filter (value by field id), sort and direction.
	 */
	public function run( string $post_type, array $fields, array $request ): \WP_Query {
		$by_id     = array_column( $fields, null, 'id' );
		$direction = 'asc' === strtolower( (string) ( $request['direction'] ?? '' ) ) ? 'ASC' : 'DESC';
		$state     = $request['state'] ?? '';
		$sort      = (string) ( $request['sort'] ?? 'modified' );
		$sorting   = self::sorting( $sort, $by_id[ $sort ] ?? null, $direction );
		$filters   = self::filters( $by_id, (array) ( $request['filter'] ?? array() ) );
		if ( 'changed' === $state ) {
			array_unshift(
				$filters['meta_query'],
				array(
					'key'     => StagedChanges::POST_META,
					'compare' => 'EXISTS',
				)
			);
		}

		return $this->query(
			array(
				'post_type'        => $post_type,
				'post_status'      => is_string( $state ) ? self::VISIBILITY[ $state ] ?? Entries::STATUSES : Entries::STATUSES,
				'posts_per_page'   => self::PER_PAGE,
				'paged'            => self::page( $request ),
				's'                => sanitize_text_field( $request['search'] ?? '' ),
				'meta_query'       => array_merge( $filters['meta_query'], $sorting['meta_query'] ), // phpcs:ignore WordPress.DB.SlowDBQuery
				'tax_query'        => $filters['tax_query'], // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'          => $sorting['orderby'],
				'suppress_filters' => false,
			),
			$direction
		);
	}

	public static function page( array $request ): int {
		return max( 1, (int) ( $request['page'] ?? 1 ) );
	}

	/** @return array{meta_query: array, tax_query: array} */
	private static function filters( array $fields_by_id, array $wanted ): array {
		$filters = array(
			'meta_query' => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
			'tax_query'  => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
		);
		foreach ( $wanted as $field_id => $value ) {
			$field = $fields_by_id[ $field_id ] ?? null;
			if ( ! $field || ! $field['filterable'] || ! ( $field['inList'] || $field['inForm'] ) || ! is_scalar( $value ) || '' === $value ) {
				continue;
			}
			if ( 'terms' === $field['type'] ) {
				$filters['tax_query'][] = array(
					'taxonomy' => $field['taxonomy'],
					'terms'    => array( (int) $value ),
				);
			} elseif ( 'true_false' === $field['type'] && '0' === (string) $value ) {
				$filters['meta_query'][] = self::is_off( $field['name'] );
			} else {
				$filters['meta_query'][] = array(
					'key'   => $field['name'],
					'value' => sanitize_text_field( (string) $value ),
				);
			}
		}
		return $filters;
	}

	/** A switch that was never saved is off too. */
	private static function is_off( string $meta_key ): array {
		return array(
			'relation' => 'OR',
			array(
				'key'     => $meta_key,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => $meta_key,
				'value'   => array( '0', '' ),
				'compare' => 'IN',
			),
		);
	}

	/** @return array{meta_query: array, orderby: array} */
	private static function sorting( string $sort, ?array $field, string $direction ): array {
		$column = $field && WordPressSource::NAME === $field['source'] ? WordPressSource::SORT_COLUMNS[ $field['name'] ] ?? null : null;
		if ( $column && $field['inList'] ) {
			return array(
				'meta_query' => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
				'orderby'    => array(
					$column => $direction,
					'title' => 'ASC',
				),
			);
		}
		if ( $field && $field['sortable'] && $field['inList'] && WordPressSource::NAME !== $field['source'] ) {
			return array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
					array(
						'relation'    => 'OR',
						'sort_value'  => array(
							'key'     => $field['name'],
							'compare' => 'EXISTS',
							'type'    => in_array( $field['type'], array( 'number', 'range' ), true ) ? 'DECIMAL(20,4)' : 'CHAR',
						),
						'sort_absent' => array(
							'key'     => $field['name'],
							'compare' => 'NOT EXISTS',
						),
					),
				),
				'orderby'    => array(
					'sort_value' => $direction,
					'title'      => 'ASC',
				),
			);
		}
		return array(
			'meta_query' => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'    => 'title' === $sort
				? array( 'title' => $direction )
				: array(
					'modified' => $direction,
					'ID'       => $direction,
				),
		);
	}

	/** Runs the query with the parts that WP_Query has no arguments for. */
	private function query( array $arguments, string $direction ): \WP_Query {
		$filters         = array();
		$others_statuses = $this->permissions->statuses_of_others( $arguments['post_type'] );
		if ( null !== $others_statuses ) {
			$filters['posts_where'] = static fn( string $where ) => $where . self::only_readable( $others_statuses );
		}
		if ( isset( $arguments['orderby']['modified'] ) ) {
			$filters['posts_clauses'] = static fn( array $clauses ) => self::by_last_change( $clauses, $direction );
		}
		foreach ( $filters as $hook => $filter ) {
			add_filter( $hook, $filter );
		}
		$query = new \WP_Query( $arguments );
		foreach ( $filters as $hook => $filter ) {
			remove_filter( $hook, $filter );
		}
		return $query;
	}

	/** @param string[] $others_statuses The statuses in which other people's entries may be seen. */
	private static function only_readable( array $others_statuses ): string {
		global $wpdb;
		$statuses = implode( ', ', array_map( static fn( string $status ) => $wpdb->prepare( '%s', $status ), $others_statuses ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Each status is prepared above.
		return $wpdb->prepare( " AND ( {$wpdb->posts}.post_status IN ( {$statuses} ) OR {$wpdb->posts}.post_author = %d )", get_current_user_id() );
	}

	/** Sorts by the last change, whether that is on the website or still waiting. */
	private static function by_last_change( array $clauses, string $direction ): array {
		global $wpdb;
		$clauses['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} AS wpcollections_staged ON wpcollections_staged.post_id = {$wpdb->posts}.ID AND wpcollections_staged.meta_key = %s", StagedChanges::TIME_META );
		$clauses['orderby'] = "CASE WHEN wpcollections_staged.meta_value > {$wpdb->posts}.post_modified_gmt THEN wpcollections_staged.meta_value ELSE {$wpdb->posts}.post_modified_gmt END {$direction}, {$wpdb->posts}.ID {$direction}";
		return $clauses;
	}
}
