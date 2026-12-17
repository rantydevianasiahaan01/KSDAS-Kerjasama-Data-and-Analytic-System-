# Panduan Teknis (*Technical Manual*) — KSDAS
**Kerjasama Data and Analytic System — Institut Teknologi Del**

> [!NOTE]
> Dokumen ini ditujukan untuk **Developer**, **DevOps / System Administrator**, dan **Tim Penguji/QA** guna memahami arsitektur, struktur kode, skema basis data, instalasi, deployment, serta mekanisme keamanan dan kriptografi KSDAS.

---

## 1. Ringkasan Arsitektur & *Tech Stack*

KSDAS menggunakan arsitektur monolitik modular berbasis **Laravel 12** yang memadukan **Livewire 3** sebagai jembatan state server (`ReactPageLivewire`) dan **React 19** sebagai antarmuka pengguna (*client-side rendering per page entry*).

| Lapisan | Teknologi & Versi ([composer.json](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/composer.json), [package.json](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/package.json)) |
| :--- | :--- |
| **Backend Runtime & Framework** | PHP `^8.2` (di Docker memakai `dunglas/frankenphp:1-php8.4`), Laravel `^12.0`, Livewire `^3.7`, Laravel Octane `^2.13`, Laravel Sanctum `^4.0` |
| **Frontend & Styling** | React `^19.3.1`, Vite `^8.0.0`, `laravel-vite-plugin` `^3.1`, Tailwind CSS `^4.0.0`, `@floating-ui/react` `^0.27.20`, `@fontsource-variable/inter`, `@fontsource-variable/plus-jakarta-sans` |
| **Database** | PostgreSQL (wajib dukungan ekstensi `pg_trgm` dan `pgcrypto` untuk migrasi) |
| **Pemrosesan Dokumen & Kode** | `dompdf/dompdf` `^3.1` (ekspor PDF), `phpoffice/phpspreadsheet` `^5.3` (impor/ekspor Excel), `chillerlan/php-qrcode` `^6.0`, `picqer/php-barcode-generator` `^3.3` |
| **Integrasi Eksternal SDI** | OpenID Connect (IdP SDI IT Del), API Users SDI (`API_USERS_URL`), API Kurikulum (`API_KURIKULUM_URL`), Drive API (`DRIVE_API_URL`) |
| **Kualitas Kode & Pengujian** | PHPUnit `^11.5.3`, Larastan `^3.7` / PHPStan `^2.1` ([phpstan.neon](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/phpstan.neon)), Laravel Pint `^1.13`, ESLint `^9.39.5` ([eslint.config.js](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/eslint.config.js)) |

### Alur Render Halaman (Laravel → Livewire → React)
1. Request web masuk melalui [routes/web.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/routes/web.php) atau [routes/modul-b.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/routes/modul-b.php).
2. Middleware `check.auth` ([CheckAuthMiddleware.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Http/Middleware/CheckAuthMiddleware.php)) memvalidasi sesi/token SDI, lalu middleware `role:...` ([RoleMiddleware.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Http/Middleware/RoleMiddleware.php)) memeriksa otorisasi RBAC.
3. Controller (mis. [KsdasController.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Http/Controllers/KsdasController.php), [ModulCPageController.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Http/Controllers/ModulC/ModulCPageController.php), atau `ModulB\PreviewController`) merender komponen `ReactPageLivewire` ([app/Livewire/ReactPageLivewire.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Livewire/ReactPageLivewire.php)) beserta `reactProps()`.
4. Di sisi browser, registry [pages.js](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/resources/js/bridge/pages.js) dan [pages-modul-b.js](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/resources/js/bridge/pages-modul-b.js) memuat komponen React secara *lazy import*.

---

## 2. Struktur Direktori & Pemetaan Modul

```text
├── app/
│   ├── Console/Commands/        # ksdas:sync-sdi, module-a:notify-expiring-agreements
│   ├── Helper/                  # DemoAuthHelper, ToolsHelper, SodiumHelper, KimCodeHelper, dll.
│   ├── Http/
│   │   ├── Api/                 # UserApi, KurikulumApi, DriveApi
│   │   ├── Controllers/         # AuthController, KsdasController, HakAksesController,
│   │   │                        # OrgStructureController, GuideController, ModulB/*, ModulC/*
│   │   └── Middleware/          # CheckAuthMiddleware, RoleMiddleware, SecurityHeadersMiddleware,
│   │                            # ApiCheckTokenMiddleware, ApiSessionAuthMiddleware
│   ├── Livewire/Ksdas/          # Bridge komponen halaman Admin, User, dan Modul C
│   ├── Services/                # OidcService, AuditLogService, CrossModuleSyncService,
│   │                            # ModulB/*, ModulC/*
│   └── Support/Oidc/            # JwtVerifier, OidcException
├── config/                      # ksdas.php, sdi.php, modul-b.php, sanctum.php, dll.
├── database/
│   ├── migrations/              # 46 berkas migrasi (skema master, Modul A, B, C, view & fungsi)
│   ├── seeders/                 # DataDasarSeeder, MasterAdminSeeder, ModulBSeeder, ModulCContohSeeder, dll.
│   └── sql/                     # ksdas_base.sql, schema_all_modules.sql (arsip)
├── docker/                      # Caddyfile, entrypoint.sh, preflight.sh
├── resources/js/
│   ├── bridge/                  # pages.js, pages-modul-b.js
│   ├── config/navigation.js     # Definisi menu sidebar per peran
│   ├── lib/hash.js              # SHA-256 & HMAC-SHA256 JS (verifikasi simulasi/demo)
│   └── pages/                   # Halaman React: admin/, user/, modul-b/, modul-c/, auth/, shared/
├── routes/
│   ├── web.php                  # Route web terautentikasi + auth OIDC
│   ├── modul-b.php              # Route halaman React Modul B (/admin/{mou|pks|ia}/* & /{mou|pks|ia})
│   ├── modul_b.php              # REST API internal Modul B (/api/modul-b/*)
│   ├── api.php                  # Endpoint API umum (/api/*)
│   └── console.php              # Command & Schedule harian (ami:hitung, notif, status naskah)
└── .docs/                       # DEPLOY.md, MODUL_B_API.md, nginx-ksdas.conf, Postman, pengujian/
```

---

## 3. Rute Utama & Endpoint API

### 3.1 Rute Autentikasi & Web ([routes/web.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/routes/web.php))
- `GET /auth/login` → Halaman login KSDAS.
- `GET /auth/openid/login` → Memulai OIDC *Authorization Code + PKCE (`S256`)*.
- `GET /auth/openid/callback` → Callback dari IdP SDI, pertukaran token, validasi `id_token` & regenerasi sesi.
- `GET /auth/logout` → Hapus sesi lokal/demo & logout API Users SDI.
- Prefix `/admin/*` (`middleware: ['check.auth', 'role:admin']`):
  - `/admin/dashboard`, `/admin/hak-akses` (+ CRUD akun & pencarian user SDI), `/admin/riwayat`
  - `/admin/struktur-organisasi`, `/admin/panduan-sop`
  - `/admin/analisis`, `/admin/analisis/laporan-dikti`, `/admin/bukti-manfaat`, `/admin/spmi-ami`, `/admin/spmi-ami/impor`
  - Modul B ([routes/modul-b.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/routes/modul-b.php)): `/admin/{mou|pks|ia}`, `/catat`, `/impor`, `/{id}`, `/{id}/lanjutkan-draf`, `/{id}/adendum`, `/{id}/edit`
- Prefix User (`middleware: ['check.auth']`):
  - `/dashboard`, `/mou`, `/pks`, `/ia`, `/analisis`, `/analisis/laporan-dikti`, `/bukti-manfaat`, `/komentar-naskah`, `/spmi-ami`, `/struktur-organisasi`, `/panduan-sop`
- Ekspor & Unduhan (`check.auth`):
  - `GET|POST /modul-c/ekspor/naskah`, `GET /modul-c/ekspor/ami`, `GET /modul-c/ami/template`, `GET /modul-c/laporan-dikti`, `GET /modul-c/laporan-dikti/pdf`
  - `GET /modul-c/laporan/{evidenceId}/unduh`, `PATCH /modul-c/komentar/{commentId}/tindaklanjuti` (`role:admin`)

### 3.2 REST API Internal Modul B ([routes/modul_b.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/routes/modul_b.php))
Menggunakan prefix `/api/modul-b/*` dengan cookie sesi (`EncryptCookies`, `StartSession`, `api.session.auth`):
- **Semua pengguna login:** `GET /mitra`, `GET /mitra/{id}`, unduh berkas `GET /naskah/{id}/unduh-pdf`, `unduh-lampiran`, `GET /adendum/{id}/unduh-pdf` (hak per dokumen dicek via `DocumentModuleAService::canDownload`).
- **Khusus `role:admin`:** CRUD `mitra`, CRUD + `cek-duplikat` + `perpanjang` `naskah`, tambah `adendum`, impor batch Excel/CSV (`/impor/pratinjau`, `/impor/{batchId}/eksekusi`, `/batal`), `GET /kontrak-modul-c`, `GET /referensi/penandatangan`, dan `POST /cron/perbarui-status`.

---

## 4. Basis Data, Migrasi & *Seeder*

### 4.1 Ekstensi & Objek PostgreSQL
Migrasi di `database/migrations/` memanfaatkan fitur spesifik PostgreSQL:
- **Ekstensi wajib:** `pg_trgm` dan `pgcrypto` (lihat [.docs/DEPLOY.md](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/DEPLOY.md#L34-L38)).
- **Database Views & Functions:**
  - Fungsi PL/pgSQL `fn_perbarui_status_naskah()` untuk memperbarui naskah kedaluwarsa dari *Aktif* menjadi *Nonaktif*.
  - View `v_naskah`, `v_naskah_untuk_modul_c`, `v_ami_status`, dan `v_ami_trend`.
- **Tabel Penting:** `roles`, `faculties`, `prodi`, `academic_years`, `users`, `audit_logs`, `notifications`, `org_structures`, `signatories`, `ami_indicators`, `ami_results`, `accreditation_reports`, `export_logs`, beserta tabel inti Modul B (`naskah`, `mitra`, `adendum`, `naskah_tridharma`, `naskah_riwayat`, `impor_batch`, dll.).

### 4.2 Daftar *Seeder* ([database/seeders/](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/database/seeders))
- `DataDasarSeeder.php`: Mengisi data referensi dasar (peran, provinsi, 4 fakultas, 10 prodi, dsb.); dipanggil otomatis saat startup container jika `APP_ENV=production` ([.docs/DEPLOY.md](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/DEPLOY.md#L149-L150)).
- `MasterAdminSeeder.php`: Mendaftarkan akun Master Admin berdasarkan daftar NIM untuk login via SDI.
- `ModulBSeeder.php`, `ProvinceSeeder.php`, `PartnershipSeeder.php`, `PanduanSopSeeder.php`: Data pendukung/referensi modul.
- `ModulCContohSeeder.php` & `DummyPartnerMapSeeder.php`: **Khusus pengembangan lokal** (berisi data contoh fiktif — jangan dijalankan di produksi).

---

## 5. Panduan Instalasi Lokal (Pengembangan)

### Prasyarat
- **PHP** `>= 8.2` (disarankan 8.4) dengan ekstensi aktif: `pdo_pgsql`, `pgsql`, `mbstring`, `openssl`, `sodium`, `gd`, `zip`, `intl`, `bcmath`, `exif`
- **Composer** `2.x`
- **Node.js** `>= 22.12` & **npm**
- **PostgreSQL** (`>= 13` disarankan agar pemilik DB dapat membuat ekstensi langsung)

### Langkah Setup
1. **Pasang dependensi:**
   ```bash
   composer install
   npm install
   ```
2. **Konfigurasi `.env`:**
   Salin `.env.example` menjadi `.env`, buat app key jika belum ada (`php artisan key:generate`), dan atur koneksi PostgreSQL:
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432          # atau port instans PostgreSQL lokal Anda (mis. 5433)
   DB_DATABASE=itdel_kerjasama
   DB_USERNAME=postgres
   DB_PASSWORD=<password_postgres>

   SESSION_DRIVER=database
   QUEUE_CONNECTION=database
   CACHE_STORE=database
   ```
3. **Buat database kosong & jalankan migrasi:**
   ```bash
   psql -U postgres -c "CREATE DATABASE itdel_kerjasama;"
   php artisan config:clear
   php artisan migrate
   ```
   *(Opsional untuk data dummy lokal)*:
   ```bash
   php artisan db:seed --class=ModulCContohSeeder
   ```
4. **Jalankan server pengembangan:**
   ```bash
   php artisan serve      # http://127.0.0.1:8000
   npm run dev            # Vite HMR di http://localhost:5173
   ```
   *(Catatan Windows: jika memakai `curl` / HTTP client ke HTTPS SDI dan muncul cURL error 60, isi `HTTP_CA_BUNDLE` di `.env` mengarah ke file `cacert.pem`)*.

---

## 6. Panduan *Deployment* Produksi (Docker & Nginx)

Mengacu pada [.docs/DEPLOY.md](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/DEPLOY.md), [Dockerfile](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/Dockerfile), dan [docker-compose.yml](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/docker-compose.yml):

1. **Build aset frontend di host** (tidak dibangun ulang di dalam image Docker):
   ```bash
   npm ci && npm run build
   ```
2. **Verifikasi konfigurasi pra-deploy:**
   Pastikan `.env` menggunakan pengaturan produksi (`APP_ENV=production`, `APP_DEBUG=false`, `KSDAS_DEMO_LOGIN=false`, `FORCE_HTTPS=true`, `SESSION_SECURE_COOKIE=true`, `OIDC_CLIENT_ID`, `OIDC_CLIENT_SECRET`, `OIDC_REDIRECT_URI`, `API_USERS_URL`, `DRIVE_TOKEN` terbaru), lalu jalankan:
   ```bash
   sh docker/preflight.sh
   ```
3. **Backup DB & berkas sebelum upgrade:**
   Karena [docker/entrypoint.sh](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/docker/entrypoint.sh) otomatis menjalankan `optimize` dan container memakai volume `/app`, lakukan `pg_dump` serta arsipkan `storage/app` sebelum `docker compose up -d`.
4. **Build & jalankan container:**
   ```bash
   docker compose build
   docker compose up -d
   ```
   Untuk deploy pertama kali, jalankan `php artisan migrate --force` dan `php artisan db:seed --force` (lihat detail pada [.docs/DEPLOY.md](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/DEPLOY.md#L133-L147)).
5. **Reverse Proxy HTTPS (Nginx):**
   Arahkan domain HTTPS ke `127.0.0.1:8003` dengan `client_max_body_size 64m;` (agar unggahan PDF + lampiran maks. 20 MB tidak ditolak `413`), header `X-Forwarded-Proto $scheme`, dan `proxy_read_timeout 600s;`. (Container mengaktifkan `trustProxies(at: '*')` di [bootstrap/app.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/bootstrap/app.php#L24)).

---

## 7. Perintah Artisan Kustom & Penjadwalan (*Scheduler*)

### 7.1 Jadwal Otomatis ([routes/console.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/routes/console.php))
| Jadwal | Command | Fungsi |
| :--- | :--- | :--- |
| `00:05` harian | `modul-b:perbarui-status-naskah` | Memanggil fungsi PostgreSQL `fn_perbarui_status_naskah()` untuk mengubah status naskah kedaluwarsa menjadi `Nonaktif`. |
| `01:00` harian | `ami:hitung {tahun?}` | Menghitung otomatis 6 indikator AMI (`AmiCalculationService`) + status retensi *carry-over* tahun akademik berjalan. |
| `08:00` harian | `module-a:notify-expiring-agreements` | Membuat notifikasi pengingat untuk perjanjian yang akan berakhir dalam 30 hari ([CreateExpiringAgreementNotifications.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Console/Commands/CreateExpiringAgreementNotifications.php)). |

### 7.2 Sinkronisasi Data Master SDI
```bash
php artisan ksdas:sync-sdi
# Dengan sinkronisasi daftar pengguna dari API Users SDI:
php artisan ksdas:sync-sdi --token=<BEARER_TOKEN> --search=<FILTER_OPSIONAL>
```
([SyncSdiMasterData.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Console/Commands/SyncSdiMasterData.php))

---

## 8. Arsitektur Keamanan & Kriptografi

1. **Autentikasi OpenID Connect (`OidcService` & `JwtVerifier`):**
   - *Authorization Code + PKCE (`S256`)* di [OidcService.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Services/OidcService.php): `state`, `nonce`, dan `code_verifier` dibangkitkan dengan `random_bytes()`; `code_challenge` = Base64URL(`SHA-256(verifier)`); perbandingan `state` memakai `hash_equals()`.
   - Validasi *ID Token* JWT di [JwtVerifier.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Support/Oidc/JwtVerifier.php): hanya menerima algoritma **`RS256`** (menolak `none` & `HS256`), konversi JWKS `(n, e)` ke ASN.1 DER/PEM (`jwkToPem()`), verifikasi tanda tangan lewat `openssl_verify(..., OPENSSL_ALGO_SHA256)`, dan validasi klaim `iss`, `aud`/`azp`, `exp`/`nbf`/`iat` (leeway 60s), `nonce`, `sub`.
   - Saat login berhasil, [AuthController.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Http/Controllers/AuthController.php#L75) memanggil `$request->session()->regenerate()` untuk mencegah *session fixation*.
2. **Audit Log Rantai Hash (*Tamper-Evident*) ([AuditLogService.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Services/AuditLogService.php)):**
   - Setiap entri pada tabel `audit_logs` disegel dengan `hash_hmac('sha256', $payload, config('app.key'))`, merangkai `prevHash` mulai dari `GENESIS_HASH` (`0` × 64).
   - Verifikasi rantai (`entries()`) memakai `hash_equals()` (*constant-time comparison*) dan menandai status tiap entri sebagai `valid`, `invalid`, atau `unsealed`.
   - Implementasi JS murni di [hash.js](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/resources/js/lib/hash.js) hanya digunakan untuk mode demo/pratinjau klien.
3. **Kontrol Akses (RBAC & ProdiScope):**
   - [RoleMiddleware.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Http/Middleware/RoleMiddleware.php) memvalidasi peran aktif di DB (`users.is_active = true`) & peran SDI.
   - [ModulCAccess.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Services/ModulC/ModulCAccess.php) membatasi capaian AMI (`admin`, `wr`, `dekan`, `kaprodi`) serta laporan Dikti (`admin`, `kaprodi`), dan mencatat pelanggaran akses (`403`) sebagai event `ACCESS_DENIED` ke `audit_logs`.
4. **HTTP Security Headers ([SecurityHeadersMiddleware.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Http/Middleware/SecurityHeadersMiddleware.php)):**
   - Menetapkan `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `Strict-Transport-Security` (saat HTTPS), dan `Content-Security-Policy`.
5. **Utilitas Libsodium ([SodiumHelper.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Helper/SodiumHelper.php)):**
   - Menyediakan pembungkus `sodium_crypto_box` & `sodium_crypto_sign_detached` (saat ini masih digunakan pada controller warisan template [ApiDelcomController.php](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/app/Http/Controllers/Api/ApiDelcomController.php), belum terhubung ke fitur inti KSDAS).

---

## 9. Pengujian & Diagnostik Teknis

### Menjalankan Pengujian & Linter
```bash
php artisan test                   # Unit & Feature tests Laravel
vendor/bin/phpstan analyse         # Analisis statis PHPStan/Larastan
vendor/bin/pint --test             # Pengecekan gaya kode PHP
npm run lint                       # ESLint pada resources/js
```
Artefak laporan pengujian & skrip beban (*k6*) terdahulu tersedia di direktori [.docs/pengujian/](file:///d:/SEM5/KSDAS/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian).

### Diagnostik Masalah Umum
- **OIDC gagal dengan `cURL error 28` / `cURL error 60`:** Cek konektivitas jaringan container ke `OIDC_ISSUER` / `API_USERS_URL`, atau atur `HTTP_CA_BUNDLE` bila sertifikat CA belum dikenali sistem.
- **Migrasi gagal `extension "pg_trgm" does not exist`:** Jalankan `CREATE EXTENSION IF NOT EXISTS pg_trgm; CREATE EXTENSION IF NOT EXISTS pgcrypto;` sebagai superuser PostgreSQL.
- **Perubahan `.env` tidak berpengaruh:** Bersihkan cache konfigurasi (`php artisan config:clear`) atau jalankan ulang `docker compose up -d` pada lingkungan Docker.
- **Log kesalahan aplikasi:** Periksa `storage/logs/laravel.log` (API OIDC sengaja tidak mencatat body token sensitif ke log).
