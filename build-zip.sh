#!/bin/bash
#
# Build a release zip for REST Posts Embedder.
#
#   ./build-zip.sh           self-hosted build, with the prowoos.com update checker
#                            → /tmp/restpostsembedder-X.Y.Z.zip
#   ./build-zip.sh --wporg   wordpress.org build, without the update checker
#                            and without the ProWoos demo feed
#                            → /tmp/prowoos-rest-posts-embedder-X.Y.Z-wporg.zip
#
# The self-hosted zip keeps restpostsembedder/restpostsembedder.php, the folder
# and main file of the sites that update from prowoos.com: a different name
# would deactivate the plugin there. The wordpress.org zip uses the
# wordpress.org slug, prowoos-rest-posts-embedder/prowoos-rest-posts-embedder.php. The text
# domain is prowoos-rest-posts-embedder in both. Neither has development files.
# OUT_DIR=/some/dir changes where the zip is written.
#
set -euo pipefail

PLUGIN_DIR="$(cd "$(dirname "$0")" && pwd)"
PLUGIN_SLUG="restpostsembedder"
WPORG_SLUG="prowoos-rest-posts-embedder"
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
    # The [prowoos_posts_grid] alias is for sites that update from prowoos.com.
    rm "$STAGED/shortcodes/posts-grid-alias.php"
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
    # The translation template lists the strings and file names of the code
    # that is left, so it is made again from the staged files.
    command -v wp > /dev/null || { echo "Error: WP-CLI (wp) is needed to rebuild the translation template" >&2; exit 1; }
    (cd "$STAGED" && wp i18n make-pot . "languages/$WPORG_SLUG.pot" --domain="$WPORG_SLUG" --slug="$WPORG_SLUG" > /dev/null)
    # wordpress.org serves translations from translate.wordpress.org and does
    # not accept translation files in the plugin: only the template stays.
    find "$STAGED/languages" -type f ! -name "$WPORG_SLUG.pot" -delete

    if grep -rniE 'Update URI|update[-_]checker|self-hosted-build-only|update_plugins|plugins_api|rpe-updates|load_plugin_textdomain|embed_posts_|rpe_lm_|rest_posts_embedder_update_data' "$STAGED" --include='*.php'; then
        echo "Error: self-hosted code is left in the wordpress.org build (lines above)" >&2
        exit 1
    fi
    # wordpress.org does not accept a field that stores CSS, a shortcode
    # without the plugin's prefix, or translation files.
    if grep -rnE "Custom CSS|sanitize_custom_css|get_option\( 'rest_posts_embedder_custom_css'|prowoos_posts_grid|posts_grid_alias" "$STAGED" --include='*.php' --include='*.js' --include='*.pot'; then
        echo "Error: Custom CSS or the Posts Grid alias is left in the wordpress.org build (lines above)" >&2
        exit 1
    fi
    if grep -rnE "add_shortcode\(" "$STAGED" --include='*.php' | grep -v "add_shortcode( 'rest_posts_embedder'"; then
        echo "Error: a shortcode without the rest_posts_embedder prefix is left in the wordpress.org build (lines above)" >&2
        exit 1
    fi
    if grep -rnE '\[posts_embedder' "$STAGED"; then
        echo "Error: the old shortcode name is left in the wordpress.org build (lines above)" >&2
        exit 1
    fi
    if find "$STAGED" -type f \( -name '*.po' -o -name '*.mo' -o -name '*.l10n.php' -o -path '*/languages/*.json' \) | grep .; then
        echo "Error: translation files are left in the wordpress.org build (files above)" >&2
        exit 1
    fi
    # The demo feed is self-hosted only: no code, string or readme text of it,
    # and no prowoos.com endpoint, may reach the wordpress.org build.
    if grep -rniE 'demo[ _]feed|is_demo_endpoint|demo_notice\(|DEMO_ENDPOINT|REST_POSTS_EMBEDDER_DEFAULT_ENDPOINT|prowoos\.com/wp-json|ProWoos Demo' "$STAGED" --include='*.php' --include='*.js' --include='*.css' --include='*.pot' --include='*.po' --include='*.json' --include='readme.txt'; then
        echo "Error: the demo feed is left in the wordpress.org build (lines above)" >&2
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
