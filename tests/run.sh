#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

while IFS= read -r -d '' file; do
  php -l "$file" >/dev/null
done < <(find . -name '*.php' -not -path './.git/*' -print0)

if command -v node >/dev/null 2>&1; then
  node --check assets/vendor/qrcode.min.js
  node --check assets/vendor/html5-qrcode.min.js
fi

php tests/unit.php
echo "All checks passed."
