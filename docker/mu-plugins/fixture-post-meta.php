<?php
/**
 * Plugin Name: Fixture: registered post meta
 * Description: Registers post meta the way themes and plugins do, to test how Collections Dashboard picks it up. Only for the Docker dev site.
 */

add_action(
	'init',
	static function (): void {
		$can_edit = static fn( $allowed, $meta_key, $post_id ) => current_user_can( 'edit_post', $post_id );

		register_post_meta(
			'post',
			'subtitle',
			array(
				'type'         => 'string',
				'single'       => true,
				'label'        => 'Subtitle',
				'description'  => 'Shown under the title on the website.',
				'show_in_rest' => true,
			)
		);
		register_post_meta(
			'post',
			'reading_minutes',
			array(
				'type'         => 'integer',
				'single'       => true,
				'default'      => 5,
				'show_in_rest' => true,
			)
		);
		register_post_meta(
			'post',
			'is_sponsored',
			array(
				'type'         => 'boolean',
				'single'       => true,
				'show_in_rest' => true,
			)
		);
		register_post_meta(
			'post',
			'mood',
			array(
				'type'         => 'string',
				'single'       => true,
				'description'  => 'Sets the colour of the article header.',
				'default'      => 'calm',
				'show_in_rest' => array(
					'schema' => array(
						'type' => 'string',
						'enum' => array( 'calm', 'bold', 'playful' ),
					),
				),
			)
		);
		register_post_meta(
			'post',
			'_editor_note',
			array(
				'type'          => 'string',
				'single'        => true,
				'label'         => 'Note for editors',
				'show_in_rest'  => true,
				'auth_callback' => $can_edit,
			)
		);
		register_post_meta(
			'post',
			'related_ids',
			array(
				'type'         => 'array',
				'single'       => true,
				'show_in_rest' => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'integer' ),
					),
				),
			)
		);
		register_post_meta(
			'post',
			'keywords',
			array(
				'type'         => 'string',
				'single'       => false,
				'show_in_rest' => true,
			)
		);
	}
);

// Tells Collections which entries the ids in related_ids are.
add_filter( 'wpcollections_meta_relation', static fn( array $post_types, string $meta_key ) => 'related_ids' === $meta_key ? array( 'post' ) : $post_types, 10, 2 );
