# Guide

What Collections Dashboard does, one screen at a time. Each section has a heading, two sentences and a screenshot from the local site (`npm run env:start`).

## § Your content, in one list

Every post type, product and options page becomes a collection in the sidebar, found by itself from WordPress, ACF and WooCommerce. A collection is a table you can search, filter and sort, with the fields you choose as columns.

![The Products collection: a table of mugs with SKU, prices, stock and categories](../.wordpress-org/screenshot-1.png)

*A collection: WooCommerce products with their SKU, prices, stock and categories.*

## § One form per entry

An entry opens as one plain form with every field: WordPress, ACF, taxonomies and meta, each labelled with its key. The main fields sit on the left; status, image and categories sit on the right.

![The form for one product, with title, description, prices and the side panel](../.wordpress-org/screenshot-2.png)

*An entry: the Stoneware mug, with WooCommerce and ACF fields in one form.*

## § Saved is not yet live

Saving keeps a change apart from the website, and the bar at the top counts what is waiting. Someone with the right to publish checks the changes and sends them live, one by one or all at once.

![Changes to publish: one edited post, with its changed field and Publish and Discard buttons](../.wordpress-org/screenshot-3.png)

*Changes to publish: each change shows what is different before it goes live.*

## § Files in the same place

The media library is part of the app, so a data manager never needs the WordPress dashboard. Images and files can be searched, uploaded and picked from any image field.

![The media library: a grid of images and a PDF](../.wordpress-org/screenshot-4.png)

*Media: the site's files, without the WordPress dashboard.*

## § The administrator decides what is shown

Setup, in the WordPress dashboard under Collections, chooses the address of the app and, per collection, which fields data managers see in the form and in the list. New fields appear by themselves as soon as they exist in ACF or on an entry.

![Setup: the address, and a table of fields with checkboxes for form and list](../.wordpress-org/screenshot-5.png)

*Setup: the address of the app and the fields per collection.*

## § Your look, not ours

Appearance, in the WordPress dashboard under Collections, offers five themes, corners, density, font and an accent colour, tried live on the app beside the options before saving. Custom CSS can change every colour and corner; see [THEMES.md](THEMES.md).

![Appearance: five theme cards and the options for corners, density and font](../.wordpress-org/screenshot-6.png)

*Appearance: the app follows your brand, not the plugin's.*

## § Light and dark

The app follows the device's light or dark mode, and everyone can choose for themselves with the button next to Sign out. Every colour has a dark version that keeps text just as readable.

![The product form in dark mode](../.wordpress-org/screenshot-7.png)

*Dark mode: the same form, the same contrast.*

## Taking the screenshots again

The images live in `.wordpress-org/` as `screenshot-1.png` to `screenshot-7.png`, which is where the wordpress.org plugin page takes them from. They are 1280 × 800, light mode unless the caption says otherwise. Retake them on a site with real content and photos before a release: the local site has no product photos yet.
