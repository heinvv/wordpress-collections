<?php

namespace CollectionsDashboard;

use CollectionsDashboard\MediaFolders\Folders;

/**
 * Finding files in the media library: by search, type, month, whether they were uploaded
 * to an entry, who uploaded them, and the folder of a media folder plugin, as the WordPress media library filters them.
 */
final class MediaLibrary {

	private Folders $folders;

	public function __construct( ?Folders $folders = null ) {
		$this->folders = $folders ?? new Folders();
	}

	/** The folders of the media folder plugin that is active, if any. */
	public function folders(): Folders {
		return $this->folders;
	}

	public const PER_PAGE = 40;

	/** The kinds of file to filter by, as the first part of their MIME type. */
	private const KINDS = array(
		'image'    => 'image',
		'video'    => 'video',
		'audio'    => 'audio',
		'document' => array( 'application', 'text' ),
	);

	/**
	 * One page of files.
	 *
	 * @param array $filters search, kind (image, video, audio, document or all), month (YYYY-MM),
	 *                       unattached (files not uploaded to an entry), mine (uploaded by the person asking), folder, page.
	 * @return array{files: array<int, array>, total: int, pages: int, months: string[], folders: array}
	 */
	public function find( array $filters ): array {
		$query = new \WP_Query( self::query_args( $filters ) + $this->folders->query_args( (int) ( $filters['folder'] ?? 0 ) ) );
		return array(
			'files'   => array_values( array_filter( array_map( static fn( \WP_Post $post ) => FieldValues::describe_media( $post->ID ), $query->posts ) ) ),
			'total'   => (int) $query->found_posts,
			'pages'   => (int) $query->max_num_pages,
			'months'  => self::months(),
			// The folders of a media folder plugin, such as FileBird, or none.
			'folders' => $this->folders->all(),
		);
	}

	public static function query_args( array $filters ): array {
		$arguments = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => self::PER_PAGE,
			'paged'          => max( 1, (int) ( $filters['page'] ?? 1 ) ),
			's'              => sanitize_text_field( (string) ( $filters['search'] ?? '' ) ),
			'orderby'        => array(
				'date' => 'DESC',
				'ID'   => 'DESC',
			),
		);
		$kind = (string) ( $filters['kind'] ?? 'all' );
		if ( isset( self::KINDS[ $kind ] ) ) {
			$arguments['post_mime_type'] = self::KINDS[ $kind ];
		}
		if ( preg_match( '/^(\d{4})-(\d{2})$/', (string) ( $filters['month'] ?? '' ), $month ) ) {
			$arguments['m'] = $month[1] . $month[2];
		}
		if ( ! empty( $filters['unattached'] ) ) {
			$arguments['post_parent'] = 0;
		}
		if ( ! empty( $filters['mine'] ) ) {
			$arguments['author'] = get_current_user_id();
		}
		return $arguments;
	}

	/**
	 * The months that have files, newest first, such as "2026-12".
	 *
	 * @return string[]
	 */
	public static function months(): array {
		global $wpdb;
		// The query WordPress's own media library uses for its month filter.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT YEAR( post_date ) AS year, MONTH( post_date ) AS month FROM $wpdb->posts WHERE post_type = %s ORDER BY post_date DESC", 'attachment' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return array_map( static fn( object $row ) => sprintf( '%04d-%02d', $row->year, $row->month ), $rows );
	}
}
