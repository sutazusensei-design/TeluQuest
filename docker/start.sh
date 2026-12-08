#!/bin/sh
# Start TeluQuest di Railway: siapkan Volume, migrasi, seed (sekali), worker antrean, lalu web server.
set -e
cd /app

# Volume di /app/storage masih kosong pada deploy pertama -> salin struktur folder bawaan
if [ ! -d storage/framework ]; then
    cp -r /app/storage-template/. /app/storage/
fi
mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
[ -f "$DB_DATABASE" ] || touch "$DB_DATABASE"

php artisan storage:link --force >/dev/null 2>&1 || true
php artisan migrate --force

# Isi data awal hanya bila database masih kosong (belum ada admin) -> redeploy tidak menimpa data
ADMINS=$(sqlite3 "$DB_DATABASE" "SELECT COUNT(*) FROM admins;" 2>/dev/null || echo 0)
if [ "$ADMINS" = "0" ]; then
    echo "[TeluQuest] Database kosong: menjalankan seeder (konten, admin, pemain demo)..."
    php artisan db:seed --force
fi

# Akun presentasi (Demo Mode): selalu dipastikan ada, sandi mengikuti DEMO_TESTER_PASSWORD
php artisan db:seed --class=DemoTesterSeeder --force || true

# Opsional: segarkan tanggal data demo setiap kali server (re)start
if [ "$DEMO_REFRESH_ON_BOOT" = "true" ]; then
    php artisan demo:refresh --force || true
fi

php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# Worker antrean (konversi FBX -> GLB) di latar belakang, otomatis hidup lagi bila berhenti
(
    while true; do
        php artisan queue:work --sleep=3 --tries=1 --timeout=900 --max-jobs=20 || true
        sleep 2
    done
) &

exec frankenphp php-server --listen ":${PORT:-8080}" --root /app/public
