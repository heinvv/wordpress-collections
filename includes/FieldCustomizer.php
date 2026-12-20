<?php

namespace WordPressCollections;

/**
 * Changes how chosen fields look in the form, picked by collection, name, type, source or id.
 * Sites and add-ons use it through wpcollections_customize_field():
 *
 *     wpcollections_customize_field(
 *         array( 'collection' => 'product', 'name' => '_sale_price' ),
 *         array( 'label' => 'Offer price', 'width' => 'half', 'after' => 'woo:regular_price' )
 *     );
 *
 * A match key holds one value or a list of values; `name` and `id` also take * as a wildcard.
 * Every rule that matches a field applies, in the order they were added.
 */
final class FieldCustomizer {

	public const WIDTHS     = array( 'auto', 'full', 'half', 'third' );
	public const PLACEMENTS = array( 'main', 'aside' );

	private const MATCH_KEYS = array( 'collection', 'id', 'name', 'type', 'source' );

	/** @var array<int, array{match: array, changes: array}> */
	private static array $rules = array();

	/**
	 * @param array $match   Which fields: collection, id, name, type and/or source.
	 * @param array $changes What to change:
	 *                       label, instructions (text);
	 *                       width (auto, full, half or third);
	 *                       placement (main, or aside for the column beside the form);
	 *                       section (a heading the field goes under);
	 *                       before, after (the id of a field to move next to);
	 *                       control (a built-in field type to show it as, or the name of a control registered in JavaScript);
	 *                       read_only (a reason; the field can then only be changed in WordPress);
	 *                       hidden (true takes the field out of the app altogether).
	 */
	public static function add( array $match, array $changes ): void {
		$unknown = array_diff( array_keys( $match ), self::MATCH_KEYS );
		if ( $unknown ) {
			_doing_it_wrong( __FUNCTION__, esc_html( 'Unknown match keys: ' . implode( ', ', $unknown ) ), '0.1.0' );
		}
		self::$rules[] = array(
			'match'   => array_intersect_key( $match, array_flip( self::MATCH_KEYS ) ),
			'changes' => $changes,
		);
	}

	/** For tests. */
	public static function reset(): void {
		self::$rules = array();
	}

	public function register(): void {
		// After integrations such as WooCommerce (priority 10), so their fields can be customised too.
		add_filter( 'wpcollections_fields', array( $this, 'apply' ), 20, 2 );
		add_filter( 'wpcollections_read_only_reason', array( $this, 'read_only_reason' ), 20, 2 );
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
			// The title and the state are needed to create and publish an entry.
			if ( ! empty( $field['hidden'] ) && ! in_array( $field['id'], array( 'core:post_title', 'core:post_status' ), true ) ) {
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
