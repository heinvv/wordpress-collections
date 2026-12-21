<?php

namespace WordPressCollections;

/**
 * Collections → Appearance in wp-admin: the theme and custom CSS of the app. The app is shown
 * beside the options, and every change is tried on it there before it is saved, like the
 * Customizer does for the website.
 */
final class AppearanceAdmin {

	public const SLUG      = 'wordpress-collections-appearance';
	private const ACTION   = 'wpcollections_appearance';
	private const NOTICE   = 'wpcollections_appearance_notice_';
	/** The app listens for preview messages only when it was opened with this query argument. */
	public const PREVIEW   = 'wpcollections_preview';

	public function __construct( private Settings $settings ) {}

	public static function url(): string {
		return admin_url( 'admin.php?page=' . self::SLUG );
	}

	public function register(): void {
		// After Setup, which comes right under "Open Collections".
		add_action( 'admin_menu', array( $this, 'add_menu' ), 12 );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	public function add_menu(): void {
		global $submenu;
		add_submenu_page( AdminMenu::SLUG, __( 'Appearance', 'wordpress-collections' ), __( 'Appearance', 'wordpress-collections' ), Role::ADMINISTER, self::SLUG, array( $this, 'render' ) );
		$items = $submenu[ AdminMenu::SLUG ] ?? array();
		$mine  = array_filter( $items, static fn( array $item ) => self::SLUG === $item[2] );
		$setup = array_filter( $items, static fn( array $item ) => SetupAdmin::SLUG === $item[2] );
		$rest  = array_diff_key( $items, $mine );
		$at    = $setup ? array_search( array_key_first( $setup ), array_keys( $rest ), true ) + 1 : 1;
		// phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$submenu[ AdminMenu::SLUG ] = array_merge( array_slice( $rest, 0, $at ), $mine, array_slice( $rest, $at ) );
	}

	public function enqueue( string $hook ): void {
		if ( ! str_ends_with( $hook, '_page_' . self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		$editor = Appearance::can_edit_css() ? wp_enqueue_code_editor( array( 'type' => 'text/css' ) ) : false;
		wp_add_inline_script( 'wp-color-picker', $this->script( $editor ) );
		wp_add_inline_style( 'wp-color-picker', $this->style() );
	}

	public function handle(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change how Collections looks.', 'wordpress-collections' ), 403 );
		}
		check_admin_referer( self::ACTION );
		set_transient( self::NOTICE . get_current_user_id(), $this->save( wp_unslash( $_POST ) ), MINUTE_IN_SECONDS );
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Saves what the form sent, and returns the notice to show: its kind and text.
	 *
	 * @param array $sent The form's fields, unslashed.
	 */
	public function save( array $sent ): array {
		$theme  = array(
			'preset'  => sanitize_key( $sent['preset'] ?? '' ),
			'corners' => sanitize_key( $sent['corners'] ?? '' ),
			'density' => sanitize_key( $sent['density'] ?? '' ),
			'font'    => sanitize_key( $sent['font'] ?? '' ),
			'accent'  => empty( $sent['use_accent'] ) ? '' : (string) ( $sent['accent'] ?? '' ),
		);
		$css    = isset( $sent['css'] ) && is_string( $sent['css'] ) ? $sent['css'] : null;
		$result = Appearance::save( $theme, $css );
		return is_wp_error( $result ) ? array( 'error', $result->get_error_message() ) : array( 'success', __( 'Appearance saved. Everyone sees it from the next page they open.', 'wordpress-collections' ) );
	}

	private function show_notice(): void {
		$notice = get_transient( self::NOTICE . get_current_user_id() );
		if ( ! $notice ) {
			return;
		}
		delete_transient( self::NOTICE . get_current_user_id() );
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $notice[0] ), esc_html( $notice[1] ) );
	}

	/** A group of radio buttons for one setting. */
	private static function choice( string $name, string $legend, array $options, string $value ): void {
		?>
		<fieldset class="wpcollections-choice">
			<legend><?php echo esc_html( $legend ); ?></legend>
			<?php foreach ( $options as $option => $label ) : ?>
				<label><input type="radio" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $option ); ?>" <?php checked( $value, $option ); ?>> <?php echo esc_html( $label ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<?php
	}

	public function render(): void {
		if ( ! current_user_can( Role::ADMINISTER ) ) {
			wp_die( esc_html__( 'You cannot change how Collections looks.', 'wordpress-collections' ), 403 );
		}
		$stored  = Appearance::stored();
		$theme   = $stored['theme'];
		$preview = add_query_arg( self::PREVIEW, '1', $this->settings->url() );
		$changed = Appearance::theme() !== $theme;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Appearance', 'wordpress-collections' ); ?></h1>
			<?php $this->show_notice(); ?>
			<p><?php esc_html_e( 'How Collections looks for everyone who signs in. The preview changes while you choose; others see it once you save.', 'wordpress-collections' ); ?></p>
			<?php if ( $changed ) : ?>
				<div class="notice notice-info inline"><p><?php esc_html_e( 'Code on this site changes the theme with the wpcollections_theme filter, so the app may look different from what is chosen here.', 'wordpress-collections' ); ?></p></div>
			<?php endif; ?>
			<div class="wpcollections-appearance">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wpcollections-appearance-form">
					<?php wp_nonce_field( self::ACTION ); ?>
					<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">

					<fieldset class="wpcollections-presets">
						<legend><h2><?php esc_html_e( 'Theme', 'wordpress-collections' ); ?></h2></legend>
						<?php foreach ( Appearance::preset_details() as $name => [ $label, $description, $corners, $density ] ) : ?>
							<label class="wpcollections-preset">
								<input type="radio" name="preset" value="<?php echo esc_attr( $name ); ?>" data-corners="<?php echo esc_attr( $corners ); ?>" data-density="<?php echo esc_attr( $density ); ?>" <?php checked( $theme['preset'], $name ); ?>>
								<span><strong><?php echo esc_html( $label ); ?></strong><br><span class="description"><?php echo esc_html( $description ); ?></span></span>
							</label>
						<?php endforeach; ?>
					</fieldset>

					<h2><?php esc_html_e( 'Details', 'wordpress-collections' ); ?></h2>
					<?php
					self::choice(
						'corners',
						__( 'Corners', 'wordpress-collections' ),
						array(
							'square'  => __( 'Square', 'wordpress-collections' ),
							'default' => __( 'Default', 'wordpress-collections' ),
							'round'   => __( 'Round', 'wordpress-collections' ),
						),
						$theme['corners']
					);
					self::choice(
						'density',
						__( 'Density', 'wordpress-collections' ),
						array(
							'comfortable' => __( 'Comfortable', 'wordpress-collections' ),
							'compact'     => __( 'Compact', 'wordpress-collections' ),
						),
						$theme['density']
					);
					self::choice(
						'font',
						__( 'Font', 'wordpress-collections' ),
						array(
							'geist'  => 'Geist',
							'system' => __( 'System font', 'wordpress-collections' ),
						),
						$theme['font']
					);
					?>
					<fieldset class="wpcollections-choice">
						<legend><?php esc_html_e( 'Accent colour', 'wordpress-collections' ); ?></legend>
						<label><input type="checkbox" name="use_accent" value="1" <?php checked( '' !== $theme['accent'] ); ?>> <?php esc_html_e( 'Use an accent colour', 'wordpress-collections' ); ?></label>
						<div class="wpcollections-accent"<?php echo '' === $theme['accent'] ? ' hidden' : ''; ?>>
							<input type="text" name="accent" value="<?php echo esc_attr( $theme['accent'] ?: '#2563eb' ); ?>" aria-label="<?php esc_attr_e( 'Accent colour', 'wordpress-collections' ); ?>">
						</div>
						<p class="description"><?php esc_html_e( 'For the main button and selected choices. Amber stays for changes that are not on the website yet, and red for problems.', 'wordpress-collections' ); ?></p>
					</fieldset>

					<h2><label for="wpcollections-css"><?php esc_html_e( 'Custom CSS', 'wordpress-collections' ); ?></label></h2>
					<p class="description">
						<?php
						printf(
							/* translators: 1, 2, 3: CSS variable names, 4: CSS selector */
							esc_html__( "Added after the app's own styles. Colours and corners are CSS variables, such as %1\$s, %2\$s and %3\$s; set them under %4\$s for dark mode.", 'wordpress-collections' ),
							'<code>--wpc-background</code>',
							'<code>--wpc-ink</code>',
							'<code>--wpc-radius-control</code>',
							'<code>[data-color-scheme="dark"]</code>'
						);
						?>
					</p>
					<?php if ( Appearance::can_edit_css() ) : ?>
						<textarea id="wpcollections-css" name="css" rows="10" class="large-text code" spellcheck="false" placeholder=":root { --wpc-sidebar: #f4f1ec; }"><?php echo esc_textarea( $stored['css'] ); ?></textarea>
					<?php else : ?>
						<p><?php esc_html_e( 'Only people who may edit CSS on this site can change it.', 'wordpress-collections' ); ?></p>
					<?php endif; ?>

					<p class="submit">
						<?php submit_button( __( 'Save appearance', 'wordpress-collections' ), 'primary', 'submit', false ); ?>
						<button type="button" class="button" id="wpcollections-defaults" data-defaults="<?php echo esc_attr( wp_json_encode( Appearance::defaults() ) ); ?>"><?php esc_html_e( 'Back to the default theme', 'wordpress-collections' ); ?></button>
					</p>
					<p class="description"><?php esc_html_e( 'Back to the default theme changes the choices above and keeps the custom CSS. Save to apply it.', 'wordpress-collections' ); ?></p>
				</form>
				<div class="wpcollections-preview">
					<iframe id="wpcollections-preview" src="<?php echo esc_url( $preview ); ?>" title="<?php esc_attr_e( 'Preview of Collections', 'wordpress-collections' ); ?>"></iframe>
				</div>
			</div>
		</div>
		<?php
	}

	private function style(): string {
		return '.wpcollections-appearance{display:grid;grid-template-columns:minmax(300px,380px) 1fr;gap:24px;align-items:start}'
			. '.wpcollections-preview{position:sticky;top:46px}'
			. '.wpcollections-preview iframe{width:100%;height:calc(100vh - 140px);min-height:520px;border:1px solid #c3c4c7;border-radius:4px;background:#fff}'
			. '.wpcollections-presets{margin:0 0 8px}.wpcollections-presets legend h2{margin:0 0 8px}'
			. '.wpcollections-preset{display:flex;gap:8px;align-items:flex-start;padding:8px 10px;margin-bottom:6px;border:1px solid #c3c4c7;border-radius:4px;background:#fff;cursor:pointer}'
			. '.wpcollections-preset:has(input:checked){border-color:#2271b1;box-shadow:0 0 0 1px #2271b1}'
			. '.wpcollections-preset input{margin-top:3px}'
			. '.wpcollections-choice{margin:0 0 14px}.wpcollections-choice legend{font-weight:600;margin-bottom:4px}'
			. '.wpcollections-choice > label{display:inline-block;margin-right:14px}'
			. '.wpcollections-accent{margin-top:6px}'
			. '@media (max-width:960px){.wpcollections-appearance{grid-template-columns:1fr}.wpcollections-preview{position:static}}';
	}

	/** Sends the form's choices to the app in the frame whenever they change. */
	private function script( array|false $editor ): string {
		$origin = wp_parse_url( home_url(), PHP_URL_SCHEME ) . '://' . wp_parse_url( home_url(), PHP_URL_HOST ) . ( wp_parse_url( home_url(), PHP_URL_PORT ) ? ':' . wp_parse_url( home_url(), PHP_URL_PORT ) : '' );
		return 'jQuery(function ($) {
	var form = document.getElementById("wpcollections-appearance-form");
	var frame = document.getElementById("wpcollections-preview");
	if (!form || !frame) { return; }
	var origin = ' . wp_json_encode( $origin ) . ';
	var css = document.getElementById("wpcollections-css");
	var codeEditor = css && ' . ( $editor ? 'wp.codeEditor ? wp.codeEditor.initialize(css, ' . wp_json_encode( $editor ) . ') : null' : 'null' ) . ';
	var accent = $(form.elements.accent);
	var value = function (name) { var field = form.elements[name]; return field ? field.value : ""; };
	var send = function () {
		if (codeEditor) { codeEditor.codemirror.save(); }
		var theme = { preset: value("preset"), corners: value("corners"), density: value("density"), font: value("font"), accent: form.elements.use_accent.checked ? accent.val() : "" };
		frame.contentWindow && frame.contentWindow.postMessage({ type: "wpcollections-preview", theme: theme, css: css ? css.value : null }, origin);
	};
	accent.wpColorPicker({ change: function (event, ui) { accent.val(ui.color.toString()); send(); }, clear: send });
	form.addEventListener("change", function (event) {
		if (event.target.name === "preset") {
			form.elements.corners.value = event.target.dataset.corners;
			form.elements.density.value = event.target.dataset.density;
		}
		if (event.target.name === "use_accent") {
			form.querySelector(".wpcollections-accent").hidden = !event.target.checked;
		}
		send();
	});
	var reset = document.getElementById("wpcollections-defaults");
	reset && reset.addEventListener("click", function () {
		var defaults = JSON.parse(reset.dataset.defaults);
		["preset", "corners", "density", "font"].forEach(function (name) { form.elements[name].value = defaults[name]; });
		form.elements.use_accent.checked = defaults.accent !== "";
		form.querySelector(".wpcollections-accent").hidden = defaults.accent === "";
		send();
	});
	if (codeEditor) { codeEditor.codemirror.on("change", send); } else if (css) { css.addEventListener("input", send); }
	window.addEventListener("message", function (event) {
		if (event.origin === origin && event.data && event.data.type === "wpcollections-preview-ready") { send(); }
	});
	frame.addEventListener("load", send);
});';
	}
}
