<?php
/**
 * Sample content for the local site, run by setup.sh: a "Field test" entry with a value in
 * most fields, so its page on the website (see mu-plugins/fixture-frontend.php) shows something
 * from the start. Does nothing when a Field test entry already exists.
 */

if ( ! function_exists( 'update_field' ) || get_posts( array( 'post_type' => 'field_test', 'post_status' => 'any', 'numberposts' => 1 ) ) ) {
	return;
}

require_once ABSPATH . 'wp-admin/includes/image.php';

// A small image to point image fields at.
$canvas = imagecreatetruecolor( 640, 400 );
imagefill( $canvas, 0, 0, imagecolorallocate( $canvas, 46, 94, 170 ) );
imagefilledellipse( $canvas, 470, 140, 220, 220, imagecolorallocate( $canvas, 240, 190, 60 ) );
ob_start();
imagepng( $canvas );
$upload = wp_upload_bits( 'sample-photo.png', null, (string) ob_get_clean() );
$image  = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Sample photo' ), $upload['file'] );
wp_update_attachment_metadata( $image, wp_generate_attachment_metadata( $image, $upload['file'] ) );
update_post_meta( $image, '_wp_attachment_image_alt', 'A yellow sun over a blue sky' );

$post  = (int) ( get_posts( array( 'post_type' => 'post', 'numberposts' => 1, 'fields' => 'ids' ) )[0] ?? 0 );
$entry = wp_insert_post(
	array(
		'post_title'  => 'Every field',
		'post_name'   => 'every-field',
		'post_type'   => 'field_test',
		'post_status' => 'publish',
	)
);

$values = array(
	'text'             => 'Hello from Collections',
	'textarea'         => "Two lines\nof text",
	'number'           => 7,
	'range'            => 40,
	'email'            => 'someone@example.com',
	'url'              => 'https://wordpress.org',
	'image'            => $image,
	'wysiwyg'          => '<p>Some <strong>rich</strong> text.</p>',
	'select'           => 'green',
	'select_multiple'  => array( 'red', 'blue' ),
	'checkbox'         => array( 'red' ),
	'radio'            => 'blue',
	'button_group'     => 'green',
	'true_false'       => 1,
	'link'             => array( 'title' => 'WordPress', 'url' => 'https://wordpress.org', 'target' => '_blank' ),
	'post_object'      => $post,
	'date_picker'      => gmdate( 'Ymd' ),
	'date_time_picker' => gmdate( 'Y-m-d H:i:s' ),
	'time_picker'      => '09:30:00',
	'color_picker'     => '#2e5eaa',
	'group'            => array( 'group_text' => 'Inside the group', 'group_true_false' => 0 ),
);
foreach ( $values as $name => $value ) {
	update_field( 'field_ft_' . $name, $value, $entry );
}

WP_CLI::line( 'Sample entry: ' . get_permalink( $entry ) );
