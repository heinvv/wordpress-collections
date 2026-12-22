<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Translations;

/**
 * The app's texts reach wp.i18n in the site's language, from every JSON file of the plugin.
 */
final class TranslationsTest extends \WP_UnitTestCase {

	private string $first;
	private string $second;

	public function set_up(): void {
		parent::set_up();
		$this->first  = get_temp_dir() . 'wpc-lang-first-' . wp_generate_password( 6, false );
		$this->second = get_temp_dir() . 'wpc-lang-second-' . wp_generate_password( 6, false );
		wp_mkdir_p( $this->first );
		wp_mkdir_p( $this->second );
		add_filter( 'wpcollections_translation_directories', fn() => array( $this->first, $this->second ) );
	}

	public function tear_down(): void {
		foreach ( array( $this->first, $this->second ) as $directory ) {
			array_map( 'unlink', glob( $directory . '/*' ) ?: array() );
			rmdir( $directory );
		}
		wp_scripts()->remove( 'wpc-test-app' );
		parent::tear_down();
	}

	private function write( string $directory, string $name, array $messages ): void {
		$json = array(
			'domain'      => 'messages',
			'locale_data' => array( 'messages' => array( '' => array( 'domain' => 'messages', 'lang' => 'nl_NL', 'plural-forms' => 'nplurals=2; plural=(n != 1);' ) ) + $messages ),
		);
		file_put_contents( $directory . '/' . $name, wp_json_encode( $json ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_put_contents_file_put_contents
	}

	public function test_the_texts_of_every_built_file_are_put_together(): void {
		$this->write( $this->first, 'collections-dashboard-nl_NL-' . md5( 'build/app.js' ) . '.json', array( 'Save' => array( 'Opslaan' ) ) );
		$this->write( $this->first, 'collections-dashboard-nl_NL-' . md5( 'build/chunks/SetupScreen-a1b2.js' ) . '.json', array( 'Move %s up' => array( 'Zet %s hoger' ) ) );
		$this->write( $this->first, 'collections-dashboard-de_DE-' . md5( 'build/app.js' ) . '.json', array( 'Save' => array( 'Speichern' ) ) );
		$this->write( $this->first, 'other-plugin-nl_NL-' . md5( 'x.js' ) . '.json', array( 'Save' => array( 'Bewaar' ) ) );

		$data = Translations::locale_data( 'nl_NL' );

		$this->assertSame( array( 'Opslaan' ), $data['Save'] );
		$this->assertSame( array( 'Zet %s hoger' ), $data['Move %s up'] );
		$this->assertSame( 'nplurals=2; plural=(n != 1);', $data['']['plural-forms'], 'The plural rule of the language comes along' );
	}

	public function test_language_packs_win_over_the_plugins_own_files(): void {
		$this->write( $this->first, 'collections-dashboard-nl_NL-aaa.json', array( 'Save' => array( 'Opslaan' ) ) );
		$this->write( $this->second, 'collections-dashboard-nl_NL-bbb.json', array( 'Save' => array( 'Bewaren' ), 'Undo' => array( 'Ongedaan maken' ) ) );

		$data = Translations::locale_data( 'nl_NL' );

		$this->assertSame( array( 'Opslaan' ), $data['Save'] );
		$this->assertSame( array( 'Ongedaan maken' ), $data['Undo'] );
	}

	public function test_english_and_languages_without_files_need_nothing(): void {
		$this->write( $this->first, 'collections-dashboard-nl_NL-aaa.json', array( 'Save' => array( 'Opslaan' ) ) );

		$this->assertNull( Translations::locale_data( 'en_US' ) );
		$this->assertNull( Translations::locale_data( 'fr_FR' ) );
	}

	public function test_the_app_script_waits_for_wp_i18n_with_the_texts(): void {
		$this->write( $this->first, 'collections-dashboard-nl_NL-aaa.json', array( 'Save' => array( 'Opslaan' ) ) );
		add_filter( 'locale', fn() => 'nl_NL' );
		wp_register_script( 'wpc-test-app', 'https://example.org/app.js', array(), '1', true );

		Translations::attach( 'wpc-test-app' );

		$this->assertContains( 'wp-i18n', wp_scripts()->query( 'wpc-test-app' )->deps );
		$after = implode( "\n", (array) wp_scripts()->get_data( 'wp-i18n', 'after' ) );
		$this->assertStringContainsString( 'wp.i18n.setLocaleData(', $after );
		$this->assertStringContainsString( '"Opslaan"', $after );
		$this->assertStringContainsString( '"collections-dashboard"', $after );
	}
}
