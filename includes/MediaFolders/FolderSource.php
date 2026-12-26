<?php

namespace CollectionsDashboard\MediaFolders;

/**
 * Where a media folder plugin keeps its folders, so the media library can show them,
 * filter by one, and put files in one. An add-on can add a source of its own on the
 * `wpcollections_media_folder_sources` filter.
 */
interface FolderSource {

	/** Whether its plugin is active on this site. */
	public function is_active(): bool;

	/**
	 * Every folder, parents before their children.
	 *
	 * @return array<int, array{id: int, name: string, parent: int}>
	 */
	public function folders(): array;

	/** What to add to a WP_Query of attachments to find only the files in a folder and its subfolders. */
	public function query_args( int $folder ): array;

	/** Puts files in a folder, out of any other. */
	public function move( array $attachment_ids, int $folder ): void;
}
