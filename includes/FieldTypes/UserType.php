<?php

namespace CollectionsDashboard\FieldTypes;

/** People of the site, limited to the field's roles when it has any. */
final class UserType extends BasicType {

	public function names(): array {
		return array( 'user' );
	}

	public function for_client( array $field, mixed $value ): mixed {
		$ids = array_map( 'intval', array_values( (array) $value ) );
		return $field['multiple'] ? $ids : ( $ids[0] ?? null );
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return self::one_or_many( $field, self::clean_ids( $value, static fn( int $id ) => self::fits( $field, $id ) || in_array( $id, self::known_ids( $current ), true ) ) );
	}

	public function references(): ?string {
		return 'users';
	}

	private static function fits( array $field, int $id ): bool {
		$user = get_userdata( $id );
		return $user && ( empty( $field['roles'] ) || array_intersect( $field['roles'], (array) $user->roles ) );
	}
}
