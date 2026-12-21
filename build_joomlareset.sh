#!/bin/bash
#
# Build script for the Joomla Reset utility component
# Produces: ZIP/com_joomlareset_VERSION.zip
# Updates:  the <sha256> in docs/joomlareset-update.xml
#
# Usage: bash build_joomlareset.sh
#

set -e

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
SRC="$SCRIPT_DIR/utilities/com_joomlareset"
OUT_DIR="$SCRIPT_DIR/ZIP"
FEED="$SCRIPT_DIR/docs/joomlareset-update.xml"

VERSION=$(sed -n 's/.*<version>\([^<]*\)<\/version>.*/\1/p' "$SRC/joomlareset.xml" | head -1)
FEED_VERSION=$(sed -n 's/.*<version>\([^<]*\)<\/version>.*/\1/p' "$FEED" | head -1)

if [ -z "$VERSION" ]; then
	echo "ERROR: Could not read <version> from joomlareset.xml" >&2
	exit 1
fi
if [ "$VERSION" != "$FEED_VERSION" ]; then
	echo "ERROR: Component ($VERSION) and feed ($FEED_VERSION) versions differ." >&2
	echo "       Update <version> and <downloadurl> in docs/joomlareset-update.xml first." >&2
	exit 1
fi

find "$SRC" -name ".DS_Store" -delete 2>/dev/null || true
mkdir -p "$OUT_DIR"

ZIP_FILE="$OUT_DIR/com_joomlareset_${VERSION}.zip"
rm -f "$ZIP_FILE"
(cd "$SRC" && zip -r "$ZIP_FILE" . -x "*.DS_Store" -x "__MACOSX/*" -x ".git/*" -q)

SHA256=$(shasum -a 256 "$ZIP_FILE" | awk '{print $1}')
SHA="$SHA256" FEED="$FEED" python3 <<'PYEOF'
import os, re
path = os.environ['FEED']
with open(path) as f:
    content = f.read()
content = re.sub(r'<sha256>[^<]*</sha256>', f"<sha256>{os.environ['SHA']}</sha256>", content)
with open(path, 'w') as f:
    f.write(content)
PYEOF

echo "Built $ZIP_FILE"
echo "SHA-256: $SHA256 (written to docs/joomlareset-update.xml)"
echo "Release tag: joomlareset-v$VERSION"
