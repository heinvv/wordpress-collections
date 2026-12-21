#!/usr/bin/env bash
set -euo pipefail

# Runs Plugin Check, the tool WordPress.org reviewers use, against the built zip.
# Exits 1 on any ERROR; warnings are printed but do not fail.
#
# One error is a known false alarm and does not fail, but is still printed: "inlined_react_dom"
# on our own copy of React 19. The rule means copies from before React 19 and looks for the text
# "react.element". The react-dom of React 19 has that text too, to recognise old elements. It only
# counts as a false alarm when the file also has "react.transitional.element", which is new in 19.
#
# Usage: bin/plugin-check.sh [path/to/zip]
# Default: dist/<slug>-<version>.zip, as bin/build-zip.sh makes it. Needs Docker.
#
# The latest Plugin Check is installed every run, so a new release of it can turn
# this red with no change on our side. That is on purpose: reviewers use the latest.

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SLUG="${PLUGIN_SLUG:-collections-dashboard}"
VERSION="$(sed -n 's/^ \* Version: *//p' "$REPO_DIR/collections-dashboard.php" | head -1)"
ZIP="${1:-$REPO_DIR/dist/$SLUG-$VERSION.zip}"

if [ ! -f "$ZIP" ]; then
  echo "$ZIP does not exist. Build it first: npm run zip" >&2
  exit 1
fi

CHECK_DIR="$REPO_DIR/dist/plugin-check"
rm -rf "$CHECK_DIR"
mkdir -p "$CHECK_DIR"
unzip -q "$ZIP" -d "$CHECK_DIR"
SLUG="$(ls "$CHECK_DIR")"

export PLUGIN_DIR="$CHECK_DIR/$SLUG" PLUGIN_SLUG="$SLUG"
compose=(docker compose -f "$REPO_DIR/docker/plugin-check/compose.yml")
cleanup() { "${compose[@]}" down -v --remove-orphans >/dev/null 2>&1 || true; }
trap cleanup EXIT

"${compose[@]}" up -d --wait wordpress
wp() { "${compose[@]}" run --rm --no-deps cli wp "$@"; }

# The image copies WordPress in on first start; wait until it is there.
for _ in $(seq 1 30); do
  wp core is-installed >/dev/null 2>&1 && break
  wp core version >/dev/null 2>&1 && break
  sleep 2
done
wp core install --url=http://localhost --title="Plugin Check" --admin_user=admin \
  --admin_password=admin --admin_email=admin@example.com --skip-email >/dev/null
wp plugin install plugin-check --activate >/dev/null

REPORT="$CHECK_DIR/../plugin-check.txt"
# Plugin Check exits non-zero when it finds errors; the report decides below.
wp plugin check "$SLUG" --format=json > "$REPORT" 2>/dev/null || true

# The report prints "FILE: <path>" and then that file's results as one JSON array.
node - "$REPORT" "$ZIP" "$PLUGIN_DIR" <<'JS'
const fs = require('fs');
const [report, zip, pluginDir] = process.argv.slice(2);
const results = [];
let file = null;
for (const line of fs.readFileSync(report, 'utf8').split('\n')) {
  if (line.startsWith('FILE: ')) file = line.slice(6).trim();
  else if (file && line.trim().startsWith('[')) for (const r of JSON.parse(line)) results.push({ file, ...r });
}
const isReact19 = ({ file, code }) =>
  code === 'inlined_react_dom' && /(['"`])react\.transitional\.element\1/.test(fs.readFileSync(`${pluginDir}/${file}`, 'utf8'));
for (const r of results) if (r.type === 'ERROR' && isReact19(r)) r.type = 'KNOWN';
for (const { file, line, type, code, message } of results) {
  console.log(`${type.padEnd(7)} ${file}:${line}  ${code}\n        ${message}`);
}
const errors = results.filter((r) => r.type === 'ERROR').length;
const known = results.filter((r) => r.type === 'KNOWN').length;
console.log(`\nPlugin Check on ${zip}: ${errors} error(s), ${known} known false alarm(s), ${results.length - errors - known} warning(s).`);
process.exitCode = errors ? 1 : 0;
JS
