<?php

namespace CollectionsDashboard;

use CollectionsDashboard\FieldTypes\FieldTypes;
use CollectionsDashboard\Sources\AcfSource;
use CollectionsDashboard\Sources\FieldSources;
use CollectionsDashboard\Sources\MetaBoxSource;
use CollectionsDashboard\Sources\PodsSource;
use CollectionsDashboard\Sources\MetaSource;
use CollectionsDashboard\Sources\TaxonomySource;
use CollectionsDashboard\Sources\WooCommerceSource;
use CollectionsDashboard\Sources\WordPressSource;
use CollectionsDashboard\Sources\YoastSource;
use CollectionsDashboard\Sources\RankMathSource;
use CollectionsDashboard\Sources\AioseoSource;

/**
 * Reads, cleans, checks and writes the value of one field, whatever its source is.
 *
 * $object_id is a post id, or the storage id of an ACF options page.
 */
final class FieldValues {

	private FieldTypes $types;

	private FieldSources $sources;

	public function __construct( ?FieldSources $sources = null, ?FieldTypes $types = null ) {
		$this->types   = $types ?? FieldTypes::built_in();
		$this->sources = $sources ?? new FieldSources( new WordPressSource(), new WooCommerceSource(), new TaxonomySource(), new AcfSource( $this->types ), new MetaBoxSource( $this->types ), new PodsSource( $this->types ), new MetaSource(), new YoastSource(), new RankMathSource(), new AioseoSource() );
	}

	public function read( array $field, int|string $object_id ): mixed {
		$source = $this->sources->get( (string) $field['source'] );
		$value  = $source
			? $source->read( $field, $object_id )
			/** Reads the value of a field whose source a plugin added through filters instead of a FieldSource. */
			: apply_filters( 'wpcollections_read_value', null, $field, $object_id );
		return is_wp_error( $value ) ? null : $this->types->for_client( $field, $value );
	}

	/** A value as the form shows it. */
	public function for_form( array $field, mixed $value ): mixed {
		return $this->types->for_form( $field, $value );
	}

	/**
	 * Turns whatever the browser sent into a safe value of the right shape.
	 * $current is the value now in use; fields this app cannot edit may only keep it.
	 */
	public function clean( array $field, mixed $value, mixed $current = null ): mixed {
		return $this->types->clean( $field, $value, $current );
	}

	/**
	 * Cleaning empties a value it cannot accept. For fields where that cannot be
	 * the person's intent, say so instead of quietly clearing the field.
	 * Each type says whether this applies: cleaning HTML to nothing is a valid outcome, for example.
	 */
	public function rejection( array $field, mixed $submitted, mixed $clean ): ?string {
		$is_empty = static fn( mixed $value ): bool => null === $value || '' === $value || array() === $value;
		if ( ! $this->types->of( $field )->reports_invalid() || $is_empty( $submitted ) || ! $is_empty( $clean ) ) {
			return null;
		}
		/* translators: %s: field label */
		return sprintf( __( '%s is not valid.', 'collections-dashboard' ), $field['label'] );
	}

	/** Runs ACF's own checks, and the basic ones for other fields. Returns a message when something is wrong. */
	/** $context holds the values around the field by key, for conditions that point outside a group or row. */
	public function problem( array $field, mixed $value, array $context = array() ): ?string {
		$is_empty = null === $value || '' === $value || array() === $value;
		if ( 'acf' !== $field['source'] ) {
			/* translators: %s: field label */
			return $field['required'] && $is_empty ? sprintf( __( '%s is required.', 'collections-dashboard' ), $field['label'] ) : null;
		}
		$too_many = $this->too_many( $field, $value );
		if ( null !== $too_many ) {
			return $too_many;
		}
		acf_reset_validation_errors();
		acf_validate_value( $this->without_hidden_sub_fields( $field, $value, $context ) ?? '', AcfSource::settings_of( $field ), 'acf[' . $field['key'] . ']' );
		$errors = acf_get_validation_errors();
		acf_reset_validation_errors();
		return $errors ? implode( ' ', array_unique( array_map( static fn( array $error ) => wp_strip_all_tags( $error['message'] ), $errors ) ) ) : null;
	}

	/**
	 * ACF checks only the minimum number of items on the server; the maximum is left to its
	 * own JavaScript. Check it here, also for fields inside groups, rows and blocks.
	 */
	private function too_many( array $field, mixed $value ): ?string {
		if ( ! is_array( $value ) ) {
			return null;
		}
		$type    = $this->types->of( $field );
		$maximum = $type->item_limit( $field );
		if ( $maximum > 0 && count( $value ) > $maximum ) {
			/* translators: 1: field label, 2: largest number of items */
			return sprintf( _n( '%1$s takes at most %2$d item.', '%1$s takes at most %2$d items.', $maximum, 'collections-dashboard' ), $field['label'], $maximum );
		}
		$problem = null;
		$type->map_rows(
			$field,
			$value,
			function ( array $sub_fields, mixed $row ) use ( &$problem ): mixed {
				foreach ( $sub_fields as $sub_field ) {
					$problem ??= $this->too_many( $sub_field, ( (array) $row )[ $sub_field['key'] ] ?? null );
				}
				return $row;
			}
		);
		return $problem;
	}

	/** Sub fields that are hidden by a condition must not be reported as missing. */
	private function without_hidden_sub_fields( array $field, mixed $value, array $context = array() ): mixed {
		if ( ! is_array( $value ) ) {
			return $value;
		}
		return $this->types->of( $field )->map_rows(
			$field,
			$value,
			function ( array $sub_fields, mixed $row ) use ( $context ): array {
				$row   = (array) $row;
				$scope = Conditions::with_group_values( $sub_fields, array_merge( $context, $row ) );
				foreach ( $sub_fields as $sub_field ) {
					if ( ! Conditions::are_met( $sub_field['conditions'], $scope ) ) {
						unset( $row[ $sub_field['key'] ] );
					} else {
						$row[ $sub_field['key'] ] = $this->without_hidden_sub_fields( $sub_field, $row[ $sub_field['key'] ] ?? '', $scope ) ?? '';
					}
				}
				return $row;
			}
		);
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		if ( ! $field['supported'] ) {
			return;
		}
		$source = $this->sources->get( (string) $field['source'] );
		if ( $source ) {
			$source->write( $field, $object_id, $value );
			return;
		}
		/** Writes the value of a field whose source a plugin added through filters instead of a FieldSource. */
		do_action( 'wpcollections_write_value', $field, $object_id, $value );
	}

	public static function is_same( mixed $first, mixed $second ): bool {
		$simplify = static function ( mixed $value ) use ( &$simplify ): mixed {
			if ( null === $value || false === $value || '' === $value || array() === $value ) {
				return '';
			}
			if ( is_array( $value ) ) {
				return array_map( $simplify, $value );
			}
			return str_replace( "\r\n", "\n", (string) ( true === $value ? '1' : $value ) );
		};
		return $simplify( $first ) === $simplify( $second );
	}

	/** The files, entries, terms and people that the new and the old values point at. */
	public function references_of_both( array $fields, array $new_values, array $old_values ): array {
		$old_references = $this->references( $fields, $old_values );
		$references     = $this->references( $fields, $new_values );
		foreach ( $references as $kind => $found ) {
			$references[ $kind ] = (object) ( (array) $found + (array) $old_references[ $kind ] );
		}
		return $references;
	}

	/** Names, images and links for the ids inside a set of values. */
	public function references( array $fields, array $values ): array {
		$ids  = array(
			'media' => array(),
			'posts' => array(),
			'terms' => array(),
			'users' => array(),
		);
		$walk = function ( array $field, mixed $value ) use ( &$walk, &$ids ): void {
			if ( null === $value || ! ( $field['supported'] ?? true ) ) {
				return;
			}
			$type = $this->types->of( $field );
			$kind = $type->references();
			if ( $kind ) {
				array_push( $ids[ $kind ], ...array_filter( (array) $value, 'is_int' ) );
				return;
			}
			$type->map_rows(
				$field,
				$value,
				static function ( array $sub_fields, mixed $row ) use ( $walk ): mixed {
					foreach ( $sub_fields as $sub_field ) {
						$walk( $sub_field, ( (array) $row )[ $sub_field['key'] ] ?? null );
					}
					return $row;
				}
			);
		};
		foreach ( $fields as $field ) {
			$walk( $field, $values[ $field['id'] ] ?? null );
		}

		$references = array(
			'media' => array(),
			'posts' => array(),
			'terms' => array(),
			'users' => array(),
		);
		foreach ( array_unique( $ids['media'] ) as $id ) {
			$references['media'][ $id ] = self::describe_media( $id );
		}
		foreach ( array_unique( $ids['posts'] ) as $id ) {
			$references['posts'][ $id ] = self::post_label( $id );
		}
		foreach ( array_unique( $ids['terms'] ) as $id ) {
			$term                       = get_term( $id );
			$references['terms'][ $id ] = $term instanceof \WP_Term ? wp_specialchars_decode( $term->name ) : '#' . $id;
		}
		foreach ( array_unique( $ids['users'] ) as $id ) {
			$references['users'][ $id ] = get_userdata( $id )->display_name ?? '#' . $id;
		}
		return array_map( static fn( array $group ) => (object) $group, $references );
	}

	public static function post_label( int $post_id ): string {
		$title = wp_specialchars_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES );
		/* translators: %d: entry number */
		return '' === $title ? sprintf( __( 'Untitled (%d)', 'collections-dashboard' ), $post_id ) : $title;
	}

	public static function describe_media( int $attachment_id ): ?array {
		$url = wp_get_attachment_url( $attachment_id );
		if ( ! $url ) {
			return null;
		}
		$is_image = wp_attachment_is_image( $attachment_id );
		$file     = get_attached_file( $attachment_id );
		$metadata = wp_get_attachment_metadata( $attachment_id );
		$post     = get_post( $attachment_id );
		$parent   = $post && $post->post_parent ? get_post( $post->post_parent ) : null;
		$bytes    = (int) ( $metadata['filesize'] ?? ( $file && file_exists( $file ) ? filesize( $file ) : 0 ) );
		// A replaced file keeps its address; the version makes browsers show the new one.
		$version = static fn( string|false $address ) => $address ? add_query_arg( 'v', (string) get_post_modified_time( 'U', true, $attachment_id ), $address ) : $address;
		return array(
			'id'          => $attachment_id,
			'title'       => wp_specialchars_decode( get_the_title( $attachment_id ), ENT_QUOTES ),
			'caption'     => (string) ( $post->post_excerpt ?? '' ),
			'description' => (string) ( $post->post_content ?? '' ),
			'date'        => $post ? get_post_time( 'c', true, $post ) : null,
			'bytes'       => $bytes,
			'uploadedTo'  => $parent && 'trash' !== $parent->post_status ? array(
				'id'         => $parent->ID,
				'title'      => self::post_label( $parent->ID ),
				'collection' => $parent->post_type,
			) : null,
			'uploadedBy'  => $post && $post->post_author ? ( get_the_author_meta( 'display_name', (int) $post->post_author ) ?: null ) : null,
			'mime'        => (string) get_post_mime_type( $attachment_id ),
			'fileName'  => wp_basename( $file ?: $url ),
			'alt'       => (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ),
			'isImage'   => $is_image,
			// An edited image keeps its original, which can be brought back.
			'hasOriginal' => $is_image && ImageEditing::has_original( $attachment_id ),
			'url'       => $url,
			'thumbnail' => $is_image ? $version( wp_get_attachment_image_url( $attachment_id, 'medium' ) ?: $url ) : null,
			'large'     => $is_image ? $version( wp_get_attachment_image_url( $attachment_id, 'large' ) ?: $url ) : null,
			'width'     => (int) ( $metadata['width'] ?? 0 ),
			'height'    => (int) ( $metadata['height'] ?? 0 ),
			'size'      => $bytes ? size_format( $bytes ) : '',
		);
	}
}
