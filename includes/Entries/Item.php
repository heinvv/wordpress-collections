<?php

namespace CollectionsDashboard\Entries;

interface Item {

	public function kind(): string;

	public function id(): string;

	public function object_id(): int|string;

	public function exists(): bool;

	public function collection(): ?string;

	public function fields(): array;

	public function summary( Change $change ): array;

	public function state( Change $change ): string;

	public function can_be_reviewed(): bool;

	public function update( array $values ): ?\WP_Error;
}
