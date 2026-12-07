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
mkdir -p "$STAGE/app/resources/kontributor"; cp "$REPO"/docs/syarat-ketentuan.md "$REPO"/docs/perjanjian-kontributor.md "$REPO"/docs/panduan-kontributor.md "$STAGE/app/resources/kontributor/"
echo "$REV" > "$STAGE/app/REVISION"

docker run --rm -v "$STAGE/app:/app" -w /app -e COMPOSER_HOME=/tmp/c composer:2 \
  composer install --no-dev --optimize-autoloader --classmap-authoritative --no-interaction --no-progress -q --ignore-platform-req=ext-intl
(cd "$STAGE/app" && rm -f bootstrap/cache/*.php && zip -qr "$OUT/uosim-$REV.zip" . -x '*.DS_Store')
rm -rf "$STAGE"
ls -lh "$OUT/uosim-$REV.zip" | awk '{print $5, $9}'
