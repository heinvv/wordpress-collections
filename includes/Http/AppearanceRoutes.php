<?php

namespace CollectionsDashboard\Http;

use WP_Error;
use WP_REST_Request;
use CollectionsDashboard\Appearance;
use CollectionsDashboard\AppearanceAdmin;
use CollectionsDashboard\FieldDetector;
use CollectionsDashboard\Settings;
use CollectionsDashboard\SlotContent;

final class AppearanceRoutes extends AdminRoutes {

	public function __construct(
		private Settings $settings,
		private FieldDetector $detector,
		private AppearanceAdmin $appearance
	) {}

	public function register(): void {
		$this->admin_route( 'GET', '/admin/appearance', array( $this, 'appearance' ) );
		$this->admin_route( 'PUT', '/admin/appearance', array( $this, 'save_appearance' ) );
		$this->admin_route( 'POST', '/admin/appearance/templates', array( $this, 'save_template' ) );
		$this->admin_route( 'DELETE', '/admin/appearance/templates/(?P<id>[a-z0-9-]+)', array( $this, 'delete_template' ) );
	}

	public function appearance(): array {
		$stored  = Appearance::stored();
		$presets = array();
		foreach ( Appearance::preset_details() as $name => [ $label, $description, $corners, $density, $font, $style, $headings ] ) {
			$presets[] = compact( 'name', 'label', 'description', 'corners', 'density', 'font', 'style', 'headings' );
		}
		$image = static fn( int $id ): ?string => $id ? ( wp_get_attachment_image_url( $id, 'thumbnail' ) ?: null ) : null;
		return array(
			'theme'            => $stored['theme'],
			'css'              => $stored['css'],
			'brand'            => $stored['brand'],
			'brandImages'      => array(
				'logo'     => $image( $stored['brand']['logo'] ),
				'logoDark' => $image( $stored['brand']['logoDark'] ),
			),
			'login'            => $stored['login'],
			'loginImage'       => $stored['login']['image'] ? ( wp_get_attachment_image_url( $stored['login']['image'], 'large' ) ?: null ) : null,
			'signInPreviewUrl' => add_query_arg( AppearanceAdmin::PREVIEW, '1', $this->settings->url( 'sign-in' ) ),
			'site'             => array(
				'name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'icon' => get_site_icon_url( 96 ) ?: null,
			),
			'templates'        => $stored['templates'],
			'slotContent'      => SlotContent::stored(),
			'slotContentLogo'  => SlotContent::logo_url( SlotContent::stored()['madeBy']['logo'] ),
			'canEditCss'       => Appearance::can_edit_css(),
			'changedByCode'    => wp_json_encode( Appearance::theme() ) !== wp_json_encode( $stored['theme'] ),
			'defaults'         => Appearance::defaults(),
			'presets'          => $presets,
			'previewUrl'       => add_query_arg( AppearanceAdmin::PREVIEW, '1', $this->settings->url( $this->preview_entry_page() ) ),
		);
	}

	private function preview_entry_page(): string {
		$enabled_post_types       = array_column( array_filter( $this->detector->collections(), static fn( array $collection ) => $collection['enabled'] ), 'name' );
		$entry_chosen_by_a_plugin = (int) apply_filters( 'wpcollections_appearance_preview_entry', 0 );
		if ( $entry_chosen_by_a_plugin && in_array( get_post_type( $entry_chosen_by_a_plugin ), $enabled_post_types, true ) ) {
			return 'content/' . get_post_type( $entry_chosen_by_a_plugin ) . '/' . $entry_chosen_by_a_plugin;
		}
		foreach ( $this->detector->collections() as $collection ) {
			if ( ! $collection['enabled'] ) {
				continue;
			}
			$newest = get_posts(
				array(
					'post_type'      => $collection['name'],
					'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
					'posts_per_page' => 1,
					'orderby'        => 'modified',
					'fields'         => 'ids',
				)
			);
			if ( $newest ) {
				return 'content/' . $collection['name'] . '/' . $newest[0];
			}
		}
		return '';
	}

	public function save_appearance( WP_REST_Request $request ): array|WP_Error {
		$sent = array( 'theme' => (array) ( $request['theme'] ?? array() ) );
		foreach ( array( 'brand', 'login', 'slotContent' ) as $key ) {
			if ( is_array( $request[ $key ] ) ) {
				$sent[ $key ] = $request[ $key ];
			}
		}
		if ( is_string( $request['css'] ) ) {
			$sent['css'] = $request['css'];
		}
		return self::told( $this->appearance->save( $sent ) );
	}

	public function save_template( WP_REST_Request $request ): array|WP_Error {
		$result = Appearance::save_template( (string) $request['name'], (array) ( $request['theme'] ?? array() ), is_string( $request['css'] ) ? $request['css'] : '' );
		return self::told( is_wp_error( $result ) ? array( 'error', $result->get_error_message() ) : array( 'success', __( 'Template saved.', 'collections-dashboard' ) ) );
	}

	public function delete_template( WP_REST_Request $request ): array|WP_Error {
		return Appearance::delete_template( (string) $request['id'] )
			? self::told( array( 'success', __( 'Template deleted.', 'collections-dashboard' ) ) )
			: new WP_Error( 'wpcollections_admin', __( 'There is no such template.', 'collections-dashboard' ), array( 'status' => 404 ) );
	}
}
