<?php

namespace WordPressCollections\FieldTypes;

/**
 * What a kind of field does with its value: how the app gets it, how the form shows it and
 * how a value the browser sent is made safe. Extend BasicType to get the usual defaults.
 *
 * The registry handles empty values and fields the app cannot edit, so the methods here
 * only get a value that is not empty.
 */
interface FieldType {

	/** The type names this handles, such as 'image' and 'file'. */
	public function names(): array;

	/** The value of an empty field: null, or false for a switch. */
	public function empty_value(): mixed;

	/** A stored value as the app gets it. */
	public function for_client( array $field, mixed $value ): mixed;

	/** A value as the form shows it. */
	public function for_form( array $field, mixed $value ): mixed;

	/** What the browser sent as a safe value of the right shape. $current is the value now in use. */
	public function clean( array $field, mixed $value, mixed $current ): mixed;

	/** Whether a value that was sent and cleaned to nothing must be reported as not valid. */
	public function reports_invalid(): bool;

	/** 'media', 'posts', 'terms' or 'users' when the value holds ids of those, else null. */
	public function references(): ?string;

	/** The largest number of items the field takes, or 0 when there is no limit. */
	public function item_limit( array $field ): int;

	/**
	 * Calls $change( $sub_fields, $row ) for each row of sub fields inside the value, and
	 * returns the value with the changed rows. Fields without sub fields return the value as it is.
	 */
	public function map_rows( array $field, mixed $value, callable $change ): mixed;
}
