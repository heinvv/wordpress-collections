<?php
/**
 * Plugin Name: Fixture: slots
 * Description: Shows agency branding in the Collections app through its slots (see docs/SLOTS.md):
 * a "made by" card at the bottom of the sidebar and a support line in the footer.
 * It uses the slot class names (wpc-card, wpc-mark, wpc-title), so it follows light and dark mode.
 */

add_action(
	'init',
	static function (): void {
		if ( ! function_exists( 'wpcollections_add_to_slot' ) ) {
			return;
		}
		wpcollections_add_to_slot(
			'sidebar.bottom',
			'<a class="wpc-card" href="https://studio.example" target="_blank" rel="noreferrer">'
			. '<span class="wpc-mark">S</span>'
			. '<span><strong class="wpc-title">Studio Example</strong>Website by our team</span></a>'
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
