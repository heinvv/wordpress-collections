<?php

namespace CollectionsDashboard\Sources;

interface FieldSource {

	public function name(): string;

	public function label(): string;

	public function fields( string $post_type, int $post_id = 0 ): array;

	public function read( array $field, int|string $object_id ): mixed;

	public function write( array $field, int|string $object_id, mixed $value ): void;
}
