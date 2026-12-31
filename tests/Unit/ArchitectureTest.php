<?php

namespace CollectionsDashboard\Tests\Unit;

use CollectionsDashboard\Tests\Unit\Architecture\PluginClasses;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversNothing]
final class ArchitectureTest extends TestCase {

	private const ROUTES_ARE_CREATED_ONLY_BY = array( 'RestController', 'Plugin' );

	private const SERVICES_CREATED_ONCE_IN_PLUGIN_START = array( 'Entries', 'FieldDetector', 'FieldValues', 'StagedChanges', 'Permissions', 'RestController', 'Media', 'People', 'Roles', 'SetupAdmin', 'AppearanceAdmin' );

	private const KNOWN_DEPENDENCIES_AGAINST_THE_LAYERS_TO_REMOVE = array(
		'FieldTypes\FieldTypes -> FieldValues',
		'Sources\MetaSource -> Permissions',
		'Entries\EntryQuery -> Entries',
		'Entries\PostItem -> Entries',
	);

	private const KNOWN_SERVICES_BUILT_OUTSIDE_PLUGIN_START_TO_REMOVE = array(
		'Media builds FieldDetector',
		'Media builds StagedChanges',
	);

	private const CLASSES_MADE_TO_BE_EXTENDED = array( 'FieldTypes\MediaType' );

	private static ?PluginClasses $plugin_classes = null;

	private static function plugin_classes(): PluginClasses {
		self::$plugin_classes ??= new PluginClasses( dirname( __DIR__, 2 ) . '/includes' );
		return self::$plugin_classes;
	}

	private static function short_names_of_dependencies( string $class_name ): array {
		return array_map( array( PluginClasses::class, 'short_name' ), self::plugin_classes()->dependencies_of( $class_name ) );
	}

	private static function dependencies_that_break_a_rule( callable $is_forbidden ): array {
		$broken_rules = array();
		foreach ( self::plugin_classes()->names() as $class_name ) {
			foreach ( self::short_names_of_dependencies( $class_name ) as $dependency ) {
				$dependency_description = PluginClasses::short_name( $class_name ) . ' -> ' . $dependency;
				if ( $is_forbidden( PluginClasses::short_name( $class_name ), $dependency ) && ! in_array( $dependency_description, self::KNOWN_DEPENDENCIES_AGAINST_THE_LAYERS_TO_REMOVE, true ) ) {
					$broken_rules[] = $dependency_description;
				}
			}
		}
		return $broken_rules;
	}

	private static function is_in_layer( string $short_class_name, string $layer ): bool {
		return str_starts_with( $short_class_name, $layer . '\\' );
	}

	public function test_the_dependency_reader_sees_the_layers(): void {
		$dependencies_of_entries = self::short_names_of_dependencies( 'CollectionsDashboard\Entries' );
		$this->assertContains( 'Entries\SaveEntry', $dependencies_of_entries );
		$this->assertContains( 'Http\Routes', self::short_names_of_dependencies( 'CollectionsDashboard\Http\StartRoutes' ) );
		$this->assertSame( 'Http', PluginClasses::layer_of( 'CollectionsDashboard\Http\StartRoutes' ) );
	}

	public function test_only_the_rest_controller_and_plugin_start_use_the_http_layer(): void {
		$broken_rules = self::dependencies_that_break_a_rule(
			static fn( string $class_name, string $dependency ) => self::is_in_layer( $dependency, 'Http' )
				&& ! self::is_in_layer( $class_name, 'Http' )
				&& ! in_array( $class_name, self::ROUTES_ARE_CREATED_ONLY_BY, true )
		);
		$this->assertSame( array(), $broken_rules );
	}

	public function test_the_tasks_in_entries_know_nothing_of_http(): void {
		$broken_rules = self::dependencies_that_break_a_rule(
			static fn( string $class_name, string $dependency ) => self::is_in_layer( $class_name, 'Entries' ) && ( self::is_in_layer( $dependency, 'Http' ) || 'RestController' === $dependency )
		);
		$this->assertSame( array(), $broken_rules );
		foreach ( self::plugin_classes()->names() as $class_name ) {
			if ( 'Entries' === PluginClasses::layer_of( $class_name ) ) {
				$this->assertDoesNotMatchRegularExpression( '/\bWP_REST_(Request|Response|Server)\b/', self::plugin_classes()->source_of( $class_name ), PluginClasses::short_name( $class_name ) . ' reads an HTTP request.' );
			}
		}
	}

	public function test_field_sources_know_nothing_of_waiting_changes_permissions_or_http(): void {
		$what_a_source_does_not_know = array( 'Entries', 'StagedChanges', 'Permissions', 'FieldDetector', 'FieldValues', 'RestController' );
		$broken_rules                = self::dependencies_that_break_a_rule(
			static fn( string $class_name, string $dependency ) => self::is_in_layer( $class_name, 'Sources' )
				&& ( in_array( $dependency, $what_a_source_does_not_know, true ) || self::is_in_layer( $dependency, 'Entries' ) || self::is_in_layer( $dependency, 'Http' ) )
		);
		$this->assertSame( array(), $broken_rules );
	}

	public function test_field_types_know_nothing_of_where_a_value_is_stored(): void {
		$what_a_field_type_does_not_know = array( 'Entries', 'StagedChanges', 'Permissions', 'FieldDetector', 'FieldValues', 'RestController' );
		$broken_rules                    = self::dependencies_that_break_a_rule(
			static fn( string $class_name, string $dependency ) => self::is_in_layer( $class_name, 'FieldTypes' )
				&& ( in_array( $dependency, $what_a_field_type_does_not_know, true ) || self::is_in_layer( $dependency, 'Sources' ) || self::is_in_layer( $dependency, 'Entries' ) || self::is_in_layer( $dependency, 'Http' ) )
		);
		$this->assertSame( array(), $broken_rules );
	}

	public function test_the_known_exceptions_to_the_layers_still_exist_so_the_list_only_shrinks(): void {
		foreach ( self::KNOWN_DEPENDENCIES_AGAINST_THE_LAYERS_TO_REMOVE as $known_exception ) {
			[ $class_name, $dependency ] = explode( ' -> ', $known_exception );
			$this->assertContains( $dependency, self::short_names_of_dependencies( 'CollectionsDashboard\\' . $class_name ), "Remove '$known_exception' from the known exceptions: it is gone." );
		}
	}

	public function test_only_staged_changes_knows_where_waiting_changes_are_stored(): void {
		$classes_that_name_the_storage = array_values(
			array_filter(
				self::plugin_classes()->names(),
				static fn( string $class_name ) => str_contains( self::plugin_classes()->source_of( $class_name ), '_wpcollections_staged' )
			)
		);
		$this->assertSame( array( 'CollectionsDashboard\StagedChanges' ), $classes_that_name_the_storage );
	}

	public function test_services_are_created_only_in_plugin_start(): void {
		$services_built_elsewhere = array();
		foreach ( self::plugin_classes()->names() as $class_name ) {
			$builder = PluginClasses::short_name( $class_name );
			if ( 'Plugin' === $builder ) {
				continue;
			}
			preg_match_all( '/\bnew\s+\\\\?(?:CollectionsDashboard\\\\)?(' . implode( '|', self::SERVICES_CREATED_ONCE_IN_PLUGIN_START ) . ')\s*\(/', self::plugin_classes()->source_of( $class_name ), $matches );
			foreach ( array_unique( $matches[1] ) as $service ) {
				$description = "$builder builds $service";
				if ( ! in_array( $description, self::KNOWN_SERVICES_BUILT_OUTSIDE_PLUGIN_START_TO_REMOVE, true ) ) {
					$services_built_elsewhere[] = $description;
				}
			}
		}
		$this->assertSame( array(), $services_built_elsewhere, 'Pass the service in through the constructor; Plugin::start() creates it.' );
	}

	public static function every_plugin_class(): array {
		return array_map( static fn( string $class_name ) => array( $class_name ), ( new PluginClasses( dirname( __DIR__, 2 ) . '/includes' ) )->names() );
	}

	#[DataProvider( 'every_plugin_class' )]
	public function test_the_namespace_matches_the_folder_so_the_autoloader_finds_the_class( string $class_name ): void {
		$expected_namespace = substr( $class_name, 0, (int) strrpos( $class_name, '\\' ) );
		$this->assertSame( $expected_namespace, self::plugin_classes()->declared_namespace( $class_name ) );
	}

	#[DataProvider( 'every_plugin_class' )]
	public function test_a_class_is_final_abstract_or_an_interface_unless_it_is_made_to_be_extended( string $class_name ): void {
		$kind = self::plugin_classes()->declared_kind( $class_name );
		if ( in_array( PluginClasses::short_name( $class_name ), self::CLASSES_MADE_TO_BE_EXTENDED, true ) ) {
			$this->assertSame( 'class', $kind );
			return;
		}
		$this->assertContains( $kind, array( 'final class', 'abstract class', 'interface' ) );
	}

	public function test_the_classes_made_to_be_extended_are_extended(): void {
		$parents = array_map( static fn( string $class_name ) => self::plugin_classes()->parent_of( $class_name ), self::plugin_classes()->names() );
		foreach ( self::CLASSES_MADE_TO_BE_EXTENDED as $class_made_to_be_extended ) {
			$this->assertContains( 'CollectionsDashboard\\' . $class_made_to_be_extended, $parents );
		}
	}

	public function test_every_route_class_is_registered(): void {
		$route_classes = array_filter(
			self::plugin_classes()->names(),
			static fn( string $class_name ) => 'Http' === PluginClasses::layer_of( $class_name ) && 'final class' === self::plugin_classes()->declared_kind( $class_name )
		);
		$this->assertNotEmpty( $route_classes );
		$classes_that_create_routes = array_merge(
			self::short_names_of_dependencies( 'CollectionsDashboard\RestController' ),
			self::short_names_of_dependencies( 'CollectionsDashboard\Plugin' )
		);
		foreach ( $route_classes as $route_class ) {
			$this->assertContains( PluginClasses::short_name( $route_class ), $classes_that_create_routes, 'Create it in RestController or Plugin::start(), or its routes never exist.' );
		}
	}
}
