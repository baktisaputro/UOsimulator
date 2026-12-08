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
# --render wajib: tanpa halaman yang sudah dirender, berkas pemeliharaan Laravel tetap meneruskan permintaan ke framework,
# padahal vendor/ sedang disalin, sehingga pengunjung mendapat HTTP 500 selama penyalinan (insiden 9 Des 2026 05.23:
# unduhan ekstensi gagal 500 saat deploy hapus akun uji). Dengan --render, pengunjung mendapat halaman 503 errors/503.
[ $FIRST = 0 ] && art down --retry=15 --render=errors::503
# Salin rilis, pertahankan .env dan isi storage/
if command -v rsync >/dev/null; then rsync -a --delete --exclude='/.env' --exclude='/storage/' "$STAGE/" "$APP/"; mkdir -p "$APP/storage"; rsync -a --ignore-existing "$STAGE/storage/" "$APP/storage/"
else find "$APP" -mindepth 1 -maxdepth 1 ! -name .env ! -name storage -exec rm -rf {} +; (cd "$STAGE" && find . -mindepth 1 -maxdepth 1 ! -name storage -exec cp -a {} "$APP/" \;); cp -an "$STAGE/storage" "$APP/" 2>/dev/null || true; fi
if [ $FIRST = 1 ]; then mv "$D/env" "$APP/.env"; chmod 600 "$APP/.env"; fi
rm -f "$D/env"
chmod -R u+rwX "$APP/storage" "$APP/bootstrap/cache"

art migrate --force || { echo "GAGAL migrate"; touch "$D/done-$REV"; exit 1; }
# Bank soal awal hanya diimpor saat instalasi pertama (impor ulang akan menimpa suntingan penyusun).
[ $FIRST = 1 ] && art uo:import-banks
# Rilis ekstensi dari repo: terbit otomatis bila versinya baru (idempoten).
art uo:rilis-ekstensi "$APP/resources/extension/ut-modul-loader.zip" || true
[ -s "$D/hapus" ] && { while read -r email; do [ -n "$email" ] && art uo:hapus-akun "$email"; done < "$D/hapus"; rm -f "$D/hapus"; }
[ -s "$D/role" ] && { while read -r email role newemail; do art uo:role "$email" "$role" ${newemail:+--new-email="$newemail"}; done < "$D/role"; rm -f "$D/role"; }
art optimize:clear; art config:cache; art route:cache; art view:cache; art filament:optimize || true
# cPanel memaksa docroot subdomain di dalam public_html. Docroot itu berisi file milik cPanel
# (.well-known untuk AutoSSL, php.ini, .user.ini, blok ini di .htaccess) yang harus dipertahankan.
# Isi public/ disalin ke sana; index.php diarahkan ke aplikasi di ~/uosim (kode & .env tetap di luar public_html).
if [ -s "$D/docroot" ]; then DR="$(cat "$D/docroot")"; mkdir -p "$DR"
  KEEP=(.well-known cgi-bin .user.ini php.ini .htaccess index.php)
  if command -v rsync >/dev/null; then EX=(); for k in "${KEEP[@]}"; do EX+=(--exclude="/$k"); done; rsync -a --delete "${EX[@]}" "$APP/public/" "$DR/"
  else (cd "$APP/public" && find . -mindepth 1 -maxdepth 1 ! -name .htaccess ! -name index.php -exec cp -a {} "$DR/" \;); fi
  sed -e "s#__DIR__.'/../#'$APP/#g" "$APP/public/index.php" > "$DR/index.php"
  CPB="$( [ -f "$DR/.htaccess" ] && sed -n '/# BEGIN cPanel-generated/,/# END cPanel-generated/p' "$DR/.htaccess")"
  { [ -n "$CPB" ] && printf '%s\n\n' "$CPB"; echo "# BEGIN UO Simulator (dibuat oleh deploy, jangan diubah)"; cat "$APP/public/.htaccess"; echo "# END UO Simulator"; } > "$DR/.htaccess.new" && mv "$DR/.htaccess.new" "$DR/.htaccess"
  echo "docroot diperbarui: $DR"
fi
art up
rm -rf "$STAGE" "$D/release.zip"
echo "== selesai $(date -Is) OK"
touch "$D/done-$REV"
