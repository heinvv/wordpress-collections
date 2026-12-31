<?php

namespace CollectionsDashboard\FieldTypes;

class MediaType extends BasicType {

	public function names(): array {
		return array( 'image', 'file' );
	}

	public function for_client( array $field, mixed $value ): mixed {
		$id                       = is_array( $value ) ? (int) ( $value['ID'] ?? $value['id'] ?? 0 ) : (int) $value;
		$file_is_still_in_library = 'attachment' === get_post_type( $id );
		return $file_is_still_in_library ? $id : null;
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		$attachment_id = absint( self::scalar( $value ) );
		return self::fits( $field, $attachment_id ) || $attachment_id === (int) $current ? $attachment_id : null;
	}

	public function references(): ?string {
		return 'media';
	}

	protected static function fits( array $field, int $attachment_id ): bool {
		if ( 'attachment' !== get_post_type( $attachment_id ) ) {
			return false;
		}
		$is_image_field = in_array( $field['type'], array( 'image', 'gallery' ), true );
		if ( $is_image_field && ! wp_attachment_is_image( $attachment_id ) ) {
			return false;
		}
		if ( '' !== self::outside_limits( $field['limits'] ?? array(), $attachment_id ) ) {
			return false;
		}
		$allowed_file_extensions = array_filter( array_map( static fn( string $type ) => strtolower( trim( $type, " .\t" ) ), explode( ',', (string) ( $field['mimeTypes'] ?? '' ) ) ) );
		if ( ! $allowed_file_extensions ) {
			return true;
		}
		$extension = strtolower( pathinfo( (string) get_attached_file( $attachment_id ), PATHINFO_EXTENSION ) );
		return in_array( $extension, $allowed_file_extensions, true );
	}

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
			'minWidth'  => array( $width && $width < ( $limits['minWidth'] ?? 0 ), __( 'At least %d pixels wide', 'collections-dashboard' ) ),
			/* translators: %d: pixels */
			'minHeight' => array( $height && $height < ( $limits['minHeight'] ?? 0 ), __( 'At least %d pixels high', 'collections-dashboard' ) ),
			/* translators: %d: pixels */
			'maxWidth'  => array( $width > ( $limits['maxWidth'] ?? PHP_INT_MAX ), __( 'At most %d pixels wide', 'collections-dashboard' ) ),
			/* translators: %d: pixels */
			'maxHeight' => array( $height > ( $limits['maxHeight'] ?? PHP_INT_MAX ), __( 'At most %d pixels high', 'collections-dashboard' ) ),
			/* translators: %s: size such as 2 MB */
			'minSize'   => array( $bytes && $bytes < ( $limits['minSize'] ?? 0 ), __( 'At least %s', 'collections-dashboard' ) ),
			/* translators: %s: size such as 2 MB */
			'maxSize'   => array( $bytes > ( $limits['maxSize'] ?? PHP_INT_MAX ), __( 'At most %s', 'collections-dashboard' ) ),
		);
		foreach ( $checks as $limit => [ $fails, $text ] ) {
			if ( $fails ) {
				return sprintf( $text, str_ends_with( $limit, 'Size' ) ? size_format( $limits[ $limit ] ) : $limits[ $limit ] );
			}
		}
		return '';
	}
}
