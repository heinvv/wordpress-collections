<?php

namespace WordPressCollections\Entries;

use WordPressCollections\FieldValues;

/**
 * The saved but not yet published values of one entry or options page. Can be empty.
 *
 * @see \WordPressCollections\StagedChanges, which stores them.
 */
final class Change {

	/**
	 * @param array<string, mixed> $values New values by field id.
	 * @param array<string, mixed> $before Values on the website when the change was made, by field id.
	 */
	private function __construct( public array $values, public array $before, public int $user, public int $time ) {}

	public static function from( ?array $staged ): self {
		return new self( $staged['values'] ?? array(), $staged['before'] ?? array(), (int) ( $staged['user'] ?? 0 ), (int) ( $staged['time'] ?? 0 ) );
	}

	/** Whether nothing is waiting. */
	public function is_empty(): bool {
		return ! $this->values;
	}

	public function has( string $field_id ): bool {
		return array_key_exists( $field_id, $this->values );
	}

	/**
	 * The value as it will be after publishing.
	 *
	 * @param callable(): mixed $live Reads the value on the website, called only when nothing is waiting.
	 */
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

	/** Whether the website has a value that is neither the old one nor the new one. */
	public function is_overtaken_by( string $field_id, mixed $live ): bool {
		return ! FieldValues::is_same( $live, $this->before[ $field_id ] ?? null )
			&& ! FieldValues::is_same( $live, $this->values[ $field_id ] );
	}
}
