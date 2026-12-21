#!/bin/bash
#
# Build script for Atomic Joomla Package
# Produces: pkg_atomic_VERSION.zip (package with template + sample data plugin)
#           tpl_atomic_VERSION.zip (standalone template)
#           plg_sampledata_atomic_VERSION.zip (standalone plugin)
#
# Usage: bash build_package.sh
#

set -e

# ── Paths ──────────────────────────────────────────────────────────
SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
TPL_SRC="$SCRIPT_DIR/tpl_atomic"
PLG_SRC="$SCRIPT_DIR/plg_sampledata_atomic"
PKG_SRC="$SCRIPT_DIR/pkg_atomic"
OUT_DIR="$SCRIPT_DIR/ZIP"

# ── Versions (read from XML manifests) ─────────────────────────────
TPL_VERSION=$(sed -n 's/.*<version>\([^<]*\)<\/version>.*/\1/p' "$TPL_SRC/templateDetails.xml" | head -1)
PLG_VERSION=$(sed -n 's/.*<version>\([^<]*\)<\/version>.*/\1/p' "$PLG_SRC/atomic.xml" | head -1)
PKG_VERSION=$(sed -n 's/.*<version>\([^<]*\)<\/version>.*/\1/p' "$PKG_SRC/pkg_atomic.xml" | head -1)

# ── Version-consistency check (fail early on mismatch) ─────────────
if [ -z "$TPL_VERSION" ] || [ -z "$PLG_VERSION" ] || [ -z "$PKG_VERSION" ]; then
	echo "ERROR: Could not read a <version> from one or more manifests:" >&2
	echo "       template=$TPL_VERSION plugin=$PLG_VERSION package=$PKG_VERSION" >&2
	exit 1
fi
if [ "$TPL_VERSION" != "$PKG_VERSION" ]; then
	echo "ERROR: Template ($TPL_VERSION) and package ($PKG_VERSION) versions differ." >&2
	echo "       The update feed advertises a single version — bump both before building." >&2
	exit 1
fi

# ── Common zip exclusions ──────────────────────────────────────────
EXCLUDES=(-x "*.DS_Store" -x "__MACOSX/*" -x ".git/*")

# ── Clean .DS_Store files from source directories ──────────────────
echo "Cleaning .DS_Store files..."
find "$TPL_SRC" "$PLG_SRC" "$PKG_SRC" -name ".DS_Store" -delete 2>/dev/null || true

# ── Create output directory ────────────────────────────────────────
mkdir -p "$OUT_DIR"

# ── Temp workspace ─────────────────────────────────────────────────
WORK_DIR=$(mktemp -d)
trap 'rm -rf "$WORK_DIR"' EXIT

echo "========================================"
echo "  Atomic Package Builder"
echo "========================================"
echo "  Template version : $TPL_VERSION"
echo "  Plugin version   : $PLG_VERSION"
echo "  Package version  : $PKG_VERSION"
echo "----------------------------------------"

# ── 1. Build standalone template ZIP ───────────────────────────────
echo ""
echo "[1/4] Building standalone template ZIP..."
TPL_ZIP="$OUT_DIR/tpl_atomic_${TPL_VERSION}.zip"
rm -f "$TPL_ZIP"
(cd "$TPL_SRC" && zip -r "$TPL_ZIP" . "${EXCLUDES[@]}" -q)
echo "  -> $TPL_ZIP"

# ── 2. Build plugin ZIP ───────────────────────────────────────────
echo ""
echo "[2/4] Building sample data plugin ZIP..."
PLG_ZIP="$OUT_DIR/plg_sampledata_atomic_${PLG_VERSION}.zip"
rm -f "$PLG_ZIP"
(cd "$PLG_SRC" && zip -r "$PLG_ZIP" . "${EXCLUDES[@]}" -q)
echo "  -> $PLG_ZIP"

# ── 3. Assemble package ZIP ───────────────────────────────────────
echo ""
echo "[3/4] Assembling package ZIP..."

# Create package structure in temp dir
mkdir -p "$WORK_DIR/packages"
cp "$PKG_SRC/pkg_atomic.xml" "$WORK_DIR/"
cp "$TPL_ZIP" "$WORK_DIR/packages/tpl_atomic.zip"
cp "$PLG_ZIP" "$WORK_DIR/packages/plg_sampledata_atomic.zip"

PKG_ZIP="$OUT_DIR/pkg_atomic_${PKG_VERSION}.zip"
rm -f "$PKG_ZIP"
(cd "$WORK_DIR" && zip -r "$PKG_ZIP" . "${EXCLUDES[@]}" -q)
echo "  -> $PKG_ZIP"

# ── 4. Update SHA-256 checksums in update XML files ───────────────
echo ""
echo "[4/4] Updating SHA-256 checksums in update XML files..."
TPL_SHA256=$(shasum -a 256 "$TPL_ZIP" | awk '{print $1}')
PKG_SHA256=$(shasum -a 256 "$PKG_ZIP" | awk '{print $1}')
DOCS_DIR="$SCRIPT_DIR/docs"

# Update each <update> block's <sha256> to match the ZIP its <downloadurl>
# points at (Joomla hashes the file it downloads, whatever the <element>).
# The template block downloads the package ZIP, so it gets PKG_SHA256.
# Blocks whose URL names neither ZIP fall back to their <element>.
# Only blocks whose <version> matches the package version are touched, so
# an entry still pointing at an older release keeps its correct hash.
for XML_FILE in "$DOCS_DIR/update.xml" "$DOCS_DIR/update-beta.xml"; do
	if [ -f "$XML_FILE" ]; then
		TPL_SHA="$TPL_SHA256" PKG_SHA="$PKG_SHA256" VERSION="$PKG_VERSION" XML="$XML_FILE" python3 <<'PYEOF'
import os, re
path = os.environ['XML']
tpl_sha = os.environ['TPL_SHA']
pkg_sha = os.environ['PKG_SHA']
version = os.environ['VERSION']
touched = []
sha_for = {'atomic': tpl_sha, 'pkg_atomic': pkg_sha}
with open(path) as f:
    content = f.read()
def repl(match):
    block = match.group(0)
    el = re.search(r'<element>([^<]+)</element>', block)
    ver = re.search(r'<version>([^<]+)</version>', block)
    if not el or not ver or ver.group(1).strip() != version:
        return block
    url = re.search(r'<downloadurl[^>]*>([^<]+)</downloadurl>', block)
    name = url.group(1).rsplit('/', 1)[-1] if url else ''
    if name.startswith('pkg_atomic'):
        new_sha = pkg_sha
    elif name.startswith('tpl_atomic'):
        new_sha = tpl_sha
    else:
        new_sha = sha_for.get(el.group(1))
    if not new_sha:
        return block
    touched.append(el.group(1))
    if re.search(r'<sha256>[^<]*</sha256>', block):
        return re.sub(r'<sha256>[^<]*</sha256>', f'<sha256>{new_sha}</sha256>', block)
    # No existing sha256 tag — insert one before <downloads>.
    return re.sub(r'(\s*)<downloads>', rf'\1<sha256>{new_sha}</sha256>\1<downloads>', block, count=1)
content = re.sub(r'<update>[\s\S]*?</update>', repl, content)
with open(path, 'w') as f:
    f.write(content)
name = os.path.basename(path)
if touched:
    print(f"  -> {name}: hash updated ({', '.join(touched)})")
else:
    print(f"  -> {name}: no entry for {version}, left unchanged")
PYEOF
	fi
done

# ── Summary ────────────────────────────────────────────────────────
echo ""
echo "========================================"
echo "  Build complete!"
echo "========================================"
echo ""
echo "  Package (install this):"
echo "    $PKG_ZIP"
echo ""
echo "  SHA-256: $PKG_SHA256"
echo ""
echo "  Standalone ZIPs (also in $OUT_DIR):"
echo "    tpl_atomic_${TPL_VERSION}.zip"
echo "    plg_sampledata_atomic_${PLG_VERSION}.zip"
echo ""
