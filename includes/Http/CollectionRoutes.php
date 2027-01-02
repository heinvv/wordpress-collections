<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use WP_REST_Request;
use CollectionsDashboard\Conditions;
use CollectionsDashboard\Entries;
use CollectionsDashboard\FieldDetector;

final class CollectionRoutes extends Routes {

	private const FEWEST_LETTERS_TO_SEARCH = 2;

	private const MOST_FOUND_IN_ONE_COLLECTION = 5;

	public function __construct(
		private FieldDetector $detector,
		private Entries $entries
	) {}

	public function register(): void {
		$this->route( 'GET', self::COLLECTION, array( $this, 'collection' ) );
		$this->route( 'GET', self::COLLECTION . '/entries', array( $this, 'list_entries' ) );
		$this->route( 'POST', self::COLLECTION . '/entries', array( $this, 'create_entry' ) );
		$this->route( 'GET', '/search', array( $this, 'search' ) );
	}

	public function search( WP_REST_Request $request ): array {
		$words = trim( sanitize_text_field( (string) ( $request['words'] ?? '' ) ) );
		if ( mb_strlen( $words ) < self::FEWEST_LETTERS_TO_SEARCH ) {
			return array( 'entries' => array() );
		}
		return array( 'entries' => $this->entries->find( $words, self::MOST_FOUND_IN_ONE_COLLECTION ) );
	}

	public function collection( WP_REST_Request $request ): array|WP_Error {
		$name = $request['collection'];
		if ( ! $this->has_collection( $name ) ) {
			return self::not_found();
		}
		$fields                = $this->detector->fields( $name );
		$form                  = array_values( array_filter( $fields, static fn( array $field ) => $field['inForm'] ) );
		$no_terms_outside_form = array_fill_keys( array_diff( array_column( wp_list_filter( $fields, array( 'source' => 'taxonomy' ) ), 'key' ), array_column( $form, 'key' ) ), array() );
		return array(
			'name'      => $name,
			'fields'    => Conditions::settle_fields( $form, $no_terms_outside_form ),
			'columns'   => array_values( array_filter( $fields, static fn( array $field ) => $field['inList'] ) ),
			'filters'   => $this->filterable_fields_with_choices( $fields ),
			'hasImages' => null !== $this->entries->image_field( $fields ),
		);
	}

	private function filterable_fields_with_choices( array $fields ): array {
		$filters = array();
		foreach ( $fields as $field ) {
			if ( ! $field['filterable'] || ! ( $field['inList'] || $field['inForm'] ) || 'wordpress' === $field['source'] ) {
				continue;
			}
			$choices = match ( $field['type'] ) {
				'terms' => self::term_choices( $field['taxonomy'] ),
				'true_false' => array(
					array(
						'value' => '1',
						'label' => __( 'Yes', 'collections-dashboard' ),
					),
					array(
						'value' => '0',
						'label' => __( 'No', 'collections-dashboard' ),
					),
				),
				default => $field['choices'] ?? array(),
			};
			if ( $choices ) {
				$filters[] = array(
					'id'      => $field['id'],
					'label'   => $field['label'],
					'choices' => $choices,
				);
			}
		}
		return $filters;
	}

	private static function term_choices( string $taxonomy ): array {
		$terms = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
				'number'     => 200,
			)
		);
		return is_wp_error( $terms ) ? array() : array_map(
			static fn( \WP_Term $term ) => array(
				'value' => (string) $term->term_id,
				'label' => wp_specialchars_decode( $term->name ),
			),
			$terms
		);
	}

	public function list_entries( WP_REST_Request $request ): array|WP_Error {
		return $this->has_collection( $request['collection'] )
			? $this->entries->list( $request['collection'], $request->get_query_params() )
			: self::not_found();
	}

	public function create_entry( WP_REST_Request $request ): array|WP_Error {
		return $this->has_collection( $request['collection'] )
			? $this->entries->create( $request['collection'], (array) ( $request->get_json_params()['values'] ?? array() ) )
			: self::not_found();
	}

	private function has_collection( string $collection ): bool {
		return in_array( $collection, $this->entries->enabled_post_types(), true );
	}
}
