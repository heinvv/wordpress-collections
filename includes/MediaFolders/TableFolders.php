<?php

namespace CollectionsDashboard\MediaFolders;

/**
 * Folders a plugin keeps in tables of its own: one of folders, and one that links files to them.
 * FileBird and Real Media Library work this way.
 */
final class TableFolders implements FolderSource {

	/**
	 * @param string $constant A constant its plugin defines, to know it is active.
	 * @param array  $tables   folders, id, name, parent (the folders table and its columns) and links, folder, file (the link table and its columns), without the prefix.
	 */
	public function __construct( private string $constant, private array $tables ) {}

	public static function filebird(): self {
		return new self(
			'NJFB_VERSION',
			array(
				'folders' => 'fbv',
				'id'      => 'id',
				'name'    => 'name',
				'parent'  => 'parent',
				'links'   => 'fbv_attachment_folder',
				'folder'  => 'folder_id',
				'file'    => 'attachment_id',
			)
		);
	}

	public static function real_media_library(): self {
		return new self(
			'RML_VERSION',
			array(
				'folders' => 'realmedialibrary',
				'id'      => 'id',
				'name'    => 'name',
				'parent'  => 'parent',
				'links'   => 'realmedialibrary_posts',
				'folder'  => 'fid',
				'file'    => 'attachment',
			)
		);
	}

	public function is_active(): bool {
		global $wpdb;
		if ( ! defined( $this->constant ) ) {
			return false;
		}
		// Its table can be read: the plugin is set up.
		$errors = $wpdb->suppress_errors( true );
		$wpdb->query( "SELECT 1 FROM `{$wpdb->prefix}{$this->tables['folders']}` LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->suppress_errors( $errors );
		return '' === $wpdb->last_error;
	}

	public function folders(): array {
		global $wpdb;
		$t = $this->tables;
		// Table and column names are fixed in this class, not input.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SELECT `{$t['id']}` AS id, `{$t['name']}` AS name, `{$t['parent']}` AS parent FROM `{$wpdb->prefix}{$t['folders']}` ORDER BY `{$t['name']}`", ARRAY_A );
		return Folders::in_tree_order(
			array_map(
				static fn( array $row ) => array(
					'id'     => (int) $row['id'],
					'name'   => (string) $row['name'],
					'parent' => max( 0, (int) $row['parent'] ),
				),
				(array) $rows
			)
		);
	}

	public function query_args( int $folder ): array {
		global $wpdb;
		$t   = $this->tables;
		$ids = Folders::with_subfolders( $this->folders(), $folder );
		$in  = implode( ',', array_map( 'intval', $ids ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$files = $wpdb->get_col( "SELECT `{$t['file']}` FROM `{$wpdb->prefix}{$t['links']}` WHERE `{$t['folder']}` IN ({$in})" );
		// No files: an ID that is never an attachment, so the query finds nothing.
		return array( 'post__in' => $files ? array_map( 'intval', $files ) : array( 0 ) );
	}

	public function move( array $attachment_ids, int $folder ): void {
		global $wpdb;
		$t     = $this->tables;
		$links = $wpdb->prefix . $t['links'];
		foreach ( array_map( 'intval', $attachment_ids ) as $attachment_id ) {
			$wpdb->delete( $links, array( $t['file'] => $attachment_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $folder ) {
				$wpdb->insert( $links, array( $t['folder'] => $folder, $t['file'] => $attachment_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
	}
}
