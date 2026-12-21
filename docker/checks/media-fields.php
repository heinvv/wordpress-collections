<?php
/**
 * Checks which files image, gallery and file fields accept.
 * Run: npm run wp -- eval-file wp-content/plugins/collections-dashboard/docker/checks/media-fields.php
 */

require_once ABSPATH . 'wp-admin/includes/image.php';

$values = new CollectionsDashboard\FieldValues();
$failed = 0;
$check  = static function ( string $what, bool $passed ) use ( &$failed ): void {
	$failed += $passed ? 0 : 1;
	WP_CLI::line( ( $passed ? 'ok    ' : 'FAIL  ' ) . $what );
};
$attach = static function ( string $name, string $bytes ): int {
	$upload = wp_upload_bits( $name, null, $bytes );
	$id     = wp_insert_attachment( array( 'post_mime_type' => wp_check_filetype( $name )['type'], 'post_title' => $name ), $upload['file'] );
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	return $id;
};

$png  = $attach( 'check.png', base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC' ) );
$pdf  = $attach( 'check.pdf', "%PDF-1.4\n%%EOF\n" );
$post = wp_insert_post( array( 'post_title' => 'Not media', 'post_status' => 'draft' ) );

$image   = array( 'type' => 'image', 'label' => 'Photo', 'supported' => true );
$gallery = array( 'type' => 'gallery', 'label' => 'Photos', 'supported' => true, 'multiple' => true );
$file    = array( 'type' => 'file', 'label' => 'Brochure', 'supported' => true );
$only    = array( 'type' => 'file', 'label' => 'Brochure', 'supported' => true, 'mimeTypes' => 'pdf, .docx' );

$check( 'image field takes an image', $png === $values->clean( $image, $png ) );
$check( 'image field refuses a PDF', null === $values->clean( $image, $pdf ) );
$check( 'image field refuses a post', null === $values->clean( $image, $post ) );
$check( 'image field keeps a PDF that is already there', $pdf === $values->clean( $image, $pdf, $pdf ) );
$check( 'refusing says so', null !== $values->rejection( $image, $pdf, $values->clean( $image, $pdf ) ) );
$check( 'gallery drops the PDF and keeps the image', array( $png ) === $values->clean( $gallery, array( $png, $pdf ) ) );
$check( 'file field takes any file', $pdf === $values->clean( $file, $pdf ) && $png === $values->clean( $file, $png ) );
$check( 'allowed file types are respected', $pdf === $values->clean( $only, $pdf ) && null === $values->clean( $only, $png ) );

wp_delete_attachment( $png, true );
wp_delete_attachment( $pdf, true );
wp_delete_post( $post, true );

$failed ? WP_CLI::error( "$failed failed" ) : WP_CLI::success( 'All passed' );
