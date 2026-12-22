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
    --exclude="dist,build" \
    --headers='{"Report-Msgid-Bugs-To":"https://github.com/heinvv/wordpress-collections/issues"}' \
    --skip-audit
# --exclude: "includes" matches every folder of that name, so a built copy of the plugin
# (dist/plugin-check/…/includes, build/…) would otherwise land in the list too. The stage stays in.

# The file changes only when a text changes, so branches that each touch it merge cleanly:
# - the texts point at the TypeScript, not the copy that WP-CLI read;
# - no line numbers, for PHP too: they move with every edit to a file and make merge conflicts;
# - no POT-Creation-Date: it changes on every run and makes merge conflicts.
node -e '
const fs = require("fs");
const [pot, stage] = process.argv.slice(1);
const text = fs
  .readFileSync(pot, "utf8")
  .replace(new RegExp(stage + "/(src/[^:\\s]+)\\.js", "g"), (whole, path) => (fs.existsSync(path + ".tsx") ? path + ".tsx" : path + ".ts"))
  .replace(/^"POT-Creation-Date: .*\n/m, "")
  .replace(/^(#: .*\n)+/gm, (refs) => {
    const files = new Set(refs.trim().split("\n").flatMap((line) => line.slice(3).split(" ")).map((ref) => ref.replace(/:\d+$/, "")));
    return [...files].map((file) => `#: ${file}\n`).join("");
  });
fs.writeFileSync(pot, text);
' languages/collections-dashboard.pot "$STAGE"
rm -rf "$STAGE"
echo "languages/collections-dashboard.pot: $(grep -c '^msgid "' languages/collections-dashboard.pot) texts"
