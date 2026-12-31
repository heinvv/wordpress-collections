<?php

namespace CollectionsDashboard\FieldTypes;

interface FieldType {

	public function names(): array;

	public function empty_value(): mixed;

	public function for_client( array $field, mixed $value ): mixed;

	public function for_form( array $field, mixed $value ): mixed;

	public function clean( array $field, mixed $value, mixed $current ): mixed;

	public function reports_invalid(): bool;

	public function references(): ?string;

	public function item_limit( array $field ): int;

	public function map_rows( array $field, mixed $value, callable $change ): mixed;
}
