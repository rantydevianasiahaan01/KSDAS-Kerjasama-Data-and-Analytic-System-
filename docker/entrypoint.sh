#!/bin/sh
set -e

echo "Syncing application code from image to volume..."

if [ ! -f /opt/itdel-app/artisan ]; then
    echo "Kode aplikasi tidak ada di image (/opt/itdel-app). Build ulang image." >&2
    exit 1
fi

# Seed awal jika volume kosong
if [ ! -f /app/artisan ]; then
    cp -a /opt/itdel-app/. /app/
else
    # Hapus kode lama dulu. Tanpa ini berkas yang sudah dihapus atau di-rename di repo
    # (mis. migrasi) tertinggal di volume dan ikut dijalankan, juga saat kembali ke versi lama.
    # storage (berkas unggahan) dan bootstrap/cache tidak disentuh.
    find /app -mindepth 1 -maxdepth 1 \
        ! -name storage ! -name bootstrap ! -name .composer \
        -exec rm -rf {} +
    if [ -d /app/bootstrap ]; then
        find /app/bootstrap -mindepth 1 -maxdepth 1 ! -name cache -exec rm -rf {} +
    fi

    # Salin kode dari image; storage & bootstrap/cache di volume tidak ditimpa
    tar -C /opt/itdel-app \
        --exclude='./storage' \
        --exclude='./bootstrap/cache' \
        --exclude='./.composer' \
        -cf - . | tar -C /app -xf -
fi

cd /app

mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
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

# Data dasar (peran, provinsi, fakultas, 10 prodi; Master Admin & panduan SOP hanya bila belum ada) diisi otomatis (N40).
# Hanya di APP_ENV=production: di lingkungan lain ModulBSeeder ikut mengisi mitra & pengguna contoh.
# Aman diulang setiap start. Gagal di sini tidak menghentikan app; periksa log bila prodi masih kosong.
if php artisan env --no-ansi 2>/dev/null | grep -q '\[production\]'; then
    echo "Seeding data dasar..."
    php artisan db:seed --class=DataDasarSeeder --force \
        || echo "PERINGATAN: DataDasarSeeder gagal; data prodi mungkin belum terisi." >&2
else
    echo "Lewati seeding data dasar otomatis: APP_ENV bukan production (jalankan php artisan db:seed manual)."
fi

echo "Running optimize:clear && optimize..."
php artisan optimize:clear
php artisan optimize

exec frankenphp run --config /app/docker/Caddyfile --adapter caddyfile
