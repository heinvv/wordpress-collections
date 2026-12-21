#!/usr/bin/env bash
set -euo pipefail

# Builds the installable plugin zip: the tracked files at HEAD minus .distignore,
# plus the app built into build/. Needs `npm ci` to have run.
#
# Usage: bin/build-zip.sh [--build-dir <path>] [--skip-build] [output-dir]
#
#   output-dir    where the zip goes; default dist/
#   --build-dir   also leave the staged plugin folder at <path>/<slug>, for a deploy
#                 step that needs a folder rather than a zip
#   --skip-build  use the build/ that is there; for CI jobs that built it already
#
# The folder inside the zip, and the zip's name, use PLUGIN_SLUG (default
# collections-dashboard). WordPress.org gives a plugin its slug when it is approved,
# and the release workflow passes that slug in. See docs/RELEASING.md.

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SLUG="${PLUGIN_SLUG:-collections-dashboard}"
MAIN_FILE="collections-dashboard.php"

BUILD_DIR=""
SKIP_BUILD=0
POSITIONAL=()
while [ $# -gt 0 ]; do
  case "$1" in
    --build-dir) BUILD_DIR="$2"; shift 2 ;;
    --skip-build) SKIP_BUILD=1; shift ;;
    *) POSITIONAL+=("$1"); shift ;;
  esac
done

OUT_DIR="${POSITIONAL[0]:-$REPO_DIR/dist}"
VERSION="$(sed -n 's/^ \* Version: *//p' "$REPO_DIR/$MAIN_FILE" | head -1)"
if [ -z "$VERSION" ]; then
  echo "No \"Version:\" line in $MAIN_FILE." >&2
  exit 1
fi

cd "$REPO_DIR"

# git archive reads HEAD, but build/ is built from the working tree.
if [ -n "$(git status --porcelain -- . ':!dist' ':!build')" ]; then
  echo "Warning: uncommitted changes are not in the zip, but build/ is built from them." >&2
fi

if [ "$SKIP_BUILD" -eq 0 ]; then
  npm run build
fi
if [ ! -f build/app.js ]; then
  echo "build/app.js is missing. Run npm run build first." >&2
  exit 1
fi

WORK_DIR="$(mktemp -d)"
trap 'rm -rf "$WORK_DIR"' EXIT
STAGE_DIR="$WORK_DIR/$SLUG"
mkdir -p "$WORK_DIR/tracked" "$STAGE_DIR"

git archive HEAD | tar -x -C "$WORK_DIR/tracked"
rsync -a --exclude-from=.distignore "$WORK_DIR/tracked/" "$STAGE_DIR/"
rsync -a --exclude='*.map' build/ "$STAGE_DIR/build/"

# Nothing a site doesn't need may ship. A file listed here means .distignore missed it.
for path in node_modules vendor tests docs examples docker src website bin .github .wordpress-org composer.json package.json; do
  if [ -e "$STAGE_DIR/$path" ]; then
    echo "$path ended up in the zip. Add it to .distignore." >&2
    exit 1
  fi
done

mkdir -p "$OUT_DIR"
OUT_DIR="$(cd "$OUT_DIR" && pwd)"
ZIP_PATH="$OUT_DIR/$SLUG-$VERSION.zip"
rm -f "$ZIP_PATH"
(cd "$WORK_DIR" && zip -rqX "$ZIP_PATH" "$SLUG" -x '*.DS_Store')
echo "Built $ZIP_PATH"

if [ -n "$BUILD_DIR" ]; then
  mkdir -p "$BUILD_DIR"
  BUILD_DIR="$(cd "$BUILD_DIR" && pwd)"
  rm -rf "${BUILD_DIR:?}/$SLUG"
  rsync -a "$STAGE_DIR/" "$BUILD_DIR/$SLUG/"
  echo "Staged $BUILD_DIR/$SLUG"
fi

if [ -n "${GITHUB_OUTPUT:-}" ]; then
  {
    echo "version=$VERSION"
    echo "zip=$ZIP_PATH"
  } >> "$GITHUB_OUTPUT"
fi
