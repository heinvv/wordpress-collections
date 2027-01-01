<?php

use CollectionsDashboard\MediaFolders\FolderSource;

defined( 'ABSPATH' ) || exit;

const COLLECTIONS_SHOWCASE_FOLDER_META = 'collections_showcase_folder';

add_filter(
	'wpcollections_media_usage',
	static function ( array $used, int $attachment_id ): array {
		$events_with_this_poster = get_posts(
			array(
				'post_type'   => COLLECTIONS_SHOWCASE_EVENT,
				'post_status' => 'any',
				'numberposts' => 20,
				'fields'      => 'ids',
				'meta_key'    => 'poster_id', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $attachment_id, // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
		foreach ( $events_with_this_poster as $event_id ) {
			$used[] = array(
				'kind'       => 'entry',
				'id'         => (int) $event_id,
				'title'      => get_the_title( $event_id ),
				'collection' => COLLECTIONS_SHOWCASE_EVENT,
			);
		}
		return $used;
	},
	10,
	2
);

add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! interface_exists( FolderSource::class ) ) {
			return;
		}

		final class Collections_Showcase_Folders implements FolderSource {
			private const FOLDERS = array(
				1 => array( 'Posters', 0 ),
				2 => array( 'This year', 1 ),
				3 => array( 'Photos', 0 ),
			);

			public function is_active(): bool {
				return defined( 'COLLECTIONS_SHOWCASE_FOLDERS' ) && COLLECTIONS_SHOWCASE_FOLDERS;
			}

			public function folders(): array {
				$folders = array();
				foreach ( self::FOLDERS as $id => list( $name, $parent ) ) {
					$folders[] = array(
						'id'     => $id,
						'name'   => $name,
						'parent' => $parent,
					);
				}
				return $folders;
			}

			public function query_args( int $folder ): array {
				$folder_and_subfolders = array_merge( array( $folder ), array_keys( array_filter( self::FOLDERS, static fn( array $details ) => $folder === $details[1] ) ) );
				return array(
					'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
						array(
							'key'     => COLLECTIONS_SHOWCASE_FOLDER_META,
							'value'   => $folder_and_subfolders,
							'compare' => 'IN',
						),
					),
				);
			}

			public function move( array $attachment_ids, int $folder ): void {
				foreach ( $attachment_ids as $attachment_id ) {
					if ( 0 === $folder ) {
						delete_post_meta( (int) $attachment_id, COLLECTIONS_SHOWCASE_FOLDER_META );
						continue;
					}
					update_post_meta( (int) $attachment_id, COLLECTIONS_SHOWCASE_FOLDER_META, $folder );
				}
			}
		}

		add_filter(
			'wpcollections_media_folder_sources',
			static function ( array $sources ): array {
				array_unshift( $sources, new Collections_Showcase_Folders() );
				return $sources;
			}
		);
	}
);
