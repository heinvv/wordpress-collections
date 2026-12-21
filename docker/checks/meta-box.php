<?php
/**
 * Checks how Meta Box fields (docker/mu-plugins/fixture-meta-box.php) are picked up, read and saved.
 * Needs the Meta Box plugin: npm run wp -- plugin install meta-box --activate
 * Run: npm run wp -- eval-file wp-content/plugins/collections-dashboard/docker/checks/meta-box.php
 */

if ( ! function_exists( 'rwmb_get_registry' ) ) {
	WP_CLI::error( 'Meta Box is not active.' );
}

$detector = new CollectionsDashboard\FieldDetector( new CollectionsDashboard\Settings() );
$values   = new CollectionsDashboard\FieldValues();
$all      = $detector->fields( 'page' );
$fields   = array_column( array_filter( $all, static fn( $field ) => 'metabox' === $field['source'] ), null, 'name' );
$failed   = 0;
$check    = static function ( string $what, bool $passed ) use ( &$failed ): void {
	$failed += $passed ? 0 : 1;
	WP_CLI::line( ( $passed ? 'ok    ' : 'FAIL  ' ) . $what );
};
$type     = static fn( string $name ): string => $fields[ $name ]['type'] ?? '(missing)';
$editable = static fn( string $name ): bool => (bool) ( $fields[ $name ]['supported'] ?? false );

$check( 'fields come in the order of the meta box, headings left out', 'mb_venue' === array_key_first( $fields ) );
$check( 'the meta box title is the group', 'Event details' === $fields['mb_venue']['group'] );
$check( 'required and description are passed on', $fields['mb_venue']['required'] && 'Where it takes place.' === $fields['mb_venue']['instructions'] );
$check( 'number keeps min and max', 'number' === $type( 'mb_capacity' ) && 500 === $fields['mb_capacity']['max'] );
$check( 'color is a colour picker', 'color_picker' === $type( 'mb_colour' ) );
$check( 'checkbox and switch are switches', 'true_false' === $type( 'mb_is_free' ) && 'true_false' === $type( 'mb_on' ) );
$check( 'select_advanced with multiple is a multiple select', 'select' === $type( 'mb_multi' ) && $fields['mb_multi']['multiple'] && array( 'en', 'nl', 'de' ) === array_column( $fields['mb_multi']['choices'], 'value' ) );
$check( 'checkbox_list is checkboxes', 'checkbox' === $type( 'mb_tags' ) );
$check( 'single_image is an image, image_advanced a gallery with its maximum', 'image' === $type( 'mb_hero' ) && 'gallery' === $type( 'mb_photos' ) && 6 === $fields['mb_photos']['max'] );
$check( 'file_advanced for one file is a file', 'file' === $type( 'mb_brochure' ) && $editable( 'mb_brochure' ) );
$check( 'post, user and taxonomy_advanced point to entries, people and terms', 'post_object' === $type( 'mb_related' ) && array( 'post' ) === $fields['mb_related']['postTypes'] && 'user' === $type( 'mb_speakers' ) && 'taxonomy' === $type( 'mb_topics' ) && 'category' === $fields['mb_topics']['taxonomy'] );
$check( 'a date stored as Y-m-d is editable', 'date_picker' === $type( 'mb_date' ) && 'Y-m-d' === $fields['mb_date']['storageFormat'] && $editable( 'mb_date' ) );
$check( 'a timestamp, a datetime and a time stay read-only', ! $editable( 'mb_stamp' ) && ! $editable( 'mb_when' ) && ! $editable( 'mb_time' ) );
$check( 'cloned fields and maps stay read-only, with a reason', ! $editable( 'mb_lines' ) && str_contains( $fields['mb_lines']['notice'], 'repeated' ) && ! $editable( 'mb_map' ) );
$check( 'Meta Box keys are not shown again as loose meta', ! array_filter( $all, static fn( $field ) => 'meta' === $field['source'] && str_starts_with( $field['name'], 'mb_' ) ) );

$post_id  = wp_insert_post( array( 'post_title' => 'Meta Box check', 'post_type' => 'page', 'post_status' => 'draft' ) );
$image    = (int) get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) )[0];
$save     = static function ( string $name, mixed $sent ) use ( $values, $fields, $post_id ): mixed {
	$clean = $values->clean( $fields[ $name ], $sent );
	$values->write( $fields[ $name ], $post_id, $clean );
	return $values->read( $fields[ $name ], $post_id );
};
$check( 'text is saved and read back', 'Main hall' === $save( 'mb_venue', 'Main hall' ) );
$check( 'a number is saved as text, like Meta Box does', '120' === $save( 'mb_capacity', 120 ) && '120' === get_post_meta( $post_id, 'mb_capacity', true ) );
$check( 'a switch is saved as 1 and 0', true === $save( 'mb_on', true ) && false === $save( 'mb_on', false ) && '0' === get_post_meta( $post_id, 'mb_on', true ) );
$check( 'a multiple select is saved as rows, as Meta Box stores it', array( 'en', 'de' ) === $save( 'mb_multi', array( 'en', 'de' ) ) && array( 'en', 'de' ) === get_post_meta( $post_id, 'mb_multi', false ) );
$check( 'a choice that is not offered is refused', null === $values->clean( $fields['mb_kind'], 'party' ) );
$check( 'a date is saved in its storage format', '2026-12-24' === $save( 'mb_date', '2026-12-24' ) && null === $values->clean( $fields['mb_date'], '24-12-2026' ) );
$check( 'one file is saved as a list of one and read as one id', $image === $save( 'mb_brochure', $image ) && array( (string) $image ) === get_post_meta( $post_id, 'mb_brochure', false ) );
$check( 'a gallery is saved and read as ids', array( $image ) === $save( 'mb_photos', array( $image ) ) );
$check( 'emptying a multiple select removes its rows', null === $save( 'mb_multi', array() ) && array() === get_post_meta( $post_id, 'mb_multi', false ) );
wp_delete_post( $post_id, true );

$failed ? WP_CLI::error( "$failed failed" ) : WP_CLI::success( 'All passed' );
