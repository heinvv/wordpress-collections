#!/bin/sh
set -e

minimum_line_coverage="${1:-$(cat "$(dirname "$0")/php-coverage-minimum.txt")}"
plugin_folder_in_the_container=/var/www/html/wp-content/plugins/collections-dashboard

docker compose run --rm --no-deps cli wp db query "CREATE DATABASE IF NOT EXISTS wordpress_test" --dbuser=root --dbpass=wordpress

docker compose run --rm --no-deps -u root -e WPC_SEO_PLUGINS --workdir "$plugin_folder_in_the_container" cli sh -c '
	apk add --no-cache $PHPIZE_DEPS > /dev/null
	pecl install pcov > /dev/null
	docker-php-ext-enable pcov > /dev/null
	mkdir -p coverage/php
	with_coverage="php -d pcov.enabled=1 -d pcov.directory='"$plugin_folder_in_the_container"'/includes vendor/bin/phpunit --cache-directory /tmp/phpunit-cache --no-progress"
	$with_coverage -c phpunit.xml.dist --coverage-clover coverage/php/unit.xml
	$with_coverage -c phpunit-integration.xml.dist --coverage-clover coverage/php/integration.xml
	chown -R 33:33 coverage
'

php bin/check-coverage.php "$minimum_line_coverage" coverage/php/unit.xml coverage/php/integration.xml
