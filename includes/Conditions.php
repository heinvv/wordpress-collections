<?php

namespace CollectionsDashboard;

/**
 * ACF's conditional logic: rules inside a group must all match, one group is enough.
 */
final class Conditions {

	/** @param array<string, mixed> $values Values by ACF field key. */
	public static function are_met( array $groups, array $values ): bool {
		if ( ! $groups ) {
			return true;
		}
		foreach ( $groups as $rules ) {
			$all_match = true;
			foreach ( (array) $rules as $rule ) {
				if ( array_key_exists( $rule['field'] ?? '', $values ) && ! self::matches( $rule, $values[ $rule['field'] ] ) ) {
					$all_match = false;
					break;
				}
			}
			if ( $all_match ) {
				return true;
			}
		}
		return false;
	}

	/** Two sets of conditions that must both be met, as one. No conditions are always met. */
	public static function all_of( array $first, array $second ): array {
		if ( ! $first || ! $second ) {
			return $first ?: $second;
		}
		$joined = array();
		foreach ( $first as $rules ) {
			foreach ( $second as $more ) {
				$joined[] = array_merge( (array) $rules, (array) $more );
			}
		}
		return $joined;
	}

	/**
	 * The conditions left once the rules about known values are decided: an empty list when
	 * they are met whatever the rest is, null when they can no longer be met.
	 *
	 * @param array<string, mixed> $known Values by field key.
	 */
	public static function settle( array $groups, array $known ): ?array {
		$left = array();
		foreach ( $groups as $rules ) {
			$open = array();
			foreach ( (array) $rules as $rule ) {
				if ( ! array_key_exists( $rule['field'] ?? '', $known ) ) {
					$open[] = $rule;
				} elseif ( ! self::matches( $rule, $known[ $rule['field'] ] ) ) {
					continue 2;
				}
			}
			if ( ! $open ) {
				return array();
			}
			$left[] = $open;
		}
		return $groups && ! $left ? null : $left;
	}

	/**
	 * Fields with the rules about known values decided, and without those that can no longer show.
	 *
	 * @param array<string, mixed> $known Values by field key.
	 */
	public static function settle_fields( array $fields, array $known ): array {
		if ( ! $known ) {
			return $fields;
		}
		$kept = array();
		foreach ( $fields as $field ) {
			$conditions = self::settle( $field['conditions'] ?? array(), $known );
			if ( null !== $conditions ) {
				$field['conditions'] = $conditions;
				$kept[]              = $field;
			}
		}
		return $kept;
	}

	/**
	 * Values by field key, with the fields inside groups added, because ACF lets a condition
	 * point at a field in a group, and a field in a group at one outside it.
	 *
	 * @param array<string, mixed> $values Values by ACF field key.
	 */
	public static function with_group_values( array $fields, array $values ): array {
		foreach ( $fields as $field ) {
			$group = $values[ $field['key'] ] ?? null;
			if ( 'group' === $field['type'] && is_array( $group ) ) {
				$values = array_merge( $values, self::with_group_values( $field['subFields'] ?? array(), $group ) );
			}
		}
		return $values;
	}

	/**
	 * Whether a condition of this field, or of a field inside it, points at one of the changed
	 * fields: it can appear, and become required, because another field changed. Such a rule may
	 * point inside a group, whose value is saved as the group's.
	 *
	 * @param string[] $changed_ids The ids of the changed fields.
	 * @param array[]  $fields      Every field of the form.
	 */
	public static function depend_on( array $field, array $changed_ids, array $fields ): bool {
		$changed_keys = array();
		foreach ( $fields as $other ) {
			if ( $other['id'] !== $field['id'] && in_array( $other['id'], $changed_ids, true ) ) {
				array_push( $changed_keys, ...array_column( self::with_inner_fields( $other ), 'key' ) );
			}
		}
		foreach ( self::with_inner_fields( $field ) as $part ) {
			foreach ( $part['conditions'] ?? array() as $rules ) {
				if ( array_intersect( array_column( (array) $rules, 'field' ), $changed_keys ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/** @return array[] The field itself and every field in its group, rows or layouts. */
	private static function with_inner_fields( array $field ): array {
		$all   = array( $field );
		$inner = array_merge( $field['subFields'] ?? array(), ...array_column( $field['layouts'] ?? array(), 'subFields' ) );
		foreach ( $inner as $part ) {
			array_push( $all, ...self::with_inner_fields( $part ) );
		}
		return $all;
	}

	private static function matches( array $rule, mixed $value ): bool {
		$list     = array_map( static fn( $item ) => is_scalar( $item ) ? (string) ( true === $item ? '1' : $item ) : 'filled', array_filter( (array) $value, static fn( $item ) => null !== $item && '' !== $item && false !== $item ) );
		$expected = (string) ( $rule['value'] ?? '' );
		$contains = false;
		foreach ( $list as $item ) {
			$contains = $contains || ( '' !== $expected && str_contains( strtolower( $item ), strtolower( $expected ) ) );
		}
		$is_one_of = in_array( strtolower( $expected ), array_map( 'strtolower', $list ), true ) || ( ! $list && in_array( $expected, array( '', '0' ), true ) );
		return match ( $rule['operator'] ?? '==' ) {
			'==' => $is_one_of,
			'!=', '!==' => ! $is_one_of,
			'==empty' => ! $list,
			'!=empty' => (bool) $list,
			'==contains' => $contains,
			'!=contains' => ! $contains,
			'==pattern' => 1 === @preg_match( '~' . str_replace( '~', '\~', $expected ) . '~', (string) ( $list[0] ?? '' ) ), // phpcs:ignore WordPress.PHP -- An invalid pattern is no match.
			'>' => self::amount( $value ) > (float) $expected,
			'<' => self::amount( $value ) < (float) $expected,
			default => true,
		};
	}

	private static function amount( mixed $value ): float {
		return is_array( $value ) ? count( $value ) : (float) $value;
	}
}
