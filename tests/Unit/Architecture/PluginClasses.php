<?php

namespace CollectionsDashboard\Tests\Unit\Architecture;

final class PluginClasses {

	private const ROOT_NAMESPACE = 'CollectionsDashboard';

	private const TOKENS_THAT_PRECEDE_A_NAME_THAT_IS_NOT_A_CLASS = array( T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_CONST, T_CLASS, T_INTERFACE, T_TRAIT, T_NAMESPACE, T_USE );

	private array $file_of_each_class = array();

	private array $dependencies_of_each_class = array();

	public function __construct( private string $includes_folder ) {
		$iterator = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $includes_folder, \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( 'php' === $file->getExtension() ) {
				$path_inside_includes = substr( $file->getPathname(), strlen( $includes_folder ) + 1, -4 );
				$this->file_of_each_class[ self::ROOT_NAMESPACE . '\\' . str_replace( '/', '\\', $path_inside_includes ) ] = $file->getPathname();
			}
		}
		ksort( $this->file_of_each_class );
	}

	public function names(): array {
		return array_keys( $this->file_of_each_class );
	}

	public function file_of( string $class_name ): string {
		return $this->file_of_each_class[ $class_name ];
	}

	public function source_of( string $class_name ): string {
		return (string) file_get_contents( $this->file_of( $class_name ) );
	}

	public static function short_name( string $class_name ): string {
		return substr( $class_name, strlen( self::ROOT_NAMESPACE ) + 1 );
	}

	public static function layer_of( string $class_name ): string {
		$name_parts = explode( '\\', self::short_name( $class_name ) );
		return count( $name_parts ) > 1 ? $name_parts[0] : 'top level';
	}

	public function dependencies_of( string $class_name ): array {
		if ( ! isset( $this->dependencies_of_each_class[ $class_name ] ) ) {
			$this->dependencies_of_each_class[ $class_name ] = $this->read_dependencies( $class_name );
		}
		return $this->dependencies_of_each_class[ $class_name ];
	}

	public function declared_namespace( string $class_name ): string {
		$tokens = token_get_all( $this->source_of( $class_name ) );
		foreach ( $tokens as $index => $token ) {
			if ( is_array( $token ) && T_NAMESPACE === $token[0] ) {
				return $this->next_meaningful_token( $tokens, $index )[1];
			}
		}
		return '';
	}

	public function declared_kind( string $class_name ): string {
		$tokens = token_get_all( $this->source_of( $class_name ) );
		foreach ( $tokens as $index => $token ) {
			if ( ! is_array( $token ) || ! in_array( $token[0], array( T_CLASS, T_INTERFACE, T_TRAIT ), true ) ) {
				continue;
			}
			$previous_token = $this->previous_meaningful_token( $tokens, $index );
			if ( is_array( $previous_token ) && T_DOUBLE_COLON === $previous_token[0] ) {
				continue;
			}
			if ( T_INTERFACE === $token[0] ) {
				return 'interface';
			}
			if ( T_TRAIT === $token[0] ) {
				return 'trait';
			}
			$modifier = is_array( $previous_token ) ? $previous_token[0] : null;
			return match ( $modifier ) {
				T_FINAL    => 'final class',
				T_ABSTRACT => 'abstract class',
				default    => 'class',
			};
		}
		return 'none';
	}

	public function parent_of( string $class_name ): ?string {
		$tokens  = token_get_all( $this->source_of( $class_name ) );
		$imports = $this->imports_in( $tokens );
		foreach ( $tokens as $index => $token ) {
			if ( is_array( $token ) && T_EXTENDS === $token[0] ) {
				return $this->resolve( $this->next_meaningful_token( $tokens, $index ), $this->declared_namespace( $class_name ), $imports );
			}
		}
		return null;
	}

	private function read_dependencies( string $class_name ): array {
		$tokens       = token_get_all( $this->source_of( $class_name ) );
		$namespace    = $this->declared_namespace( $class_name );
		$imports      = $this->imports_in( $tokens );
		$dependencies = array_values( $imports );
		foreach ( $tokens as $index => $token ) {
			if ( ! is_array( $token ) || ! in_array( $token[0], array( T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED ), true ) ) {
				continue;
			}
			$previous_token = $this->previous_meaningful_token( $tokens, $index );
			if ( is_array( $previous_token ) && in_array( $previous_token[0], self::TOKENS_THAT_PRECEDE_A_NAME_THAT_IS_NOT_A_CLASS, true ) ) {
				continue;
			}
			$dependencies[] = $this->resolve( $token, $namespace, $imports );
		}
		$plugin_classes_used = array_filter(
			array_unique( $dependencies ),
			fn( ?string $dependency ) => null !== $dependency && $dependency !== $class_name && isset( $this->file_of_each_class[ $dependency ] )
		);
		sort( $plugin_classes_used );
		return $plugin_classes_used;
	}

	private function imports_in( array $tokens ): array {
		$imports     = array();
		$brace_depth = 0;
		foreach ( $tokens as $index => $token ) {
			if ( '{' === $token || ( is_array( $token ) && in_array( $token[0], array( T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES ), true ) ) ) {
				++$brace_depth;
			} elseif ( '}' === $token ) {
				--$brace_depth;
			}
			if ( 0 !== $brace_depth || ! is_array( $token ) || T_USE !== $token[0] ) {
				continue;
			}
			$imported_name = $this->next_meaningful_token( $tokens, $index );
			if ( is_array( $imported_name ) && in_array( $imported_name[0], array( T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED ), true ) ) {
				$full_name = ltrim( $imported_name[1], '\\' );
				$imports[ substr( (string) strrchr( '\\' . $full_name, '\\' ), 1 ) ] = $full_name;
			}
		}
		return $imports;
	}

	private function resolve( mixed $name_token, string $namespace, array $imports ): ?string {
		if ( ! is_array( $name_token ) ) {
			return null;
		}
		$written_name = $name_token[1];
		if ( T_NAME_FULLY_QUALIFIED === $name_token[0] ) {
			return ltrim( $written_name, '\\' );
		}
		$first_part = explode( '\\', $written_name )[0];
		if ( isset( $imports[ $first_part ] ) ) {
			return $imports[ $first_part ] . substr( $written_name, strlen( $first_part ) );
		}
		return $namespace . '\\' . $written_name;
	}

	private function next_meaningful_token( array $tokens, int $index ): mixed {
		for ( $next = $index + 1; $next < count( $tokens ); $next++ ) {
			if ( ! is_array( $tokens[ $next ] ) || ! in_array( $tokens[ $next ][0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
				return $tokens[ $next ];
			}
		}
		return null;
	}

	private function previous_meaningful_token( array $tokens, int $index ): mixed {
		for ( $previous = $index - 1; $previous >= 0; $previous-- ) {
			if ( ! is_array( $tokens[ $previous ] ) || ! in_array( $tokens[ $previous ][0], array( T_WHITESPACE, T_COMMENT, T_DOC_COMMENT ), true ) ) {
				return $tokens[ $previous ];
			}
		}
		return null;
	}
}
