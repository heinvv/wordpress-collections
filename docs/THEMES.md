# Themes

An administrator can change how the app looks under **Collections → Appearance** in the WordPress dashboard (also linked under Administrator in the app's sidebar). A theme only changes the app itself, never the public website. A developer can do the same in code with two filters.

## § Appearance

Five themes, corners, density, font and an accent colour, tried live on the page before anyone else sees them. The app takes the client's brand, not the plugin's.

![Appearance: five theme cards and the options for corners, density and font](../.wordpress-org/screenshot-6.png)

*Appearance in the WordPress dashboard: the options on the left, the app on the right.*

## What an administrator can choose

| Setting | Values | What it does |
| --- | --- | --- |
| Preset | Repository (default), Paper, Slate, Contrast, Compact | Sets the greys and lines for light and dark mode. Choosing a preset also sets its suggested corners and density. |
| Corners | Square, Default, Round | Sets the corner radius of tags, list items, controls, panels and dialogs. |
| Density | Comfortable, Compact | Compact uses smaller controls, text and table cells, so more rows fit. |
| Font | Geist, System | System uses the device's own interface font. |
| Accent | Off, or a hex colour | Colours the main buttons and selected toggles. The app darkens or lightens it until it has 3:1 contrast with the background in each mode, and picks white or near-black text for the button. Outlined and text buttons stay neutral. |
| Custom CSS | Any CSS | Added after the app's own styles. Only shown to users with the `edit_css` capability, the same one the Customizer's Additional CSS uses. |

Changes preview live in the app beside the options and only apply to everyone after **Save appearance**. The preview is the real app in a frame, opened with `?wpcollections_preview`; the page sends it each change, and it only shows them, in that frame. **Back to the default theme** puts every setting back to the default in the preview and keeps the custom CSS. It also needs a save.

Everything is stored in one option, `wpcollections_appearance`, as `{ theme, css }`. The Appearance screen (`src/admin/AppearanceScreen.tsx`) reads and saves it through `GET` and `PUT /admin/appearance`, which need the administrator permission.

## CSS variables

All colours and corner radii are CSS custom properties on `:root`, so custom CSS can change them:

- Colours: `--wpc-ink`, `--wpc-ink-hover`, `--wpc-ink-soft`, `--wpc-muted`, `--wpc-text-secondary`, `--wpc-dot`, `--wpc-dashed`, `--wpc-line-hover`, `--wpc-line-strong`, `--wpc-line-frame`, `--wpc-line`, `--wpc-line-soft`, `--wpc-hover`, `--wpc-selected`, `--wpc-sidebar`, `--wpc-subtle`, `--wpc-background`, `--wpc-error`, `--wpc-waiting`, `--wpc-waiting-text`, `--wpc-waiting-background`, `--wpc-primary`, `--wpc-primary-hover`, `--wpc-primary-text`.
- Corners: `--wpc-radius-tag`, `--wpc-radius-item`, `--wpc-radius-control`, `--wpc-radius-panel`, `--wpc-radius-dialog`.

MUI's own palette variables (`--mui-palette-primary-main` and so on) point at these, so changing a `--wpc-*` colour also changes the MUI components that use it.

Dark mode sets `data-color-scheme="dark"` on `<html>`. Target it to change only the dark colours:

```css
:root {
  --wpc-sidebar: #f3f1ec;
  --wpc-radius-control: 999px;
}

[data-color-scheme="dark"] {
  --wpc-sidebar: #1c1b19;
}
```

Custom CSS is printed in a `<style id="wpcollections-custom-css">` element at the end of the page, after the app's styles. It cannot contain HTML (`</` is refused).

## In code

Set the theme for a site, whatever is saved:

```php
add_filter( 'wpcollections_theme', function ( array $theme ): array {
	$theme['preset'] = 'slate';
	$theme['accent'] = '#0e7490';
	return $theme;
} );
```

The result is cleaned the same way a saved theme is: unknown values fall back to the default.

Add CSS, for example to match a brand:

```php
add_filter( 'wpcollections_custom_css', function ( string $css ): string {
	return $css . ':root { --wpc-primary: #0e7490; }';
} );
```

Or load a stylesheet from a file. The app page has its own template, so use its hook rather than `wp_enqueue_scripts`:

```php
add_action( 'wpcollections_enqueue_scripts', function () {
	wp_enqueue_style( 'my-collections-theme', plugins_url( 'collections.css', __FILE__ ), array(), '1.0' );
} );
```

## Adding a preset

Presets live in [src/design/themes.ts](../src/design/themes.ts). A preset lists only the colours it changes from the default, for light and dark mode. Add its key to `Appearance::PRESETS`, and its name, description and suggested corners and density to `Appearance::preset_details()`, in [includes/Appearance.php](../includes/Appearance.php) too. The tests in `themes.test.ts` check that every preset keeps text readable: ink at least 7:1 and secondary text at least 4.5:1 on the background and the sidebar.
