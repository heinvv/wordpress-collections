# Guide

What Collections Dashboard does, one screen at a time. Each section has a heading, two sentences and a screenshot from a demo shop.

## § Your content, in one list

Every post type, product and options page becomes a collection in the sidebar, found by itself from WordPress, ACF and WooCommerce. A collection is a table you can search, filter and sort, with the fields you choose as columns.

![The Products collection: a table of four mugs with prices, SKU, stock and capacity](../.wordpress-org/screenshot-1.png)

*A collection: WooCommerce products with their prices, SKU and stock, and an ACF field, Capacity.*

## § One form per entry

An entry opens as one plain form with every field: WordPress, ACF, taxonomies and meta. Administrators also see the key of each field. The main fields sit on the left; status, image and categories sit on the right.

![The form for one product, with title, description, prices and the side panel](../.wordpress-org/screenshot-2.png)

*An entry: the Stoneware mug, with its text, prices and picture in one form.*

## § Saved is not yet live

Saving keeps a change apart from the website, and the bar at the top counts what is waiting. Someone with the right to publish checks the changes and sends them live, one by one or all at once.

![Changes to publish: one edited product, with the old and new text and price, and Publish and Discard buttons](../.wordpress-org/screenshot-3.png)

*Changes to publish: each change shows what is different before it goes live.*

## § Files in the same place

The media library is part of the app, so a data manager never needs the WordPress dashboard. Images and files can be searched, uploaded and picked from any image field.

- **Find** files by name, type (images, videos, audio, documents), month, files not uploaded to an entry, and files you uploaded. With a media folder plugin (FileBird, Real Media Library, HappyFiles, Folders, WP Media Folder, Enhanced Media Library) its folders are there too.
- **Upload** with the button, or by dropping files from your computer onto the library or the picker. An upload goes into the folder you have open.
- **Details:** title, alt text, caption and description, who uploaded the file and when, where it was uploaded to and where it is used. Video, audio and PDFs play or show in the details. Copy the address of a file in one click.
- **Edit an image:** turn, mirror, crop (free, or square, 4:3, 3:2, 16:9) and scale it down. The original is kept and can be brought back, here or in WordPress.
- **Replace** a file and keep its ID, so everywhere it is used shows the new one.
- **Remove** one file, or select several. A file that is used, also in a change that is not published yet, is never removed.

![The media library: a grid of mug pictures and a PDF](../.wordpress-org/screenshot-4.png)

*Media: the site's files, without the WordPress dashboard.*

## § The administrator decides what is shown

Setup, in the WordPress dashboard under Collections, chooses the address of the app and, per collection, which fields data managers see in the form and in the list, in which order, under which label, and which go in the column beside the form. New fields appear by themselves as soon as they exist in ACF or on an entry.

![Setup: the address, and a table of fields with checkboxes for form and list](../.wordpress-org/screenshot-5.png)

*Setup: the address of the app and the fields per collection.*

## § Your look, not ours

Appearance, in the WordPress dashboard under Collections, offers eight templates, colours for light and dark mode, fonts, text size, corners, density and style, and a logo and name, tried live on the app beside the options before saving. Custom CSS can change every colour and corner; see [THEMES.md](THEMES.md).

![Appearance: five theme cards, the options for corners, density and font, and the app as a live preview](../.wordpress-org/screenshot-6.png)

*Appearance: the app follows your brand, not the plugin's.*

## § Light and dark

The app follows the device's light or dark mode, and everyone can choose for themselves with the button next to Sign out. Every colour has a dark version that keeps text just as readable.

![The product form in dark mode](../.wordpress-org/screenshot-7.png)

*Dark mode: the same form, the same contrast.*

## Taking the screenshots again

The images live in `.wordpress-org/` as `screenshot-1.png` to `screenshot-7.png`, which is where the wordpress.org plugin page takes them from. They are 1280 × 800, light mode unless the caption says otherwise. Retake them on a separate WordPress site with ACF and WooCommerce, not on the local site, which is full of test content. The current ones show The Mug Shop: four mugs with drawn pictures, at mugshop.example. Screenshots 1 to 4 and 7 are signed in as a data manager, 5 and 6 as an administrator.
