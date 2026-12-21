<?php

namespace CollectionsDashboard\FieldTypes;

final class TrueFalseType extends BasicType {

	public function names(): array {
		return array( 'true_false' );
	}

	public function empty_value(): mixed {
		return false;
	}

	public function for_client( array $field, mixed $value ): mixed {
		return (bool) $value;
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		return (bool) $value;
	}

	public function reports_invalid(): bool {
		return false;
	}
}
