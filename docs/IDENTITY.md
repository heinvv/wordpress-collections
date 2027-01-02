# Identity and values

What Collections Dashboard is, who it is for, and what it should feel like. Use this page as the starting point for any design, copy or feature decision.

## In one sentence

A calm, separate place where the people who look after a website's content can change it, without ever seeing the WordPress dashboard.

## The name

- **Collections Dashboard** is the plugin's name: on WordPress.org, in the plugin list and at the first mention in a text. The slug is `collections-dashboard`.
- **Collections** is what people see while they use it: the logo, the menu and the app. In help texts, don't call it "the dashboard", because that is what WordPress calls its own start screen.
- **Subtitle:** A clean, light way to manage your website content.
- In code, the short prefix is `wpcollections_`.

## Where it comes from

The idea started from the small collection managers in Git-based page builders for Astro, such as Pages CMS, Keystatic and Decap. Their appeal is what they leave out: a short list of collections, a clean table of entries and one focused form. Collections Dashboard brings that feeling to sites built on WordPress, ACF and meta fields.

Of the four directions on the design canvas, direction A, "Repository", was chosen. It is the one closest to the Git-based look.

## Who it is for

- **Data managers:** the client, an office manager or a broker who keeps boats, events or team members up to date. They are not developers and do not want to learn WordPress.
- **Administrators:** the developer or agency who built the site. They set it up once, decide what data managers see, and choose which roles work in Collections.

When the two pull in different directions, the data manager wins. Administrators still have wp-admin.

## Values

1. **Data only.** It manages content: collections, entries, single entries such as site details, and media. Plugins, themes, settings and page building stay in WordPress.
2. **It finds things by itself.** Post types, ACF fields, options pages, taxonomies and meta fields appear without configuration. Setup exists to hide things, not to describe them.
3. **Nothing goes live by accident.** Saving and publishing are separate steps. Before publishing, people can see exactly what changes, old next to new.
4. **Never break the website.** Anything it cannot edit safely, such as block content, Elementor pages, Google Map fields or ACF Pro fields without ACF Pro, is shown read-only and kept exactly as it is.
5. **A closed door is a feature.** People whose role works in Collections only cannot reach the WordPress dashboard, the toolbar or application passwords. This is the promise to the site owner.
6. **Plain words.** It says "not on the website yet", not "pending revision". Field keys, post types and other technical names are only shown to administrators.
7. **Calm over clever.** One clear primary action per screen, few colours, no decoration that does not carry meaning.

## Voice

- Write as a helpful colleague: short, direct, friendly, never cute.
- Say what happened and what it means for the website: "Saved. It is not on the website yet."
- Name things the way the person sees them: "Boats", "Add boat", "Remove entry". Use the collection's own labels from WordPress.
- When something cannot be done, say why and who can do it: "This page is designed in Elementor. Anything without a field here can only be changed there."
- Ask before anything that cannot be undone, and say what happens: "It disappears from the website right away."
- No exclamation marks, no emoji, no blame ("You entered an invalid value" becomes "Enter a date").
- Sentence case everywhere, including buttons and titles.

## Visual character

- **Quiet and neutral:** near-white surfaces, near-black ink, grey for everything secondary.
- **One signal colour:** amber means "waiting to go live". It is used for nothing else.
- **Structure from lines, not boxes:** thin borders and dividers, no shadows on content, no gradients.
- **Type does the work:** Geist for text, a monospace font for addresses, slugs and field keys.
- **Content first:** photos of the entries themselves give the colour.
- **Works on a phone:** the same app, with a list instead of a table and a menu that slides in.

The design system, with the exact tokens and components, is in [DESIGN-SYSTEM.md](DESIGN-SYSTEM.md).

## What it is not

- Not a page builder, and not a replacement for wp-admin.
- Not a headless CMS or a second database: everything stays native WordPress data.
- Not a place for settings, users of other roles, or plugins.
- Not decorated: no illustrations, mascots or marketing language inside the app.

## Questions to ask about any change

1. Would a data manager understand this without training?
2. Can it change the live website without the person meaning to?
3. Does it show something only an administrator needs?
4. Could it damage content it does not understand?
5. Does it add a colour, a shape or a word that does not carry meaning?
