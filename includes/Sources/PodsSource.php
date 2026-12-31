<?php

namespace CollectionsDashboard\Sources;

use CollectionsDashboard\FieldTypes\FieldTypes;

final class PodsSource implements FieldSource {

	public const NAME = 'pods';

	private const APP_TYPE_BY_PODS_TYPE = array(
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

	private const DISPLAY_ONLY_TYPES = array( 'heading', 'html' );

	private FieldTypes $types;

	private array $cached_pods_objects = array();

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
		$pod = self::pod_that_extends_or_creates( $post_type );
		if ( ! $pod ) {
			return array();
		}
		$fields = array();
		foreach ( $pod->get_groups() as $group ) {
			foreach ( $group->get_fields() as $settings ) {
				$settings = $settings->get_args();
				if ( ! in_array( $settings['type'], self::DISPLAY_ONLY_TYPES, true ) ) {
					$fields[] = $this->describe( $settings, (string) $group['label'] );
				}
			}
		}
		return $fields;
	}

	public function describe( array $settings, string $group = '' ): array {
		$type               = self::app_type_or_the_own_pods_type( $settings );
		$extra              = array(
			'group'        => $group,
			'instructions' => wp_strip_all_tags( (string) ( $settings['description'] ?? '' ) ),
			'required'     => ! empty( $settings['required'] ),
			'multiple'     => in_array( $settings['type'], array( 'pick', 'file' ), true ) && 'multi' === ( $settings[ $settings['type'] . '_format_type' ] ?? 'single' ),
		);
		$reason             = self::wordpress_only_reason( $settings );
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
			$extra['choices']      = Field::choices( self::custom_list_labels( (string) ( $settings['pick_custom'] ?? '' ) ) );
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

	private static function app_type_or_the_own_pods_type( array $settings ): string {
		$takes_several = static fn( string $prefix ): bool => 'multi' === ( $settings[ $prefix . '_format_type' ] ?? 'single' );
		return match ( $settings['type'] ) {
			'pick' => match ( $settings['pick_object'] ?? '' ) {
				'custom-simple' => $takes_several( 'pick' )
					? ( 'checkbox' === ( $settings['pick_format_multi'] ?? '' ) ? 'checkbox' : 'select' )
					: ( 'radio' === ( $settings['pick_format_single'] ?? '' ) ? 'radio' : 'select' ),
				'post_type' => 'post_object',
				'user' => 'user',
				'taxonomy' => 'taxonomy',
				default => 'pick',
			},
			'file' => 'images' === ( $settings['file_type'] ?? '' ) && $takes_several( 'file' ) ? 'gallery' : ( 'images' === ( $settings['file_type'] ?? '' ) ? 'image' : 'file' ),
			default => self::APP_TYPE_BY_PODS_TYPE[ $settings['type'] ] ?? $settings['type'],
		};
	}

	private static function wordpress_only_reason( array $settings ): ?string {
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

	private static function custom_list_labels( string $value_label_lines ): array {
		$labels_by_value = array();
		foreach ( preg_split( '/\R/', trim( $value_label_lines ) ) ?: array() as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			$value_and_label                                = explode( '|', $line, 2 );
			$labels_by_value[ trim( $value_and_label[0] ) ] = trim( $value_and_label[1] ?? $value_and_label[0] );
		}
		return $labels_by_value;
	}

	private static function pod_that_extends_or_creates( string $post_type ): ?object {
		if ( ! self::is_active() ) {
			return null;
		}
		$pod = pods_api()->load_pod( array( 'name' => $post_type ), false );
		return is_object( $pod ) && 'post_type' === $pod['type'] ? $pod : null;
	}

	private function item( int|string $object_id ): ?object {
		$post_type = (string) get_post_type( (int) $object_id );
		if ( ! $post_type || ! self::pod_that_extends_or_creates( $post_type ) ) {
			return null;
		}
		return $this->cached_pods_objects[ $post_type . ':' . $object_id ] ??= pods( $post_type, (int) $object_id );
	}

	public function read( array $field, int|string $object_id ): mixed {
		$value = $this->item( $object_id )?->field( array( 'name' => $field['name'], 'output' => 'ids' ) );
		if ( is_array( $value ) ) {
			$without_empty_rows = array_filter( $value, static fn( $item ) => '' !== $item && null !== $item );
			return array_values( $without_empty_rows );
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
		$this->forget_pods_object( $object_id );
	}

	private function forget_pods_object( int|string $object_id ): void {
		unset( $this->cached_pods_objects[ get_post_type( (int) $object_id ) . ':' . $object_id ] );
	}
}
