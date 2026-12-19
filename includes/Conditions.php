<?php

namespace WordPressCollections;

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
			'==pattern' => 1 === @preg_match( '~' . str_replace( '~', '\~', $expected ) . '~', (string) ( $list[0] ?? '' ) ), // phpcs:ignore WordPress.PHP.NoSilencedErrors
			'>' => self::amount( $value ) > (float) $expected,
			'<' => self::amount( $value ) < (float) $expected,
			default => true,
		};
	}

	private static function amount( mixed $value ): float {
		return is_array( $value ) ? count( $value ) : (float) $value;
	}
}
