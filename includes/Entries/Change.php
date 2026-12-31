<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\FieldValues;

final class Change {

	private function __construct( public array $values, public array $before, public int $user, public int $time ) {}

	public static function from( ?array $staged ): self {
		return new self( $staged['values'] ?? array(), $staged['before'] ?? array(), (int) ( $staged['user'] ?? 0 ), (int) ( $staged['time'] ?? 0 ) );
	}

	public function is_empty(): bool {
		return ! $this->values;
	}

	public function has( string $field_id ): bool {
		return array_key_exists( $field_id, $this->values );
	}

	public function value( string $field_id, callable $live ): mixed {
		return $this->has( $field_id ) ? $this->values[ $field_id ] : $live();
	}

	public function put( string $field_id, mixed $value, mixed $live ): void {
		$this->values[ $field_id ] = $value;
		if ( ! array_key_exists( $field_id, $this->before ) ) {
			$this->before[ $field_id ] = $live;
		}
	}

	public function drop( string $field_id ): void {
		unset( $this->values[ $field_id ], $this->before[ $field_id ] );
	}

	public function is_overtaken_by( string $field_id, mixed $live ): bool {
		return ! FieldValues::is_same( $live, $this->before[ $field_id ] ?? null )
			&& ! FieldValues::is_same( $live, $this->values[ $field_id ] );
	}
}
