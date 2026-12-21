<?php
/**
 * Checks how Pods fields (docker/mu-plugins/fixture-pods.php) are picked up, read and saved.
 * Needs the Pods plugin: npm run wp -- plugin install pods --activate
 * Run: npm run wp -- eval-file wp-content/plugins/collections-dashboard/docker/checks/pods.php
 */

if ( ! function_exists( 'pods' ) ) {
	WP_CLI::error( 'Pods is not active.' );
}
wp_set_current_user( 1 );

$detector = new CollectionsDashboard\FieldDetector( new CollectionsDashboard\Settings() );
$values   = new CollectionsDashboard\FieldValues();
$all      = $detector->fields( 'post' );
$fields   = array_column( array_filter( $all, static fn( $field ) => 'pods' === $field['source'] ), null, 'name' );
$failed   = 0;
$check    = static function ( string $what, bool $passed ) use ( &$failed ): void {
	$failed += $passed ? 0 : 1;
	WP_CLI::line( ( $passed ? 'ok    ' : 'FAIL  ' ) . $what );
};
$type     = static fn( string $name ): string => $fields[ $name ]['type'] ?? '(missing)';
$editable = static fn( string $name ): bool => (bool) ( $fields[ $name ]['supported'] ?? false );

$check( 'fields come in the order of the group, headings left out', 'pd_reviewer' === array_key_first( $fields ) );
$check( 'the group label is the group', 'Review' === $fields['pd_reviewer']['group'] );
$check( 'required and description are passed on', $fields['pd_reviewer']['required'] && 'Who wrote it.' === $fields['pd_reviewer']['instructions'] );
$check( 'number and currency are numbers, with their limits and decimals', 'number' === $type( 'pd_score' ) && 10 === (int) $fields['pd_score']['max'] && 'number' === $type( 'pd_price' ) && 0.01 === $fields['pd_price']['step'] );
$check( 'website, phone, paragraph and code map to url, text and text areas', 'url' === $type( 'pd_site' ) && 'text' === $type( 'pd_phone' ) && 'textarea' === $type( 'pd_summary' ) && 'textarea' === $type( 'pd_code' ) );
$check( 'date, date and time, and time are editable', 'date_picker' === $type( 'pd_date' ) && 'date_time_picker' === $type( 'pd_when' ) && 'time_picker' === $type( 'pd_time' ) && $editable( 'pd_date' ) && $editable( 'pd_when' ) && $editable( 'pd_time' ) );
$check( 'boolean is a switch, color a colour picker', 'true_false' === $type( 'pd_ok' ) && 'color_picker' === $type( 'pd_colour' ) );
$check( 'a simple list is a select with its choices', 'select' === $type( 'pd_grade' ) && array( 'a', 'b', 'c' ) === array_column( $fields['pd_grade']['choices'], 'value' ) && 'Good' === $fields['pd_grade']['choices'][1]['label'] );
$check( 'a multiple simple list shown as checkboxes is checkboxes', 'checkbox' === $type( 'pd_tags' ) && $fields['pd_tags']['multiple'] );
$check( 'relationships point to entries, people and terms', 'post_object' === $type( 'pd_page' ) && array( 'page' ) === $fields['pd_page']['postTypes'] && ! $fields['pd_page']['multiple'] && 'user' === $type( 'pd_authors' ) && $fields['pd_authors']['multiple'] && 'taxonomy' === $type( 'pd_terms' ) && 'category' === $fields['pd_terms']['taxonomy'] );
$check( 'one image is an image, several a gallery with its limit, any file a file', 'image' === $type( 'pd_photo' ) && 'gallery' === $type( 'pd_photos' ) && 5 === $fields['pd_photos']['max'] && 'file' === $type( 'pd_pdf' ) && ! $fields['pd_pdf']['multiple'] );
$check( 'a repeatable field stays read-only, with a reason', ! $editable( 'pd_lines' ) && str_contains( $fields['pd_lines']['notice'], 'repeated' ) );
$check( 'Pods keys are not shown again as loose meta', ! array_filter( $all, static fn( $field ) => 'meta' === $field['source'] && str_starts_with( ltrim( $field['name'], '_' ), 'pods_' ) || 'meta' === $field['source'] && str_starts_with( $field['name'], 'pd_' ) ) );

$post_id = wp_insert_post( array( 'post_title' => 'Pods check', 'post_status' => 'draft' ) );
$images  = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 2, 'fields' => 'ids' ) );
$page    = (int) get_posts( array( 'post_type' => 'page', 'numberposts' => 1, 'fields' => 'ids' ) )[0];
$save    = static function ( string $name, mixed $sent ) use ( $values, $fields, $post_id ): mixed {
	$clean = $values->clean( $fields[ $name ], $sent );
	$values->write( $fields[ $name ], $post_id, $clean );
	return $values->read( $fields[ $name ], $post_id );
};
$check( 'text is saved and read back', 'Ann' === $save( 'pd_reviewer', 'Ann' ) );
$check( 'a number is saved', '7' === (string) $save( 'pd_score', 7 ) );
$check( 'a switch is saved as 1 and 0', true === $save( 'pd_ok', true ) && false === $save( 'pd_ok', false ) );
$check( 'dates and times are saved in Pods\' format', '2026-12-24' === $save( 'pd_date', '2026-12-24' ) && '2026-12-24 10:00:00' === $save( 'pd_when', '2026-12-24 10:00:00' ) && '10:30:00' === $save( 'pd_time', '10:30:00' ) );
$check( 'a choice that is not offered is refused', null === $values->clean( $fields['pd_grade'], 'z' ) && 'b' === $save( 'pd_grade', 'b' ) );
$check( 'checkboxes are saved as a list', array( 'kids', 'pets' ) === $save( 'pd_tags', array( 'kids', 'pets' ) ) );
$check( 'a related page is saved and read as its id', $page === $save( 'pd_page', $page ) );
$check( 'people are saved as a list of ids', array( 1 ) === $save( 'pd_authors', array( 1 ) ) );
$check( 'an image and a gallery are saved as ids', (int) $images[0] === $save( 'pd_photo', (int) $images[0] ) && array_map( 'intval', $images ) === $save( 'pd_photos', array_map( 'intval', $images ) ) );
$check( 'emptying a list, a relation and an image works', null === $save( 'pd_tags', array() ) && null === $save( 'pd_page', null ) && null === $save( 'pd_photo', null ) );
wp_delete_post( $post_id, true );

$failed ? WP_CLI::error( "$failed failed" ) : WP_CLI::success( 'All passed' );
