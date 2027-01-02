<?php

namespace CollectionsDashboard;

final class FieldCustomizer {

	public const WIDTHS              = array( 'auto', 'full', 'half', 'third' );
	public const WIDTHS_SETUP_OFFERS = array( 'full', 'half', 'third' );
	public const PLACEMENTS          = array( 'main', 'aside' );

	private const MATCH_KEYS = array( 'collection', 'id', 'name', 'type', 'source' );

	private const PRIORITY_AFTER_INTEGRATIONS = 20;

	private const FIELDS_NEEDED_TO_PUBLISH = array( 'core:post_title', 'core:post_status' );

	private static array $rules = array();

	public static function add( array $match, array $changes ): void {
		$unknown = array_diff( array_keys( $match ), self::MATCH_KEYS );
		if ( $unknown ) {
			_doing_it_wrong( __METHOD__, esc_html( 'Unknown match keys: ' . implode( ', ', $unknown ) ), '0.1.0' );
		}
		self::$rules[] = array(
			'match'   => array_intersect_key( $match, array_flip( self::MATCH_KEYS ) ),
			'changes' => $changes,
		);
	}

	public static function reset(): void {
		self::$rules = array();
	}

	public function register(): void {
		add_filter( 'wpcollections_fields', array( $this, 'apply' ), self::PRIORITY_AFTER_INTEGRATIONS, 2 );
		add_filter( 'wpcollections_read_only_reason', array( $this, 'read_only_reason' ), self::PRIORITY_AFTER_INTEGRATIONS, 2 );
	}

	public function apply( array $fields, string $collection ): array {
		if ( ! self::$rules ) {
			return $fields;
		}

		$moves = array();
		foreach ( $fields as $index => &$field ) {
			foreach ( self::$rules as $rule ) {
				if ( ! $this->matches( $rule['match'], $field, $collection ) ) {
					continue;
				}
				$field = $this->change( $field, $rule['changes'] );
				foreach ( array( 'before', 'after' ) as $where ) {
					if ( isset( $rule['changes'][ $where ] ) && is_string( $rule['changes'][ $where ] ) ) {
						$moves[ $field['id'] ] = array( $where, $rule['changes'][ $where ] );
					}
				}
			}
			if ( ! empty( $field['hidden'] ) && ! in_array( $field['id'], self::FIELDS_NEEDED_TO_PUBLISH, true ) ) {
				unset( $fields[ $index ] );
			}
		}
		unset( $field );
		$fields = array_values( $fields );

		foreach ( $moves as $id => list( $where, $target ) ) {
			$fields = $this->move( $fields, $id, $where, $target );
		}
		return $fields;
	}

	private function matches( array $match, array $field, string $collection ): bool {
		foreach ( $match as $key => $expected ) {
			$actual = 'collection' === $key ? $collection : (string) ( $field[ $key ] ?? '' );
			$found  = false;
			foreach ( (array) $expected as $option ) {
				$option = (string) $option;
				$found  = $found || ( in_array( $key, array( 'name', 'id' ), true ) && str_contains( $option, '*' ) ? fnmatch( $option, $actual ) : $option === $actual );
			}
			if ( ! $found ) {
				return false;
			}
		}
		return true;
	}

	private function change( array $field, array $changes ): array {
		foreach ( array( 'label', 'instructions', 'section', 'control' ) as $key ) {
			if ( isset( $changes[ $key ] ) && is_string( $changes[ $key ] ) ) {
				$field[ $key ] = 'control' === $key ? sanitize_key( $changes[ $key ] ) : wp_strip_all_tags( $changes[ $key ] );
			}
		}
		if ( in_array( $changes['width'] ?? null, self::WIDTHS, true ) ) {
			$field['width'] = $changes['width'];
		}
		if ( in_array( $changes['placement'] ?? null, self::PLACEMENTS, true ) ) {
			$field['placement'] = $changes['placement'];
		}
		if ( isset( $changes['read_only'] ) && is_string( $changes['read_only'] ) && '' !== $changes['read_only'] ) {
			$field['readOnlyReason'] = wp_strip_all_tags( $changes['read_only'] );
		}
		if ( ! empty( $changes['hidden'] ) ) {
			$field['hidden'] = true;
		}
		return $field;
	}

	private function move( array $fields, string $id, string $where, string $target ): array {
		$ids  = array_column( $fields, 'id' );
		$from = array_search( $id, $ids, true );
		if ( false === $from || $id === $target || ! in_array( $target, $ids, true ) ) {
			return $fields;
		}
		$field = array_splice( $fields, $from, 1 );
		$to    = array_search( $target, array_column( $fields, 'id' ), true );
		array_splice( $fields, 'after' === $where ? $to + 1 : $to, 0, $field );
		return $fields;
	}

	public function read_only_reason( string $reason, array $field ): string {
		return '' === $reason && ! empty( $field['readOnlyReason'] ) ? $field['readOnlyReason'] : $reason;
	}
}
