<?php

namespace WordPressCollections\Sources;

use WordPressCollections\FieldTypes\FieldTypes;

/**
 * Meta Box (metabox.io): the fields of the meta boxes that apply to a post type. Values are
 * read and written through Meta Box itself, so lists stored as several rows, cloned fields
 * and its own hooks keep working.
 *
 * Each Meta Box type is shown as the app type that takes the same value. Types without one
 * (maps, key-value lists, cloned fields, timestamps, …) are shown read-only.
 */
final class MetaBoxSource implements FieldSource {

	public const NAME = 'metabox';

	/** Meta Box type => app type. */
	private const TYPES = array(
		'text'              => 'text',
		'email'             => 'email',
		'url'               => 'url',
		'password'          => 'password',
		'number'            => 'number',
		'range'             => 'range',
		'textarea'          => 'textarea',
		'wysiwyg'           => 'wysiwyg',
		'oembed'            => 'oembed',
		'color'             => 'color_picker',
		'date'              => 'date_picker',
		'checkbox'          => 'true_false',
		'switch'            => 'true_false',
		'select'            => 'select',
		'select_advanced'   => 'select',
		'radio'             => 'radio',
		'button_group'      => 'button_group',
		'checkbox_list'     => 'checkbox',
		'single_image'      => 'image',
		'image'             => 'gallery',
		'image_advanced'    => 'gallery',
		'image_upload'      => 'gallery',
		'plupload_image'    => 'gallery',
		'file'              => 'file',
		'file_advanced'     => 'file',
		'file_upload'       => 'file',
		'post'              => 'post_object',
		'user'              => 'user',
		'taxonomy_advanced' => 'taxonomy',
	);

	/** Types that show something but hold no value. */
	private const WITHOUT_VALUE = array( 'heading', 'divider', 'custom_html', 'button', 'hidden', 'tab' );

	/** Date formats the app's date input can store. */
	private const DATE_FORMATS = array( 'Y-m-d', 'Ymd' );

	private FieldTypes $types;

	public function __construct( ?FieldTypes $types = null ) {
		$this->types = $types ?? FieldTypes::built_in();
	}

	public function name(): string {
		return self::NAME;
	}

	public function label(): string {
		return 'Meta Box';
	}

	public static function is_active(): bool {
		return function_exists( 'rwmb_get_registry' ) && function_exists( 'rwmb_set_meta' ) && class_exists( 'RWMB_Field' );
	}

	public function fields( string $post_type, int $post_id = 0 ): array {
		if ( ! self::is_active() ) {
			return array();
		}
		$fields = array();
		foreach ( rwmb_get_registry( 'meta_box' )->get_by( array( 'object_type' => 'post' ) ) as $meta_box ) {
			if ( ! in_array( $post_type, (array) $meta_box->post_types, true ) ) {
				continue;
			}
			foreach ( (array) $meta_box->fields as $settings ) {
				// A "taxonomy" field sets the entry's own terms, which the taxonomies already show.
				if ( empty( $settings['id'] ) || in_array( $settings['type'], self::WITHOUT_VALUE, true ) || 'taxonomy' === $settings['type'] ) {
					continue;
				}
				$fields[] = $this->describe( $settings, (string) $meta_box->title );
			}
		}
		return $fields;
	}

	/** One Meta Box field as the app describes fields. */
	public function describe( array $settings, string $group = '' ): array {
		$type   = self::TYPES[ $settings['type'] ] ?? $settings['type'];
		$single = empty( $settings['multiple'] );
		$extra  = array(
			'group'        => $group,
			'instructions' => wp_strip_all_tags( (string) ( $settings['desc'] ?? '' ) ),
			'required'     => ! empty( $settings['required'] ),
			'multiple'     => ! $single,
			'supported'    => $this->types->has( $type ) && null === self::unsupported_reason( $type, $settings ),
		);
		if ( ! $extra['supported'] ) {
			$extra['notice'] = self::unsupported_reason( $type, $settings ) ?? __( 'This kind of field can only be changed in WordPress.', 'wordpress-collections' );
		}
		foreach ( array( 'min', 'max', 'step', 'placeholder' ) as $setting ) {
			if ( isset( $settings[ $setting ] ) && '' !== $settings[ $setting ] && is_scalar( $settings[ $setting ] ) ) {
				$extra[ $setting ] = $settings[ $setting ];
			}
		}
		if ( '' !== ( $settings['std'] ?? '' ) ) {
			$extra['default_value'] = $settings['std'];
		}
		if ( in_array( $type, array( 'select', 'radio', 'button_group', 'checkbox' ), true ) ) {
			$extra['choices']      = Field::choices( (array) ( $settings['options'] ?? array() ) );
			$extra['allowNothing'] = 'select' === $type;
		}
		if ( 'checkbox' === $type || 'gallery' === $type ) {
			$extra['multiple'] = true;
		}
		if ( 'gallery' === $type && ! empty( $settings['max_file_uploads'] ) ) {
			$extra['max'] = (int) $settings['max_file_uploads'];
		}
		if ( in_array( $type, array( 'image', 'gallery', 'file' ), true ) ) {
			$extra['mimeTypes'] = '';
		}
		if ( 'file' === $type ) {
			$extra['multiple'] = false;
		}
		if ( 'date_picker' === $type ) {
			$extra['storageFormat'] = self::date_format( $settings );
		}
		if ( 'post_object' === $type ) {
			$extra['postTypes'] = array_values( (array) ( $settings['post_type'] ?? array( 'post' ) ) );
		}
		if ( 'user' === $type ) {
			$extra['roles'] = array_values( array_filter( (array) ( $settings['query_args']['role__in'] ?? $settings['query_args']['role'] ?? array() ) ) );
		}
		if ( 'taxonomy' === $type ) {
			$extra['taxonomy'] = (string) ( ( (array) ( $settings['taxonomy'] ?? array( 'category' ) ) )[0] ?? 'category' );
		}
		return Field::describe( self::NAME . ':' . $settings['id'], self::NAME, $type, '' !== (string) ( $settings['name'] ?? '' ) ? (string) $settings['name'] : $settings['id'], $settings['id'], $extra );
	}

	/** Why a field the app has a type for still cannot be changed here, or null. */
	private static function unsupported_reason( string $type, array $settings ): ?string {
		if ( ! empty( $settings['clone'] ) ) {
			return __( 'A field that can be repeated (cloned) can only be changed in WordPress.', 'wordpress-collections' );
		}
		if ( 'date_picker' === $type && ( ! empty( $settings['timestamp'] ) || ! in_array( self::date_format( $settings ), self::DATE_FORMATS, true ) ) ) {
			return __( 'This date is stored in a format that can only be changed in WordPress.', 'wordpress-collections' );
		}
		if ( 'file' === $type && 1 !== (int) ( $settings['max_file_uploads'] ?? 0 ) ) {
			return __( 'A field with several files can only be changed in WordPress.', 'wordpress-collections' );
		}
		return null;
	}

	/** The PHP date format Meta Box stores a date in: its save format, else the format of its date picker. */
	private static function date_format( array $settings ): string {
		if ( ! empty( $settings['save_format'] ) ) {
			return (string) $settings['save_format'];
		}
		$picker = (string) ( $settings['js_options']['dateFormat'] ?? 'yy-mm-dd' );
		return strtr( $picker, array( 'yy' => 'Y', 'mm' => 'm', 'dd' => 'd' ) );
	}

	private static function settings_of( array $field, int $post_id ): ?array {
		$settings = rwmb_get_field_settings( $field['name'], array( 'object_type' => 'post' ), $post_id );
		return is_array( $settings ) && $settings ? $settings : null;
	}

	public function read( array $field, int|string $object_id ): mixed {
		$settings = self::is_active() ? self::settings_of( $field, (int) $object_id ) : null;
		if ( ! $settings ) {
			return null;
		}
		$value = \RWMB_Field::call( $settings, 'raw_meta', (int) $object_id );
		// A file field stores a list, also when it takes one file.
		return 'file' === $field['type'] && is_array( $value ) ? ( array_values( $value )[0] ?? null ) : $value;
	}

	public function write( array $field, int|string $object_id, mixed $value ): void {
		if ( ! function_exists( 'rwmb_set_meta' ) ) {
			return;
		}
		$value = match ( true ) {
			'true_false' === $field['type'] => $value ? 1 : 0,
			'file' === $field['type'] => null === $value ? array() : array( $value ),
			null === $value && $field['multiple'] => array(),
			null === $value => '',
			default => $value,
		};
		rwmb_set_meta( (int) $object_id, $field['name'], $value );
	}
}
