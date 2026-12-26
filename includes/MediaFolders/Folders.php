<?php

namespace CollectionsDashboard\MediaFolders;

/** The folders of the media folder plugin that is active, if any. */
final class Folders {

	/** The source in use: the first active one of FileBird, Real Media Library and folder taxonomies, or an add-on's. */
	public function source(): ?FolderSource {
		$sources = array_filter( array( TableFolders::filebird(), TableFolders::real_media_library(), TaxonomyFolders::find() ) );
		/**
		 * The places media folders can come from, in order; the first active one is used.
		 *
		 * @since 0.1.0
		 *
		 * @param FolderSource[] $sources
		 */
		foreach ( (array) apply_filters( 'wpcollections_media_folder_sources', $sources ) as $source ) {
			if ( $source instanceof FolderSource && $source->is_active() ) {
				return $source;
			}
		}
		return null;
	}

	/** @return array<int, array{id: int, name: string, parent: int, depth: int}> */
	public function all(): array {
		return $this->source()?->folders() ?? array();
	}

	public function query_args( int $folder ): array {
		return $folder && $this->source() ? $this->source()->query_args( $folder ) : array();
	}

	public function move( array $attachment_ids, int $folder ): void {
		$this->source()?->move( $attachment_ids, $folder );
	}

	public function exists( int $folder ): bool {
		return in_array( $folder, array_column( $this->all(), 'id' ), true );
	}

	/**
	 * Folders sorted so each comes right after its parent, with how deep it is.
	 *
	 * @param array<int, array{id: int, name: string, parent: int}> $folders
	 * @return array<int, array{id: int, name: string, parent: int, depth: int}>
	 */
	public static function in_tree_order( array $folders ): array {
		$children = array();
		$known    = array_column( $folders, 'id' );
		foreach ( $folders as $folder ) {
			// A folder whose parent is gone goes at the top.
			$parent                = in_array( $folder['parent'], $known, true ) ? $folder['parent'] : 0;
			$children[ $parent ][] = $folder;
		}
		$ordered = array();
		$walk    = static function ( int $parent, int $depth ) use ( &$walk, &$ordered, $children ): void {
			foreach ( $children[ $parent ] ?? array() as $folder ) {
				$ordered[] = $folder + array( 'depth' => $depth );
				if ( $folder['id'] !== $parent && $depth < 20 ) {
					$walk( $folder['id'], $depth + 1 );
				}
			}
		};
		$walk( 0, 0 );
		return $ordered;
	}

	/** @return int[] A folder and all folders inside it. */
	public static function with_subfolders( array $folders, int $folder ): array {
		$ids     = array( $folder );
		$changed = true;
		while ( $changed ) {
			$changed = false;
			foreach ( $folders as $each ) {
				if ( in_array( $each['parent'], $ids, true ) && ! in_array( $each['id'], $ids, true ) ) {
					$ids[]   = $each['id'];
					$changed = true;
				}
			}
		}
		return $ids;
	}
}
