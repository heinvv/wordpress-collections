<?php

namespace CollectionsDashboard\FieldTypes;

/** Dates and times keep the format they are stored in; a value in another format is not valid. */
final class DateType extends BasicType {

	public function names(): array {
		return array( 'date_picker', 'date_time_picker', 'time_picker' );
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		$format = match ( $field['type'] ) {
			'date_time_picker' => 'Y-m-d H:i:s',
			'time_picker' => 'H:i:s',
			default => $field['storageFormat'] ?? '' ?: 'Ymd',
		};
		$date = \DateTimeImmutable::createFromFormat( '!' . $format, (string) self::scalar( $value ) );
		return $date && $date->format( $format ) === (string) $value ? (string) $value : null;
	}
}
