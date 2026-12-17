#!/bin/sh
# Pemeriksaan sebelum `docker compose build/up`. Jalankan dari mana saja:
#   sh docker/preflight.sh            (memeriksa .env di folder repo)
#   sh docker/preflight.sh path/.env  (memeriksa berkas lain)
# Hanya nama variabel yang ditampilkan, tidak pernah nilainya.
# Keluar dengan kode 1 bila ada GAGAL.

cd "$(dirname "$0")/.." || exit 1
ENV_FILE=${1:-.env}
errors=0
warnings=0

fail() { echo "GAGAL     $1"; errors=$((errors + 1)); }
warn() { echo "PERINGATAN $1"; warnings=$((warnings + 1)); }
ok()   { echo "OK        $1"; }

# Nilai terakhir untuk sebuah variabel, tanpa tanda kutip pembungkus.
val() {
    v=$(grep -E "^$1=" "$ENV_FILE" | tail -n 1 | cut -d= -f2- | tr -d '\r')
    case $v in
        \"*\") v=${v#\"}; v=${v%\"} ;;
        \'*\') v=${v#\'}; v=${v%\'} ;;
    esac
    printf '%s' "$v"
}

if [ ! -f "$ENV_FILE" ]; then
    fail "$ENV_FILE tidak ada. Salin dulu: cp .env.production.example .env"
    echo "Hasil: 1 gagal."
    exit 1
fi

# Variabel wajib: harus terisi dan bukan isian templat <...>.
for key in APP_PORT APP_KEY APP_URL DB_HOST DB_DATABASE DB_USERNAME DB_PASSWORD \
    API_USERS_URL OIDC_ISSUER OIDC_CLIENT_ID OIDC_CLIENT_SECRET OIDC_REDIRECT_URI; do
    v=$(val "$key")
    case $v in
        '') fail "$key kosong" ;;
        *'<'*) fail "$key masih berisi isian templat <...>" ;;
    esac
done

[ "$(val APP_ENV)" = production ] && ok "APP_ENV=production" || fail "APP_ENV harus production"
[ "$(val APP_DEBUG)" = false ] && ok "APP_DEBUG=false" || fail "APP_DEBUG harus false"

case $(val KSDAS_DEMO_LOGIN) in
    true|1|on|yes) fail "KSDAS_DEMO_LOGIN harus false (akun demo terbuka)" ;;
    *) ok "akun demo mati" ;;
esac

case $(val MODUL_B_USE_API) in
    false|0|off|no) fail "MODUL_B_USE_API harus true (false = data contoh)" ;;
esac

case $(val APP_KEY) in
    base64:*) ;;
    ''|*'<'*) ;;
    *) warn "APP_KEY sebaiknya berbentuk base64:... (buat dengan: echo \"base64:\$(openssl rand -base64 32)\")" ;;
esac

# DB_HOST di-override menjadi "postgres" oleh docker-compose.yml untuk service app & scheduler.
case $(val DB_HOST) in
    127.0.0.1|localhost) warn "DB_HOST=127.0.0.1/localhost di .env (akan di-override ke 'postgres' di Docker Compose)" ;;
esac

for key in API_USERS_URL API_KURIKULUM_URL DRIVE_API_URL; do
    case $(val "$key") in
        *localhost*|*127.0.0.1*) fail "$key menunjuk localhost; dari dalam container alamat itu tidak sampai ke layanan SDI" ;;
    esac
done

app_url=$(val APP_URL)
case $app_url in
    *localhost*|*127.0.0.1*) fail "APP_URL masih alamat lokal; isi dengan alamat yang dibuka pengguna" ;;
    */) warn "APP_URL sebaiknya tanpa garis miring di akhir" ;;
esac

case $(val ASSET_URL) in
    *localhost*|*127.0.0.1*) fail "ASSET_URL menunjuk alamat lokal; CSS/JS tidak akan termuat. Kosongkan saja" ;;
esac

case $(val OIDC_REDIRECT_URI) in
    ''|*'<'*) ;;
    "$app_url"/auth/openid/callback) ok "OIDC_REDIRECT_URI cocok dengan APP_URL" ;;
    *) warn "OIDC_REDIRECT_URI tidak sama dengan APP_URL/auth/openid/callback; pastikan sama persis dengan yang didaftarkan di SDI" ;;
esac

case $app_url in
    http://*)
        [ "$(val SESSION_SECURE_COOKIE)" = true ] && \
            fail "SESSION_SECURE_COOKIE=true tetapi APP_URL memakai http: login tidak akan bertahan"
        [ "$(val FORCE_HTTPS)" = true ] && \
            warn "FORCE_HTTPS=true tetapi APP_URL memakai http"
        ;;
    https://*)
        [ "$(val SESSION_SECURE_COOKIE)" = true ] || warn "SESSION_SECURE_COOKIE sebaiknya true untuk https"
        ;;
esac

case $(val SESSION_ENCRYPT) in
    true|1|on|yes) ok "SESSION_ENCRYPT=true (payload sesi termasuk token CIS terenkripsi)" ;;
    *) warn "SESSION_ENCRYPT sebaiknya true di production agar token sesi terenkripsi di database (NFR-SEC)" ;;
esac

lifetime=$(val SESSION_LIFETIME)
if [ -n "$lifetime" ] && [ "$lifetime" -gt 1440 ] 2>/dev/null; then
    warn "SESSION_LIFETIME=$lifetime menit (lebih dari sehari)"
fi

[ "$(val LOG_LEVEL)" = debug ] && warn "LOG_LEVEL=debug membuat log besar dan bisa memuat data pribadi; pakai info"

if [ "$(tr -cd '\r' < "$ENV_FILE" | wc -c)" -gt 0 ]; then
    warn "$ENV_FILE memakai akhir baris Windows (CRLF); simpan ulang sebagai LF"
fi

# Frontend dibangun di dalam image Docker (npm ci && npm run build).
if command -v docker >/dev/null 2>&1; then
    if docker compose version >/dev/null 2>&1; then
        ok "docker compose tersedia"
    else
        fail "perintah 'docker compose' (v2) tidak tersedia"
    fi
else
    warn "docker tidak ditemukan; pemeriksaan docker dilewati"
fi

echo
echo "Hasil: $errors gagal, $warnings peringatan."
[ "$errors" -eq 0 ]
