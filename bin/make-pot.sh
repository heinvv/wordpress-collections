#!/usr/bin/env bash
set -euo pipefail

# Makes languages/collections-dashboard.pot, the list of every text translators translate:
# the PHP, and the app's TypeScript (src/, without stories and tests).
#
# WP-CLI reads JavaScript but not TypeScript, so esbuild first turns src/ into plain
# JavaScript, comments and all, in dist/pot-src/. Then WP-CLI reads it with the PHP.
# Needs Docker (npm run env:start once).
#
# WordPress.org makes its own list from the built files when it makes language packs,
# so this file is for translators who work from the repository, and for checking.

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$REPO_DIR"

STAGE=dist/pot-src
rm -rf "$STAGE"
mkdir -p "$STAGE"
find src -name '*.ts' -o -name '*.tsx' | grep -vE '\.(stories|test)\.tsx?$|^src/test/|\.d\.ts$' > "$STAGE.list"
# shellcheck disable=SC2046
npx esbuild $(cat "$STAGE.list") --outbase=. --outdir="$STAGE" --jsx=preserve --out-extension:.js=.js --log-level=warning
rm "$STAGE.list"
mkdir -p languages

docker compose run --rm --no-deps --workdir /var/www/html/wp-content/plugins/collections-dashboard cli \
  wp i18n make-pot . languages/collections-dashboard.pot \
    --domain=collections-dashboard \
    --include="collections-dashboard.php,uninstall.php,includes,templates,$STAGE" \
    --headers='{"Report-Msgid-Bugs-To":"https://github.com/heinvv/wordpress-collections/issues"}' \
    --skip-audit

# The texts point at the TypeScript, not the copy that WP-CLI read. Without line numbers: the copy has other lines.
node -e '
const fs = require("fs");
const [pot, stage] = process.argv.slice(1);
const text = fs.readFileSync(pot, "utf8").replace(new RegExp(stage + "/(src/[^:\\s]+)\\.js(:\\d+)?", "g"), (whole, path) => (fs.existsSync(path + ".tsx") ? path + ".tsx" : path + ".ts"));
fs.writeFileSync(pot, text);
' languages/collections-dashboard.pot "$STAGE"
rm -rf "$STAGE"
echo "languages/collections-dashboard.pot: $(grep -c '^msgid "' languages/collections-dashboard.pot) texts"
