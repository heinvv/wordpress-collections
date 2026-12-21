<?php
/**
 * Plugin Name: Fixture: Pods fields
 * Description: Extends posts with a Pods field group holding one field of each common Pods type, to test how WordPress Collections picks them up. Only for the Docker dev site, and only when Pods is active.
 */

add_action(
	'init',
	static function (): void {
		if ( ! function_exists( 'pods_register_type' ) ) {
			return;
		}
		pods_register_type( 'post_type', 'post', array( 'label' => 'Posts', 'storage' => 'meta' ) );
		pods_register_group(
			array( 'name' => 'review', 'label' => 'Review' ),
			'post',
			array(
				array( 'name' => 'pd_heading', 'label' => 'About the review', 'type' => 'heading' ),
				array( 'name' => 'pd_reviewer', 'label' => 'Reviewer', 'type' => 'text', 'required' => 1, 'description' => 'Who wrote it.' ),
				array( 'name' => 'pd_score', 'label' => 'Score', 'type' => 'number', 'number_min' => 0, 'number_max' => 10, 'number_decimals' => 0 ),
				array( 'name' => 'pd_price', 'label' => 'Price', 'type' => 'currency', 'currency_decimals' => 2 ),
				array( 'name' => 'pd_site', 'label' => 'Website', 'type' => 'website' ),
				array( 'name' => 'pd_phone', 'label' => 'Phone', 'type' => 'phone' ),
				array( 'name' => 'pd_mail', 'label' => 'Email', 'type' => 'email' ),
				array( 'name' => 'pd_summary', 'label' => 'Summary', 'type' => 'paragraph' ),
				array( 'name' => 'pd_body', 'label' => 'Full review', 'type' => 'wysiwyg' ),
				array( 'name' => 'pd_code', 'label' => 'Embed code', 'type' => 'code' ),
				array( 'name' => 'pd_date', 'label' => 'Reviewed on', 'type' => 'date' ),
				array( 'name' => 'pd_when', 'label' => 'Published at', 'type' => 'datetime' ),
				array( 'name' => 'pd_time', 'label' => 'Time', 'type' => 'time' ),
				array( 'name' => 'pd_ok', 'label' => 'Recommended', 'type' => 'boolean' ),
				array( 'name' => 'pd_colour', 'label' => 'Colour', 'type' => 'color' ),
				array( 'name' => 'pd_grade', 'label' => 'Grade', 'type' => 'pick', 'pick_object' => 'custom-simple', 'pick_custom' => "a|Great\nb|Good\nc|Poor", 'pick_format_type' => 'single', 'pick_format_single' => 'dropdown' ),
				array( 'name' => 'pd_tags', 'label' => 'Good for', 'type' => 'pick', 'pick_object' => 'custom-simple', 'pick_custom' => "kids|Kids\nadults|Adults\npets|Pets", 'pick_format_type' => 'multi', 'pick_format_multi' => 'checkbox' ),
				array( 'name' => 'pd_page', 'label' => 'Related page', 'type' => 'pick', 'pick_object' => 'post_type', 'pick_val' => 'page', 'pick_format_type' => 'single' ),
				array( 'name' => 'pd_authors', 'label' => 'Co-authors', 'type' => 'pick', 'pick_object' => 'user', 'pick_format_type' => 'multi' ),
				array( 'name' => 'pd_terms', 'label' => 'Topics', 'type' => 'pick', 'pick_object' => 'taxonomy', 'pick_val' => 'category', 'pick_format_type' => 'multi' ),
				array( 'name' => 'pd_photo', 'label' => 'Photo', 'type' => 'file', 'file_format_type' => 'single', 'file_type' => 'images' ),
				array( 'name' => 'pd_photos', 'label' => 'Photos', 'type' => 'file', 'file_format_type' => 'multi', 'file_type' => 'images', 'file_limit' => 5 ),
				array( 'name' => 'pd_pdf', 'label' => 'Document', 'type' => 'file', 'file_format_type' => 'single', 'file_type' => 'any' ),
				array( 'name' => 'pd_video', 'label' => 'Video', 'type' => 'oembed' ),
				array( 'name' => 'pd_slug', 'label' => 'Short name', 'type' => 'slug' ),
				array( 'name' => 'pd_lines', 'label' => 'Lines', 'type' => 'text', 'repeatable' => 1 ),
			)
		);
	},
	20
);
