# Install

You need a WordPress website with WordPress 6.5 or later and PHP 8.0 or later, and an account that may install plugins. ACF and WooCommerce are optional: when they are active, their fields appear by themselves.

## Install the plugin

1. Download the zip file from the website or from the latest [release on GitHub](https://github.com/heinvv/wordpress-collections/releases/latest). Don't unpack it.
2. In the WordPress admin, go to Plugins, Add New, Upload Plugin, and choose the zip file.
3. Choose Install Now, then Activate.

Activating the plugin changes no role. Choose who works in Collections under **Collections → Permissions**, and which content it shows and its address under **Collections → Setup**.

## Open it

Go to `yoursite.com/data` and sign in with your WordPress account. Your pages, posts and products are already there. In wp-admin, the Collections menu has Open Collections, and the toolbar has a Collections link under the site name.

Want another address than `/data`? Change it in the WordPress admin, under Collections, Setup.

## Give people access

Collections works with the roles of your site. In the WordPress admin, under Collections, Permissions, choose per role where it works: in Collections only, in Collections and WP-Admin, or not in Collections. Add people, or give them another role, under Users, as always. Need a role of your own? Make it with a role plugin, such as Members or User Role Editor; it shows up on the Permissions page by itself.

## Make your first change

Open a page, change a word and save. The bar at the top now says that one change is not on the website yet. Check it, then publish it.

Next: [a tour of the app](GUIDE.md).
