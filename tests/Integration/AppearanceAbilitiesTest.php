<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Appearance;

final class AppearanceAbilitiesTest extends RestTestCase {

	public function set_up(): void {
		parent::set_up();
		if ( ! function_exists( 'wp_get_ability' ) ) {
			$this->markTestSkipped( 'This WordPress has no Abilities API.' );
		}
		delete_option( 'wpcollections_appearance' );
	}

	private function run_ability( string $name, ?array $input = null ): mixed {
		$ability = wp_get_ability( 'collections-dashboard/' . $name );
		$this->assertNotNull( $ability, $name . ' is not registered' );
		return $ability->execute( $input );
	}

	private function administrator(): void {
		$this->person( 'administrator' );
		grant_super_admin( get_current_user_id() );
	}

	public function test_only_administrators_may_change_the_appearance(): void {
		$this->person( 'editor' );
		$this->assertWPError( $this->run_ability( 'get-appearance' ) );
		$this->assertWPError( $this->run_ability( 'change-appearance', array( 'theme' => array( 'font' => 'serif' ) ) ) );
		$this->assertSame( 'geist', Appearance::stored()['theme']['font'] );
	}

	public function test_it_lists_the_settings_their_choices_and_the_templates(): void {
		$this->administrator();
		$appearance = $this->run_ability( 'get-appearance' );
		$this->assertSame( Appearance::defaults()['font'], $appearance['theme']['font'] );
		$this->assertContains( 'serif', $appearance['choices']['font'] );
		$this->assertContains( 'paper', array_column( $appearance['templates']['builtIn'], 'name' ) );
		$this->assertSame( array(), $appearance['templates']['own'] );
	}

	public function test_a_change_keeps_the_settings_left_out(): void {
		$this->administrator();
		$this->run_ability(
			'change-appearance',
			array(
				'theme' => array(
					'corners' => 'round',
					'colors'  => array( 'light' => array( 'primary' => '#aa0000' ) ),
				),
			)
		);
		$changed = $this->run_ability(
			'change-appearance',
			array(
				'theme' => array(
					'font'   => 'serif',
					'colors' => array( 'light' => array( 'sidebar' => '#f0f0f0' ) ),
				),
				'css'   => '.wpc-page { gap: 2px; }',
				'name'  => 'Shop',
			)
		);
		$this->assertSame( 'round', $changed['theme']['corners'] );
		$this->assertSame( 'serif', $changed['theme']['font'] );
		$this->assertEquals(
			array(
				'primary' => '#aa0000',
				'sidebar' => '#f0f0f0',
			),
			$changed['theme']['colors']['light']
		);
		$this->assertSame( '.wpc-page { gap: 2px; }', $changed['css'] );
		$this->assertSame( 'Shop', $changed['name'] );
	}

	public function test_a_value_that_is_not_a_choice_is_left_at_the_default(): void {
		$this->administrator();
		$changed = $this->run_ability( 'change-appearance', array( 'theme' => array( 'font' => 'comic-sans' ) ) );
		$this->assertSame( 'geist', $changed['theme']['font'] );
	}

	public function test_a_built_in_template_keeps_the_text_size(): void {
		$this->administrator();
		$this->run_ability( 'change-appearance', array( 'theme' => array( 'textSize' => 18 ) ) );
		$applied = $this->run_ability( 'apply-template', array( 'template' => 'typewriter' ) );
		$this->assertSame( 'typewriter', $applied['theme']['preset'] );
		$this->assertSame( 'typewriter', $applied['theme']['font'] );
		$this->assertSame( 18, $applied['theme']['textSize'] );
	}

	public function test_a_built_in_template_keeps_the_layout_unless_it_sets_one_itself(): void {
		$this->administrator();
		$this->run_ability( 'change-appearance', array( 'theme' => array( 'layout' => 'sidebar-right', 'sidebarWidth' => 'wide' ) ) );

		$typewriter = $this->run_ability( 'apply-template', array( 'template' => 'typewriter' ) )['theme'];
		$this->assertSame( 'sidebar-right', $typewriter['layout'] );
		$this->assertSame( 'wide', $typewriter['sidebarWidth'] );

		$signal = $this->run_ability( 'apply-template', array( 'template' => 'signal' ) )['theme'];
		$this->assertSame( 'top-bar', $signal['layout'] );
		$this->assertSame( 'own', $signal['sidebarColors'] );
		$this->assertSame( 'wide', $signal['sidebarWidth'] );
	}

	public function test_it_offers_the_layout_choices(): void {
		$this->administrator();
		$choices = $this->run_ability( 'get-appearance' )['choices'];
		$this->assertContains( 'icon-rail', $choices['layout'] );
		$this->assertContains( 'tab-bar', $choices['phoneMenu'] );
		$this->assertArrayNotHasKey( 'sidebar', $choices );
	}

	public function test_a_saved_template_can_be_applied_again(): void {
		$this->administrator();
		$this->run_ability( 'change-appearance', array( 'theme' => array( 'density' => 'compact' ) ) );
		$saved = $this->run_ability( 'save-template', array( 'name' => 'Tight' ) );
		$this->assertSame( 'Tight', $saved['templates']['own'][0]['name'] );

		$this->run_ability( 'apply-template', array( 'template' => 'paper' ) );
		$applied = $this->run_ability( 'apply-template', array( 'template' => 'Tight' ) );
		$this->assertSame( 'compact', $applied['theme']['density'] );
		$this->assertWPError( $this->run_ability( 'apply-template', array( 'template' => 'nothing-like-it' ) ) );
	}
}
