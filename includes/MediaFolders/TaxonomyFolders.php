<?php

namespace CollectionsDashboard\MediaFolders;

/**
 * Folders that are terms of a taxonomy on attachments, as HappyFiles, Folders, WP Media Folder
 * and Enhanced Media Library keep them.
 */
final class TaxonomyFolders implements FolderSource {

	/** The taxonomies of known folder plugins, most used first. */
	public const KNOWN = array( 'happyfiles_category', 'media_folder', 'wpmf-category', 'media_category' );

	public function __construct( private string $taxonomy ) {}

	/** The first folder taxonomy registered on this site, or null. */
	public static function find(): ?self {
		foreach ( self::KNOWN as $taxonomy ) {
			if ( taxonomy_exists( $taxonomy ) && is_object_in_taxonomy( 'attachment', $taxonomy ) ) {
				return new self( $taxonomy );
			}
		}
		return null;
	}

	public function is_active(): bool {
		return taxonomy_exists( $this->taxonomy );
	}

	public function folders(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => $this->taxonomy,
				'hide_empty' => false,
				'orderby'    => 'name',
			)
		);
		if ( ! is_array( $terms ) ) {
			return array();
		}
		return Folders::in_tree_order(
			array_map(
				static fn( \WP_Term $term ) => array(
					'id'     => $term->term_id,
					'name'   => $term->name,
					'parent' => $term->parent,
				),
				$terms
			)
		);
	}

	public function query_args( int $folder ): array {
		return array(
			'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy'         => $this->taxonomy,
					'terms'            => array( $folder ),
					'include_children' => true,
				),
			),
		);
	}

	public function move( array $attachment_ids, int $folder ): void {
		foreach ( $attachment_ids as $attachment_id ) {
			wp_set_object_terms( (int) $attachment_id, $folder ? array( $folder ) : array(), $this->taxonomy );
		}
	}
}
