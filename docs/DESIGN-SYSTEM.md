# Design system

How Collections Dashboard looks and behaves. The values come from direction A, "Repository", on the [design canvas](https://claude.ai/artifact/2obzQuAABd5bTzn6ZhsWVT), and from the built app. Why it looks this way is in [IDENTITY.md](IDENTITY.md).

The source of truth for values is [`src/design/tokens.ts`](../src/design/tokens.ts). The MUI theme in [`src/theme.ts`](../src/theme.ts) is built from it. Change a value in the tokens file first. The sign-in page (`src/sign-in/`) uses the same tokens and theme.

## Principles

- **Neutral by default.** Grey and near-black carry the interface; photos of the content bring the colour.
- **Amber means waiting.** The amber colours mark changes that are not on the website yet, and nothing else.
- **Lines, not cards.** Areas are separated by 1 px lines and fills. No shadows, except on small controls that float over a photo.
- **One primary action.** Each screen has at most one filled black button.

## Colour

| Token | Value | Use |
|---|---|---|
| `ink` | `#18181b` | Text, primary buttons, focus ring, selected toggles |
| `inkHover` | `#333338` | Hover on selected toggles |
| `inkSoft` | `#3f3f46` | Sidebar links, neutral tags |
| `textSecondary` | `#5b5b64` | Secondary text, counts, captions, icons, table headers, small code text |
| `dot` | `#a1a1aa` | History dots, strike-through lines |
| `dashed` | `#8f8f99` | Dashed outline of "Add photo" |
| `lineHover` | `#76767a` | Border of inputs and outlined controls on hover |
| `lineStrong` | `#8e8e92` | Borders of inputs and outlined buttons (3:1) |
| `line` | `rgba(0, 0, 0, 0.1)` | The one hairline: dividers, table rows, frames around tables and cards |
| `hover` | `#efeff1` | Hover on sidebar links |
| `selected` | `#e9e9ec` | Current sidebar link, empty image slot |
| `sidebar` | `#f6f6f7` | Sidebar, read-only fields |
| `subtle` | `#fafafa` | Table headers, row hover, repeater background |
| `background` | `#ffffff` | Page and inputs |
| `error` | `#b3261e` | Field problems, "Remove" actions |
| `waiting` | `#d97706` | Square and dots for unpublished changes |
| `waitingText` | `#8a4b08` | Text of "Edited" and "New" tags |
| `waitingBackground` | `#fdf0d5` | Background of "Edited" and "New" tags |
| `primary` | `#18181b` | The primary button and other accents |
| `primaryHover` | `#333338` | Hover on the primary button |
| `primaryText` | `#ffffff` | Text on the primary button |

Contrast of text pairs, checked against WCAG 2.2:

| Text on background | Ratio |
|---|---|
| `ink` on `background` | 17.7:1 |
| `textSecondary` on `background` | 6.7:1 |
| `textSecondary` on `sidebar` | 6.2:1 |
| `inkSoft` on `selected` | 8.6:1 |
| `waitingText` on `waitingBackground` | 6.0:1 |
| `error` on `background` | 6.5:1 |

`waiting` (`#d97706`) is 3.2:1 on white, so it is only used for shapes next to text, never for text itself.

Input borders (`lineStrong`) are 3.3:1 on `background` and 3.0:1 on `sidebar`, the 3:1 that WCAG asks for component boundaries. Every other line is the see-through `line`, so it looks the same on any surface. The theme tests check both in every preset.

## Light and dark mode

The app follows the device by default and has a menu next to "Sign out" with three choices: "Same as device", "Light" and "Dark". This is the common pattern of GitHub, MDN and the MUI docs.

- **Kept per browser.** The choice is stored in `localStorage` under `collections-dashboard-mode`. Without a choice, the app follows `prefers-color-scheme` and changes along with the device.
- **No flash.** A small script in [`templates/app.php`](../templates/app.php) sets `data-color-scheme` on `<html>` before the app loads, and the page declares `<meta name="color-scheme" content="light dark">` so scroll bars and native controls match.
- **One set of names.** `lightColor` and `darkColor` in [`src/design/tokens.ts`](../src/design/tokens.ts) have the same tokens. Styles use `color.<token>`, which is a CSS variable such as `var(--wpc-line-strong)`, or `theme.vars.palette`. Both change with the mode without a re-render. Do not use `theme.palette` in styles: it always holds the light values.
- **The rich text editor** gets the class `wpc-dark` on its content in dark mode, styled in [`public/editor.css`](../public/editor.css). The WordPress media library window keeps its own WordPress look.

| Token | Dark value | Token | Dark value |
|---|---|---|---|
| `ink` | `#ececee` | `line` | `rgba(255, 255, 255, 0.1)` |
| `inkHover` | `#d4d4d8` | `hover` | `#232327` |
| `inkSoft` | `#d4d4d8` | `selected` | `#2a2a2f` |
| `textSecondary` | `#a1a1aa` | `sidebar` | `#18181b` |
| `dot` | `#71717a` | `subtle` | `#18181b` |
| `dashed` | `#7a7a84` | `background` | `#111113` |
| `lineHover` | `#7d7d86` | `error` | `#f2857c` |
| `lineStrong` | `#65656f` | | |
| `waiting` | `#f59e0b` | `waitingText` | `#fbc46a` |
| `primary` | `#ececee` | `waitingBackground` | `#3a2606` |
| `primaryHover` | `#d4d4d8` | `primaryText` | `#111113` |

Contrast in dark mode, checked against WCAG 2.2:

| Text on background | Ratio |
|---|---|
| `ink` on `background` | 16.0:1 |
| `textSecondary` on `background` | 7.4:1 |
| `textSecondary` on `sidebar` | 6.9:1 |
| `inkSoft` on `selected` | 9.7:1 |
| `waitingText` on `waitingBackground` | 9.0:1 |
| `error` on `background` | 7.6:1 |
| `lineStrong` (input border) on `background` | 3.3:1 |

In dark mode the primary button turns light with dark text, so "one filled button per screen" still holds.

## Type

Geist (variable) for everything, bundled with the plugin; nothing loads from a font service. Web addresses, slugs and field keys use the device's monospace font (`font.code`).

| Style | Size | Weight | Line height | Use |
|---|---|---|---|---|
| `h1` | 30 px | 500, −0.02 em | 1.2 | Page and entry title (26 px when compact). Lighter and larger, so it leads without shouting; see the "Page titles" story |
| `h2` | 18 px | 600 | 1.35 | Section titles, change cards |
| `h3` | 16 px | 600 | 1.4 | Aside titles, site name |
| `subtitle2` | 16 px | 500 | 1.4 | Field labels, entry names |
| `body1` | 16 px | 400 | 1.5 | Default text |
| `body2` | 15 px | 400 | 1.45 | Instructions, secondary lines |
| `caption` | 14 px | 400 | 1.4 | Tags, sidebar group names |
| `code` | 14 px | 400 | 1.4 | Slugs, keys, addresses |
| `button` | 15 px | 500 | | Buttons, sentence case |

The sizes are at the default text size, 16 px; Appearance can set 15 to 18 px, and every style scales with it. Reading text is 16 px, the browser's own size, and nothing is smaller than 14 px. When compact, body text is one pixel smaller. The one exception is the Beta tag beside the version (13 px).

On touch screens, inputs use 16 px text so phones do not zoom in.

## Space and size

MUI's 8 px spacing unit, with seven steps: 4, 8, 12, 16, 24, 32 and 48 px (`theme.spacing(0.5)` to `theme.spacing(6)`). Use no other values for space between and around things. Small insides of a component, such as the 1 × 6 px padding of a state tag, are not space steps.

| Token | Value | Use |
|---|---|---|
| `size.control` | 36 px | Buttons |
| `size.input` | 40 px | Inputs, selects, toggles |
| `size.touch` | 44 px | Every control on a touch screen |
| `size.header` | 65 px | Waiting bar and entry header |
| `size.sidebar` | 252 px | Sidebar width |
| `size.form` | 720 px | Maximum width of an entry form |

Page padding is 32 px, or 16 px below 900 px wide.

## Radius

| Token | Value | Use |
|---|---|---|
| `radius.tag` | 4 px | State tags |
| `radius.item` | 6 px | Sidebar links, site mark |
| `radius.control` | 7 px | Buttons, inputs, photos |
| `radius.panel` | 10 px | Table frame, change cards |
| `radius.dialog` | 12 px | Dialogs |

These are the default theme's values. Each token is a CSS variable (`--wpc-radius-*`), so a theme can change them. Never use a radius number in a component.

## Themes

An administrator can choose a template, colours, font, text size, headings, corners, density and style on Appearance, and add custom CSS. The tokens above are the Repository preset, the default. Components only use `color` and `radius` tokens, so every theme reaches them. Presets must keep ink at 7:1 and secondary text at 4.5:1; the tests check this. See [THEMES.md](THEMES.md).

## Layout

- **Shell:** sidebar on the left, content on the right. Below 900 px the sidebar becomes a menu that slides in from the left, opened from a bar at the top.
- **Sidebar:** site card (links to the website), then groups with small grey labels: Collections, Single entries, Files, and for administrators Administrator. The signed-in person and Sign out sit at the bottom.
- **Waiting bar:** a full-width row above collection pages while changes wait: amber square, "N changes not on the website yet", "Review and publish".
- **Collection page:** title, search, Filter, Add button; then a table framed in `lineFrame`. Below 600 px the table becomes a list of rows.
- **Entry page:** a sticky header with breadcrumb, state tag, the change stepper, Page beside the form and View page; a centred form of up to 720 px, split into tabs when it is long; on the right an aside with status, featured image, taxonomies, web address and history. Below 1200 px the aside moves under the form. A sticky bar at the bottom holds the status line with a dot (amber while waiting), "N to fix", Save (only while something is not saved yet), the one primary button (Publish) and ⋯ with Discard changes and Remove entry.

## Components

| Component | Where | Notes |
|---|---|---|
| Primary button | `Button variant="contained"` | Black. One per screen: Publish, Review and publish |
| Outlined button | `Button` (default) | Everything else |
| Text button | `Button variant="text"` | Inside rows: Discard, Add row, Remove entry |
| State tag | `components/StateTag` | "New" and "Edited" in amber, "Hidden" in grey |
| Table | `pages/CollectionPage` | Image, name and slug in the first cell; numbers right-aligned with tabular figures; sortable headers |
| Field frame | `fields/FieldFrame` | Label, optional key for administrators, instructions, control, problem text |
| Field grid | `fields/fields.styles` | Small fields side by side from 200 px, wide fields across the full width |
| Rows | `RepeaterControl`, `LayoutsControl` | Grey frame; up, down and remove on each row; "Add …" at the bottom |
| Photo grid | `MediaControls` | 3:2 tiles, white floating tool bar on each photo |
| Media picker | `components/MediaPicker` | Dialog with search, upload and a numbered selection. Its code loads the first time it opens (`MediaPickerDialog`) |
| Read-only field | `fields.styles` `ReadOnly` | Grey box that says why and where it can be changed |
| Confirm dialog | `components/ConfirmDialog` | Title as a question, one sentence about the result, red button when it cannot be undone |
| Messages | `components/Messages` | Short confirmation at the bottom centre; problems stay longer |

## States

| State | Shown as |
|---|---|
| Unchanged and visible | No tag |
| Hidden on the website | Grey "Hidden" tag |
| Saved, not published | Amber "Edited" tag, amber dot in history, entry in the waiting bar |
| New, never published | Amber "New" tag |
| Problem in a field | Red border on the control, red text under it, the first one scrolled into view |
| Read-only | Grey box instead of a control |
| Loading | Small spinner in the middle |
| Empty | Short title, one sentence, and the action that fills it |

## Writing

The voice is in [IDENTITY.md](IDENTITY.md). In the interface:

- Buttons are verbs, with the object when it helps: "Add boat", "Publish 2 changes".
- Confirmations say what changed for the website: "On the website now."
- Labels come from WordPress and ACF. Only an administrator changes them, in Setup or in code.
- No technical words for data managers: no "post", "meta", "draft" or "slug" in labels.

## Icons

Material Symbols, outlined style, from `@mui/icons-material`, at 18–20 px. Icon-only buttons always have an `aria-label` and usually a tooltip.

## Accessibility

- Real buttons, links, labels and inputs everywhere.
- Focus is a 2 px `ink` outline.
- Every control is at least 44 px on touch screens.
- Colour is never the only signal: tags have words, problems have text.

## Code conventions

- Styles live in a `.styles.ts` file next to the component, made with `styled()`. No `sx` and no inline styles.
- Use theme typography variants and palette values before custom styles.
- Use `color`, `radius`, `size` and `shadow` from `src/design/tokens.ts`. No hex values in components.
- The only exceptions are the colour field's own default values (`#ffffff`, `#000000`), which are content, not design.
