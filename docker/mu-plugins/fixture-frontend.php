<?php
/**
 * Test fixture: shows "Field test" entries on the website, so a change made in Collections
 * can be checked on the page after publishing.
 *
 * - A block template for single "Field test" entries. Simple fields are shown with core blocks
 *   bound to ACF through the Block Bindings API, the way a site builder would do it in Gutenberg.
 * - The [field_test_values] shortcode lists every ACF field of the entry with the value ACF
 *   returns (formatted), including groups, repeaters, flexible content and galleries.
 */

add_shortcode(
	'field_test_values',
	static function (): string {
		$post_id = get_the_ID();
		if ( ! $post_id || ! function_exists( 'acf_get_field_groups' ) ) {
			return '<p>ACF is not active.</p>';
		}
		// Every field of every group on this entry, also the empty ones, with ACF's formatted value.
		$html = '';
		foreach ( acf_get_field_groups( array( 'post_id' => $post_id ) ) as $group ) {
			$fields = array();
			foreach ( acf_get_fields( $group ) ?: array() as $field ) {
				$fields[] = get_field_object( $field['key'], $post_id ) ?: $field;
			}
			$html .= '<h2 class="wp-block-heading">' . esc_html( $group['title'] ) . '</h2>' . wpc_dev_field_table( $fields );
		}
		return '<div class="field-test-values">' . $html . '</div>';
	}
);

/** A table of fields with their values; $values holds the values by field name, or null to use $field['value']. */
function wpc_dev_field_table( array $fields, ?array $values = null ): string {
	$rows = '';
	foreach ( $fields as $field ) {
		if ( in_array( $field['type'], array( 'tab', 'accordion', 'message', 'separator' ), true ) ) {
			continue;
		}
		$value = null === $values ? ( $field['value'] ?? null ) : ( $values[ $field['name'] ] ?? null );
		$rows .= sprintf(
			'<tr><th scope="row" style="text-align:left;vertical-align:top;padding:.4em 1em .4em 0;width:30%%">%s<br><small style="opacity:.6">%s</small></th><td style="padding:.4em 0" data-field="%s">%s</td></tr>',
			esc_html( $field['label'] ),
			esc_html( $field['type'] ),
			esc_attr( $field['name'] ),
			wpc_dev_field_value( $field, $value )
		);
	}
	return '<table style="width:100%;border-collapse:collapse"><tbody>' . $rows . '</tbody></table>';
}

/** One value as HTML, from what get_field() returns for the field. */
function wpc_dev_field_value( array $field, mixed $value ): string {
	if ( null === $value || '' === $value || false === $value && 'true_false' !== $field['type'] || array() === $value ) {
		return '<span style="opacity:.5">—</span>';
	}
	$image = static fn( $image ): string => is_array( $image )
		? sprintf( '<img src="%s" alt="%s" style="max-width:160px;height:auto;margin:0 .5em .5em 0">', esc_url( $image['sizes']['medium'] ?? $image['url'] ), esc_attr( $image['alt'] ?? '' ) )
		: wp_get_attachment_image( (int) $image, 'medium', false, array( 'style' => 'max-width:160px;height:auto;margin:0 .5em .5em 0' ) );
	$post  = static fn( $post ): string => $post instanceof WP_Post || is_numeric( $post )
		? sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $post ) ), esc_html( get_the_title( $post ) ) )
		: sprintf( '<a href="%1$s">%1$s</a>', esc_url( (string) $post ) );

	switch ( $field['type'] ) {
		case 'true_false':
			return $value ? 'Yes' : 'No';
		case 'wysiwyg':
			return wp_kses_post( $value );
		case 'oembed':
			return $value; // HTML from the embed provider, as the theme would print it.
		case 'textarea':
			return wp_kses_post( wpautop( (string) $value ) );
		case 'image':
			return $image( $value );
		case 'gallery':
			return implode( '', array_map( $image, (array) $value ) );
		case 'file':
			$url = is_array( $value ) ? $value['url'] : ( is_numeric( $value ) ? wp_get_attachment_url( (int) $value ) : $value );
			return sprintf( '<a href="%1$s">%2$s</a>', esc_url( $url ), esc_html( wp_basename( (string) $url ) ) );
		case 'link':
			return is_array( $value )
				? sprintf( '<a href="%s" target="%s">%s</a>', esc_url( $value['url'] ), esc_attr( $value['target'] ?: '_self' ), esc_html( $value['title'] ?: $value['url'] ) )
				: sprintf( '<a href="%1$s">%1$s</a>', esc_url( $value ) );
		case 'post_object':
		case 'relationship':
		case 'page_link':
			return implode( ', ', array_map( $post, is_array( $value ) ? $value : array( $value ) ) );
		case 'taxonomy':
			return esc_html( implode( ', ', array_map( static fn( $term ) => $term instanceof WP_Term ? $term->name : (string) $term, is_array( $value ) ? $value : array( $value ) ) ) );
		case 'user':
			return esc_html( implode( ', ', array_map( static fn( $user ) => is_array( $user ) ? ( $user['display_name'] ?? '' ) : ( $user instanceof WP_User ? $user->display_name : (string) $user ), isset( $value['ID'] ) || $value instanceof WP_User ? array( $value ) : (array) $value ) ) );
		case 'color_picker':
			return sprintf( '<span style="display:inline-block;width:1em;height:1em;vertical-align:middle;background:%1$s;border:1px solid #ccc"></span> %1$s', esc_html( $value ) );
		case 'google_map':
			return esc_html( $value['address'] ?? '' );
		case 'group':
			return wpc_dev_field_table( $field['sub_fields'] ?? array(), (array) $value );
		case 'repeater':
			return implode( '', array_map( static fn( $row ) => wpc_dev_field_table( $field['sub_fields'] ?? array(), (array) $row ), (array) $value ) );
		case 'flexible_content':
			$html = '';
			foreach ( (array) $value as $row ) {
				foreach ( $field['layouts'] ?? array() as $layout ) {
					if ( $layout['name'] === ( $row['acf_fc_layout'] ?? '' ) ) {
						$html .= '<p><strong>' . esc_html( $layout['label'] ) . '</strong></p>' . wpc_dev_field_table( $layout['sub_fields'] ?? array(), $row );
					}
				}
			}
			return $html;
	}
	if ( is_array( $value ) ) {
		return esc_html( implode( ', ', array_map( static fn( $item ) => is_scalar( $item ) ? (string) $item : wp_json_encode( $item ), $value ) ) );
	}
	return esc_html( (string) $value );
}

add_action(
	'init',
	static function (): void {
		if ( ! function_exists( 'register_block_template' ) ) {
			return;
		}
		$bound = static fn( string $block, string $field, string $text = '' ): string => sprintf(
			'<!-- wp:%1$s {"metadata":{"bindings":{"content":{"source":"acf/field","args":{"key":"%2$s"}}},"name":"%2$s"}} --><%3$s>%4$s</%3$s><!-- /wp:%1$s -->',
			$block,
			$field,
			'heading' === $block ? 'h2 class="wp-block-heading"' : 'p',
			esc_html( $text )
		);
		$close   = static fn( string $tag ): string => '</' . strtok( $tag, ' ' ) . '>';
		$content = implode(
			'',
			array(
				'<!-- wp:template-part {"slug":"header","tagName":"header"} /-->',
				'<!-- wp:group {"tagName":"main","layout":{"type":"constrained"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|50","bottom":"var:preset|spacing|50"}}}} --><main class="wp-block-group" style="padding-top:var(--wp--preset--spacing--50);padding-bottom:var(--wp--preset--spacing--50)">',
				'<!-- wp:post-title {"level":1} /-->',
				'<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.8rem"}}} --><p style="font-size:0.8rem">Test page for Collections Dashboard. Edit this entry in Collections, publish, and reload.</p><!-- /wp:paragraph -->',
				'<!-- wp:heading --><h2 class="wp-block-heading">Bound with Block Bindings</h2><!-- /wp:heading -->',
				$bound( 'heading', 'text', 'Text' ),
				$bound( 'paragraph', 'textarea', 'Textarea' ),
				$bound( 'paragraph', 'email', 'Email' ),
				$bound( 'paragraph', 'number', 'Number' ),
				'<!-- wp:shortcode -->[field_test_values]<!-- /wp:shortcode -->',
				'</main><!-- /wp:group -->',
				'<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->',
			)
		);
		register_block_template(
			'collections-dashboard-dev//single-field_test',
			array(
				'title'       => 'Single Field test',
				'description' => 'Shows every ACF field of a Field test entry (Collections Dashboard test site).',
				'content'     => $content,
				'post_types'  => array( 'field_test' ),
			)
		);
	}
);
