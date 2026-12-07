#!/bin/bash
# Dijalankan cron HARIAN di hosting (dipasang dengan: deploy/cpanel-deploy.sh cron-harian).
# Tugas: retensi kontak pemohon kontributor (PRD §4.5) perapian notifikasi (PRD §4.10), dan evaluasi sinyal berbagi akun (PRD §4.9 B2). Log: ~/uosim-deploy/harian.log (100 baris terakhir).
set -uo pipefail
D="$HOME/uosim-deploy"; APP="$HOME/uosim"; LOG="$D/harian.log"
PHP="${PHP_BIN:-}"; [ -n "$PHP" ] || for p in /opt/cpanel/ea-php84/root/usr/bin/php /usr/local/bin/ea-php84 /opt/alt/php84/usr/bin/php /opt/cpanel/ea-php83/root/usr/bin/php; do
  [ -x "$p" ] && "$p" -v 2>/dev/null | grep -q '(cli)' && { PHP="$p"; break; }; done
[ -n "$PHP" ] && [ -f "$APP/artisan" ] || exit 0
{ echo "== $(date -Is)"; "$PHP" "$APP/artisan" uo:hapus-kontak --no-interaction; "$PHP" "$APP/artisan" uo:rapikan-notifikasi --no-interaction; "$PHP" "$APP/artisan" uo:evaluasi-berbagi --no-interaction; } >> "$LOG" 2>&1
tail -n 100 "$LOG" > "$LOG.tmp" && mv "$LOG.tmp" "$LOG"
