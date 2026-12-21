<?php

namespace WordPressCollections;

/**
 * Lists, opens, saves and publishes entries ("entry": a post) and options pages ("single").
 */
final class Entries {

	public const STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future' );
	private const PER_PAGE = 25;

	public function __construct(
		private Settings $settings,
		private FieldDetector $detector,
		private FieldValues $values,
		private StagedChanges $staged_changes,
		private Permissions $permissions
	) {}

	/** @return string[] */
	public function enabled_post_types(): array {
		return array_column( $this->detector->collections(), 'name' );
	}

	/** Whether the entry exists here and the current person may at least look at it. */
	public function is_available( string $kind, string $id ): bool {
		if ( 'single' === $kind ) {
			return null !== $this->detector->single( $id ) && $this->permissions->can( 'read', $kind, $id );
		}
		$post = get_post( (int) $id );
		return $post && in_array( $post->post_type, $this->enabled_post_types(), true ) && in_array( $post->post_status, self::STATUSES, true )
			&& $this->permissions->can( 'read', $kind, $id );
	}

	private function storage_id( string $kind, string $id ): int|string {
		return 'single' === $kind ? $this->detector->single( $id )['postId'] : (int) $id;
	}

	/** The fields someone may see and change, with the reason when a field is read-only. */
	private function form_fields( string $kind, string $id ): array {
		$object_id = $this->storage_id( $kind, $id );
		$fields    = 'single' === $kind ? $this->detector->single_fields( $id ) : $this->detector->fields( get_post_type( $object_id ), $object_id );
		$fields    = array_values( array_filter( $fields, static fn( array $field ) => $field['inForm'] ) );
		foreach ( $fields as &$field ) {
			$field['notice'] = $field['supported'] ? $this->read_only_reason( $field, $object_id ) : ( $field['notice'] ?? __( 'This kind of field can only be changed in WordPress.', 'wordpress-collections' ) );
			if ( $field['notice'] ) {
				$field['supported'] = false;
			}
		}
		return $fields;
	}

	private function read_only_reason( array $field, int|string $object_id ): string {
		/** Lets a plugin make a field read-only for one entry. Return the reason, or '' to leave it editable. */
		return (string) apply_filters( 'wpcollections_read_only_reason', $this->own_read_only_reason( $field, $object_id ), $field, $object_id );
	}

	private function own_read_only_reason( array $field, int|string $object_id ): string {
		if ( 'core:post_content' === $field['id'] ) {
			if ( 'builder' === get_post_meta( (int) $object_id, '_elementor_edit_mode', true ) ) {
				return __( 'This page is designed in Elementor. Its content can only be changed there.', 'wordpress-collections' );
			}
			if ( has_blocks( (int) $object_id ) ) {
				return __( 'This content is made with blocks. It can only be changed in WordPress.', 'wordpress-collections' );
			}
		}
		if ( 'flexible_content' === $field['type'] ) {
			$layout_meta = get_metadata( 'post', (int) $object_id, '_' . $field['name'] . '_layout_meta', true );
			if ( is_string( $object_id ) ) {
				$layout_meta = get_option( '_' . $object_id . '_' . $field['name'] . '_layout_meta' );
			}
			if ( is_array( $layout_meta ) && array_filter( $layout_meta ) ) {
				return __( 'Some sections here are switched off or renamed. They can only be changed in WordPress.', 'wordpress-collections' );
			}
		}
		if ( in_array( $field['type'], array( 'wysiwyg', 'textarea' ), true ) && ! current_user_can( 'unfiltered_html' ) ) {
			$value = $this->values->read( $field, $object_id );
			if ( is_string( $value ) && preg_match( '/<(iframe|script|style|form|input|object|embed|svg)\b/i', $value ) ) {
				return __( 'This text contains embedded code, such as a video or a form. An administrator can change it.', 'wordpress-collections' );
			}
		}
		return '';
	}

	public function list( string $post_type, array $request ): array {
		$fields  = $this->detector->fields( $post_type );
		$by_id   = array_column( $fields, null, 'id' );
		$page    = max( 1, (int) ( $request['page'] ?? 1 ) );
		$arguments = array(
			'post_type'        => $post_type,
			'post_status'      => self::STATUSES,
			'posts_per_page'   => self::PER_PAGE,
			'paged'            => $page,
			's'                => sanitize_text_field( $request['search'] ?? '' ),
			'meta_query'       => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
			'tax_query'        => array(), // phpcs:ignore WordPress.DB.SlowDBQuery
			'suppress_filters' => false,
		);

		$state = $request['state'] ?? '';
		if ( 'visible' === $state ) {
			$arguments['post_status'] = array( 'publish', 'private', 'future' );
		} elseif ( 'hidden' === $state ) {
			$arguments['post_status'] = array( 'draft', 'pending' );
		} elseif ( 'changed' === $state ) {
			$arguments['meta_query'][] = array(
				'key'     => '_wpcollections_staged',
				'compare' => 'EXISTS',
			);
		}

		foreach ( (array) ( $request['filter'] ?? array() ) as $field_id => $value ) {
			$field = $by_id[ $field_id ] ?? null;
			if ( ! $field || ! $field['filterable'] || ! ( $field['inList'] || $field['inForm'] ) || ! is_scalar( $value ) || '' === $value ) {
				continue;
			}
			if ( 'terms' === $field['type'] ) {
				$arguments['tax_query'][] = array(
					'taxonomy' => $field['taxonomy'],
					'terms'    => array( (int) $value ),
				);
			} elseif ( 'true_false' === $field['type'] && '0' === (string) $value ) {
				$arguments['meta_query'][] = array(
					'relation' => 'OR',
					array(
						'key'     => $field['name'],
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'     => $field['name'],
						'value'   => array( '0', '' ),
						'compare' => 'IN',
					),
				);
			} else {
				$arguments['meta_query'][] = array(
					'key'   => $field['name'],
					'value' => sanitize_text_field( (string) $value ),
				);
			}
		}

		$direction  = 'asc' === strtolower( (string) ( $request['direction'] ?? '' ) ) ? 'ASC' : 'DESC';
		$sort       = (string) ( $request['sort'] ?? 'modified' );
		$sort_field = $by_id[ $sort ] ?? null;
		if ( $sort_field && $sort_field['sortable'] && $sort_field['inList'] ) {
			$is_number                 = in_array( $sort_field['type'], array( 'number', 'range' ), true );
			$arguments['meta_query'][] = array(
				'relation'    => 'OR',
				'sort_value'  => array(
					'key'     => $sort_field['name'],
					'compare' => 'EXISTS',
					'type'    => $is_number ? 'DECIMAL(20,4)' : 'CHAR',
				),
				'sort_absent' => array(
					'key'     => $sort_field['name'],
					'compare' => 'NOT EXISTS',
				),
			);
			$arguments['orderby'] = array(
				'sort_value' => $direction,
				'title'      => 'ASC',
			);
		} elseif ( 'title' === $sort ) {
			$arguments['orderby'] = array( 'title' => $direction );
		} else {
			$arguments['orderby'] = array(
				'modified' => $direction,
				'ID'       => $direction,
			);
		}

		$by_last_change = static function ( array $clauses ) use ( $direction ): array {
			global $wpdb;
			$clauses['join']   .= $wpdb->prepare( " LEFT JOIN {$wpdb->postmeta} AS wpcollections_staged ON wpcollections_staged.post_id = {$wpdb->posts}.ID AND wpcollections_staged.meta_key = %s", StagedChanges::TIME_META );
			$clauses['orderby'] = "CASE WHEN wpcollections_staged.meta_value > {$wpdb->posts}.post_modified_gmt THEN wpcollections_staged.meta_value ELSE {$wpdb->posts}.post_modified_gmt END {$direction}, {$wpdb->posts}.ID {$direction}";
			return $clauses;
		};
		$others_statuses = $this->permissions->statuses_of_others( $post_type );
		$only_readable   = static function ( string $where ) use ( $others_statuses ): string {
			global $wpdb;
			$statuses = implode( ', ', array_map( static fn( string $status ) => $wpdb->prepare( '%s', $status ), (array) $others_statuses ) );
			return $where . $wpdb->prepare( " AND ( {$wpdb->posts}.post_status IN ( {$statuses} ) OR {$wpdb->posts}.post_author = %d )", get_current_user_id() );
		};
		if ( null !== $others_statuses ) {
			add_filter( 'posts_where', $only_readable );
		}
		$sorts_by_change = isset( $arguments['orderby']['modified'] );
		if ( $sorts_by_change ) {
			add_filter( 'posts_clauses', $by_last_change );
		}
		$query = new \WP_Query( $arguments );
		if ( $sorts_by_change ) {
			remove_filter( 'posts_clauses', $by_last_change );
		}
		remove_filter( 'posts_where', $only_readable );
		$columns     = array_values( array_filter( $fields, static fn( array $field ) => $field['inList'] ) );
		$image_field = $this->image_field( $fields );
		$entries     = array();
		$references  = array(
			'media' => array(),
			'posts' => array(),
			'terms' => array(),
			'users' => array(),
		);
		foreach ( $query->posts as $post ) {
			$staged = $this->staged_changes->get( 'entry', (string) $post->ID );
			$values = array();
			foreach ( $columns as $field ) {
				$values[ $field['id'] ] = $this->values->for_form(
					$field,
					$staged && array_key_exists( $field['id'], $staged['values'] )
						? $staged['values'][ $field['id'] ]
						: $this->values->read( $field, $post->ID )
				);
			}
			foreach ( $this->values->references( $columns, $values ) as $kind => $found ) {
				$references[ $kind ] += (array) $found;
			}
			$image = null;
			if ( $image_field ) {
				$image = $staged && array_key_exists( $image_field['id'], $staged['values'] ) ? $staged['values'][ $image_field['id'] ] : $this->values->read( $image_field, $post->ID );
				$image = is_array( $image ) ? ( $image[0] ?? null ) : $image;
			}
			$entries[] = $this->summary( $post, $staged ) + array(
				'image'  => $image ? ( self::describe_thumbnail( (int) $image ) ) : null,
				'values' => (object) $values,
			);
		}

		return array(
			'entries'    => $entries,
			'references' => array_map( static fn( array $group ) => (object) $group, $references ),
			'total'      => (int) $query->found_posts,
			'page'       => $page,
			'pages'      => (int) $query->max_num_pages,
			'perPage'    => self::PER_PAGE,
		);
	}

	private static function describe_thumbnail( int $attachment_id ): ?string {
		return FieldValues::describe_media( $attachment_id )['thumbnail'] ?? null;
	}

	/** The first image a collection has: the featured image, else an ACF image or gallery. */
	public function image_field( array $fields ): ?array {
		foreach ( $fields as $field ) {
			if ( in_array( $field['type'], array( 'image', 'gallery' ), true ) && ( $field['inForm'] || $field['inList'] ) ) {
				return $field;
			}
		}
		return null;
	}

	private function summary( \WP_Post $post, ?array $staged ): array {
		$title      = $staged['values']['core:post_title'] ?? null;
		$is_visible = in_array( $post->post_status, array( 'publish', 'private', 'future' ), true );
		$changed_at = $staged ? max( $staged['time'], (int) get_post_modified_time( 'U', true, $post ) ) : (int) get_post_modified_time( 'U', true, $post );
		return array(
			'id'         => $post->ID,
			'collection' => $post->post_type,
			'title'      => null !== $title && '' !== $title ? $title : FieldValues::post_label( $post->ID ),
			'slug'       => urldecode( $post->post_name ),
			'visible'    => $is_visible,
			'state'      => $this->state( $post, $staged ),
			'modified'   => gmdate( 'c', $changed_at ),
			'link'       => 'publish' === $post->post_status && is_post_type_viewable( $post->post_type ) ? get_permalink( $post ) : null,
		);
	}

	private function state( \WP_Post $post, ?array $staged ): string {
		if ( ! $staged ) {
			return 'unchanged';
		}
		return 'draft' === $post->post_status && '' === $post->post_name ? 'new' : 'edited';
	}

	public function detail( string $kind, string $id ): array {
		$object_id = $this->storage_id( $kind, $id );
		$fields    = $this->form_fields( $kind, $id );
		$staged    = $this->staged_changes->get( $kind, $id );
		$values    = array();
		foreach ( $fields as $field ) {
			$values[ $field['id'] ] = $this->values->for_form(
				$field,
				$staged && array_key_exists( $field['id'], $staged['values'] )
					? $staged['values'][ $field['id'] ]
					: ( $field['supported'] ? $this->values->read( $field, $object_id ) : null )
			);
		}
		$header = 'single' === $kind
			? array(
				'id'         => $id,
				'collection' => null,
				'title'      => $this->detector->single( $id )['label'],
				'slug'       => '',
				'visible'    => true,
				'state'      => $staged ? 'edited' : 'unchanged',
				'modified'   => null,
				'link'       => null,
			)
			: $this->summary( get_post( $object_id ), $staged );

		$can = $this->permissions->all( $kind, $id );
		return $header + array(
			'can'        => $can,
			'readOnly'   => $can['edit'] ? null : $this->permissions->who_can_edit( $kind, $id ),
			'kind'       => $kind,
			'fields'     => $fields,
			'values'     => (object) $values,
			'changed'    => $staged ? array_keys( $staged['values'] ) : array(),
			'references' => $this->values->references( $fields, $values ),
			'history'    => $this->staged_changes->history( $kind, $id ),
		);
	}

	public function create( string $post_type, array $values ): array|\WP_Error {
		if ( ! $this->permissions->can_create( $post_type ) ) {
			return Permissions::forbidden();
		}
		$title   = sanitize_text_field( is_scalar( $values['core:post_title'] ?? null ) ? (string) $values['core:post_title'] : '' );
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => $post_type,
					'post_status'  => 'draft',
					'post_title'   => '' === $title ? __( 'Untitled', 'wordpress-collections' ) : $title,
					'post_content' => '',
				)
			),
			true
		);
		if ( is_wp_error( $post_id ) ) {
			return $post_id;
		}
		$result = $this->save( 'entry', (string) $post_id, array( 'core:post_status' => 'publish' ) + $values, true );
		if ( is_wp_error( $result ) ) {
			wp_delete_post( $post_id, true );
		}
		return $result;
	}

	/** Keeps changes apart from the website. Only values that differ from the website are kept. */
	public function save( string $kind, string $id, array $values, bool $is_new = false ): array|\WP_Error {
		if ( ! $this->permissions->can( 'edit', $kind, $id ) ) {
			return Permissions::forbidden();
		}
		$object_id = $this->storage_id( $kind, $id );
		$fields    = $this->form_fields( $kind, $id );
		$existing  = $this->staged_changes->get( $kind, $id );
		$staged    = $existing['values'] ?? array();
		$before    = $existing['before'] ?? array();
		$is_new    = $is_new || ( 'entry' === $kind && 'new' === $this->state( get_post( $object_id ), $existing ) );
		$labels    = array();
		$effective = array();
		$problems  = array();

		if ( $is_new && ! isset( array_column( $fields, null, 'id' )['core:post_status'] ) ) {
			$fields[] = array_column( $this->detector->fields( get_post_type( $object_id ) ), null, 'id' )['core:post_status'];
		}

		foreach ( $fields as $field ) {
			$field_id = $field['id'];
			$live     = $this->values->read( $field, $object_id );
			if ( $field['supported'] && array_key_exists( $field_id, $values ) ) {
				$clean    = $this->values->clean( $field, $values[ $field_id ], $live );
				$rejected = $this->values->rejection( $field, $values[ $field_id ], $clean );
				if ( $rejected ) {
					$problems[ $field_id ]      = $rejected;
					$effective[ $field['key'] ] = array_key_exists( $field_id, $staged ) ? $staged[ $field_id ] : $live;
					continue;
				}
				$previous = array_key_exists( $field_id, $staged ) ? $staged[ $field_id ] : $live;
				if ( ! FieldValues::is_same( $previous, $clean ) ) {
					$labels[ $field_id ] = $field['label'];
				}
				if ( FieldValues::is_same( $live, $clean ) && ! ( $is_new && 'core:post_title' === $field_id ) ) {
					unset( $staged[ $field_id ], $before[ $field_id ] );
				} else {
					$staged[ $field_id ] = $clean;
					$before[ $field_id ] = array_key_exists( $field_id, $before ) ? $before[ $field_id ] : $live;
				}
			}
			$effective[ $field['key'] ] = array_key_exists( $field_id, $staged ) ? $staged[ $field_id ] : $live;
		}

		$context = Conditions::with_group_values( $fields, $effective );
		foreach ( $fields as $field ) {
			if ( isset( $problems[ $field['id'] ] ) ) {
				continue;
			}
			$must_check = $is_new || array_key_exists( $field['id'], $staged ) || $this->depends_on( $field, $staged, $fields );
			if ( ! $must_check || ! $field['supported'] || ! Conditions::are_met( $field['conditions'], $context ) ) {
				continue;
			}
			$problem = $this->values->problem( $field, $effective[ $field['key'] ], $context );
			if ( $problem ) {
				$problems[ $field['id'] ] = $problem;
			}
		}
		/**
		 * Lets a plugin add checks that look at several fields at once.
		 *
		 * @param array<string, string> $problems  Messages by field id.
		 * @param array<int, array>     $fields    The fields of the entry.
		 * @param array<string, mixed>  $effective The values by field key, as they would be after saving.
		 */
		$problems = (array) apply_filters( 'wpcollections_entry_problems', $problems, $fields, $effective, $kind, $object_id );
		if ( $problems ) {
			return new \WP_Error(
				'wpcollections_invalid',
				__( 'Some fields need your attention.', 'wordpress-collections' ),
				array(
					'status' => 422,
					'fields' => $problems,
				)
			);
		}

		if ( $staged ) {
			$this->staged_changes->set( $kind, $id, $staged, $before );
		} else {
			$this->staged_changes->clear( $kind, $id );
		}
		if ( $labels || $is_new && ! $existing ) {
			$this->staged_changes->add_history( $kind, $id, $is_new && ! $existing ? 'created' : 'saved', $is_new ? array() : $labels );
		}
		return $this->detail( $kind, $id );
	}

	/** A field can appear, and become required, because another field changed. */
	/**
	 * Whether a condition of this field, or of a field inside it, points at a field that is
	 * about to change. Such a rule may point inside a group, whose value is saved as the group's.
	 */
	private function depends_on( array $field, array $staged, array $fields ): bool {
		$owners = array();
		$own    = static function ( array $list, string $owner ) use ( &$own, &$owners ): void {
			foreach ( $list as $item ) {
				$owners[ $item['key'] ] = $owner;
				$own( $item['subFields'] ?? array(), $owner );
				foreach ( $item['layouts'] ?? array() as $layout ) {
					$own( $layout['subFields'], $owner );
				}
			}
		};
		foreach ( $fields as $top ) {
			$own( array( $top ), $top['id'] );
		}
		$rules   = array();
		$collect = static function ( array $item ) use ( &$collect, &$rules ): void {
			foreach ( $item['conditions'] ?? array() as $group ) {
				array_push( $rules, ...(array) $group );
			}
			foreach ( $item['subFields'] ?? array() as $sub_field ) {
				$collect( $sub_field );
			}
			foreach ( $item['layouts'] ?? array() as $layout ) {
				array_map( $collect, $layout['subFields'] );
			}
		};
		$collect( $field );
		foreach ( $rules as $rule ) {
			$owner = $owners[ $rule['field'] ?? '' ] ?? null;
			if ( null !== $owner && $owner !== $field['id'] && array_key_exists( $owner, $staged ) ) {
				return true;
			}
		}
		return false;
	}

	/** Every saved change that is waiting, with the old and the new value. */
	public function review(): array {
		$items = array();
		foreach ( $this->staged_changes->all( $this->enabled_post_types() ) as $item ) {
			if ( ! $this->is_waiting_for_me( $item ) ) {
				continue;
			}
			$staged    = $this->staged_changes->get( $item['kind'], $item['id'] );
			$object_id = $this->storage_id( $item['kind'], $item['id'] );
			$fields    = array_column( 'single' === $item['kind'] ? $this->detector->single_fields( $item['id'] ) : $this->detector->fields( get_post_type( $object_id ), $object_id ), null, 'id' );
			$old       = array();
			$changed   = array();
			foreach ( $staged['values'] as $field_id => $value ) {
				if ( isset( $fields[ $field_id ] ) && ( $fields[ $field_id ]['inForm'] || current_user_can( Role::ADMINISTER ) ) ) {
					$changed[]        = $fields[ $field_id ];
					$old[ $field_id ] = $this->values->read( $fields[ $field_id ], $object_id );
				}
			}
			$old_references = $this->values->references( $changed, $old );
			$references     = $this->values->references( $changed, $staged['values'] );
			foreach ( $references as $kind => $found ) {
				$references[ $kind ] = (object) ( (array) $found + (array) $old_references[ $kind ] );
			}
			$post    = 'entry' === $item['kind'] ? get_post( $object_id ) : null;
			$items[] = array(
				'kind'       => $item['kind'],
				'id'         => $item['id'],
				'collection' => $post->post_type ?? null,
				'title'      => $post ? $this->summary( $post, $staged )['title'] : $this->detector->single( $item['id'] )['label'],
				'state'      => $post ? $this->state( $post, $staged ) : 'edited',
				'person'     => get_userdata( $staged['user'] )->display_name ?? __( 'Someone', 'wordpress-collections' ),
				'time'       => gmdate( 'c', $staged['time'] ),
				'fields'     => $changed,
				'before'     => (object) $old,
				'after'      => (object) array_intersect_key( $staged['values'], $old ),
				'references' => $references,
			);
		}
		return $items;
	}

	public function waiting_count(): int {
		return count( array_filter( $this->staged_changes->all( $this->enabled_post_types() ), array( $this, 'is_waiting_for_me' ) ) );
	}

	/** Changes someone may publish or discard. Other people's changes they cannot touch stay out of their list. */
	private function is_waiting_for_me( array $item ): bool {
		return $this->is_available( $item['kind'], $item['id'] ) && $this->permissions->can( 'edit', $item['kind'], $item['id'] );
	}

	/**
	 * Puts saved changes on the website. Someone who may not publish, such as a contributor,
	 * sends a new entry for review instead: it becomes Pending, as in WordPress.
	 *
	 * @return array{status: string, message?: string}
	 */
	public function publish( string $kind, string $id, bool $overwrite ): array {
		if ( ! $this->permissions->can( 'edit', $kind, $id ) ) {
			return array(
				'status'  => 'failed',
				'message' => Permissions::forbidden()->get_error_message(),
			);
		}
		$staged = $this->staged_changes->get( $kind, $id );
		if ( ! $staged ) {
			return array( 'status' => 'unchanged' );
		}
		$is_sent_for_review = false;
		if ( 'entry' === $kind && ! $this->permissions->can( 'publish', $kind, $id ) ) {
			$status = $staged['values']['core:post_status'] ?? get_post_status( (int) $id );
			if ( in_array( $status, array( 'publish', 'future', 'private' ), true ) ) {
				$staged['values']['core:post_status'] = 'pending';
			}
			$is_sent_for_review = 'pending' === ( $staged['values']['core:post_status'] ?? $status );
		}
		$object_id = $this->storage_id( $kind, $id );
		$fields    = array_column( 'single' === $kind ? $this->detector->single_fields( $id ) : $this->detector->fields( get_post_type( $object_id ), $object_id ), null, 'id' );

		$overwritten = array();
		foreach ( $staged['values'] as $field_id => $value ) {
			if ( ! isset( $fields[ $field_id ] ) ) {
				continue;
			}
			$live = $this->values->read( $fields[ $field_id ], $object_id );
			if ( ! FieldValues::is_same( $live, $staged['before'][ $field_id ] ?? null ) && ! FieldValues::is_same( $live, $value ) ) {
				$overwritten[] = $fields[ $field_id ]['label'];
			}
		}
		if ( $overwritten && ! $overwrite ) {
			return array(
				'status'  => 'conflict',
				/* translators: %s: field names */
				'message' => sprintf( __( 'Changed in WordPress in the meantime: %s.', 'wordpress-collections' ), implode( ', ', $overwritten ) ),
			);
		}

		$post_data = array();
		$labels    = array();
		foreach ( $staged['values'] as $field_id => $value ) {
			if ( ! isset( $fields[ $field_id ] ) ) {
				continue;
			}
			$field    = $fields[ $field_id ];
			$labels[] = $field['label'];
			if ( 'wordpress' === $field['source'] && '_thumbnail_id' !== $field['name'] ) {
				$post_data[ $field['name'] ] = $value ?? '';
			} else {
				$this->values->write( $field, $object_id, $value );
			}
		}

		if ( 'entry' === $kind ) {
			// Values were cleaned for the person who entered them. Cleaning the whole post again
			// here would remove embeds that an administrator placed in fields nobody touched.
			kses_remove_filters();
			$result = wp_update_post( wp_slash( array( 'ID' => $object_id ) + $post_data ), true );
			kses_init();
			if ( is_wp_error( $result ) ) {
				return array(
					'status'  => 'failed',
					'message' => $result->get_error_message(),
				);
			}
		}
		if ( FieldDetector::has_acf() ) {
			do_action( 'acf/save_post', $object_id );
		}
		$this->staged_changes->clear( $kind, $id );
		$this->staged_changes->add_history( $kind, $id, $is_sent_for_review ? 'sent' : 'published', $labels );
		/** Lets a site clear its cache or rebuild after something was published. */
		do_action( 'wpcollections_published', $kind, $object_id );
		return array( 'status' => $is_sent_for_review ? 'sent' : 'published' );
	}

	public function discard( string $kind, string $id ): bool|\WP_Error {
		if ( ! $this->permissions->can( 'edit', $kind, $id ) ) {
			return Permissions::forbidden();
		}
		$staged = $this->staged_changes->get( $kind, $id );
		$is_new = 'entry' === $kind && 'new' === $this->state( get_post( (int) $id ), $staged );
		$this->staged_changes->clear( $kind, $id );
		if ( $is_new ) {
			wp_trash_post( (int) $id );
			return true;
		}
		$this->staged_changes->add_history( $kind, $id, 'discarded', array() );
		return true;
	}

	public function trash( int $post_id ): bool|\WP_Error {
		if ( ! $this->permissions->can( 'remove', 'entry', (string) $post_id ) ) {
			return Permissions::forbidden();
		}
		$this->staged_changes->clear( 'entry', (string) $post_id );
		wp_trash_post( $post_id );
		return true;
	}
}
