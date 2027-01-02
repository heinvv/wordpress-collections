# Themes

An administrator can change how the app looks under **Collections → Appearance** in the WordPress dashboard (also linked under Administrator in the app's sidebar). A theme only changes the app itself, never the public website. A developer can do the same in code with two filters.

## § Appearance

Fourteen templates, the six colours that set the look in light and dark mode, six fonts, text size, corners, density and style, a logo and name for the sidebar, and custom CSS, all tried live on the page before anyone else sees them. The app takes the client's brand, not the plugin's.

![Appearance: the templates and the options for colours, type and shape](../.wordpress-org/screenshot-6.png)

*Appearance in the WordPress dashboard: the options on the left, the app on the right.*

## What an administrator can choose

The page has four tabs. **Look** holds the template, colours, type and shape, and layout. **Logo and name** holds the logo and name, **Places in the app** the Made by card and your own content, and **Custom CSS** the CSS. Changes on all four are saved together, and the tab shows in the address (`#brand`, `#places`, `#css`), so a link can open it. The sign-in page has a page of its own, see below.

| Setting | Values | What it does |
| --- | --- | --- |
| Template | Repository (default), Paper, Slate, Contrast, Compact, Ocean, Typewriter, Material, Night shift, Signal, Terracotta, Playground, Broadsheet, Ledger | Sets the colours for light and dark mode, and the corners, density, font, style and headings that suit it. The last six also set some of the Layout, Menu and Sidebar colours choices: Night shift a dark sidebar with its own colours; Signal a violet top bar; Terracotta groups that open and close; Playground the icon rail, own sidebar colours and a tab bar on phones; Broadsheet the top bar and a header with a line; Ledger the icon rail and groups that open and close. Choosing one starts again from it: colours someone set are cleared; the text size, logo, custom CSS and the choices a template doesn't set stay. |
| Colours | A hex colour per colour and mode | Background, Sidebar, Text, Secondary text, Lines and Accent come first; **All 21 colours** shows the rest. The shades in between (hover, selected, softer text, field borders, the accent under the pointer, text on the accent) follow the six unless they are set too. Each shows its contrast with the text, in red under 4.5:1. **Make dark mode from light** fills in the dark colours from the light ones. |
| Font | Geist, System, Humanist, Serif, Typewriter, Roboto | None is downloaded: Geist comes with the plugin; the others are font stacks of fonts on people's devices (Typewriter is Courier, Roboto falls back to Helvetica or Arial). |
| Text size | 15, 16 (default), 17, 18 px | The size of reading text; all other text scales with it. A site that saved 13 or 14 px before gets 16 px. |
| Headings | Regular, Bold | |
| Corners | Square, Default, Round | Sets the corner radius of tags, list items, controls, panels and dialogs. |
| Density | Comfortable, Compact | Compact uses smaller controls, text and table cells, so more rows fit. |
| Style | Flat, with lines; Material, raised | Material raises panels with a shadow instead of a line, and sets button text in capitals, like MUI's own look. |
| Logo and name | Two images and a name | Shown at the top of the sidebar instead of the site icon and title. The dark-mode logo is optional. |
| Menu | Left (default), Right, Top bar, Icon rail, Two levels | Under Layout. Left and Right are a sidebar. Two levels is a narrow rail with a button for each menu group (Collections, your own groups, Single entries, Files, Administrator), beside a column with the links of the chosen group; it opens on the group of the page on show, and the arrow keys move between the groups. On a phone it is the usual menu. The icon rail is a narrow sidebar with the icons only and the names as tooltips; a button at its foot widens it to the whole sidebar, and the browser remembers that per person. The icon rail always shows the icons. On the right, the phone menu slides in from the right too. In the top bar, each menu group opens as a dropdown, and a group with one link (Media, or a site with one collection) is a plain link. On a phone every layout shows the menu button, unless Menu on a phone says otherwise. The places in the sidebar (`sidebar.top`, `sidebar.bottom`, with the Made by card) show only in the phone menu with the top bar. Choosing a template keeps it, unless the template sets it. |
| Icons in the menu | Show (default), Hide | Under Menu. Hides the icons in the sidebar and in the top bar's dropdowns; the tab bar keeps them. Each collection's icon is set in Setup, see [COLLECTIONS.md](COLLECTIONS.md). Choosing a template keeps it. |
| Groups in the menu | Always open (default), Open and close, As tabs | Under Menu. With Open and close, each group in the sidebar has a button to close it; the browser remembers which groups each person closed. The group of the page on show stays open, and the icon rail and the top bar are not changed. With As tabs, the sidebar shows one group at a time, with a tab for each group at the top (Collections, your own groups, Files, Administrator). It opens on the group of the page on show. The arrow keys, Home and End move between the tabs. It hides the links of the other groups, so it is not the default: it suits a site with many collections in groups of its own (see Menu in Setup, [COLLECTIONS.md](COLLECTIONS.md)). Choosing a template keeps it, unless the template sets it. |
| Menu on a phone | Menu button (default), Tab bar at the bottom | Under Layout. The tab bar holds the first collections and Media, four at most, and a Menu tab that opens the whole menu. It is not shown on the edit page, which has its own bar at the bottom, nor on a computer. Choosing a template keeps it, unless the template sets it. |
| Sidebar width | Narrow, Default (default), Wide | Under Layout. 220, 252 or 296 px on a computer; the phone menu is 28 px wider. The icon rail keeps its own width while it is narrow. Choosing a template keeps it. |
| Search in the menu | Hide (default), At the top | Under Menu. At the top puts a search box under the site name in the sidebar, and a search button in the top bar and the icon rail. Either way, ⌘K (Ctrl K on Windows and Linux) opens the search from anywhere in the app. It finds collections and single entries by their name, and entries in every collection by their title: at most five from each collection, and only those the person may open. Choosing a template keeps it. |
| Header | Plain (default), Tinted, With a line | Under Layout. The top of each page, with its title: Tinted gives it the colour of quiet panels, With a line puts a line under it. The edit page's bar always has its line. Choosing a template keeps it, unless the template sets it. |
| Sidebar colours | Like the page (default), Own colours | A group of its own. With Own colours, the sidebar, the top bar and the tab bar take three colours of their own, for light and dark mode: Sidebar, Text in the sidebar and Selected in the sidebar, so the menu can be dark beside a light page. Secondary text, lines and the colour under the pointer follow from them. Choosing a template keeps the choice, unless the template sets it. |
| Places in the app | A Made by card, and HTML per place | On its own tab. The Made by card sits at the bottom of the sidebar, for the agency or person who looks after the website; the other places take text, links or pictures, without code. See [SLOTS.md](SLOTS.md). |
| Custom CSS | Any CSS | On its own tab. Added after the app's own styles. Only shown to users with the `edit_css` capability, the same one the Customizer's Additional CSS uses. |

Changes preview live in the app beside the options and only apply to everyone after **Save appearance**; the bar with that button says how many parts are not saved yet. While the colour tabs are open, the preview shows the mode being edited. The preview is the real app in a frame, opened with `?wpcollections_preview` on the edit page of the newest entry in the first collection of the menu, where the most of the look shows (the start page when there are no entries); the page sends it each change, and it only shows them, in that frame. The logo and name show in the preview after saving. **Default look** puts the theme back to the default in the preview and keeps the logo and custom CSS.

### Sign-in page

People sign in on `{app}/sign-in` (by default `/data/sign-in`), drawn in the theme: its colours, font, logo and name. On **Collections → Sign-in page** in wp-admin, a page of its own next to Appearance, an administrator chooses:

| Setting | Values |
| --- | --- |
| Use the sign-in page of Collections | On (default) or off. Off: people sign in on wp-login.php. Code can decide with the `wpcollections_sign_in_page` filter. |
| Layout | Centred, or split with a picture on the left (the picture hides on small screens) |
| Background | The theme's sidebar colour, another colour, or a picture from the media library |
| Heading and the line under it | Empty for "Welcome back" and "Sign in to edit the website's content." |
| Heading size | 22, 28 (default), 36 or 44 px |
| Font | The template's, or one of the six fonts |
| CSS for the sign-in page | Printed after the app's custom CSS, which the page also gets, so `--wpc-*` variables set there apply. Needs `edit_css`. |

The page shows a preview of the sign-in page beside the choices, which follows every change. Colours, font and logo come from the template saved on Appearance.

The form posts to wp-login.php with `log`, `pwd`, `rememberme` and `redirect_to`, so WordPress signs people in as always and two-factor and security plugins keep working; they may show their own step on wp-login.php. A failed attempt comes back to the page with a message (the `wp_login_failed` action). Forgotten and new passwords use WordPress's own screens. Someone who opens an address in the app while signed out comes back to it after signing in.

### Your templates

**Save as template** keeps the current theme and custom CSS under a name, to switch between looks later; saving under a name that exists replaces it. **Download** saves a template, or the look on the page, as a JSON file, and **Load a template file** reads one into the page, to bring a look to another site. Loading only changes the page: save to apply it. The file looks like this, and is cleaned like a saved theme when it is read:

```json
{
  "format": "collections-dashboard-template",
  "version": 1,
  "name": "Agency blue",
  "theme": { "preset": "ocean", "font": "humanist", "textSize": 15, "colors": { "light": { "primary": "#0055aa" }, "dark": {} } },
  "css": ""
}
```

### Storage

Everything is stored in one option, `wpcollections_appearance`, as `{ theme, css, brand, login, templates }`. The Appearance screen (`src/admin/AppearanceScreen.tsx`) reads and saves it through `GET` and `PUT /admin/appearance`, and saves and deletes templates through `POST /admin/appearance/templates` and `DELETE /admin/appearance/templates/{id}`. All need the administrator permission.

A theme is `preset`, `corners`, `density`, `font`, `textSize`, `headings`, `style`, `layout` (`sidebar-left`, `sidebar-right`, `top-bar`, `icon-rail` or `two-levels`), `phoneMenu` (`menu-button` or `tab-bar`), `menuIcons` (`shown` or `hidden`), `menuGroups` (`open`, `collapsible` or `tabs`), `sidebarWidth` (`narrow`, `default` or `wide`), `header` (`plain`, `tinted` or `line`), `sidebarColors` (`page` or `own`), `accent` (an older setting: one accent colour for both modes, turned into colours when the page is opened) and `colors`, `{ light: {…}, dark: {…} }` with colour names as below, without `--wpc-`, in camel case: `{ "textSecondary": "#55524c" }`.

The theme also holds `menuSearch` (`hidden` or `top`).

## CSS variables

All colours and corner radii are CSS custom properties on `:root`, so custom CSS can change them:

- Colours: `--wpc-ink`, `--wpc-ink-hover`, `--wpc-ink-soft`, `--wpc-text-secondary`, `--wpc-dot`, `--wpc-dashed`, `--wpc-line-hover`, `--wpc-line-strong`, `--wpc-line`, `--wpc-hover`, `--wpc-selected`, `--wpc-sidebar`, `--wpc-sidebar-text`, `--wpc-sidebar-selected`, `--wpc-subtle`, `--wpc-background`, `--wpc-error`, `--wpc-waiting`, `--wpc-waiting-text`, `--wpc-waiting-background`, `--wpc-primary`, `--wpc-primary-hover`, `--wpc-primary-text`.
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

## The layout and the menu

The frame of the app has attributes that stay the same between versions, so CSS that uses them keeps working after an update. The generated class names (`css-…`) change and are not for this.

| Attribute | What it marks |
| --- | --- |
| `[data-layout="sidebar-left"]` | The frame around the menu and the page. The value says which layout is on: `sidebar-left`, `sidebar-right`, `top-bar` or `icon-rail`, as set under Layout on the Appearance page |
| `[data-area="sidebar"]` | The sidebar on a computer (on a phone it opens as a menu instead) |
| `[data-narrow="true"]` | On the menu inside the sidebar while the icon rail is narrow |
| `[data-colours="own"]` | On the menu in the sidebar, the top bar and the tab bar when Sidebar colours is Own colours (`page` otherwise). Inside it, `--wpc-ink` and the other text and line colours are the sidebar's |
| `[data-area="site"]` | The site's logo, name and address at the top of the sidebar |
| `[data-area="person"]` | The row with the person's name, the colour mode and Sign out |
| `[data-area="top-bar"]` | The menu across the top on a computer, in the `top-bar` layout, instead of the sidebar |
| `[data-area="main"]` | Everything beside or under the menu: the page, with the header and footer slots. Its `data-header` says the header style: `plain`, `tinted` or `line` |
| `[data-area="phone-bar"]` | The bar with the menu button, shown only on a phone |
| `[data-area="tab-bar"]` | The tab bar at the bottom on a phone, when Menu on a phone is set to it. Its links have `data-nav-item` |
| `[data-nav-group="collections"]` | A group in the menu: `collections`, `singles`, `files` or `administrator`. In the top bar it is on the button that opens the group; the links open in a menu of their own, outside the bar |
| `[data-nav-item="product"]` | A link in the menu: the collection or single entry by its name (the post type), or `media`, `permissions`, `setup`, `appearance` |

The places for your own content have `data-slot`, see [SLOTS.md](SLOTS.md).

### Examples

A floating sidebar, as a card with a margin:

```css
[data-area="sidebar"] {
	top: 12px;
	height: calc(100dvh - 24px);
	margin: 12px 0 12px 12px;
	border: 1px solid var(--wpc-line);
	border-radius: var(--wpc-radius-panel);
	overflow: hidden;
	box-shadow: 0 4px 16px rgb(0 0 0 / 0.08);
}
```

Hide a link, or a whole group:

```css
[data-nav-item="media"] { display: none; }
[data-nav-group="singles"] { display: none; }
```

When a group has one link, such as Files with only Media, hide the group, or its heading stays behind. Hiding a link only hides it: the page can still be opened by its address, and what people may do is still decided by their permissions.

## The edit page

The Appearance preview opens an entry's edit page, because that is where data managers spend their time: labels, fields, instructions, buttons and the side column all show there. Everything on this page can be styled with custom CSS, from the Custom CSS box or in code (below).

### What to target

The app's class names are generated and change between versions, so don't target them. Use these attributes, which stay:

| Selector | What it is |
|---|---|
| `[data-collection="product"]` | The form of one collection: the post type, such as `post`, `page` or `product` |
| `[data-field="price"]` | One field, by its name (the meta key, or `post_title` and so on for WordPress's own fields) |
| `[data-field-id="acf:field_6512ab"]` | One field, by its ID, when two collections use the same name |
| `[data-width="small"]` | How wide a field is: `small` (numbers, dates and other short fields), `third`, `half` or `full` |
| `[data-current]` | The field the change stepper is on |
| `[data-color-scheme="dark"]` | On `<html>` in dark mode |

Inside a field, MUI's own classes are stable too: `.MuiOutlinedInput-root` (the box of a text field or select), `.MuiInputBase-input` (the text in it), `.MuiFormHelperText-root` (an error under it). Field labels use the `subtitle2` style and instructions `body2`; both follow the text size and font chosen above.

### Examples

Make the price stand out on products:

```css
[data-collection="product"] [data-field="price"] .MuiOutlinedInput-root {
  background: var(--wpc-subtle);
  font-weight: 600;
}
```

A coloured line beside every field of the events form, so it is clear which form you are in:

```css
[data-collection="event"] [data-field] {
  border-left: 3px solid var(--wpc-primary);
  padding-left: 12px;
}
```

Larger text in the excerpt and other text areas of posts, for people who write long pieces:

```css
[data-collection="post"] textarea.MuiInputBase-input {
  font-size: 18px;
  line-height: 1.7;
}
```

The rich text editor (the content field, and ACF's WYSIWYG fields) draws its text in a frame of its own, which page CSS doesn't reach; its toolbar and border can be styled, its text can't.

A field that needs care, in the error colour, also in dark mode:

```css
[data-field="legal_notice"] .MuiOutlinedInput-notchedOutline {
  border-color: var(--wpc-error);
}
```

Where a field goes, its label, width and order are not CSS: they are set in Setup, or in code with the rules in [FIELD-UI.md](FIELD-UI.md).

### Which entry the preview opens

The preview opens the newest entry of the first collection in the menu. To show a particular one, such as an entry with every field filled in:

```php
add_filter( 'wpcollections_appearance_preview_entry', function ( int $post_id ): int {
	return 42; // A post ID. 0 keeps the newest entry.
} );
```

Or the newest product, whatever the menu's order:

```php
add_filter( 'wpcollections_appearance_preview_entry', function ( int $post_id ): int {
	$newest = get_posts( array( 'post_type' => 'product', 'posts_per_page' => 1, 'orderby' => 'modified', 'fields' => 'ids' ) );
	return $newest ? $newest[0] : $post_id;
} );
```

An entry of a collection that is turned off in Setup is not opened; the preview falls back to the newest entry.

## In code

Set the theme for a site, whatever is saved:

```php
add_filter( 'wpcollections_theme', function ( array $theme ): array {
	$theme['preset']                   = 'slate';
	$theme['font']                     = 'humanist';
	$theme['colors']['light']['primary'] = '#0e7490';
	$theme['colors']['dark']['primary']  = '#67c6dc';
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

## Adding a template

Templates live in [src/design/themes.ts](../src/design/themes.ts). A template lists only the colours it changes from the default, for light and dark mode, and what choosing it also sets. Add its key to `Appearance::PRESETS`, and its name, description, corners, density, font, style and headings to `Appearance::preset_details()`, in [includes/Appearance.php](../includes/Appearance.php) too. The tests in `themes.test.ts` check that every preset keeps text readable: ink at least 7:1 and secondary text at least 4.5:1 on the background and the sidebar.
