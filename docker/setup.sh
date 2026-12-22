#!/bin/sh
# Runs inside the cli container. Safe to run again: it only does what is missing.
set -e

URL="${WP_URL:-http://localhost:8891}"

if ! wp core is-installed 2>/dev/null; then
	wp core install --url="$URL" --title="Collections Dev" \
		--admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email
fi

wp rewrite structure '/%postname%/' --hard
wp plugin is-installed advanced-custom-fields || wp plugin install advanced-custom-fields
wp plugin is-installed woocommerce || wp plugin install woocommerce
wp plugin is-installed meta-box || wp plugin install meta-box
wp plugin is-installed pods || wp plugin install pods
wp plugin is-installed elementor || wp plugin install elementor
# Installed but not active: turn one on to try the SEO tab. The integration tests load them themselves.
wp plugin is-installed wordpress-seo || wp plugin install wordpress-seo
wp plugin is-installed seo-by-rank-math || wp plugin install seo-by-rank-math
wp plugin is-installed all-in-one-seo-pack || wp plugin install all-in-one-seo-pack
# ACF Pro cannot be downloaded without a license. Drop its zip in docker/plugins/ to use it.
for zip in /var/www/html/wp-content/plugins/collections-dashboard/docker/plugins/*.zip; do
	[ -e "$zip" ] && wp plugin install "$zip" --force
done
wp plugin activate advanced-custom-fields woocommerce meta-box pods elementor collections-dashboard
# Skip WooCommerce's setup wizard and its marketing pages on the local site.
wp option update woocommerce_onboarding_profile '{"skipped":true}' --format=json >/dev/null

# People to test access with, one for each core role plus a data manager.
for role in editor author contributor subscriber data_manager; do
	# Tests may change these roles; put them back.
	wp user get "$role" >/dev/null 2>&1 && wp user set-role "$role" "$role" >/dev/null || wp user create "$role" "$role@example.com" --role="$role" --user_pass="$role"
done

# A Field test entry with sample values, and permalinks for the post types the fixtures add.
wp eval-file /var/www/html/wp-content/plugins/collections-dashboard/docker/sample-content.php
wp eval-file /var/www/html/wp-content/plugins/collections-dashboard/docker/sample-products.php
wp rewrite flush

echo
echo "Ready: $URL/data  (admin / admin, or <role> / <role>)"
echo "Mail:  http://localhost:8892"
echo "Test page: $URL/field_test/every-field/  (edit it in Collections under Field tests)"
