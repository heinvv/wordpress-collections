#!/bin/sh
# Builds the app and packs an installable plugin zip: wordpress-collections.zip.
# The build output is not kept in git, so a zip made here is what goes to a site.
set -e
cd "$(dirname "$0")/.."
npm run build
rm -rf dist wordpress-collections.zip
mkdir -p dist/wordpress-collections
cp -R build includes public templates wordpress-collections.php uninstall.php readme.txt LICENSE dist/wordpress-collections/
[ -d languages ] && cp -R languages dist/wordpress-collections/
(cd dist && zip -rqX ../wordpress-collections.zip wordpress-collections -x '*.DS_Store')
rm -rf dist
echo "Made wordpress-collections.zip"
