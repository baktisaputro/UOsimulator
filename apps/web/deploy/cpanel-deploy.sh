#!/bin/bash
# Deploy ke cPanel tanpa SSH: unggah rilis lewat API cPanel, lalu cron sekali-jalan memasangnya.
# Kredensial dibaca dari ~/.config/uosim/deploy.env (di luar repo). Pemakaian:
#   deploy/cpanel-deploy.sh setup   # sekali: buat database + subdomain
#   deploy/cpanel-deploy.sh         # build + unggah + pasang
#   deploy/cpanel-deploy.sh role <email> <mahasiswa|penyusun|admin> [email-baru]
#   deploy/cpanel-deploy.sh hapus <email> [email ...]   # hapus akun mahasiswa (mis. akun uji)
#   deploy/cpanel-deploy.sh cron-harian   # sekali: pasang cron harian (retensi kontak, PRD §4.5); idempoten
set -euo pipefail
CFG=~/.config/uosim; CP="$CFG/cp.sh"; source "$CFG/deploy.env"
WEB="$(cd "$(dirname "$0")/.." && pwd)"; U="$CPANEL_USER"; H="/home/$U"
# Pengaman: setiap subperintah yang memasang rilis (termasuk role/hapus) membangun dari working tree. Tolak bila
# working tree kotor atau HEAD bukan origin/main, supaya kode yang belum disetujui tidak ikut terpasang.
# (Insiden 7 Des 2026: "hapus" akun uji ikut memasang pekerjaan yang belum selesai.) Lewati dengan UO_DEPLOY_ANY=1.
case "${1:-deploy}" in setup|cron-harian) ;; *)
  if [ "${UO_DEPLOY_ANY:-0}" != 1 ]; then
    REPO_ROOT="$(git -C "$WEB" rev-parse --show-toplevel)"
    [ -z "$(git -C "$REPO_ROOT" status --porcelain)" ] || { echo "DITOLAK: working tree kotor. Commit/stash dulu (atau UO_DEPLOY_ANY=1)." >&2; exit 1; }
    git -C "$REPO_ROOT" fetch -q origin main
    [ "$(git -C "$REPO_ROOT" rev-parse HEAD)" = "$(git -C "$REPO_ROOT" rev-parse origin/main)" ] || { echo "DITOLAK: HEAD bukan origin/main. Deploy hanya dari main yang sudah di-merge (atau UO_DEPLOY_ANY=1)." >&2; exit 1; }
  fi ;;
esac
SUB="${UO_SUBDOMAIN:?isi UO_SUBDOMAIN di deploy.env, mis. uo}"; ROOT="${UO_ROOTDOMAIN:-glogor.com}"
ok(){ python3 -c "import sys,json;d=json.load(sys.stdin);r=d.get('cpanelresult',d);e=r.get('errors') or r.get('error') or ((r.get('data') or [{}])[0].get('reason') if isinstance(r.get('data'),list) and r.get('data') and not r['data'][0].get('result',1) else None);print('  ERR:',e) if e else print('  ok');sys.exit(1 if e else 0)"; }
setvar(){ grep -q "^$1=" "$CFG/deploy.env" && sed -i "s|^$1=.*|$1=$2|" "$CFG/deploy.env" || echo "$1=$2" >> "$CFG/deploy.env"; }
upload(){ local T; T=$(cat "$CFG/token.txt"); curl -s --max-time 600 -b "$CFG/cj.txt" -F "dir=$1" -F "overwrite=1" -F "file-1=@$2;filename=$3" "https://$CPANEL_HOST:2083/$T/execute/Fileman/upload_files" | ok; }
mkdirr(){ "$CP" api2 Fileman mkdir path="$H" name="$1" >/dev/null || true; }
cron_cmd="/bin/bash $H/uosim-deploy/run.sh"
daily_cmd="/bin/bash $H/uosim-deploy/harian.sh"

case "${1:-deploy}" in
setup)
  "$CP" uapi Variables/get_user_information >/dev/null   # memastikan sesi login
  DBN="${U}_uosim"
  if [ -z "${DB_PASSWORD:-}" ]; then
    PW=$(openssl rand -base64 33 | tr -d '/+=' | cut -c1-32)
    echo "- database $DBN"; "$CP" uapi Mysql/create_database name="$DBN" | ok || true
    echo "- user $DBN"; "$CP" uapi Mysql/create_user name="$DBN" password="$PW" | ok
    echo "- hak akses"; "$CP" uapi Mysql/set_privileges_on_database user="$DBN" database="$DBN" privileges='ALL PRIVILEGES' | ok
    setvar DB_DATABASE "$DBN"; setvar DB_USERNAME "$DBN"; setvar DB_PASSWORD "$PW"
  else echo "- database sudah disiapkan sebelumnya ($DB_DATABASE)"; fi
  mkdirr uosim; "$CP" api2 Fileman mkdir path="$H/uosim" name=public >/dev/null || true
  echo "- subdomain $SUB.$ROOT -> uosim/public"; "$CP" api2 SubDomain addsubdomain domain="$SUB" rootdomain="$ROOT" dir="uosim/public" disallowdot=1 | ok || true
  setvar APP_URL "https://$SUB.$ROOT"
  echo "Catatan: cPanel bisa memaksa docroot ke public_html/uosim/public; deploy akan menautkannya ke ~/uosim/public."
  ;;
deploy)
  [ -n "${DB_PASSWORD:-}" ] || { echo "Jalankan 'setup' dulu."; exit 1; }
  "$WEB/deploy/build.sh"; Z=$(ls -t "$WEB"/build/uosim-*.zip | head -1); REV=$(basename "$Z" .zip | sed 's/^uosim-//')-$(date +%Y%m%d%H%M%S)  # unik per deploy, agar rilis/perubahan peran ulang tetap dijalankan
  TMP=$(mktemp -d); trap 'rm -rf "$TMP"' EXIT; chmod 700 "$TMP"
  echo "$REV" > "$TMP/REV"
  cat > "$TMP/env" <<ENV
APP_NAME="UO Simulator"
APP_ENV=production
APP_KEY=base64:$(openssl rand -base64 32)
APP_DEBUG=false
APP_URL=https://$SUB.$ROOT
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
LOG_CHANNEL=daily
LOG_LEVEL=warning
DB_CONNECTION=mariadb
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=$DB_DATABASE
DB_USERNAME=$DB_USERNAME
DB_PASSWORD=$DB_PASSWORD
SESSION_DRIVER=database
SESSION_LIFETIME=720
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
MAIL_MAILER=log
ENV
  "$CP" uapi Variables/get_user_information >/dev/null
  mkdirr uosim-deploy; D="$H/uosim-deploy"
  echo "- unggah rilis $REV ($(du -h "$Z" | cut -f1))"; upload "$D" "$Z" release.zip
  echo "- unggah skrip"; upload "$D" "$WEB/deploy/remote-run.sh" run.sh; upload "$D" "$WEB/deploy/harian.sh" harian.sh; upload "$D" "$TMP/REV" REV
  echo "- unggah .env (hanya dipakai jika belum ada)"; upload "$D" "$TMP/env" env
  "$CP" uapi DomainInfo/single_domain_data domain="$SUB.$ROOT" | python3 -c "import sys,json;print(json.load(sys.stdin)['data']['documentroot'])" > "$TMP/docroot"
  echo "- docroot subdomain: $(cat "$TMP/docroot")"; upload "$D" "$TMP/docroot" docroot
  [ -s "${ROLE_FILE:-/dev/null}" ] && { echo "- perubahan peran"; upload "$D" "$ROLE_FILE" role; }
  [ -s "${DELETE_FILE:-/dev/null}" ] && { echo "- hapus akun"; upload "$D" "$DELETE_FILE" hapus; }
  echo "- pasang cron sekali-jalan"; KEY=$("$CP" api2 Cron add_line minute='*' hour='*' day='*' month='*' weekday='*' command="$cron_cmd" | python3 -c "import sys,json;print(json.load(sys.stdin)['cpanelresult']['data'][0]['linekey'])")
  echo -n "- menunggu cron"; for i in $(seq 1 30); do sleep 10; echo -n .
    if "$CP" uapi Fileman/get_file_information path="$D/done-$REV" | grep -q '"type"'; then break; fi; done; echo
  "$CP" api2 Cron remove_line linekey="$KEY" >/dev/null; echo "- cron dihapus"
  "$CP" uapi Fileman/get_file_content dir="$D" file="run-$REV.log" | python3 -c "import sys,json;print((json.load(sys.stdin).get('data') or {}).get('content','(log tidak ada)'))"
  ;;
role)
  F=$(mktemp); printf '%s %s %s\n' "$2" "$3" "${4:-}" > "$F"; ROLE_FILE="$F" "$0" deploy; rm -f "$F" ;;
cron-harian)
  if "$CP" api2 Cron listcron | grep -qF "$daily_cmd"; then echo "cron harian sudah ada"; else
    "$CP" api2 Cron add_line minute='17' hour='2' day='*' month='*' weekday='*' command="$daily_cmd" | ok; echo "cron harian dipasang (02:17): $daily_cmd"; fi ;;
hapus)
  shift; F=$(mktemp); printf '%s\n' "$@" > "$F"; DELETE_FILE="$F" "$0" deploy; rm -f "$F" ;;
esac
