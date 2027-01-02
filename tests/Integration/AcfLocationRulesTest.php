<?php

namespace CollectionsDashboard\Tests\Integration;

use CollectionsDashboard\Sources\AcfSource;

final class AcfLocationRulesTest extends RestTestCase {

	private AcfSource $acf;

	private array $groups = array();

	public function set_up(): void {
		parent::set_up();
		$this->acf = new AcfSource();
	}

	public function tear_down(): void {
		foreach ( $this->groups as $key ) {
			acf_remove_local_field_group( $key );
		}
		parent::tear_down();
	}

	private static function rule( string $param, string $value, string $operator = '==' ): array {
		return array( 'param' => $param, 'operator' => $operator, 'value' => $value );
	}

	private function group( string $name, array $location, array $fields = array() ): array {
		$key            = 'group_rules_' . $name . '_' . $this->name();
		$this->groups[] = $key;
		acf_add_local_field_group(
			array(
				'key'      => $key,
				'title'    => ucfirst( $name ),
				'fields'   => $fields ?: array( array( 'key' => 'field_' . $key, 'name' => $name, 'label' => ucfirst( $name ), 'type' => 'text' ) ),
				'location' => $location,
			)
		);
		return acf_get_field_group( $key );
	}

	private function field_ids( string $post_type, int $post_id = 0 ): array {
		return array_column( $this->acf->fields( $post_type, $post_id ), 'id' );
	}

	private function has_group( string $post_type, array $group ): bool {
		return in_array( $group['title'], array_column( $this->acf->fields( $post_type ), 'group' ), true );
	}

	public function test_tabs_and_accordions_name_the_section_of_the_fields_after_them(): void {
		$this->group(
			'sections',
			array( array( self::rule( 'post_type', 'post' ) ) ),
			array(
				array( 'key' => 'field_sec_tab', 'name' => '', 'label' => 'Details', 'type' => 'tab' ),
				array( 'key' => 'field_sec_size', 'name' => 'size', 'label' => 'Size', 'type' => 'text' ),
				array( 'key' => 'field_sec_note', 'name' => '', 'label' => 'Read this', 'type' => 'message' ),
				array( 'key' => 'field_sec_line', 'name' => '', 'label' => '', 'type' => 'separator' ),
				array( 'key' => 'field_sec_more', 'name' => '', 'label' => 'More', 'type' => 'accordion' ),
				array( 'key' => 'field_sec_colour', 'name' => 'colour', 'label' => 'Colour', 'type' => 'text' ),
				array( 'key' => 'field_sec_end', 'name' => '', 'label' => '', 'type' => 'accordion', 'endpoint' => 1 ),
				array( 'key' => 'field_sec_after', 'name' => 'after', 'label' => 'After', 'type' => 'text' ),
			)
		);

		$fields = array_column( $this->acf->fields( 'post' ), 'section', 'id' );

		$this->assertSame( array( 'acf:field_sec_size' => 'Details', 'acf:field_sec_colour' => 'More', 'acf:field_sec_after' => '' ), $fields );
	}

	public function test_the_acf_wrapper_width_is_where_the_width_of_a_field_starts(): void {
		$field_of_width = static fn( string $name, string $percent ) => array( 'key' => 'field_width_' . $name, 'name' => $name, 'label' => ucfirst( $name ), 'type' => 'text', 'wrapper' => array( 'width' => $percent ) );
		$this->group(
			'widths',
			array( array( self::rule( 'post_type', 'post' ) ) ),
			array( $field_of_width( 'third', '33' ), $field_of_width( 'half', '50' ), $field_of_width( 'full', '100' ), $field_of_width( 'unset', '' ) )
		);

		$fields = array_column( $this->acf->fields( 'post' ), null, 'id' );

		$this->assertSame( 'third', $fields['acf:field_width_third']['width'] );
		$this->assertSame( 'half', $fields['acf:field_width_half']['width'] );
		$this->assertSame( 'full', $fields['acf:field_width_full']['width'] );
		$this->assertArrayNotHasKey( 'width', $fields['acf:field_width_unset'] );
	}

	public function test_page_rules_apply_to_pages_only_and_are_put_in_words(): void {
		$group = $this->group( 'contact', array( array( self::rule( 'page_template', 'contact.php' ) ) ) );

		$this->assertTrue( $this->has_group( 'page', $group ) );
		$this->assertFalse( $this->has_group( 'post', $group ) );
		$this->assertSame( 'Page Template is contact.php', $this->acf->where( $group, 'page' ) );
	}

	public function test_a_rule_that_does_not_match_leaves_out_its_set_of_rules_in_words(): void {
		$group = $this->group(
			'either',
			array(
				array( self::rule( 'post_type', 'page' ) ),
				array( self::rule( 'post_type', 'post' ), self::rule( 'post_status', 'draft' ) ),
				array( self::rule( 'post_type', 'post' ), self::rule( 'post_status', 'draft' ) ),
			)
		);

		$this->assertSame( 'Post Status is Draft', $this->acf->where( $group, 'post' ) );
		$this->assertSame( '', $this->acf->where( $group, 'page' ) );
	}

	public function test_a_rule_about_one_entry_names_it_from_the_grouped_choices_of_acf(): void {
		$about = self::factory()->post->create( array( 'post_type' => 'page', 'post_title' => 'About us' ) );
		$group = $this->group( 'about', array( array( self::rule( 'page', (string) $about ) ) ) );
		$post  = self::factory()->post->create( array( 'post_title' => 'One post' ) );
		$not   = $this->group( 'not_one', array( array( self::rule( 'post', (string) $post, '!=' ) ) ) );

		$this->assertSame( 'Page is About us', $this->acf->where( $group, 'page' ) );
		$this->assertTrue( $this->has_group( 'page', $not ), 'Every entry but one.' );
		$this->assertStringContainsString( 'is not One post', $this->acf->where( $not, 'post' ) );
	}

	public function test_a_rule_about_one_post_applies_to_its_post_type(): void {
		$post  = self::factory()->post->create();
		$group = $this->group( 'one_post', array( array( self::rule( 'post', (string) $post ) ) ) );

		$this->assertTrue( $this->has_group( 'post', $group ) );
		$this->assertFalse( $this->has_group( 'page', $group ) );
	}

	public function test_a_post_format_rule_applies_where_post_formats_are_supported(): void {
		$group = $this->group( 'video', array( array( self::rule( 'post_format', 'video' ) ) ) );

		$this->assertTrue( $this->has_group( 'post', $group ) );
		$this->assertFalse( $this->has_group( 'page', $group ) );
	}

	public function test_rules_about_the_person_are_not_about_entries(): void {
		$alone    = $this->group( 'admins', array( array( self::rule( 'current_user_role', 'administrator' ) ) ) );
		$combined = $this->group( 'admin_posts', array( array( self::rule( 'post_type', 'post' ), self::rule( 'current_user', 'logged_in' ) ) ) );

		$this->assertFalse( $this->has_group( 'post', $alone ) );
		$this->assertTrue( $this->has_group( 'post', $combined ) );
		$this->assertSame( '', $this->acf->where( $combined, 'post' ) );
	}

	public function test_a_rule_this_app_does_not_know_never_applies(): void {
		$group = $this->group( 'menus', array( array( self::rule( 'nav_menu', 'primary' ) ) ) );

		$this->assertFalse( $this->has_group( 'post', $group ) );
	}

	public function test_not_in_a_category_becomes_a_condition_on_the_category_field(): void {
		$news  = self::factory()->category->create( array( 'slug' => 'news-' . strtolower( $this->name() ) ) );
		$group = $this->group( 'not_news', array( array( self::rule( 'post_category', 'category:' . get_term( $news )->slug, '!=' ) ) ) );

		$this->assertSame( array( array( array( 'field' => 'taxonomy:category', 'operator' => '!=', 'value' => (string) $news ) ) ), $this->acf->fields( 'post' )[0]['conditions'] );
		$this->assertSame( 'Post Category is not ' . get_term( $news )->name, $this->acf->where( $group, 'post' ) );
	}

	public function test_not_uncategorized_also_needs_some_category(): void {
		$this->group( 'categorised', array( array( self::rule( 'post_category', 'category:uncategorized', '!=' ) ) ) );

		$this->assertSame(
			array( array( array( 'field' => 'taxonomy:category', 'operator' => '!=', 'value' => '1' ), array( 'field' => 'taxonomy:category', 'operator' => '!=empty', 'value' => '' ) ) ),
			$this->acf->fields( 'post' )[0]['conditions']
		);
	}

	public function test_a_category_rule_on_a_post_type_without_categories(): void {
		$in  = $this->group( 'in_news', array( array( self::rule( 'post_category', 'category:uncategorized' ) ) ) );
		$out = $this->group( 'out_news', array( array( self::rule( 'post_category', 'category:uncategorized', '!=' ) ) ) );

		$this->assertFalse( $this->has_group( 'page', $in ), 'Pages are never in a category.' );
		$this->assertTrue( $this->has_group( 'page', $out ), 'Pages are never in it either.' );
	}

	public function test_a_rule_about_a_term_that_is_gone_never_applies(): void {
		$group = $this->group( 'gone', array( array( self::rule( 'post_category', 'category:no-such-category' ) ) ) );

		$this->assertFalse( $this->has_group( 'post', $group ) );
	}

	public function test_an_inactive_group_is_left_out(): void {
		$key            = 'group_rules_inactive_' . $this->name();
		$this->groups[] = $key;
		acf_add_local_field_group(
			array(
				'key'      => $key,
				'title'    => 'Inactive',
				'active'   => false,
				'fields'   => array( array( 'key' => 'field_inactive', 'name' => 'inactive', 'label' => 'Inactive', 'type' => 'text' ) ),
				'location' => array( array( self::rule( 'post_type', 'post' ) ) ),
			)
		);

		$this->assertNotContains( 'acf:field_inactive', $this->field_ids( 'post' ) );
	}

	public function test_with_an_entry_acf_decides_the_rules(): void {
		$group = $this->group( 'drafts', array( array( self::rule( 'post_type', 'post' ), self::rule( 'post_status', 'draft' ) ) ) );
		$field = 'acf:field_' . $group['key'];
		$draft = self::factory()->post->create( array( 'post_status' => 'draft' ) );
		$live  = self::factory()->post->create( array( 'post_status' => 'publish' ) );

		$this->assertContains( $field, $this->field_ids( 'post', $draft ) );
		$this->assertNotContains( $field, $this->field_ids( 'post', $live ) );
		$this->assertContains( $field, $this->field_ids( 'post' ), 'Without an entry, the status could still match.' );
	}
}
