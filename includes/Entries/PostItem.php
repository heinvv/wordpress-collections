<?php

namespace CollectionsDashboard\Entries;

use CollectionsDashboard\Entries;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\FieldValues;

final class PostItem implements Item {

	public function __construct( private FieldDetector $detector, private int $post_id ) {}

	private function freshly_read_post(): ?\WP_Post {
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
		$post = $this->post_id ? $this->freshly_read_post() : null;
		return $post && in_array( $post->post_type, array_column( $this->detector->collections(), 'name' ), true )
			&& in_array( $post->post_status, Entries::STATUSES, true );
	}

	public function collection(): string {
		return $this->freshly_read_post()->post_type;
	}

	public function fields(): array {
		return $this->detector->fields( $this->collection(), $this->post_id );
	}

	public function summary( Change $change ): array {
		$post     = $this->freshly_read_post();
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
		$post = $this->freshly_read_post();
		return 'draft' === $post->post_status && '' === $post->post_name ? 'new' : 'edited';
	}

	public function can_be_reviewed(): bool {
		return true;
	}

	public function update( array $values ): ?\WP_Error {
		$result = self::update_post_keeping_embeds( array( 'ID' => $this->post_id ) + $values );
		return is_wp_error( $result ) ? $result : null;
	}

	private static function update_post_keeping_embeds( array $cleaned_post_values ): int|\WP_Error {
		kses_remove_filters();
		$result = wp_update_post( wp_slash( $cleaned_post_values ), true );
		kses_init();
		return $result;
	}
}
