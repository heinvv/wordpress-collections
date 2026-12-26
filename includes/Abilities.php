<?php

namespace CollectionsDashboard;

/**
 * Offers the plugin's content work as WordPress abilities (the Abilities API, WordPress 6.9+),
 * so AI assistants, MCP clients and other plugins can use it the way the app does.
 *
 * The same rules apply as in the app: only collections that are on, only people with access,
 * and nothing goes live by accident. Saving keeps a change aside; publishing is its own ability.
 */
final class Abilities {

	public const CATEGORY = 'collections';
	private const PREFIX  = 'collections-dashboard/';

	public function __construct(
		private FieldDetector $detector,
		private Entries $entries
	) {}

	public function register(): void {
		if ( ! function_exists( 'wp_register_ability' ) || ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		add_action( 'wp_abilities_api_categories_init', array( $this, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( $this, 'register_abilities' ) );
	}

	public function register_category(): void {
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Collections', 'collections-dashboard' ),
				'description' => __( 'Read and change the content of the site\'s collections, and publish the changes.', 'collections-dashboard' ),
			)
		);
	}

	public function register_abilities(): void {
		$item = array(
			'kind' => array(
				'type'        => 'string',
				'enum'        => array( 'entry', 'single' ),
				'default'     => 'entry',
				'description' => __( '"entry" for an entry of a collection, "single" for an options page.', 'collections-dashboard' ),
			),
			'id'   => array(
				'type'        => 'string',
				'description' => __( 'The entry id (a number), or the name of the options page.', 'collections-dashboard' ),
			),
		);
		$values = array(
			'type'                 => 'object',
			'description'          => __( 'New values by field id, as get-fields lists them. Fields left out keep their value.', 'collections-dashboard' ),
			'additionalProperties' => true,
		);

		$this->add(
			'list-collections',
			__( 'List collections', 'collections-dashboard' ),
			__( 'Lists the collections (post types) and options pages that can be managed, with the number of entries, and how many saved changes wait to be published.', 'collections-dashboard' ),
			null,
			array( $this, 'list_collections' ),
			true
		);
		$this->add(
			'get-fields',
			__( 'Get the fields of a collection', 'collections-dashboard' ),
			__( 'Describes the fields of a collection: id, label, type, whether it is required, its choices and whether it can be changed here. Use the field ids as keys when saving.', 'collections-dashboard' ),
			$this->object( array( 'collection' => array( 'type' => 'string' ) ), array( 'collection' ) ),
			array( $this, 'get_fields' ),
			true
		);
		$this->add(
			'list-entries',
			__( 'List entries', 'collections-dashboard' ),
			__( 'Lists the entries of a collection, 25 per page, newest change first. Can search, and filter on a state.', 'collections-dashboard' ),
			$this->object(
				array(
					'collection' => array( 'type' => 'string' ),
					'search'     => array( 'type' => 'string' ),
					'state'      => array(
						'type'        => 'string',
						'enum'        => array( '', 'visible', 'hidden', 'changed' ),
						'description' => __( 'visible: on the website; hidden: drafts; changed: with saved changes that are not published.', 'collections-dashboard' ),
					),
					'page'       => array(
						'type'    => 'integer',
						'minimum' => 1,
						'default' => 1,
					),
				),
				array( 'collection' )
			),
			array( $this, 'list_entries' ),
			true
		);
		$this->add(
			'get-entry',
			__( 'Get an entry', 'collections-dashboard' ),
			__( 'Reads one entry or options page: its fields and their values, including saved changes that are not published yet, and the names of linked images, entries, terms and people.', 'collections-dashboard' ),
			$this->object( $item, array( 'id' ) ),
			array( $this, 'get_entry' ),
			true
		);
		$this->add(
			'save-entry',
			__( 'Save changes to an entry', 'collections-dashboard' ),
			__( 'Saves new values for an entry or options page. The change is kept aside and is not on the website until it is published. Values are checked the same way as in the app; problems are returned per field.', 'collections-dashboard' ),
			$this->object( $item + array( 'values' => $values ), array( 'id', 'values' ) ),
			array( $this, 'save_entry' ),
			false,
			false,
			true
		);
		$this->add(
			'create-entry',
			__( 'Create an entry', 'collections-dashboard' ),
			__( 'Creates a new entry in a collection. It stays off the website until it is published.', 'collections-dashboard' ),
			$this->object(
				array(
					'collection' => array( 'type' => 'string' ),
					'values'     => $values,
				),
				array( 'collection', 'values' )
			),
			array( $this, 'create_entry' ),
			false,
			false,
			false
		);
		$this->add(
			'list-changes',
			__( 'List changes waiting to be published', 'collections-dashboard' ),
			__( 'Lists every saved change that is not on the website yet, with the old and the new value of each field.', 'collections-dashboard' ),
			null,
			array( $this, 'list_changes' ),
			true
		);
		$this->add(
			'publish-changes',
			__( 'Publish changes', 'collections-dashboard' ),
			__( 'Puts saved changes on the website. When a field was changed in WordPress in the meantime, nothing is published for that item and a conflict is returned, unless overwrite is true.', 'collections-dashboard' ),
			$this->object(
				array(
					'items'     => array(
						'type'  => 'array',
						'items' => $this->object( $item, array( 'id' ) ),
					),
					'overwrite' => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
				array( 'items' )
			),
			array( $this, 'publish_changes' ),
			false,
			true,
			true
		);
		$this->add(
			'discard-changes',
			__( 'Discard changes', 'collections-dashboard' ),
			__( 'Throws away the saved changes of an entry or options page. A new entry that was never published is removed.', 'collections-dashboard' ),
			$this->object( $item, array( 'id' ) ),
			array( $this, 'discard_changes' ),
			false,
			true,
			true
		);
	}

	private function object( array $properties, array $required ): array {
		return array(
			'type'                 => 'object',
			'properties'           => $properties,
			'required'             => $required,
			'additionalProperties' => false,
		);
	}

	private function add( string $name, string $label, string $description, ?array $input, callable $execute, bool $readonly, bool $destructive = false, bool $idempotent = true ): void {
		$arguments = array(
			'label'               => $label,
			'description'         => $description,
			'category'            => self::CATEGORY,
			'execute_callback'    => $execute,
			'permission_callback' => static fn() => current_user_can( Role::ACCESS ),
			'meta'                => array(
				'annotations'  => array(
					'readonly'    => $readonly,
					'destructive' => $destructive,
					'idempotent'  => $idempotent,
				),
				'show_in_rest' => true,
			),
		);
		if ( $input ) {
			$arguments['input_schema'] = $input;
		}
		/**
		 * Lets a site change or leave out one of the abilities, by returning null.
		 *
		 * @since 0.1.0
		 */
		$arguments = apply_filters( 'wpcollections_ability', $arguments, self::PREFIX . $name );
		if ( is_array( $arguments ) ) {
			wp_register_ability( self::PREFIX . $name, $arguments );
		}
	}

	private function has_collection( string $collection ): bool {
		return in_array( $collection, $this->entries->enabled_post_types(), true );
	}

	private static function not_found(): \WP_Error {
		return new \WP_Error( 'wpcollections_not_found', __( 'This no longer exists, or you have no access to it.', 'collections-dashboard' ), array( 'status' => 404 ) );
	}

	/** What an assistant needs to know about a field, without the app's display settings. */
	private static function describe_field( array $field ): array {
		$keys = array( 'id', 'label', 'type', 'instructions', 'required', 'multiple', 'choices', 'taxonomy', 'postTypes', 'min', 'max', 'prepend', 'append', 'subFields', 'layouts', 'conditions', 'notice' );
		$out  = array_intersect_key( $field, array_flip( $keys ) );
		$out['editable'] = (bool) $field['supported'];
		return array_filter( $out, static fn( $value ) => is_bool( $value ) || ( null !== $value && '' !== $value && array() !== $value ) );
	}

	public function list_collections(): array {
		return array(
			'collections' => array_map( static fn( array $collection ) => array_intersect_key( $collection, array_flip( array( 'name', 'label', 'singular', 'count' ) ) ), $this->detector->collections() ),
			'singles'     => array_map( static fn( array $single ) => array_intersect_key( $single, array_flip( array( 'name', 'label' ) ) ), $this->detector->singles() ),
			'waiting'     => $this->entries->waiting_count(),
		);
	}

	public function get_fields( array $input ): array|\WP_Error {
		$collection = (string) $input['collection'];
		if ( ! $this->has_collection( $collection ) ) {
			return self::not_found();
		}
		$fields = array_filter( $this->detector->fields( $collection ), static fn( array $field ) => $field['inForm'] );
		return array( 'fields' => array_values( array_map( array( self::class, 'describe_field' ), $fields ) ) );
	}

	public function list_entries( array $input ): array|\WP_Error {
		$collection = (string) $input['collection'];
		if ( ! $this->has_collection( $collection ) ) {
			return self::not_found();
		}
		$list = $this->entries->list(
			$collection,
			array(
				'search' => (string) ( $input['search'] ?? '' ),
				'state'  => (string) ( $input['state'] ?? '' ),
				'page'   => (int) ( $input['page'] ?? 1 ),
			)
		);
		$list['entries'] = array_map( static fn( array $entry ) => array_diff_key( $entry, array( 'image' => 1 ) ), $list['entries'] );
		return $list;
	}

	public function get_entry( array $input ): array|\WP_Error {
		$kind = (string) ( $input['kind'] ?? 'entry' );
		$id   = (string) $input['id'];
		if ( ! $this->entries->is_available( $kind, $id ) ) {
			return self::not_found();
		}
		$detail           = $this->entries->detail( $kind, $id );
		$detail['fields'] = array_map( array( self::class, 'describe_field' ), $detail['fields'] );
		unset( $detail['history'] );
		return $detail;
	}

	public function save_entry( array $input ): array|\WP_Error {
		$kind = (string) ( $input['kind'] ?? 'entry' );
		$id   = (string) $input['id'];
		if ( ! $this->entries->is_available( $kind, $id ) ) {
			return self::not_found();
		}
		$result = $this->entries->save( $kind, $id, (array) $input['values'] );
		return is_wp_error( $result ) ? $result : $this->get_entry( $input );
	}

	public function create_entry( array $input ): array|\WP_Error {
		$collection = (string) $input['collection'];
		if ( ! $this->has_collection( $collection ) ) {
			return self::not_found();
		}
		$result = $this->entries->create( $collection, (array) $input['values'] );
		return is_wp_error( $result ) ? $result : $this->get_entry( array( 'id' => (string) $result['id'] ) );
	}

	public function list_changes(): array {
		return array( 'changes' => $this->entries->review() );
	}

	public function publish_changes( array $input ): array {
		$results = array();
		foreach ( (array) $input['items'] as $item ) {
			$kind = (string) ( $item['kind'] ?? 'entry' );
			$id   = (string) ( $item['id'] ?? '' );
			$results[] = array(
				'kind' => $kind,
				'id'   => $id,
			) + ( $this->entries->is_available( $kind, $id )
				? $this->entries->publish( $kind, $id, ! empty( $input['overwrite'] ) )
				: array( 'status' => 'not_found' ) );
		}
		return array( 'results' => $results );
	}

	public function discard_changes( array $input ): array|\WP_Error {
		$kind = (string) ( $input['kind'] ?? 'entry' );
		$id   = (string) $input['id'];
		if ( ! $this->entries->is_available( $kind, $id ) ) {
			return self::not_found();
		}
		$result = $this->entries->discard( $kind, $id );
		return is_wp_error( $result ) ? $result : array( 'done' => true );
	}
}
