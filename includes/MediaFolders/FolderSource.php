<?php

namespace CollectionsDashboard\MediaFolders;

interface FolderSource {

	public function is_active(): bool;

	public function folders(): array;

	public function query_args( int $folder ): array;

	public function move( array $attachment_ids, int $folder ): void;
}
