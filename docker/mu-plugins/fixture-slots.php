<?php
/**
 * Plugin Name: Fixture: slots
 * Description: Shows agency branding in the Collections app through its slots (see docs/SLOTS.md):
 * a "made by" card at the bottom of the sidebar and a support line in the footer.
 */

add_action(
	'init',
	static function (): void {
		if ( ! function_exists( 'wpcollections_add_to_slot' ) ) {
			return;
		}
		wpcollections_add_to_slot(
			'sidebar.bottom',
			'<a href="https://studio.example" target="_blank" rel="noreferrer" style="display: flex; align-items: center; gap: 10px; padding: 10px; border: 1px solid #94a3b8; border-radius: 8px; text-decoration: none">'
			. '<span style="width: 28px; height: 28px; border-radius: 7px; background: #0f172a; color: #f472b6; display: inline-flex; align-items: center; justify-content: center; font-weight: 700">S</span>'
			. '<span><strong style="display: block; color: inherit">Studio Example</strong>Website by our team</span></a>'
		);
		wpcollections_add_to_slot( 'footer', '<p>Questions about your website? Mail <a href="mailto:support@studio.example">support@studio.example</a> or call 020 123 4567.</p>' );
	}
);

add_action(
	'wpcollections_enqueue_scripts',
	static function (): void {
		wp_register_script( 'fixture-slots', false, array(), '1', true );
		wp_enqueue_script( 'fixture-slots' );
		wp_add_inline_script(
			'fixture-slots',
			<<<'JS'
wpCollections.registerSlot( 'sidebar.top', function ( props ) {
	var h = wpCollections.React.createElement;
	return props.canAdminister ? null : h( 'span', null, 'Hi ' + props.person.name + '. Saved changes go live when you publish them.' );
} );
JS
		);
	}
);
