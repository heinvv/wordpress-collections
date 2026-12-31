<?php

namespace CollectionsDashboard;

final class Conditions {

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

	public static function settle( array $groups, array $known ): ?array {
		$groups_that_can_still_be_met = array();
		foreach ( $groups as $rules ) {
			$rules_about_unknown_values = array();
			foreach ( (array) $rules as $rule ) {
				if ( ! array_key_exists( $rule['field'] ?? '', $known ) ) {
					$rules_about_unknown_values[] = $rule;
				} elseif ( ! self::matches( $rule, $known[ $rule['field'] ] ) ) {
					continue 2;
				}
			}
			$group_is_met = ! $rules_about_unknown_values;
			if ( $group_is_met ) {
				return array();
			}
			$groups_that_can_still_be_met[] = $rules_about_unknown_values;
		}
		$can_no_longer_be_met = $groups && ! $groups_that_can_still_be_met;
		return $can_no_longer_be_met ? null : $groups_that_can_still_be_met;
	}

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

	public static function with_group_values( array $fields, array $values ): array {
		foreach ( $fields as $field ) {
			$group = $values[ $field['key'] ] ?? null;
			if ( 'group' === $field['type'] && is_array( $group ) ) {
				$values = array_merge( $values, self::with_group_values( $field['subFields'] ?? array(), $group ) );
			}
		}
		return $values;
	}

	public static function depend_on( array $field, array $changed_ids, array $fields ): bool {
		$changed_keys = array();
		foreach ( $fields as $other ) {
			if ( $other['id'] !== $field['id'] && in_array( $other['id'], $changed_ids, true ) ) {
				array_push( $changed_keys, ...array_column( self::field_and_nested_fields( $other ), 'key' ) );
			}
		}
		foreach ( self::field_and_nested_fields( $field ) as $part ) {
			foreach ( $part['conditions'] ?? array() as $rules ) {
				if ( array_intersect( array_column( (array) $rules, 'field' ), $changed_keys ) ) {
					return true;
				}
			}
		}
		return false;
	}

	private static function field_and_nested_fields( array $field ): array {
		$all_fields   = array( $field );
		$inner_fields = array_merge( $field['subFields'] ?? array(), ...array_column( $field['layouts'] ?? array(), 'subFields' ) );
		foreach ( $inner_fields as $part ) {
			array_push( $all_fields, ...self::field_and_nested_fields( $part ) );
		}
		return $all_fields;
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
