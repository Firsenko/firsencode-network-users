#!/usr/bin/env bash
#
# Build the release ZIP of a Firsencode plugin.
#
# Usage: scripts/build-release.sh
#
# The slug is the plugin folder name (or $SLUG). Files listed in .distignore are
# left out. The package is staged in a temp directory, so the working copy is
# never touched. Writes dist/<slug>-<version>.zip and its .sha256.
#
set -euo pipefail

PLUGIN_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SLUG="${SLUG:-$(basename "$PLUGIN_DIR")}"
MAIN_FILE="$PLUGIN_DIR/$SLUG.php"

fail() {
	echo "Error: $*" >&2
	exit 1
}

[ -f "$MAIN_FILE" ] || fail "main plugin file not found at $MAIN_FILE"
[ -f "$PLUGIN_DIR/.distignore" ] || fail ".distignore not found"

VERSION="$(grep -m1 -E '^\s*\*\s*Version:' "$MAIN_FILE" | sed -E 's/^[^:]*:\s*//' | tr -d '[:space:]')"
[ -n "$VERSION" ] || fail "could not read Version from $MAIN_FILE"

STABLE_TAG="$(grep -m1 -E '^Stable tag:' "$PLUGIN_DIR/readme.txt" | sed -E 's/^Stable tag:[[:space:]]*//' | tr -d '[:space:]')"
[ "$STABLE_TAG" = "$VERSION" ] || fail "Stable tag ($STABLE_TAG) does not match Version ($VERSION)"

# The version constant: `const VERSION = '…'` or define( '…_VERSION', '…' ).
CONST_VERSION="$(grep -rhoE "(const VERSION[[:space:]]*=[[:space:]]*'[^']+'|define\([[:space:]]*'[A-Z_]+_VERSION',[[:space:]]*'[^']+')" \
	"$MAIN_FILE" "$PLUGIN_DIR/includes" 2>/dev/null | head -1 | sed -E "s/.*'([^']+)'.*/\1/")"
if [ -n "$CONST_VERSION" ] && [ "$CONST_VERSION" != "$VERSION" ]; then
	fail "version constant ($CONST_VERSION) does not match Version ($VERSION)"
fi

DIST_DIR="$PLUGIN_DIR/dist"
ZIP_NAME="$SLUG-$VERSION.zip"
ZIP_PATH="$DIST_DIR/$ZIP_NAME"

STAGING_ROOT="$(mktemp -d)"
STAGING_DIR="$STAGING_ROOT/$SLUG"
trap 'rm -rf "$STAGING_ROOT"' EXIT

echo "Plugin:  $SLUG"
echo "Version: $VERSION"

mkdir -p "$STAGING_DIR"
rsync -a --exclude-from="$PLUGIN_DIR/.distignore" --exclude='.DS_Store' "$PLUGIN_DIR/" "$STAGING_DIR/"

while IFS= read -r -d '' php_file; do
	php -l "$php_file" > /dev/null || fail "PHP syntax error in $php_file"
done < <(find "$STAGING_DIR" -name '*.php' -print0)

[ -f "$STAGING_DIR/readme.txt" ] || fail "readme.txt missing from the package"
[ -f "$STAGING_DIR/$SLUG.php" ] || fail "$SLUG.php missing from the package"

mkdir -p "$DIST_DIR"
rm -f "$ZIP_PATH" "$ZIP_PATH.sha256"
( cd "$STAGING_ROOT" && zip -r -X -q "$ZIP_PATH" "$SLUG" )
( cd "$DIST_DIR" && shasum -a 256 "$ZIP_NAME" > "$ZIP_NAME.sha256" )

echo "Built:  $ZIP_PATH"
echo "SHA256: $(cut -d' ' -f1 "$ZIP_PATH.sha256")"
