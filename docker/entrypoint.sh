#!/bin/sh
set -e

echo "Syncing application code from image to volume..."

# Seed awal jika volume kosong
if [ ! -f /app/artisan ]; then
    cp -a /opt/itdel-app/. /app/
else
    # Update kode dari image; storage & bootstrap/cache di volume tidak dihapus
    tar -C /opt/itdel-app \
        --exclude='./storage' \
        --exclude='./bootstrap/cache' \
        --exclude='./.composer' \
        -cf - . | tar -C /app -xf -
fi

cd /app

mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

# Hanya install jika vendor belum ada
if [ ! -f vendor/autoload.php ]; then
    echo "Vendor missing in volume, installing Composer packages..."
    composer install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
        --no-scripts
    composer dump-autoload --optimize
fi

if [ ! -L public/storage ] && [ ! -e public/storage ]; then
    php artisan storage:link || true
fi

# Migrasi otomatis setiap app mulai (temuan N4), jadi kolom baru tidak bergantung pada ingatan orang.
# config:clear dulu: cache config lama di volume bisa menunjuk database lain. Harus sebelum optimize:clear, karena
# dengan CACHE_STORE=database perintah itu gagal bila tabel cache belum ada.
# Bila migrasi gagal, container berhenti (set -e) dan app tidak melayani skema yang setengah jadi.
echo "Running migrations..."
php artisan config:clear
php artisan migrate --force

echo "Running optimize:clear && optimize..."
php artisan optimize:clear
php artisan optimize

exec frankenphp run --config /app/docker/Caddyfile --adapter caddyfile
