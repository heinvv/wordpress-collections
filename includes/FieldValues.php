<?php

namespace WordPressCollections;

/**
 * Reads, cleans, checks and writes the value of one field, whatever its source is.
 *
 * $object_id is a post id, or the storage id of an ACF options page.
 */
final class FieldValues {

	public function read( array $field, int|string $object_id ): mixed {
		$value = match ( $field['source'] ) {
			'wordpress' => $this->read_wordpress( $field['name'], (int) $object_id ),
			'taxonomy'  => wp_get_object_terms( (int) $object_id, $field['taxonomy'], array( 'fields' => 'ids' ) ),
			'acf'       => empty( $field['cloneOf'] )
				? acf_get_value( $object_id, acf_get_field( $field['key'] ) )
				: ( acf_get_value( $object_id, acf_get_field( $field['cloneOf'] ) )[ $field['key'] ] ?? null ),
			'meta'      => 'structured' === $field['type'] ? null : get_post_meta( (int) $object_id, $field['name'], true ),
			/** Reads the value of a field whose source a plugin added. */
			default     => apply_filters( 'wpcollections_read_value', null, $field, $object_id ),
		};
		return is_wp_error( $value ) ? null : $this->for_client( $field, $value );
	}

	private function read_wordpress( string $name, int $post_id ): mixed {
		if ( '_thumbnail_id' === $name ) {
			return get_post_thumbnail_id( $post_id ) ?: null;
		}
		$value = get_post_field( $name, $post_id, 'raw' );
		if ( 'post_status' === $name ) {
			return in_array( $value, array( 'publish', 'private', 'future' ), true ) ? 'publish' : 'draft';
		}
		return $value;
	}

	private function for_client( array $field, mixed $value ): mixed {
		if ( null === $value || '' === $value || false === $value || array() === $value ) {
			return 'true_false' === $field['type'] ? false : null;
		}
		switch ( $field['type'] ) {
			case 'true_false':
				return (bool) $value;
			case 'image':
			case 'file':
				// Like ACF's get_field(), leave out files that were deleted from the library.
				$id = is_array( $value ) ? (int) ( $value['ID'] ?? $value['id'] ?? 0 ) : (int) $value;
				return 'attachment' === get_post_type( $id ) ? $id : null;
			case 'gallery':
				$ids = array_values( array_filter( array_map( 'intval', array_values( (array) $value ) ), static fn( int $id ) => 'attachment' === get_post_type( $id ) ) );
				return $ids ?: null;
			case 'terms':
			case 'relationship':
				return array_map( 'intval', array_values( (array) $value ) );
			case 'post_object':
			case 'user':
			case 'taxonomy':
				$ids = array_map( 'intval', array_values( (array) $value ) );
				return $field['multiple'] ? $ids : ( $ids[0] ?? null );
			case 'page_link':
				$links = array_map( static fn( $link ) => is_numeric( $link ) ? (int) $link : (string) $link, array_values( (array) $value ) );
				return $field['multiple'] ? $links : ( $links[0] ?? null );
			case 'checkbox':
				return array_map( 'strval', array_values( (array) $value ) );
			case 'select':
			case 'button_group':
			case 'radio':
				$choices = array_map( 'strval', array_values( (array) $value ) );
				return $field['multiple'] ? $choices : ( $choices[0] ?? null );
			case 'link':
				return is_array( $value ) ? array(
					'title'  => (string) ( $value['title'] ?? '' ),
					'url'    => (string) ( $value['url'] ?? '' ),
					'target' => (string) ( $value['target'] ?? '' ),
				) : null;
			case 'group':
				return is_array( $value ) ? $this->row_for_client( $field['subFields'] ?? array(), $value ) : null;
			case 'repeater':
				return is_array( $value ) ? array_map( fn( $row ) => $this->row_for_client( $field['subFields'] ?? array(), (array) $row ), array_values( $value ) ) : null;
			case 'flexible_content':
				return is_array( $value ) ? array_map(
					fn( $row ) => array( 'acf_fc_layout' => $row['acf_fc_layout'] ) + $this->row_for_client( $this->layout_fields( $field, $row['acf_fc_layout'] ), (array) $row ),
					array_values( $value )
				) : null;
		}
		if ( ! ( $field['supported'] ?? true ) ) {
			return $value;
		}
		return is_scalar( $value ) ? (string) $value : $value;
	}

	/**
	 * A value as the form shows it. Plain text is stored with HTML entities when it went through
	 * wp_kses (people without unfiltered_html, as in ACF), and ACF's own form shows it decoded
	 * through the input's attribute. The app's inputs show text as it is, so decode it here.
	 */
	public function for_form( array $field, mixed $value ): mixed {
		if ( null === $value || ! ( $field['supported'] ?? true ) ) {
			return $value;
		}
		$row = function ( array $sub_fields, mixed $row ): mixed {
			if ( ! is_array( $row ) ) {
				return $row;
			}
			foreach ( $sub_fields as $sub_field ) {
				if ( array_key_exists( $sub_field['key'], $row ) ) {
					$row[ $sub_field['key'] ] = $this->for_form( $sub_field, $row[ $sub_field['key'] ] );
				}
			}
			return $row;
		};
		return match ( $field['type'] ) {
			'text', 'textarea', 'password' => is_string( $value ) ? html_entity_decode( $value, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) : $value,
			'group' => $row( $field['subFields'] ?? array(), $value ),
			'repeater' => is_array( $value ) ? array_map( fn( $item ) => $row( $field['subFields'] ?? array(), $item ), $value ) : $value,
			'flexible_content' => is_array( $value ) ? array_map( fn( $item ) => $row( $this->layout_fields( $field, (string) ( $item['acf_fc_layout'] ?? '' ) ), $item ), $value ) : $value,
			default => $value,
		};
	}

	private function row_for_client( array $sub_fields, array $row ): array {
		$values = array();
		foreach ( $sub_fields as $sub_field ) {
			$values[ $sub_field['key'] ] = $this->for_client( $sub_field, $row[ $sub_field['key'] ] ?? null );
		}
		return $values;
	}

	private function layout_fields( array $field, string $layout_name ): array {
		foreach ( $field['layouts'] ?? array() as $layout ) {
			if ( $layout['name'] === $layout_name ) {
				return $layout['subFields'];
			}
		}
		return array();
	}

	/**
	 * Turns whatever the browser sent into a safe value of the right shape.
	 * $current is the value now in use; fields this app cannot edit may only keep it.
	 */
	public function clean( array $field, mixed $value, mixed $current = null ): mixed {
		if ( ! ( $field['supported'] ?? true ) ) {
			return $this->keep_known_value( $value, $current );
		}
		if ( null === $value || '' === $value || array() === $value ) {
			return 'true_false' === $field['type'] ? false : null;
		}
		switch ( $field['type'] ) {
			case 'true_false':
				return (bool) $value;
			case 'number':
			case 'range':
				return is_numeric( $value ) ? (string) $value : null;
			case 'email':
				return sanitize_email( (string) $this->scalar( $value ) );
			case 'url':
			case 'oembed':
				return sanitize_url( trim( (string) $this->scalar( $value ) ) );
			case 'image':
			case 'file':
				$attachment_id = absint( $this->scalar( $value ) );
				return $this->fits_media_field( $field, $attachment_id ) || $attachment_id === (int) $current ? $attachment_id : null;
			case 'gallery':
				return $this->clean_ids( $value, fn( int $id ) => $this->fits_media_field( $field, $id ) || in_array( $id, array_map( 'intval', (array) $current ), true ) );
			case 'terms':
				return $this->clean_ids( $value, static fn( int $id ) => (bool) term_exists( $id, $field['taxonomy'] ) );
			case 'taxonomy':
				return $this->one_or_many( $field, $this->clean_ids( $value, static fn( int $id ) => (bool) term_exists( $id, $field['taxonomy'] ) ) );
			case 'user':
				return $this->one_or_many( $field, $this->clean_ids( $value, static fn( int $id ) => self::user_fits( $field, $id ) || in_array( $id, array_map( 'intval', (array) $current ), true ) ) );
			case 'post_object':
			case 'relationship':
				return $this->one_or_many( $field, $this->clean_ids( $value, static fn( int $id ) => in_array( get_post_type( $id ), $field['postTypes'], true ) || in_array( $id, (array) $current, true ) ) );
			case 'page_link':
				$links = array_map( static fn( $link ) => is_numeric( $link ) ? absint( $link ) : sanitize_url( (string) $link ), array_filter( array_values( (array) $value ), 'is_scalar' ) );
				$known = array_map( static fn( $link ) => is_numeric( $link ) ? (int) $link : (string) $link, (array) $current );
				$links = array_filter( $links, static fn( $link ) => in_array( $link, $known, true ) || self::page_link_fits( $field, $link ) );
				return $this->one_or_many( $field, array_values( array_unique( $links, SORT_REGULAR ) ) );
			case 'select':
			case 'radio':
			case 'button_group':
			case 'checkbox':
				return $this->clean_choices( $field, $value, $current );
			case 'date_picker':
				return $this->clean_date( $value, $field['storageFormat'] ?? '' ?: 'Ymd' );
			case 'date_time_picker':
				return $this->clean_date( $value, 'Y-m-d H:i:s' );
			case 'time_picker':
				return $this->clean_date( $value, 'H:i:s' );
			case 'color_picker':
				return preg_match( '/^(#[0-9a-f]{3,8}|rgba?\([\d\s.,%]+\))$/i', (string) $this->scalar( $value ) ) ? (string) $value : null;
			case 'link':
				$url = is_array( $value ) ? sanitize_url( (string) ( $value['url'] ?? '' ) ) : '';
				return '' === $url ? null : array(
					'title'  => sanitize_text_field( $value['title'] ?? '' ),
					'url'    => $url,
					'target' => '_blank' === ( $value['target'] ?? '' ) ? '_blank' : '',
				);
			case 'group':
				return is_array( $value ) ? $this->clean_row( $field['subFields'] ?? array(), $value, is_array( $current ) ? array( $current ) : array() ) : null;
			case 'repeater':
				return is_array( $value )
					? array_map( fn( $row ) => $this->clean_row( $field['subFields'] ?? array(), (array) $row, (array) $current ), array_values( $value ) )
					: null;
			case 'flexible_content':
				return $this->clean_layouts( $field, $value, (array) $current );
			case 'text':
			case 'password':
				return $this->clean_text( preg_replace( '/[\r\n\t]+/', ' ', (string) $this->scalar( $value ) ) );
		}
		return $this->clean_text( (string) $this->scalar( $value ) );
	}

	/**
	 * Cleaning empties a value it cannot accept. For fields where that cannot be
	 * the person's intent, say so instead of quietly clearing the field.
	 * Text-like fields are left out: cleaning HTML to nothing is a valid outcome there.
	 */
	public function rejection( array $field, mixed $submitted, mixed $clean ): ?string {
		$is_empty = static fn( mixed $value ): bool => null === $value || '' === $value || array() === $value;
		$skipped  = array( 'text', 'textarea', 'wysiwyg', 'password', 'true_false', 'link', 'group', 'repeater', 'flexible_content' );
		if ( in_array( $field['type'], $skipped, true ) || $is_empty( $submitted ) || ! $is_empty( $clean ) ) {
			return null;
		}
		/* translators: %s: field label */
		return sprintf( __( '%s is not valid.', 'wordpress-collections' ), $field['label'] );
	}

	/** A user field may limit which roles can be chosen. */
	private static function user_fits( array $field, int $id ): bool {
		$user = get_userdata( $id );
		return $user && ( empty( $field['roles'] ) || array_intersect( $field['roles'], (array) $user->roles ) );
	}

	/** A page link is an entry of one of the field's post types, or one of their archive pages when the field allows that. */
	private static function page_link_fits( array $field, int|string $link ): bool {
		if ( is_int( $link ) ) {
			return $link > 0 && in_array( get_post_type( $link ), $field['postTypes'] ?? array(), true );
		}
		if ( empty( $field['allowArchives'] ) ) {
			return false;
		}
		$archives = array_filter( array_map( 'get_post_type_archive_link', $field['postTypes'] ?? array() ) );
		return in_array( $link, $archives, true );
	}

	private function scalar( mixed $value ): string|int|float|bool {
		return is_scalar( $value ) ? $value : '';
	}

	private function clean_text( string $value ): string {
		$allowed = function_exists( 'acf_allow_unfiltered_html' ) ? acf_allow_unfiltered_html() : current_user_can( 'unfiltered_html' );
		$value   = wp_check_invalid_utf8( $value );
		return $allowed ? $value : wp_kses_post( $value );
	}

	/**
	 * An image field takes images only, and an ACF field with "Allowed file types"
	 * takes only those extensions.
	 */
	private function fits_media_field( array $field, int $attachment_id ): bool {
		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			return false;
		}
		if ( in_array( $field['type'], array( 'image', 'gallery' ), true ) && ! wp_attachment_is_image( $attachment_id ) ) {
			return false;
		}
		if ( '' !== self::outside_limits( $field['limits'] ?? array(), $attachment_id ) ) {
			return false;
		}
		$allowed = array_filter( array_map( static fn( string $type ) => strtolower( trim( $type, " .\t" ) ), explode( ',', (string) ( $field['mimeTypes'] ?? '' ) ) ) );
		if ( ! $allowed ) {
			return true;
		}
		$extension = strtolower( pathinfo( (string) get_attached_file( $attachment_id ), PATHINFO_EXTENSION ) );
		return in_array( $extension, $allowed, true );
	}

	/**
	 * Why a file does not fit a field's width, height or size limits, or '' when it fits.
	 * The app shows the same reasons in the media picker.
	 */
	public static function outside_limits( array $limits, int $attachment_id ): string {
		if ( ! $limits ) {
			return '';
		}
		$metadata = wp_get_attachment_metadata( $attachment_id );
		$width    = (int) ( $metadata['width'] ?? 0 );
		$height   = (int) ( $metadata['height'] ?? 0 );
		$file     = get_attached_file( $attachment_id );
		$bytes    = (int) ( $metadata['filesize'] ?? ( $file && file_exists( $file ) ? filesize( $file ) : 0 ) );
		$checks   = array(
			/* translators: %d: pixels */
			'minWidth'  => array( $width && $width < ( $limits['minWidth'] ?? 0 ), __( 'At least %d pixels wide', 'wordpress-collections' ) ),
			/* translators: %d: pixels */
			'minHeight' => array( $height && $height < ( $limits['minHeight'] ?? 0 ), __( 'At least %d pixels high', 'wordpress-collections' ) ),
			/* translators: %d: pixels */
			'maxWidth'  => array( $width > ( $limits['maxWidth'] ?? PHP_INT_MAX ), __( 'At most %d pixels wide', 'wordpress-collections' ) ),
			/* translators: %d: pixels */
			'maxHeight' => array( $height > ( $limits['maxHeight'] ?? PHP_INT_MAX ), __( 'At most %d pixels high', 'wordpress-collections' ) ),
			/* translators: %s: size such as 2 MB */
			'minSize'   => array( $bytes && $bytes < ( $limits['minSize'] ?? 0 ), __( 'At least %s', 'wordpress-collections' ) ),
			/* translators: %s: size such as 2 MB */
			'maxSize'   => array( $bytes > ( $limits['maxSize'] ?? PHP_INT_MAX ), __( 'At most %s', 'wordpress-collections' ) ),
		);
		foreach ( $checks as $limit => [ $fails, $text ] ) {
			if ( $fails ) {
				return sprintf( $text, str_ends_with( $limit, 'Size' ) ? size_format( $limits[ $limit ] ) : $limits[ $limit ] );
			}
		}
		return '';
	}

	private function clean_ids( mixed $value, callable $exists ): array {
		$ids = array_map( 'absint', array_filter( array_values( (array) $value ), 'is_scalar' ) );
		return array_values( array_unique( array_filter( $ids, static fn( int $id ) => $id > 0 && $exists( $id ) ) ) );
	}

	private function one_or_many( array $field, array $values ): mixed {
		if ( ! $values ) {
			return null;
		}
		return $field['multiple'] ? $values : $values[0];
	}

	private function clean_choices( array $field, mixed $value, mixed $current ): mixed {
		$known  = array_merge( array_column( $field['choices'] ?? array(), 'value' ), array_map( 'strval', array_filter( (array) $current, 'is_scalar' ) ) );
		$chosen = array();
		foreach ( (array) $value as $choice ) {
			$choice = (string) $this->scalar( $choice );
			if ( in_array( $choice, $known, true ) ) {
				$chosen[] = $choice;
			} elseif ( ! empty( $field['allowCustom'] ) ) {
				$chosen[] = sanitize_text_field( $choice );
			}
		}
		return $this->one_or_many( $field, $chosen );
	}

	private function clean_date( mixed $value, string $format ): ?string {
		$date = \DateTimeImmutable::createFromFormat( '!' . $format, (string) $this->scalar( $value ) );
		return $date && $date->format( $format ) === (string) $value ? (string) $value : null;
	}

	private function clean_row( array $sub_fields, array $row, array $current_rows ): array {
		$clean = array();
		foreach ( $sub_fields as $sub_field ) {
			$key     = $sub_field['key'];
			$known   = array_values( array_filter( array_map( static fn( $current_row ) => is_array( $current_row ) ? ( $current_row[ $key ] ?? null ) : null, $current_rows ), static fn( $known_value ) => null !== $known_value ) );
			$current = match ( true ) {
				! $sub_field['supported'] => $known,
				in_array( $sub_field['type'], array( 'repeater', 'flexible_content' ), true ) => array_merge( array(), ...array_filter( $known, 'is_array' ) ),
				'group' === $sub_field['type'] => $known[0] ?? null,
				default => array_merge( array(), ...array_map( static fn( $known_value ) => (array) $known_value, $known ) ),
			};
			$clean[ $key ] = $this->clean( $sub_field, $row[ $key ] ?? null, $current );
		}
		return $clean;
	}

	private function clean_layouts( array $field, mixed $value, array $current_rows ): ?array {
		if ( ! is_array( $value ) ) {
			return null;
		}
		$rows = array();
		foreach ( $value as $row ) {
			$layout_name = is_array( $row ) ? (string) ( $row['acf_fc_layout'] ?? '' ) : '';
			if ( ! in_array( $layout_name, array_column( $field['layouts'], 'name' ), true ) ) {
				continue;
			}
			$same_layout = array_filter( $current_rows, static fn( $current_row ) => is_array( $current_row ) && ( $current_row['acf_fc_layout'] ?? '' ) === $layout_name );
			$rows[]      = array( 'acf_fc_layout' => $layout_name ) + $this->clean_row( $this->layout_fields( $field, $layout_name ), $row, $same_layout );
		}
		return $rows ?: null;
	}

	/** $current is the list of values this unsupported field has in the rows of the entry. */
	private function keep_known_value( mixed $value, mixed $current ): mixed {
		foreach ( (array) $current as $known_value ) {
			if ( self::is_same( $known_value, $value ) ) {
				return $known_value;
			}
		}
		return null;
	}

	/** Runs ACF's own checks, and the basic ones for other fields. Returns a message when something is wrong. */
	/** $context holds the values around the field by key, for conditions that point outside a group or row. */
	public function problem( array $field, mixed $value, array $context = array() ): ?string {
		$is_empty = null === $value || '' === $value || array() === $value;
		if ( 'acf' !== $field['source'] ) {
			/* translators: %s: field label */
			return $field['required'] && $is_empty ? sprintf( __( '%s is required.', 'wordpress-collections' ), $field['label'] ) : null;
		}
		$too_many = $this->too_many( $field, $value );
		if ( null !== $too_many ) {
			return $too_many;
		}
		acf_reset_validation_errors();
		acf_validate_value( $this->without_hidden_sub_fields( $field, $value, $context ) ?? '', self::acf_field( $field ), 'acf[' . $field['key'] . ']' );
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
		$maximum = (int) ( $field['max'] ?? 0 );
		if ( $maximum > 0 && in_array( $field['type'], array( 'relationship', 'gallery', 'repeater', 'flexible_content' ), true ) && count( $value ) > $maximum ) {
			/* translators: 1: field label, 2: largest number of items */
			return sprintf( _n( '%1$s takes at most %2$d item.', '%1$s takes at most %2$d items.', $maximum, 'wordpress-collections' ), $field['label'], $maximum );
		}
		$rows = match ( $field['type'] ) {
			'group' => array( array( $field['subFields'] ?? array(), $value ) ),
			'repeater' => array_map( static fn( $row ) => array( $field['subFields'] ?? array(), (array) $row ), $value ),
			'flexible_content' => array_map( fn( $row ) => array( $this->layout_fields( $field, (string) ( $row['acf_fc_layout'] ?? '' ) ), (array) $row ), $value ),
			default => array(),
		};
		foreach ( $rows as [ $sub_fields, $row ] ) {
			foreach ( $sub_fields as $sub_field ) {
				$problem = $this->too_many( $sub_field, $row[ $sub_field['key'] ] ?? null );
				if ( null !== $problem ) {
					return $problem;
				}
			}
		}
		return null;
	}

	/** ACF's own settings for a field, also for one that comes from a seamless clone. */
	private static function acf_field( array $field ): array|false {
		if ( empty( $field['cloneOf'] ) ) {
			return acf_get_field( $field['key'] );
		}
		foreach ( acf_get_field( $field['cloneOf'] )['sub_fields'] ?? array() as $sub_field ) {
			if ( $sub_field['key'] === $field['key'] ) {
				return $sub_field;
			}
		}
		return false;
	}

	/** Sub fields that are hidden by a condition must not be reported as missing. */
	private function without_hidden_sub_fields( array $field, mixed $value, array $context = array() ): mixed {
		if ( ! is_array( $value ) || ! in_array( $field['type'], array( 'group', 'repeater', 'flexible_content' ), true ) ) {
			return $value;
		}
		$clean_row = function ( array $sub_fields, array $row ) use ( $context ) {
			$scope = Conditions::with_group_values( $sub_fields, array_merge( $context, $row ) );
			foreach ( $sub_fields as $sub_field ) {
				if ( ! Conditions::are_met( $sub_field['conditions'], $scope ) ) {
					unset( $row[ $sub_field['key'] ] );
				} else {
					$row[ $sub_field['key'] ] = $this->without_hidden_sub_fields( $sub_field, $row[ $sub_field['key'] ] ?? '', $scope ) ?? '';
				}
			}
			return $row;
		};
		if ( 'group' === $field['type'] ) {
			return $clean_row( $field['subFields'] ?? array(), $value );
		}
		return array_map(
			fn( $row ) => $clean_row( 'repeater' === $field['type'] ? $field['subFields'] ?? array() : $this->layout_fields( $field, $row['acf_fc_layout'] ), $row ),
			$value
		);
	}

	private static function is_registered_meta( string $meta_key, int $post_id ): bool {
		return registered_meta_key_exists( 'post', $meta_key ) || registered_meta_key_exists( 'post', $meta_key, (string) get_post_type( $post_id ) );
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		if ( ! $field['supported'] ) {
			return;
		}
		switch ( $field['source'] ) {
			case 'acf':
				$stored = $this->for_storage( $field, $value );
				if ( empty( $field['cloneOf'] ) ) {
					$acf_field = acf_get_field( $field['key'] );
					// A paginated repeater treats what it gets as one page of edits once acf/save_post
					// has run in this request (publishing several entries at once). This app always
					// sends every row, so save it as a whole list.
					$acf_field['pagination'] = 0;
					acf_update_value( wp_slash( $stored ), acf_get_valid_post_id( $object_id ), $acf_field );
				} else {
					// The clone saves only the fields it is given.
					update_field( $field['cloneOf'], wp_slash( array( $field['key'] => $stored ) ), $object_id );
				}
				return;
			case 'taxonomy':
				wp_set_object_terms( (int) $object_id, array_map( 'intval', (array) $value ), $field['taxonomy'] );
				return;
			case 'meta':
				if ( null === $value && 'true_false' !== $field['type'] && self::is_registered_meta( $field['name'], (int) $object_id ) ) {
					// Without a row, WordPress falls back to the registered default again.
					delete_post_meta( (int) $object_id, $field['name'] );
					return;
				}
				if ( null === $value && 'true_false' !== $field['type'] ) {
					metadata_exists( 'post', (int) $object_id, $field['name'] ) && update_post_meta( (int) $object_id, $field['name'], '' );
					return;
				}
				update_post_meta( (int) $object_id, $field['name'], 'true_false' === $field['type'] ? ( $value ? '1' : '0' ) : wp_slash( $value ) );
				return;
			case 'wordpress':
				if ( '_thumbnail_id' === $field['name'] ) {
					$value ? set_post_thumbnail( (int) $object_id, (int) $value ) : delete_post_thumbnail( (int) $object_id );
				}
				return;
			default:
				/** Writes the value of a field whose source a plugin added. */
				do_action( 'wpcollections_write_value', $field, $object_id, $value );
		}
	}

	private function for_storage( array $field, mixed $value ): mixed {
		$for_row = function ( array $sub_fields, array $row ): array {
			foreach ( $sub_fields as $sub_field ) {
				$row[ $sub_field['key'] ] = $this->for_storage( $sub_field, $row[ $sub_field['key'] ] ?? null );
			}
			return $row;
		};
		if ( null === $value ) {
			return '';
		}
		return match ( $field['type'] ) {
			'true_false' => $value ? 1 : 0,
			'group' => $for_row( $field['subFields'] ?? array(), $value ),
			'repeater' => array_map( static fn( array $row ) => $for_row( $field['subFields'] ?? array(), $row ), $value ),
			'flexible_content' => array_map( fn( array $row ) => $for_row( $this->layout_fields( $field, $row['acf_fc_layout'] ), $row ), $value ),
			default => $value,
		};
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
			$kind = match ( $field['type'] ) {
				'image', 'file', 'gallery' => 'media',
				'post_object', 'relationship', 'page_link' => 'posts',
				'terms', 'taxonomy' => 'terms',
				'user' => 'users',
				default => null,
			};
			if ( $kind ) {
				array_push( $ids[ $kind ], ...array_filter( (array) $value, 'is_int' ) );
			} elseif ( 'group' === $field['type'] ) {
				foreach ( $field['subFields'] ?? array() as $sub_field ) {
					$walk( $sub_field, $value[ $sub_field['key'] ] ?? null );
				}
			} elseif ( 'repeater' === $field['type'] || 'flexible_content' === $field['type'] ) {
				foreach ( $value as $row ) {
					foreach ( 'repeater' === $field['type'] ? $field['subFields'] ?? array() : $this->layout_fields( $field, $row['acf_fc_layout'] ) as $sub_field ) {
						$walk( $sub_field, $row[ $sub_field['key'] ] ?? null );
					}
				}
			}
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
		return '' === $title ? sprintf( __( 'Untitled (%d)', 'wordpress-collections' ), $post_id ) : $title;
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
			'fileName'  => wp_basename( $file ?: $url ),
			'alt'       => (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ),
			'isImage'   => $is_image,
			'url'       => $url,
			'thumbnail' => $is_image ? $version( wp_get_attachment_image_url( $attachment_id, 'medium' ) ?: $url ) : null,
			'large'     => $is_image ? $version( wp_get_attachment_image_url( $attachment_id, 'large' ) ?: $url ) : null,
			'width'     => (int) ( $metadata['width'] ?? 0 ),
			'height'    => (int) ( $metadata['height'] ?? 0 ),
			'size'      => $bytes ? size_format( $bytes ) : '',
		);
	}
}
