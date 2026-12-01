#!/usr/bin/env bash
# Pemasang MVP SIP-SARPRAS (Laravel 12).
# Pemakaian:  bash setup.sh            -> membuat folder ../sip-sarpras
#             bash setup.sh nama-folder
set -euo pipefail

HERE="$(cd "$(dirname "$0")" && pwd)"
NAME="${1:-sip-sarpras}"
TARGET="$(cd "$HERE/.." && pwd)/$NAME"

command -v php >/dev/null || { echo "PHP belum terpasang. Mac: brew install php"; exit 1; }
command -v composer >/dev/null || { echo "Composer belum terpasang. Mac: brew install composer"; exit 1; }
php -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' || { echo "Butuh PHP 8.2 atau lebih baru."; exit 1; }
[ -e "$TARGET" ] && { echo "Folder $TARGET sudah ada. Hapus dulu atau pakai nama lain: bash setup.sh nama-lain"; exit 1; }

echo "==> Membuat proyek Laravel di $TARGET"
composer create-project laravel/laravel "$TARGET" "^12.0" --no-interaction

echo "==> Menyalin kode MVP"
for d in app bootstrap config database public resources routes tests; do
  cp -R "$HERE/$d/." "$TARGET/$d/"
done
rm -f "$TARGET/resources/views/welcome.blade.php"

cd "$TARGET"
echo "==> Memasang paket PDF dan QR"
composer require barryvdh/laravel-dompdf "chillerlan/php-qrcode:^5.0" --no-interaction

echo "==> Mengatur .env (SQLite, bahasa Indonesia, sesi 30 menit, WITA)"
perl -pi -e 's/^APP_NAME=.*/APP_NAME="SIP-SARPRAS"/; s/^APP_LOCALE=.*/APP_LOCALE=id/; s/^SESSION_LIFETIME=.*/SESSION_LIFETIME=30/' .env
grep -q '^APP_TIMEZONE=' .env || echo 'APP_TIMEZONE=Asia/Makassar' >> .env
perl -pi -e "s/'timezone' => 'UTC'/'timezone' => env('APP_TIMEZONE', 'Asia\/Makassar')/" config/app.php

echo "==> Membuat database dan data contoh"
touch database/database.sqlite
php artisan migrate:fresh --seed --force
php artisan storage:link

echo "==> Menjalankan tes"
php artisan test

cat <<MSG

Selesai. Jalankan:
  cd "$TARGET" && php artisan serve
Lalu buka http://127.0.0.1:8000

Akun contoh (kata sandi semua: password)
  Peminjam     : D121211001  atau andi@sarpras.test
  Admin Sarpras: ADM001      atau admin@sarpras.test
  Super Admin  : SA001       atau superadmin@sarpras.test
  Pimpinan     : PIM001      atau pimpinan@sarpras.test
MSG
