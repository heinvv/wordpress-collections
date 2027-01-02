<?php

namespace CollectionsDashboard\Tests\Integration;

final class ReadOnlyFieldsTest extends RestTestCase {

	private const GROUP = 'group_read_only';

	public function set_up(): void {
		parent::set_up();
		acf_add_local_field_group(
			array(
				'key'      => self::GROUP,
				'title'    => 'Extra',
				'fields'   => array(
					array( 'key' => 'field_ro_map', 'name' => 'where', 'label' => 'Where', 'type' => 'google_map' ),
					array( 'key' => 'field_ro_notes', 'name' => 'notes', 'label' => 'Notes', 'type' => 'textarea' ),
				),
				'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'post' ) ) ),
			)
		);
		update_option( 'wpcollections_settings', array( 'collections' => array(), 'test' => $this->name() ) );
	}

	public function tear_down(): void {
		acf_remove_local_field_group( self::GROUP );
		unregister_post_meta( 'post', 'locked_code' );
		delete_option( 'wpcollections_settings' );
		parent::tear_down();
	}

	private function notices( int $post ): array {
		$detail = $this->call( 'GET', '/items/entry/' . $post )->get_data();
		$this->assertArrayHasKey( 'fields', $detail, (string) wp_json_encode( $detail ) );
		return array_column( $detail['fields'], 'notice', 'id' );
	}

	public function test_a_kind_of_field_the_app_cannot_edit_says_so(): void {
		$this->person( 'editor' );

		$this->assertSame( 'This kind of field can only be changed in WordPress.', $this->notices( self::factory()->post->create() )['acf:field_ro_map'] );
	}

	public function test_content_made_with_blocks_or_elementor_is_changed_in_wordpress(): void {
		$this->person( 'editor' );
		$blocks    = self::factory()->post->create( array( 'post_content' => '<!-- wp:paragraph --><p>Hi</p><!-- /wp:paragraph -->' ) );
		$elementor = self::factory()->post->create( array( 'post_content' => 'Designed' ) );
		update_post_meta( $elementor, '_elementor_edit_mode', 'builder' );

		$this->assertStringContainsString( 'made with blocks', $this->notices( $blocks )['core:post_content'] );
		$this->assertStringContainsString( 'designed in Elementor', $this->notices( $elementor )['core:post_content'] );
		$this->assertSame( '', $this->notices( self::factory()->post->create( array( 'post_content' => 'Plain' ) ) )['core:post_content'] );
	}

	public function test_text_with_embedded_code_is_only_changed_by_someone_who_may_post_html(): void {
		$this->person( 'administrator' );
		$post = self::factory()->post->create( array( 'post_content' => 'Watch <iframe src="https://video.example/1"></iframe>' ) );
		update_post_meta( $post, 'notes', 'A form: <form action="/x"></form>' );
		update_post_meta( $post, '_notes', 'field_ro_notes' );

		$editor_without_unfiltered_html = static fn( array $caps, string $cap ) => 'unfiltered_html' === $cap ? array( 'do_not_allow' ) : $caps;
		add_filter( 'map_meta_cap', $editor_without_unfiltered_html, 10, 2 );
		$this->person( 'editor' );
		$notices = $this->notices( $post );
		remove_filter( 'map_meta_cap', $editor_without_unfiltered_html, 10 );
		$this->assertStringContainsString( 'embedded code', $notices['core:post_content'] );
		$this->assertStringContainsString( 'embedded code', $notices['acf:field_ro_notes'] );

		$this->person( 'administrator' );
		$this->assertSame( '', $this->notices( $post )['acf:field_ro_notes'] );
		$this->assertSame( '', $this->notices( $post )['core:post_content'] );
	}

	public function test_a_meta_field_whose_plugin_refuses_changes_is_read_only(): void {
		register_post_meta( 'post', 'locked_code', array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'auth_callback' => static fn() => false ) );
		$post = self::factory()->post->create();
		update_post_meta( $post, 'locked_code', 'ABC' );
		$this->person( 'editor' );

		$this->assertSame( 'The plugin or theme that added this field does not let you change it.', $this->notices( $post )['meta:locked_code'] );
	}
}
