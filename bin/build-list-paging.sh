#!/usr/bin/env bash
# Build the separate list paging download: list-paging/ plus a Code Snippets import file made from the PHP.
# Usage: bin/build-list-paging.sh [output-dir]   (default: dist/)
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$(cd "${1:-$ROOT}" && pwd)"; [ -z "${1:-}" ] && OUT="$ROOT/dist"
NAME="bignall-recommendation-shelf-list-paging"
WORK="$(mktemp -d)"; trap 'rm -rf "${WORK:?}"' EXIT

mkdir -p "$OUT"
cp -r "$ROOT/list-paging" "$WORK/$NAME"
find "$WORK" -name '.DS_Store' -delete
php -l "$WORK/$NAME/list-paging.php" > /dev/null
php "$ROOT/bin/code-snippets-export.php" "$WORK/$NAME/list-paging.php" > "$WORK/$NAME/list-paging.code-snippets.json"
rm -f "${OUT:?}/${NAME:?}.zip"
(cd "$WORK" && zip -qr "$OUT/$NAME.zip" "$NAME")
echo "$OUT/$NAME.zip"
