<?php

namespace CollectionsDashboard\Sources;

use CollectionsDashboard\FieldTypes\FieldTypes;

/**
 * Pods (pods.io): the fields of the pod that extends or creates a post type. Values are
 * read and written through Pods itself, so relationships, its own table storage and its
 * hooks keep working.
 *
 * Each Pods type is shown as the app type that takes the same value. Types without one,
 * repeatable fields and relationships to other kinds of objects are shown read-only.
 */
final class PodsSource implements FieldSource {

	public const NAME = 'pods';

	/** Pods type => app type, for the types that map one to one. Pick and file fields depend on their settings. */
	private const TYPES = array(
		'text'      => 'text',
		'slug'      => 'text',
		'phone'     => 'text',
		'password'  => 'password',
		'email'     => 'email',
		'website'   => 'url',
		'oembed'    => 'oembed',
		'paragraph' => 'textarea',
		'code'      => 'textarea',
		'wysiwyg'   => 'wysiwyg',
		'number'    => 'number',
		'currency'  => 'number',
		'boolean'   => 'true_false',
		'color'     => 'color_picker',
		'date'      => 'date_picker',
		'datetime'  => 'date_time_picker',
		'time'      => 'time_picker',
	);

	/** Types that show something but hold no value. */
	private const WITHOUT_VALUE = array( 'heading', 'html' );

	private FieldTypes $types;

	/** @var array<string, object> Pods objects by post type and id, for this request. */
	private array $items = array();

	public function __construct( ?FieldTypes $types = null ) {
		$this->types = $types ?? FieldTypes::built_in();
	}

	public function name(): string {
		return self::NAME;
	}

	public function label(): string {
		return 'Pods';
	}

	public static function is_active(): bool {
		return function_exists( 'pods' ) && function_exists( 'pods_api' );
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		$pod = self::pod( $post_type );
		if ( ! $pod ) {
			return array();
		}
		$fields = array();
		foreach ( $pod->get_groups() as $group ) {
			foreach ( $group->get_fields() as $settings ) {
				$settings = $settings->get_args();
				if ( ! in_array( $settings['type'], self::WITHOUT_VALUE, true ) ) {
					$fields[] = $this->describe( $settings, (string) $group['label'] );
				}
			}
		}
		return $fields;
	}

	/** One Pods field as the app describes fields. */
	public function describe( array $settings, string $group = '' ): array {
		$type   = self::app_type( $settings );
		$extra  = array(
			'group'        => $group,
			'instructions' => wp_strip_all_tags( (string) ( $settings['description'] ?? '' ) ),
			'required'     => ! empty( $settings['required'] ),
			'multiple'     => in_array( $settings['type'], array( 'pick', 'file' ), true ) && 'multi' === ( $settings[ $settings['type'] . '_format_type' ] ?? 'single' ),
		);
		$reason = self::unsupported_reason( $settings );
		$extra['supported'] = $this->types->has( $type ) && null === $reason;
		if ( ! $extra['supported'] ) {
			$extra['notice'] = $reason ?? __( 'This kind of field can only be changed in WordPress.', 'collections-dashboard' );
		}
		if ( '' !== (string) ( $settings['default_value'] ?? '' ) ) {
			$extra['default_value'] = $settings['default_value'];
		}
		if ( 'number' === $type ) {
			$prefix   = 'currency' === $settings['type'] ? 'currency' : 'number';
			$decimals = (int) ( $settings[ $prefix . '_decimals' ] ?? 0 );
			$extra   += array_filter(
				array(
					'min'  => $settings[ $prefix . '_min' ] ?? '',
					'max'  => $settings[ $prefix . '_max' ] ?? '',
					'step' => $decimals > 0 ? 1 / ( 10 ** $decimals ) : '',
				),
				static fn( $value ) => '' !== $value && null !== $value
			);
		}
		if ( in_array( $type, array( 'select', 'radio', 'checkbox' ), true ) ) {
			$extra['choices']      = Field::choices( self::choices( (string) ( $settings['pick_custom'] ?? '' ) ) );
			$extra['allowNothing'] = 'select' === $type;
		}
		if ( 'checkbox' === $type ) {
			$extra['multiple'] = true;
		}
		if ( in_array( $type, array( 'image', 'gallery', 'file' ), true ) ) {
			$extra['mimeTypes'] = 'images' === ( $settings['file_type'] ?? '' ) ? '' : (string) ( $settings['file_allowed_extensions'] ?? '' );
		}
		if ( 'gallery' === $type && ! empty( $settings['file_limit'] ) ) {
			$extra['max'] = (int) $settings['file_limit'];
		}
		if ( 'gallery' === $type || 'image' === $type || 'file' === $type ) {
			$extra['multiple'] = 'gallery' === $type;
		}
		if ( 'date_picker' === $type ) {
			$extra['storageFormat'] = 'Y-m-d';
		}
		if ( 'post_object' === $type ) {
			$extra['postTypes'] = array( (string) $settings['pick_val'] );
		}
		if ( 'user' === $type ) {
			$extra['roles'] = array_values( array_filter( (array) ( $settings['pick_user_role'] ?? array() ) ) );
		}
		if ( 'taxonomy' === $type ) {
			$extra['taxonomy'] = (string) $settings['pick_val'];
		}
		$label = '' !== (string) ( $settings['label'] ?? '' ) ? (string) $settings['label'] : $settings['name'];
		return Field::describe( self::NAME . ':' . $settings['name'], self::NAME, $type, $label, $settings['name'], $extra );
	}

	/** The app type for a Pods field; its own type name when the app has none. */
	private static function app_type( array $settings ): string {
		$multiple = static fn( string $prefix ): bool => 'multi' === ( $settings[ $prefix . '_format_type' ] ?? 'single' );
		return match ( $settings['type'] ) {
			'pick' => match ( $settings['pick_object'] ?? '' ) {
				'custom-simple' => $multiple( 'pick' )
					? ( 'checkbox' === ( $settings['pick_format_multi'] ?? '' ) ? 'checkbox' : 'select' )
					: ( 'radio' === ( $settings['pick_format_single'] ?? '' ) ? 'radio' : 'select' ),
				'post_type' => 'post_object',
				'user' => 'user',
				'taxonomy' => 'taxonomy',
				default => 'pick',
			},
			'file' => 'images' === ( $settings['file_type'] ?? '' ) && $multiple( 'file' ) ? 'gallery' : ( 'images' === ( $settings['file_type'] ?? '' ) ? 'image' : 'file' ),
			default => self::TYPES[ $settings['type'] ] ?? $settings['type'],
		};
	}

	/** Why a field the app may have a type for still cannot be changed here, or null. */
	private static function unsupported_reason( array $settings ): ?string {
		if ( ! empty( $settings['repeatable'] ) ) {
			return __( 'A field that can be repeated can only be changed in WordPress.', 'collections-dashboard' );
		}
		if ( ! empty( $settings['read_only'] ) ) {
			return __( 'This field is read-only in Pods.', 'collections-dashboard' );
		}
		if ( function_exists( 'pods_has_permissions' ) && pods_has_permissions( $settings ) && ! pods_permission( $settings ) ) {
			return __( 'Pods only lets certain people change this field.', 'collections-dashboard' );
		}
		if ( 'file' === $settings['type'] && 'images' !== ( $settings['file_type'] ?? '' ) && 'multi' === ( $settings['file_format_type'] ?? 'single' ) ) {
			return __( 'A field with several files can only be changed in WordPress.', 'collections-dashboard' );
		}
		return null;
	}

	/**
	 * The choices of a simple custom list: one per line, as "value|Label" or just "value".
	 *
	 * @return array<string, string>
	 */
	private static function choices( string $list ): array {
		$choices = array();
		foreach ( preg_split( '/\R/', trim( $list ) ) ?: array() as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$parts                        = explode( '|', $line, 2 );
			$choices[ trim( $parts[0] ) ] = trim( $parts[1] ?? $parts[0] );
		}
		return $choices;
	}

	/** The pod that extends or creates a post type, if there is one. */
	private static function pod( string $post_type ): ?object {
		if ( ! self::is_active() ) {
			return null;
		}
		$pod = pods_api()->load_pod( array( 'name' => $post_type ), false );
		return is_object( $pod ) && 'post_type' === $pod['type'] ? $pod : null;
	}

	private function item( int|string $object_id ): ?object {
		$post_type = (string) get_post_type( (int) $object_id );
		if ( ! $post_type || ! self::pod( $post_type ) ) {
			return null;
		}
		return $this->items[ $post_type . ':' . $object_id ] ??= pods( $post_type, (int) $object_id );
	}

	public function read( array $field, int|string $object_id ): mixed {
		$value = $this->item( $object_id )?->field( array( 'name' => $field['name'], 'output' => 'ids' ) );
		if ( is_array( $value ) ) {
			// A cleared list keeps one empty row.
			return array_values( array_filter( $value, static fn( $item ) => '' !== $item && null !== $item ) );
		}
		return false === $value || '' === $value ? null : $value;
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		$item = $this->item( $object_id );
		if ( ! $item ) {
			return;
		}
		$value = match ( true ) {
			'true_false' === $field['type'] => $value ? 1 : 0,
			null === $value && $field['multiple'] => array(),
			null === $value => '',
			default => $value,
		};
		$item->save( array( $field['name'] => $value ) );
		// The next read must see the saved value.
		unset( $this->items[ get_post_type( (int) $object_id ) . ':' . $object_id ] );
	}
}
