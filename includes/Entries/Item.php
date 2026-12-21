<?php

namespace WordPressCollections\Entries;

/**
 * Something with fields that people open, save and publish: a post, or an options page.
 *
 * What differs between the two lives in the classes that implement this, so that the
 * use cases (OpenEntry, SaveEntry, PublishChanges, …) read the same for both.
 */
interface Item {

	/** 'entry' or 'single'. */
	public function kind(): string;

	/** The post id, or the slug of the options page. */
	public function id(): string;

	/** What the field sources read from and write to: a post id, or ACF's id of the options page. */
	public function object_id(): int|string;

	/** Whether Collections shows it. Says nothing about who may see it. */
	public function exists(): bool;

	/** The post type, or null for an options page. */
	public function collection(): ?string;

	/** Every field, also the ones that aren't in the form. */
	public function fields(): array;

	/** The title and state that the app shows for it, with waiting changes included. */
	public function summary( Change $change ): array;

	/** 'new', 'edited' or 'unchanged'. */
	public function state( Change $change ): string;

	/** Whether someone who may not publish sends it for review instead. */
	public function can_be_reviewed(): bool;

	/**
	 * Stores the values that belong to the item itself, such as a post's title, and tells
	 * WordPress that the item was updated.
	 *
	 * @param array<string, mixed> $values By column of the posts table.
	 */
	public function update( array $values ): ?\WP_Error;
}
