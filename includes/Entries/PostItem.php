<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\Entries;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\FieldValues;

/** A post of any type that has a collection. */
final class PostItem implements Item {

	public function __construct( private FieldDetector $detector, private int $post_id ) {}

	/** Read again each time: WordPress caches it, and saving changes it. */
	private function post(): ?\WP_Post {
		return get_post( $this->post_id );
	}

	public function kind(): string {
		return 'entry';
	}

	public function id(): string {
		return (string) $this->post_id;
	}

	public function object_id(): int {
		return $this->post_id;
	}

	public function exists(): bool {
		$post = $this->post_id ? $this->post() : null;
		return $post && in_array( $post->post_type, array_column( $this->detector->collections(), 'name' ), true )
			&& in_array( $post->post_status, Entries::STATUSES, true );
	}

	public function collection(): string {
		return $this->post()->post_type;
	}

	public function fields(): array {
		return $this->detector->fields( $this->collection(), $this->post_id );
	}

	public function summary( Change $change ): array {
		$post     = $this->post();
		$title    = $change->values['core:post_title'] ?? '';
		$modified = (int) get_post_modified_time( 'U', true, $post );
		return array(
			'id'         => $post->ID,
			'collection' => $post->post_type,
			'title'      => '' !== $title ? $title : FieldValues::post_label( $post->ID ),
			'slug'       => urldecode( $post->post_name ),
			'visible'    => in_array( $post->post_status, array( 'publish', 'private', 'future' ), true ),
			'status'     => $post->post_status,
			'state'      => $this->state( $change ),
			'modified'   => gmdate( 'c', max( $change->time, $modified ) ),
			'link'       => 'publish' === $post->post_status && is_post_type_viewable( $post->post_type ) ? get_permalink( $post ) : null,
		);
	}

	public function state( Change $change ): string {
		if ( $change->is_empty() ) {
			return 'unchanged';
		}
		$post = $this->post();
		return 'draft' === $post->post_status && '' === $post->post_name ? 'new' : 'edited';
	}

	public function can_be_reviewed(): bool {
		return true;
	}

	public function update( array $values ): ?\WP_Error {
		// Values were cleaned for the person who entered them. Cleaning the whole post again
		// here would remove embeds that an administrator placed in fields nobody touched.
		kses_remove_filters();
		$result = wp_update_post( wp_slash( array( 'ID' => $this->post_id ) + $values ), true );
		kses_init();
		return is_wp_error( $result ) ? $result : null;
	}
}
