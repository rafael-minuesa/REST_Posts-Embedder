#!/bin/bash
#
# Build a release zip for REST Posts Embedder.
#
#   ./build-zip.sh           self-hosted build, with the prowoos.com update checker
#                            → /tmp/restpostsembedder-X.Y.Z.zip
#   ./build-zip.sh --wporg   wordpress.org build, without the update checker
#                            → /tmp/rest-posts-embedder-X.Y.Z-wporg.zip
#
# The self-hosted zip keeps restpostsembedder/restpostsembedder.php, the folder
# and main file of the sites that update from prowoos.com: a different name
# would deactivate the plugin there. The wordpress.org zip uses the
# wordpress.org slug, rest-posts-embedder/rest-posts-embedder.php. The text
# domain is rest-posts-embedder in both. Neither has development files.
# OUT_DIR=/some/dir changes where the zip is written.
#
set -euo pipefail

PLUGIN_DIR="$(cd "$(dirname "$0")" && pwd)"
PLUGIN_SLUG="restpostsembedder"
WPORG_SLUG="rest-posts-embedder"
OUT_DIR="${OUT_DIR:-/tmp}"

FLAVOR="selfhosted"
case "${1:-}" in
    "")      ;;
    --wporg) FLAVOR="wporg" ;;
    *)       echo "Usage: $0 [--wporg]" >&2; exit 1 ;;
esac

VERSION=$(grep -oP "define\( 'REST_POSTS_EMBEDDER_VERSION', '\K[0-9]+\.[0-9]+\.[0-9]+" "$PLUGIN_DIR/restpostsembedder.php")
if [[ -z "$VERSION" ]]; then
    echo "Error: Could not read version from restpostsembedder.php" >&2
    exit 1
fi

if [[ "$FLAVOR" == "wporg" ]]; then
    ZIP_SLUG="$WPORG_SLUG"
    OUTPUT="$OUT_DIR/$ZIP_SLUG-$VERSION-wporg.zip"
else
    ZIP_SLUG="$PLUGIN_SLUG"
    OUTPUT="$OUT_DIR/$ZIP_SLUG-$VERSION.zip"
fi
STAGING=$(mktemp -d "${TMPDIR:-/tmp}/$PLUGIN_SLUG-build.XXXXXX")
trap 'rm -rf "$STAGING"' EXIT
STAGED="$STAGING/$ZIP_SLUG"

echo "Building REST Posts Embedder v$VERSION ($FLAVOR build)..."
mkdir -p "$STAGED"

rsync -a --exclude='.git' \
         --exclude='.github' \
         --exclude='.gitignore' \
         --exclude='dev-tools' \
         --exclude='tests' \
         --exclude='vendor' \
         --exclude='composer.json' \
         --exclude='composer.lock' \
         --exclude='phpunit.xml*' \
         --exclude='.phpunit.result.cache' \
         --exclude='build-zip.sh' \
         --exclude='CLAUDE.md' \
         --exclude='CONTRIBUTING.md' \
         --exclude='.claude' \
         "$PLUGIN_DIR/" "$STAGED/"

if [[ "$FLAVOR" == "wporg" ]]; then
    # wordpress.org does not accept a plugin that takes its updates from
    # another server: drop the update checker, the block that loads it and the
    # Update URI header.
    rm "$STAGED/includes/class-update-checker.php"
    rmdir "$STAGED/includes" 2>/dev/null || true
    sed -i '/^ \* Update URI: /d' "$STAGED/restpostsembedder.php"
    # wordpress.org expects the main file to carry the name of the folder.
    mv "$STAGED/restpostsembedder.php" "$STAGED/$WPORG_SLUG.php"
    while IFS= read -r -d '' f; do
        STARTS=$(grep -c 'self-hosted-build-only:start' "$f" || true)
        ENDS=$(grep -c 'self-hosted-build-only:end' "$f" || true)
        if [[ "$STARTS" != "$ENDS" ]]; then
            echo "Error: $f has $STARTS self-hosted-build-only start and $ENDS end markers" >&2
            exit 1
        fi
        if [[ "$STARTS" != "0" ]]; then
            sed -i '/self-hosted-build-only:start/,/self-hosted-build-only:end/d' "$f"
        fi
    done < <(find "$STAGED" -name '*.php' -print0)
    # readme.txt is the wordpress.org readme; these two describe the
    # self-hosted build.
    rm "$STAGED/README.md" "$STAGED/CHANGELOG.md"
    # The translation template names the main file.
    sed -i "s/^#: restpostsembedder\.php/#: $WPORG_SLUG.php/" "$STAGED/languages/$WPORG_SLUG.pot"

    if grep -rniE 'Update URI|update[-_]checker|self-hosted-build-only|update_plugins|plugins_api|rpe-updates|load_plugin_textdomain|embed_posts_|rpe_lm_|rest_posts_embedder_update_data' "$STAGED" --include='*.php'; then
        echo "Error: self-hosted code is left in the wordpress.org build (lines above)" >&2
        exit 1
    fi
fi

# Every staged PHP file must still parse.
while IFS= read -r -d '' f; do
    php -l "$f" > /dev/null || { echo "Error: $f does not parse" >&2; exit 1; }
done < <(find "$STAGED" -name '*.php' -print0)

rm -f "$OUTPUT"
(cd "$STAGING" && zip -rq "$OUTPUT" "$ZIP_SLUG/")

echo "Built: $OUTPUT"
ls -lh "$OUTPUT"
