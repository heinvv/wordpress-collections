<?php

namespace WordPressCollections\Http;

use WP_Error;
use WP_REST_Request;
use WordPressCollections\Entries;
use WordPressCollections\FieldDetector;
use WordPressCollections\FieldValues;

/** Options for a field that points to entries, terms or people. */
final class ChoiceRoutes extends Routes {

	public function __construct(
		private FieldDetector $detector,
		private Entries $entries
	) {}

	public function register(): void {
		$this->route( 'GET', '/choices', array( $this, 'choices' ) );
	}

	public function choices( WP_REST_Request $request ): array|WP_Error {
		$field  = $this->find_field( (string) $request['field'] );
		$search = sanitize_text_field( (string) ( $request['search'] ?? '' ) );
		return match ( $field['type'] ?? null ) {
			'terms', 'taxonomy' => self::terms( $field, $search ),
			'user' => self::people( $field, $search ),
			'post_object', 'relationship', 'page_link' => self::posts( $field, $search ),
			default => self::not_found(),
		};
	}

	private static function terms( array $field, string $search ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => $field['taxonomy'],
				'hide_empty' => false,
				'search'     => $search,
				'number'     => 100,
			)
		);
		return is_wp_error( $terms ) ? array() : array_map(
			static fn( \WP_Term $term ) => array(
				'id'    => $term->term_id,
				'label' => wp_specialchars_decode( $term->name ),
				'hint'  => $term->parent ? wp_specialchars_decode( get_term( $term->parent )->name ) : '',
			),
			$terms
		);
	}

	private static function people( array $field, string $search ): array {
		$users = get_users(
			array(
				'search'         => '*' . $search . '*',
				'search_columns' => array( 'display_name' ),
				'role__in'       => $field['roles'] ?? array(),
				'number'         => 30,
				'orderby'        => 'display_name',
			)
		);
		return array_map(
			static fn( \WP_User $user ) => array(
				'id'    => $user->ID,
				'label' => $user->display_name,
				'hint'  => '',
			),
			$users
		);
	}

	private static function posts( array $field, string $search ): array {
		$posts = get_posts(
			array(
				'post_type'        => $field['postTypes'],
				'post_status'      => array( 'publish', 'private', 'draft', 'future' ),
				's'                => $search,
				'numberposts'      => 30,
				'orderby'          => '' === $search ? 'title' : 'relevance',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		);
		return array_map(
			static fn( \WP_Post $post ) => array(
				'id'    => $post->ID,
				'label' => FieldValues::post_label( $post->ID ),
				'hint'  => get_post_type_object( $post->post_type )->labels->singular_name,
			),
			$posts
		);
	}

	/** Finds a field, also inside groups and rows, but only among fields that are in a form. */
	private function find_field( string $key ): ?array {
		$sets = array(
			...array_map( fn( string $post_type ) => $this->detector->fields( $post_type ), $this->entries->enabled_post_types() ),
			...array_map( fn( array $single ) => $this->detector->single_fields( $single['name'] ), $this->detector->singles() ),
		);
		foreach ( $sets as $fields ) {
			$found = self::find_in( array_filter( $fields, static fn( array $field ) => $field['inForm'] ), $key );
			if ( $found ) {
				return $found;
			}
		}
		return null;
	}

	private static function find_in( array $fields, string $key ): ?array {
		foreach ( $fields as $field ) {
			if ( $field['key'] === $key ) {
				return $field;
			}
			$inner = array_merge( $field['subFields'] ?? array(), ...array_column( $field['layouts'] ?? array(), 'subFields' ) );
			$found = self::find_in( $inner, $key );
			if ( $found ) {
				return $found;
			}
		}
		return null;
	}
}
