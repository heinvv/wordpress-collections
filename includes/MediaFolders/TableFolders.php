<?php

namespace CollectionsDashboard\MediaFolders;

final class TableFolders implements FolderSource {

	private const NO_ATTACHMENT_ID = 0;

	public function __construct( private string $constant_its_plugin_defines, private array $unprefixed_table_and_column_names ) {}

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
		if ( ! defined( $this->constant_its_plugin_defines ) ) {
			return false;
		}
		return $this->folders_table_is_readable();
	}

	private function folders_table_is_readable(): bool {
		global $wpdb;
		$errors = $wpdb->suppress_errors( true );
		$wpdb->query( "SELECT 1 FROM `{$wpdb->prefix}{$this->unprefixed_table_and_column_names['folders']}` LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->suppress_errors( $errors );
		return '' === $wpdb->last_error;
	}

	public function folders(): array {
		global $wpdb;
		$names = $this->unprefixed_table_and_column_names;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table and column names are fixed in this class, not input.
		$rows = $wpdb->get_results( "SELECT `{$names['id']}` AS id, `{$names['name']}` AS name, `{$names['parent']}` AS parent FROM `{$wpdb->prefix}{$names['folders']}` ORDER BY `{$names['name']}`", ARRAY_A );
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
		$names = $this->unprefixed_table_and_column_names;
		$ids   = Folders::with_subfolders( $this->folders(), $folder );
		$in    = implode( ',', array_map( 'intval', $ids ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$files = $wpdb->get_col( "SELECT `{$names['file']}` FROM `{$wpdb->prefix}{$names['links']}` WHERE `{$names['folder']}` IN ({$in})" );
		return array( 'post__in' => $files ? array_map( 'intval', $files ) : array( self::NO_ATTACHMENT_ID ) );
	}

	public function move( array $attachment_ids, int $folder ): void {
		global $wpdb;
		$names = $this->unprefixed_table_and_column_names;
		$links = $wpdb->prefix . $names['links'];
		foreach ( array_map( 'intval', $attachment_ids ) as $attachment_id ) {
			$wpdb->delete( $links, array( $names['file'] => $attachment_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $folder ) {
				$wpdb->insert( $links, array( $names['folder'] => $folder, $names['file'] => $attachment_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			}
		}
	}
}
