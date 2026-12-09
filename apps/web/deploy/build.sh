#!/bin/bash
# Bangun paket rilis untuk shared hosting (tanpa SSH): kode + vendor produksi + simulator.
# Hasil: apps/web/build/uosim-<commit>.zip
set -euo pipefail
WEB="$(cd "$(dirname "$0")/.." && pwd)"; REPO="$(cd "$WEB/../.." && pwd)"
REV=$(git -C "$REPO" rev-parse --short HEAD); [ -z "$(git -C "$REPO" status --porcelain apps/)" ] || REV="$REV-dirty"
OUT="$WEB/build"; STAGE="$OUT/stage"; rm -rf "$STAGE"; mkdir -p "$STAGE"

rsync -a --delete --exclude-from=- "$WEB/" "$STAGE/app/" <<'X'
/build/
/vendor/
/node_modules/
/.env
/.env.*
/tests/
/docker/
/docker-compose*.yml
/deploy/
/storage/logs/*
/storage/app/private/*
/storage/app/public/*
/storage/framework/sessions/*
/storage/framework/views/*
/storage/framework/cache/data/*
/database/database.sqlite
/.phpunit*
X
mkdir -p "$STAGE/app/resources/simulator"
cp "$REPO/apps/uo-simulator/index.html" "$STAGE/app/resources/simulator/index.html"
cp "$REPO/apps/uo-simulator/uo-core.js" "$STAGE/app/resources/simulator/uo-core.js"
mkdir -p "$STAGE/app/resources/kontributor"; cp "$REPO"/docs/syarat-ketentuan.md "$REPO"/docs/perjanjian-kontributor.md "$REPO"/docs/panduan-kontributor.md "$REPO"/docs/privasi-ekstensi.md "$STAGE/app/resources/kontributor/"
echo "$REV" > "$STAGE/app/REVISION"
# Paket ekstensi dari apps/ut-modul-loader (ditolak bila ada pola kredensial); didaftarkan saat deploy oleh uo:rilis-ekstensi.
python3 "$REPO/scripts/rilis-ekstensi.py" >/dev/null
mkdir -p "$STAGE/app/resources/extension"
cp "$REPO/dist/ut-modul-loader-$(python3 -c "import json;print(json.load(open('$REPO/apps/ut-modul-loader/manifest.json'))['version'])").zip" "$STAGE/app/resources/extension/ut-modul-loader.zip"

docker run --rm -v "$STAGE/app:/app" -w /app -e COMPOSER_HOME=/tmp/c composer:2 \
  composer install --no-dev --optimize-autoloader --classmap-authoritative --no-interaction --no-progress -q --ignore-platform-req=ext-intl
(cd "$STAGE/app" && rm -f bootstrap/cache/*.php && zip -qr "$OUT/uosim-$REV.zip" . -x '*.DS_Store')
rm -rf "$STAGE"
ls -lh "$OUT/uosim-$REV.zip" | awk '{print $5, $9}'
