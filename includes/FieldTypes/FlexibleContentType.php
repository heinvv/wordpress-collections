<?php

namespace CollectionsDashboard\FieldTypes;

/** A list of blocks; each block has a layout, and the layout says which sub fields it has. */
final class FlexibleContentType extends RowsType {

	public function names(): array {
		return array( 'flexible_content' );
	}

	public function for_client( array $field, mixed $value ): mixed {
		return is_array( $value ) ? array_map(
			fn( $row ) => array( 'acf_fc_layout' => $row['acf_fc_layout'] ) + $this->row_for_client( self::layout_fields( $field, $row['acf_fc_layout'] ), (array) $row ),
			array_values( $value )
		) : null;
	}

	public function clean( array $field, mixed $value, mixed $current ): mixed {
		if ( ! is_array( $value ) ) {
			return null;
		}
		$rows = array();
		foreach ( $value as $row ) {
			$layout_name = is_array( $row ) ? (string) ( $row['acf_fc_layout'] ?? '' ) : '';
			if ( ! in_array( $layout_name, array_column( $field['layouts'], 'name' ), true ) ) {
				continue;
			}
			$same_layout = array_filter( (array) $current, static fn( $current_row ) => is_array( $current_row ) && ( $current_row['acf_fc_layout'] ?? '' ) === $layout_name );
			$rows[]      = array( 'acf_fc_layout' => $layout_name ) + $this->clean_row( self::layout_fields( $field, $layout_name ), $row, $same_layout );
		}
		return $rows ?: null;
	}

	public function item_limit( array $field ): int {
		return (int) ( $field['max'] ?? 0 );
	}

	public function map_rows( array $field, mixed $value, callable $change ): mixed {
		return is_array( $value )
			? array_map( static fn( $row ) => $change( self::layout_fields( $field, is_array( $row ) ? (string) ( $row['acf_fc_layout'] ?? '' ) : '' ), $row ), $value )
			: $value;
	}

	private static function layout_fields( array $field, string $layout_name ): array {
		foreach ( $field['layouts'] ?? array() as $layout ) {
			if ( $layout['name'] === $layout_name ) {
				return $layout['subFields'];
			}
		}
		return array();
	}
}
