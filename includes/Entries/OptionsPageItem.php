<?php

namespace WordPressCollections\Entries;

use WordPressCollections\FieldDetector;

/** An ACF options page, called a "single" in the app. */
final class OptionsPageItem implements Item {

	public function __construct( private FieldDetector $detector, private string $slug ) {}

	public function kind(): string {
		return 'single';
	}

	public function id(): string {
		return $this->slug;
	}

	public function object_id(): int|string {
		return $this->detector->single( $this->slug )['postId'];
	}

	public function exists(): bool {
		return null !== $this->detector->single( $this->slug );
	}

	public function collection(): ?string {
		return null;
	}

	public function fields(): array {
		return $this->detector->single_fields( $this->slug );
	}

	public function summary( Change $change ): array {
		return array(
			'id'         => $this->slug,
			'collection' => null,
			'title'      => $this->detector->single( $this->slug )['label'],
			'slug'       => '',
			'visible'    => true,
			'state'      => $this->state( $change ),
			'modified'   => null,
			'link'       => null,
		);
	}

	public function state( Change $change ): string {
		return $change->is_empty() ? 'unchanged' : 'edited';
	}

	public function can_be_reviewed(): bool {
		return false;
	}

	/** An options page has no values besides its fields. */
	public function update( array $values ): ?\WP_Error {
		return null;
	}
}
