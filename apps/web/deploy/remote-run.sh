#!/bin/bash
# Dijalankan SEKALI oleh cron di hosting (tidak ada SSH). Memasang rilis yang sudah diunggah ke ~/uosim-deploy.
# Log: ~/uosim-deploy/run-<rev>.log ; penanda selesai: ~/uosim-deploy/done-<rev>
set -uo pipefail
D="$HOME/uosim-deploy"; APP="$HOME/uosim"; REV="$(cat "$D/REV")"
[ -e "$D/done-$REV" ] && exit 0
[ -f "$D/release.zip" ] || exit 0
exec 9>"$D/lock"; flock -n 9 || exit 0
exec >"$D/run-$REV.log" 2>&1
echo "== mulai $(date -Is) rev=$REV"
PHP="${PHP_BIN:-}"; [ -n "$PHP" ] || for p in /opt/cpanel/ea-php84/root/usr/bin/php /usr/local/bin/ea-php84 /opt/alt/php84/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php; do
  [ -x "$p" ] && "$p" -v 2>/dev/null | grep -q '(cli)' && { PHP="$p"; break; }; done
[ -n "$PHP" ] || { echo "GAGAL: PHP CLI tidak ditemukan"; touch "$D/done-$REV"; exit 1; }
echo "php: $PHP ($($PHP -r 'echo PHP_VERSION;'))"
art(){ echo "\$ artisan $*"; "$PHP" "$APP/artisan" "$@" --no-interaction; }

STAGE="$D/stage"; rm -rf "$STAGE"; mkdir -p "$STAGE"
"$PHP" -r '$z=new ZipArchive; if($z->open($argv[1])!==true) exit(1); $z->extractTo($argv[2]); $z->close();' "$D/release.zip" "$STAGE" || { echo "GAGAL ekstrak"; touch "$D/done-$REV"; exit 1; }

FIRST=0; [ -f "$APP/.env" ] || FIRST=1
mkdir -p "$APP"
[ $FIRST = 0 ] && art down --retry=15
# Salin rilis, pertahankan .env dan isi storage/
if command -v rsync >/dev/null; then rsync -a --delete --exclude='/.env' --exclude='/storage/' "$STAGE/" "$APP/"; mkdir -p "$APP/storage"; rsync -a --ignore-existing "$STAGE/storage/" "$APP/storage/"
else find "$APP" -mindepth 1 -maxdepth 1 ! -name .env ! -name storage -exec rm -rf {} +; (cd "$STAGE" && find . -mindepth 1 -maxdepth 1 ! -name storage -exec cp -a {} "$APP/" \;); cp -an "$STAGE/storage" "$APP/" 2>/dev/null || true; fi
if [ $FIRST = 1 ]; then mv "$D/env" "$APP/.env"; chmod 600 "$APP/.env"; fi
rm -f "$D/env"
chmod -R u+rwX "$APP/storage" "$APP/bootstrap/cache"

# cPanel memaksa docroot subdomain di dalam public_html: arahkan docroot itu ke public/ aplikasi lewat symlink,
# supaya kode, .env, dan vendor tetap di luar public_html.
if [ -s "$D/docroot" ]; then DR="$(cat "$D/docroot")"
  if [ -L "$DR" ]; then [ "$(readlink "$DR")" = "$APP/public" ] || ln -sfn "$APP/public" "$DR"
  elif [ -d "$DR" ] && [ -z "$(ls -A "$DR")" ]; then rmdir "$DR" && ln -s "$APP/public" "$DR"
  elif [ ! -e "$DR" ]; then mkdir -p "$(dirname "$DR")" && ln -s "$APP/public" "$DR"
  else echo "PERINGATAN: docroot $DR berisi file, tidak diubah"; fi
  echo "docroot: $DR -> $(readlink "$DR")"; fi

art migrate --force || { echo "GAGAL migrate"; touch "$D/done-$REV"; exit 1; }
# Bank soal awal hanya diimpor saat instalasi pertama (impor ulang akan menimpa suntingan penyusun).
[ $FIRST = 1 ] && art uo:import-banks
[ -s "$D/role" ] && { while read -r email role; do art uo:role "$email" "$role"; done < "$D/role"; rm -f "$D/role"; }
art optimize:clear; art config:cache; art route:cache; art view:cache; art filament:optimize || true
art up
rm -rf "$STAGE" "$D/release.zip"
echo "== selesai $(date -Is) OK"
touch "$D/done-$REV"
