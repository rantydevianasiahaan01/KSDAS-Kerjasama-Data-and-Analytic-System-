# KSDAS

### Sistem Kerja Sama, Data, dan Analitik Institut Teknologi Del

KSDAS adalah aplikasi internal untuk mengelola kerja sama institusi, dokumen naskah, analisis kemitraan, bukti manfaat, serta pemantauan SPMI/AMI. Aplikasi mendukung alur kerja terpisah untuk administrator dan pengguna, dengan autentikasi melalui layanan OpenID Connect SDI IT Del.

<div align="center">

**Laravel 12** · **Livewire 3** · **React 19** · **Tailwind CSS 4** · **PostgreSQL** · **Docker**

</div>

---

## Fitur Utama

### Modul A — Dokumen dan Informasi

- Dasbor administrasi dan pengguna
- Struktur organisasi serta penanggung jawab
- Manajemen hak akses pengguna
- Dokumen, komentar, riwayat aktivitas, dan notifikasi
- Panduan SOP beserta lampiran
- Profil pengguna dan preferensi tema

### Modul B — Naskah Kerja Sama

- Pengelolaan MoU, PKS, dan IA
- Formulir naskah, adendum, dan perpanjangan
- Pencarian, penyaringan, serta impor dan ekspor data
- Pencocokan mitra, prodi, dan referensi penandatangan
- Lampiran serta riwayat perubahan naskah

### Modul C — Analisis dan SPMI/AMI

- Analisis kemitraan dan laporan tindak lanjut
- Bukti manfaat serta lampiran bukti
- Komentar naskah dan tindak lanjut oleh administrator
- Analisis SPMI/AMI dan perhitungan hasil AMI
- Ekspor Excel dan PDF, termasuk laporan Dikti
- Pembatasan data berdasarkan peran dan lingkup prodi

---

## Teknologi

| Area | Teknologi |
|---|---|
| Backend | Laravel 12, PHP 8.2+, FrankenPHP / Octane |
| Frontend | React 19, Livewire 3, Vite 8, Tailwind CSS 4 |
| Database | PostgreSQL 17 |
| Autentikasi | OpenID Connect SDI dan kontrol berbasis peran |
| Pengujian | PHPUnit 11, Laravel Feature & Unit Tests |
| Analisis kode | PHPStan / Larastan, Laravel Pint |
| Deployment | Docker, Docker Compose, Nginx / reverse proxy |
| Utilitas | DomPDF, PhpSpreadsheet, QR Code, Leaflet |

---

## Persyaratan

### Pengembangan lokal

- PHP 8.2 atau lebih baru
- Composer 2
- Node.js 22.12 atau lebih baru
- npm
- PostgreSQL
- Ekstensi PHP yang umum digunakan oleh Laravel dan aplikasi: `pdo_pgsql`, `pgsql`, `intl`, `zip`, `bcmath`, `mbstring`, `gd`, dan `exif`

### Deployment

- Docker Engine
- Docker Compose v2
- PostgreSQL beserta `pg_dump`
- Reverse proxy dengan dukungan HTTPS
- Ketersediaan API dan client OIDC dari SDI IT Del

Panduan deployment lengkap tersedia di [.docs/DEPLOY.md](.docs/DEPLOY.md).

---

## Instalasi Lokal

### 1. Kloning repository

```bash
git clone https://github.com/rantydevianasiahaan01/KSDAS-Kerjasama-Data-and-Analytic-System-.git
cd KSDAS-Kerjasama-Data-and-Analytic-System-
```

### 2. Pasang dependency

```bash
composer install
npm ci
```

### 3. Siapkan environment

```bash
cp .env.example .env
php artisan key:generate
```

Sesuaikan variabel penting di `.env`, terutama:

| Variabel | Fungsi |
|---|---|
| `APP_URL` | Alamat aplikasi lokal |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT` | Koneksi PostgreSQL |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database dan kredensial PostgreSQL |
| `OIDC_*` | Konfigurasi login OpenID Connect SDI |
| `API_USERS_URL`, `API_KURIKULUM_URL` | Endpoint layanan SDI |
| `DRIVE_API_URL`, `DRIVE_TOKEN` | Integrasi penyimpanan/drive |

Jangan memasukkan secret produksi ke `.env.example` atau commit file `.env`.

### 4. Siapkan database

```bash
createdb -U postgres itdel_kerjasama

php artisan migrate
php artisan db:seed
```

Untuk lingkungan pengembangan, seeder dapat mengisi data dasar dan contoh sesuai konfigurasi seeder. Pastikan data produksi hanya diisi melalui alur deployment yang aman.

### 5. Jalankan aplikasi

Cara lengkap sekaligus server Laravel, queue, log, dan Vite:

```bash
composer run dev
```

Atau jalankan setiap proses secara terpisah:

```bash
php artisan serve
php artisan queue:listen --tries=1
npm run dev
```

Aplikasi pengembangan tersedia di alamat yang ditampilkan `php artisan serve`, biasanya `http://127.0.0.1:8000`.

---

## Menjalankan dengan Docker

Salin dan sesuaikan environment production, lalu buat network serta container:

```bash
cp .env.production.example .env
docker network create --subnet 10.11.0.0/16 --gateway 10.11.0.1 sdi_network
npm ci
npm run build
docker compose build
docker compose up -d
```

Periksa status dan log:

```bash
docker compose ps
docker compose logs --tail=100 app
docker compose logs --tail=50 scheduler
```

> Gunakan [.docs/DEPLOY.md](.docs/DEPLOY.md) sebagai pedoman lengkap untuk PostgreSQL, HTTPS, migration, backup, seeding, dan rollback.

---

## Pengujian

Tes menggunakan database PostgreSQL terpisah agar database pengembangan tidak terhapus atau dimodifikasi. Nama database wajib berakhiran `_test` atau `_testing`.

### 1. Buat database tes

```bash
createdb -U postgres itdel_kerjasama_testing
```

Atau melalui `psql`:

```sql
CREATE DATABASE itdel_kerjasama_testing;
```

### 2. Konfigurasi kredensial

Kredensial database dibaca dari `.env`. Untuk kredensial khusus pengujian, buat `.env.testing` (file ini sudah diabaikan Git):

```dotenv
APP_ENV=testing
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=itdel_kerjasama_testing
DB_USERNAME=postgres
DB_PASSWORD=<kata-sandi-postgres>
```

### 3. Jalankan tes

```bash
php artisan test
php artisan test tests/Feature/ModulC
php artisan test tests/Feature/ModulB
```

Untuk nama database tes khusus folder lain, set variabel sementara:

```bash
DB_TEST_DATABASE=itdel_kerjasama_docker_testing php artisan test
```

Jangan menjalankan dua proses `php artisan test` secara paralel pada database yang sama. Proses tes akan membersihkan dan membangun ulang tabel dalam database uji.

---

## Kualitas Kode

```bash
# Analisis statis
vendor/bin/phpstan analyse

# Pemeriksaan dependency
composer audit
npm audit

# Format kode PHP
vendor/bin/pint

# Lint frontend
npm run lint

# Build aset frontend
npm run build
```

---

## Struktur Direktori

```text
app/
├── Console/         Jadwal dan command Artisan
├── Http/            Controller, middleware, dan routing HTTP
├── Livewire/        Komponen Livewire
├── Models/          Model domain aplikasi
├── Services/        Logika proses dan integrasi
└── Support/         Helper dan utilitas lintas fitur

database/
├── migrations/      Migrasi skema PostgreSQL
├── seeders/         Data dasar dan data pengujian
└── sql/             Skrip skema pendukung

resources/
├── js/              Komponen React dan halaman frontend
├── css/             Tema dan stylesheet
└── views/           Blade layout dan wrapper halaman

routes/
├── web.php          Routing aplikasi
└── modul-b.php      Routing Modul B

tests/
├── Feature/         Pengujian alur dan integrasi
└── Unit/            Pengujian unit

.docs/
└── DEPLOY.md        Panduan deployment production
```

---

## Konvensi Pengembangan

- Gunakan branch fitur dan buka pull request untuk perubahan.
- Jangan commit `.env`, token, secret, database, atau berkas hasil build lokal.
- Jalankan migrasi setelah mengubah skema database.
- Jalankan pengujian yang relevan sebelum merge.
- Gunakan API dan middleware akses yang ada; jangan bypass pembatasan berbasis peran.
- Simpan berkas unggahan dan cadangan dalam volume atau media penyimpanan yang sesuai.

---

## Kontribusi

Kontribusi diterima melalui branch dan pull request. Untuk perubahan signifikan, jelaskan tujuan, dampak data/migrasi, cara pengujian, dan langkah deployment yang diperlukan.

Sebelum mengirim perubahan:

1. Pastikan tidak ada secret atau data sensitif dalam diff.
2. Jalankan format dan lint yang relevan.
3. Jalankan pengujian fitur atau unit yang terdampak.
4. Perbarui dokumentasi dan variabel environment bila ada perubahan konfigurasi.
