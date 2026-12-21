<?php
/**
 * Plugin Name: Fixture: Meta Box fields
 * Description: A meta box on pages with one field of each common Meta Box type, to test how Collections Dashboard picks them up. Only for the Docker dev site, and only when Meta Box is active.
 */

add_filter(
	'rwmb_meta_boxes',
	static function ( array $meta_boxes ): array {
		$meta_boxes[] = array(
			'id'         => 'event_details',
			'title'      => 'Event details',
			'post_types' => array( 'page' ),
			'fields'     => array(
				array( 'type' => 'heading', 'name' => 'About the event' ),
				array( 'id' => 'mb_venue', 'name' => 'Venue', 'type' => 'text', 'required' => true, 'desc' => 'Where it takes place.' ),
				array( 'id' => 'mb_capacity', 'name' => 'Capacity', 'type' => 'number', 'min' => 0, 'max' => 500, 'step' => 1 ),
				array( 'id' => 'mb_website', 'name' => 'Website', 'type' => 'url' ),
				array( 'id' => 'mb_contact', 'name' => 'Contact', 'type' => 'email' ),
				array( 'id' => 'mb_notes', 'name' => 'Notes', 'type' => 'textarea' ),
				array( 'id' => 'mb_body', 'name' => 'Programme', 'type' => 'wysiwyg' ),
				array( 'id' => 'mb_colour', 'name' => 'Colour', 'type' => 'color' ),
				array( 'id' => 'mb_date', 'name' => 'Date', 'type' => 'date' ),
				array( 'id' => 'mb_stamp', 'name' => 'Date as timestamp', 'type' => 'date', 'timestamp' => true ),
				array( 'id' => 'mb_when', 'name' => 'Starts', 'type' => 'datetime' ),
				array( 'id' => 'mb_time', 'name' => 'Doors open', 'type' => 'time' ),
				array( 'id' => 'mb_is_free', 'name' => 'Free entry', 'type' => 'checkbox' ),
				array( 'id' => 'mb_on', 'name' => 'On sale', 'type' => 'switch' ),
				array( 'id' => 'mb_kind', 'name' => 'Kind', 'type' => 'select', 'options' => array( 'talk' => 'Talk', 'workshop' => 'Workshop' ), 'placeholder' => 'Choose a kind' ),
				array( 'id' => 'mb_multi', 'name' => 'Languages', 'type' => 'select_advanced', 'multiple' => true, 'options' => array( 'en' => 'English', 'nl' => 'Dutch', 'de' => 'German' ) ),
				array( 'id' => 'mb_tags', 'name' => 'Audience', 'type' => 'checkbox_list', 'options' => array( 'kids' => 'Kids', 'adults' => 'Adults' ) ),
				array( 'id' => 'mb_size', 'name' => 'Size', 'type' => 'radio', 'options' => array( 's' => 'Small', 'l' => 'Large' ) ),
				array( 'id' => 'mb_hero', 'name' => 'Hero image', 'type' => 'single_image' ),
				array( 'id' => 'mb_photos', 'name' => 'Photos', 'type' => 'image_advanced', 'max_file_uploads' => 6 ),
				array( 'id' => 'mb_brochure', 'name' => 'Brochure', 'type' => 'file_advanced', 'max_file_uploads' => 1 ),
				array( 'id' => 'mb_related', 'name' => 'Related post', 'type' => 'post', 'post_type' => array( 'post' ) ),
				array( 'id' => 'mb_speakers', 'name' => 'Speakers', 'type' => 'user', 'multiple' => true ),
				array( 'id' => 'mb_topics', 'name' => 'Topics', 'type' => 'taxonomy_advanced', 'taxonomy' => 'category', 'multiple' => true ),
				array( 'id' => 'mb_lines', 'name' => 'Lines', 'type' => 'text', 'clone' => true ),
				array( 'id' => 'mb_map', 'name' => 'Map', 'type' => 'map' ),
			),
		);
		return $meta_boxes;
	}
);
