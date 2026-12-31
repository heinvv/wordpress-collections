<?php

namespace CollectionsDashboard\MediaFolders;

final class Folders {

	private const DEEPEST_FOLDER_LEVEL_SHOWN = 20;

	public function source(): ?FolderSource {
		$built_in_folder_sources = array_filter( array( TableFolders::filebird(), TableFolders::real_media_library(), TaxonomyFolders::find() ) );
		foreach ( (array) apply_filters( 'wpcollections_media_folder_sources', $built_in_folder_sources ) as $source ) {
			if ( $source instanceof FolderSource && $source->is_active() ) {
				return $source;
			}
		}
		return null;
	}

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

	public static function in_tree_order( array $folders ): array {
		$children            = array();
		$existing_folder_ids = array_column( $folders, 'id' );
		foreach ( $folders as $folder ) {
			$parent_or_top                = in_array( $folder['parent'], $existing_folder_ids, true ) ? $folder['parent'] : 0;
			$children[ $parent_or_top ][] = $folder;
		}
		$ordered = array();
		$walk    = static function ( int $parent, int $depth ) use ( &$walk, &$ordered, $children ): void {
			foreach ( $children[ $parent ] ?? array() as $folder ) {
				$ordered[] = $folder + array( 'depth' => $depth );
				if ( $folder['id'] !== $parent && $depth < self::DEEPEST_FOLDER_LEVEL_SHOWN ) {
					$walk( $folder['id'], $depth + 1 );
				}
			}
		};
		$walk( 0, 0 );
		return $ordered;
	}

	public static function with_subfolders( array $folders, int $folder ): array {
		$folder_and_subfolder_ids = array( $folder );
		$changed                  = true;
		while ( $changed ) {
			$changed = false;
			foreach ( $folders as $each ) {
				if ( in_array( $each['parent'], $folder_and_subfolder_ids, true ) && ! in_array( $each['id'], $folder_and_subfolder_ids, true ) ) {
					$folder_and_subfolder_ids[] = $each['id'];
					$changed                    = true;
				}
			}
		}
		return $folder_and_subfolder_ids;
	}
}
