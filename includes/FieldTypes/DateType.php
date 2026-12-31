<?php

namespace CollectionsDashboard\FieldTypes;

final class DateType extends BasicType {

	public function names(): array {
		return array( 'date_picker', 'date_time_picker', 'time_picker' );
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		$storage_format = match ( $field['type'] ) {
			'date_time_picker' => 'Y-m-d H:i:s',
			'time_picker' => 'H:i:s',
			default => $field['storageFormat'] ?? '' ?: 'Ymd',
		};
		$parsed_date              = \DateTimeImmutable::createFromFormat( '!' . $storage_format, (string) self::scalar( $value ) );
		$value_has_storage_format = $parsed_date && $parsed_date->format( $storage_format ) === (string) $value;
		return $value_has_storage_format ? (string) $value : null;
	}
}
