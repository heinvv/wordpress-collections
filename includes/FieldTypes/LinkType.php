<?php

namespace CollectionsDashboard\FieldTypes;

/** An address with a title, opened in the same window or a new one. */
final class LinkType extends BasicType {

	public function names(): array {
		return array( 'link' );
	}

	public function for_client( array $field, mixed $value ): mixed {
		return is_array( $value ) ? array(
			'title'  => (string) ( $value['title'] ?? '' ),
			'url'    => (string) ( $value['url'] ?? '' ),
			'target' => (string) ( $value['target'] ?? '' ),
		) : null;
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		$url = is_array( $value ) ? sanitize_url( (string) ( $value['url'] ?? '' ) ) : '';
		return '' === $url ? null : array(
			'title'  => sanitize_text_field( $value['title'] ?? '' ),
			'url'    => $url,
			'target' => '_blank' === ( $value['target'] ?? '' ) ? '_blank' : '',
		);
	}

	public function reports_invalid(): bool {
		return false;
	}
}
