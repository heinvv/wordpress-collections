<?php

namespace CollectionsDashboard;

final class AppearanceAbilities {

	public const CATEGORY = 'collections-appearance';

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
				'label'       => __( 'Collections appearance', 'collections-dashboard' ),
				'description' => __( 'Read and change how Collections looks: the template, colours, fonts, custom CSS and the name at the top.', 'collections-dashboard' ),
			)
		);
	}

	public function register_abilities(): void {
		$this->add(
			'get-appearance',
			__( 'Get the appearance', 'collections-dashboard' ),
			__( 'Reads how Collections looks: the current settings, the values each setting may have, the custom CSS, the name at the top, and the templates that can be applied.', 'collections-dashboard' ),
			null,
			array( $this, 'get_appearance' ),
			true
		);
		$this->add(
			'change-appearance',
			__( 'Change the appearance', 'collections-dashboard' ),
			__( 'Changes settings of how Collections looks. Settings left out keep their value. Colours are merged per mode; an empty colour goes back to the template\'s. Everyone sees the change from the next page they open; nothing waits to be published.', 'collections-dashboard' ),
			$this->object(
				array(
					'theme' => array(
						'type'                 => 'object',
						'description'          => __( 'Settings by name, with a value from the choices get-appearance lists. colors holds light and dark, each a map of colour name to a #rrggbb value.', 'collections-dashboard' ),
						'additionalProperties' => true,
					),
					'css'   => array(
						'type'        => 'string',
						'description' => __( 'The whole custom CSS, replacing what is there. Only for people who may edit CSS.', 'collections-dashboard' ),
					),
					'name'  => array(
						'type'        => 'string',
						'description' => __( 'The name at the top of the menu. Empty for the site title.', 'collections-dashboard' ),
					),
				)
			),
			array( $this, 'change_appearance' ),
			false
		);
		$this->add(
			'apply-template',
			__( 'Apply a template', 'collections-dashboard' ),
			__( 'Applies a built-in template by its name, or a saved template by its id or name. A built-in template keeps the text size and the side of the menu. A saved template also brings its custom CSS, for people who may edit CSS.', 'collections-dashboard' ),
			$this->object( array( 'template' => array( 'type' => 'string' ) ), array( 'template' ) ),
			array( $this, 'apply_template' ),
			false
		);
		$this->add(
			'save-template',
			__( 'Save the appearance as a template', 'collections-dashboard' ),
			__( 'Saves the current settings and custom CSS as a template of your own, so they can be applied again. A template with the same name is replaced.', 'collections-dashboard' ),
			$this->object( array( 'name' => array( 'type' => 'string' ) ), array( 'name' ) ),
			array( $this, 'save_template' ),
			false
		);
	}

	private function object( array $properties, array $required = array() ): array {
		return array(
			'type'                 => 'object',
			'properties'           => $properties,
			'required'             => $required,
			'additionalProperties' => false,
		);
	}

	private function add( string $name, string $label, string $description, ?array $input, callable $execute, bool $readonly ): void {
		$arguments = array(
			'label'               => $label,
			'description'         => $description,
			'category'            => self::CATEGORY,
			'execute_callback'    => $execute,
			'permission_callback' => static fn() => current_user_can( Role::ADMINISTER ),
			'meta'                => array(
				'annotations'  => array(
					'readonly'    => $readonly,
					'destructive' => false,
					'idempotent'  => true,
				),
				'show_in_rest' => true,
			),
		);
		if ( $input ) {
			$arguments['input_schema'] = $input;
		}
		Abilities::register_unless_filtered_out( $name, $arguments );
	}

	private static function choices(): array {
		return array(
			'preset'   => Appearance::PRESETS,
			'corners'  => Appearance::CORNERS,
			'density'  => Appearance::DENSITY,
			'font'     => Appearance::FONTS,
			'textSize' => Appearance::TEXT_SIZES,
			'headings' => Appearance::HEADINGS,
			'style'    => Appearance::STYLES,
			'layout'        => Appearance::LAYOUTS,
			'phoneMenu'     => Appearance::PHONE_MENUS,
			'menuIcons'     => Appearance::MENU_ICONS,
			'menuGroups'    => Appearance::MENU_GROUPS,
			'sidebarWidth'  => Appearance::SIDEBAR_WIDTHS,
			'header'        => Appearance::HEADERS,
			'sidebarColors' => Appearance::SIDEBAR_COLORS,
			'menuSearch'    => Appearance::MENU_SEARCH,
			'sidebarShape'  => Appearance::SIDEBAR_SHAPES,
			'colors'   => array(
				'modes'  => array( 'light', 'dark' ),
				'tokens' => Appearance::COLOR_TOKENS,
			),
		);
	}

	private static function templates(): array {
		$built_in = array();
		foreach ( Appearance::preset_details() as $name => [ $label, $description ] ) {
			$built_in[] = compact( 'name', 'label', 'description' );
		}
		$own = array_map( static fn( array $template ) => array_intersect_key( $template, array_flip( array( 'id', 'name' ) ) ), Appearance::stored()['templates'] );
		return array(
			'builtIn' => $built_in,
			'own'     => $own,
		);
	}

	public function get_appearance(): array {
		$stored = Appearance::stored();
		return array(
			'theme'         => $stored['theme'],
			'choices'       => self::choices(),
			'canEditCss'    => Appearance::can_edit_css(),
			'css'           => $stored['css'],
			'name'          => $stored['brand']['name'],
			'templates'     => self::templates(),
			'changedByCode' => wp_json_encode( Appearance::theme() ) !== wp_json_encode( $stored['theme'] ),
		);
	}

	private static function theme_with_changes( array $theme, array $changes ): array {
		$changed_colors = is_array( $changes['colors'] ?? null ) ? $changes['colors'] : array();
		$colors         = $theme['colors'];
		foreach ( array( 'light', 'dark' ) as $mode ) {
			if ( is_array( $changed_colors[ $mode ] ?? null ) ) {
				$colors[ $mode ] = array_merge( $colors[ $mode ], $changed_colors[ $mode ] );
			}
		}
		return array( 'colors' => $colors ) + $changes + $theme;
	}

	private function saved_or_error( bool|\WP_Error $result ): array|\WP_Error {
		return is_wp_error( $result ) ? $result : $this->get_appearance();
	}

	public function change_appearance( array $input ): array|\WP_Error {
		$stored = Appearance::stored();
		$theme  = self::theme_with_changes( $stored['theme'], is_array( $input['theme'] ?? null ) ? $input['theme'] : array() );
		$css    = is_string( $input['css'] ?? null ) ? $input['css'] : null;
		$brand  = is_string( $input['name'] ?? null ) ? array( 'name' => $input['name'] ) + $stored['brand'] : null;
		return $this->saved_or_error( Appearance::save( $theme, $css, $brand ) );
	}

	public function apply_template( array $input ): array|\WP_Error {
		$chosen = (string) $input['template'];
		$stored = Appearance::stored();
		if ( in_array( $chosen, Appearance::PRESETS, true ) ) {
			return $this->saved_or_error( Appearance::save( Appearance::theme_of_preset( $chosen, $stored['theme'] ), null ) );
		}
		foreach ( $stored['templates'] as $template ) {
			if ( $template['id'] === $chosen || $template['name'] === $chosen ) {
				$css = Appearance::can_edit_css() ? $template['css'] : null;
				return $this->saved_or_error( Appearance::save( $template['theme'], $css ) );
			}
		}
		return new \WP_Error( 'wpcollections_not_found', __( 'There is no such template.', 'collections-dashboard' ), array( 'status' => 404 ) );
	}

	public function save_template( array $input ): array|\WP_Error {
		$stored = Appearance::stored();
		$css    = Appearance::can_edit_css() ? $stored['css'] : '';
		return $this->saved_or_error( Appearance::save_template( (string) $input['name'], $stored['theme'], $css ) );
	}
}
