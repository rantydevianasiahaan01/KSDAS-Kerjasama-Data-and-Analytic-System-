# Dokumen Teknis & Panduan Pengembangan Lanjutan — Modul B KSDAS

**Sistem:** Kerjasama Data & Analytics System (KSDAS) — Institut Teknologi Del  
**Modul:** Modul B — Pengelolaan Naskah Kerja Sama (MoU, PKS, IA), Pohon Relasi, Adendum, Perpanjangan, & Impor Excel  
**Branch Acuan:** `modul-b-kelompok1`  
**Penyusun:** Kelompok 1 (Proyek Gabungan Prodi Informatika IT Del 2026/2027)  
**Target Pembaca:** Tim pengembang lanjutan (Developer, System Analyst, SQA, DevOps)

Dokumen ini disusun sebagai pegangan teknis bagi tim yang melanjutkan pengembangan Modul B. Kalau **Buku Panduan Pengguna (User Manual)** menjelaskan cara memakai aplikasi dari sisi admin dan pengguna kampus, dokumen ini membahas cara kerja kode di balik layar: arsitektur, peta file, skema database (ERD & PDM), kontrak API, aturan bisnis, cara testing, hingga deployment Docker.

---

## Daftar Isi

1. [Gambaran Umum & Arsitektur Sistem](#1-gambaran-umum--arsitektur-sistem)
2. [Peta Direktori & File Kunci](#2-peta-direktori--file-kunci)
3. [Skema Basis Data (ERD, PDM, View, & Trigger)](#3-skema-basis-data-erd-pdm-view--trigger)
4. [Kontrak REST API, Route Web, & Keamanan](#4-kontrak-rest-api-route-web--keamanan)
5. [Aturan Bisnis Utama](#5-aturan-bisnis-utama)
6. [Struktur Frontend & Konvensi UI](#6-struktur-frontend--konvensi-ui)
7. [Setup Lokal, Pengujian, & Troubleshooting](#7-setup-lokal-pengujian--troubleshooting)
8. [Panduan Pengembangan Rutin (How-To)](#8-panduan-pengembangan-rutin-how-to)
9. [Deployment Produksi (Docker) & Scheduler](#9-deployment-produksi-docker--scheduler)
10. [Catatan Handover & Saran Pengembangan](#10-catatan-handover--saran-pengembangan)

---

## 1. Gambaran Umum & Arsitektur Sistem

### 1.1 Tech Stack

| Bagian | Teknologi & Versi | Keterangan |
|---|---|---|
| Backend | PHP `^8.2` (Docker: 8.4), Laravel 12, Livewire `^3.7` | `phpoffice/phpspreadsheet ^5.3` untuk membaca `.xlsx` |
| Frontend | React `^19.3.1`, Vite 8, Tailwind CSS v4 | `@floating-ui/react` untuk menu/popover, JavaScript (JSX) |
| Database | PostgreSQL 13+ (Docker: PostgreSQL 17) | Wajib aktif: ekstensi `pgcrypto` dan `pg_trgm` |
| Penyimpanan Berkas | Disk privat Laravel (`storage/app/private/modul-b/`) | File PDF tidak diekspos ke `public/storage` |
| Pengujian | PHPUnit `^11.5`, ESLint 9 | 17 test suite Feature di `tests/Feature/ModulB/` |
| Server Produksi | FrankenPHP (Caddy) di dalam Docker | Reverse proxy HTTPS di host (Nginx) |

### 1.2 Alur Kerja Aplikasi (Livewire Wrapper + React + REST API)

Modul B memakai pola **Livewire sebagai pembungkus halaman + React untuk antarmuka**:

1. Saat pengguna membuka URL halaman (misalnya `/admin/mou` atau `/mou`), route di `routes/modul-b.php` memanggil `App\Http\Controllers\ModulB\PreviewController` yang me-render komponen Livewire di `app/Livewire/ModulB/`.
2. Komponen Livewire mengambil data awal lewat `App\Services\ModulB\FrontendDataService` (daftar naskah, mitra, fakultas/prodi, penandatangan, serta status hak unduh PDF per dokumen) lalu mengirimkannya sebagai JSON di atribut `data-props` pada `resources/views/components/react-page.blade.php`.
3. `resources/js/app.jsx` memanggil `mountReactPages()` (`resources/js/bridge/mount.jsx`) untuk me-mount halaman React secara *lazy-load* sesuai daftar di `resources/js/bridge/pages.js`.
4. Seluruh aksi perubahan data (simpan, edit, adendum, perpanjang, hapus draft, cek duplikat, impor Excel) dikirim oleh React lewat `resources/js/lib/modul-b-api.js` ke endpoint `/api/modul-b/...` menggunakan cookie sesi login (`credentials: 'same-origin'`).

```mermaid
flowchart LR
    Browser["Browser (React 19 + Tailwind v4)"]
    Livewire["Livewire Wrapper (app/Livewire/ModulB)"]
    API["REST API (/api/modul-b/*)"]
    Services["Services (NaskahService, ImporService, FrontendDataService)"]
    PG["PostgreSQL (Tabel, View, Trigger)"]
    Disk["Private Storage (storage/app/private/modul-b)"]

    Browser -- "GET /admin/{jenis} atau /{jenis}" --> Livewire
    Livewire -- "Initial props (JSON)" --> Browser
    Livewire --> Services
    Browser -- "fetch JSON / FormData (cookie sesi)" --> API
    API --> Services
    Services --> PG
    Services --> Disk
```

### 1.3 Hubungan dengan Modul A dan Modul C

- **Ke Modul A:**
  - Autentikasi & hak akses lewat middleware `check.auth`, `api.session.auth`, dan `role:admin`.
  - Pengecekan izin unduh berkas per jabatan/unit lewat `App\Services\DocumentModuleAService::canDownload()`.
  - Pencatatan riwayat aktivitas lewat `App\Services\AuditLogService`.
  - Referensi jabatan penandatangan IT Del diambil oleh `ReferensiPenandatanganService` dari data struktur organisasi Modul A (`OrgStructureSeeder`).
- **Ke Modul C (Kontrak KA-B05):**
  - Modul B mengelola data utama naskah kerja sama (`naskah`, `mitra`, `naskah_unit`, `naskah_tridharma`).
  - Modul C membaca data naskah yang sudah terbit (`Aktif` dan `Nonaktif`, tanpa `Draft`) lewat PostgreSQL View **`v_naskah_untuk_modul_c`** serta tabel **`naskah_prodi`** yang disinkronkan otomatis oleh trigger.
  - Di sisi tampilan, tombol **Ekspor Excel** pada daftar MoU/PKS/IA memanggil endpoint Modul C `POST /modul-c/ekspor/naskah`, menu IA terhubung ke halaman **Bukti Manfaat**, dan halaman User menampilkan **Komentar Ketidaksesuaian** (`NaskahCommentSection`).

---

## 2. Peta Direktori & File Kunci

### 2.1 Backend (`app/` & `routes/`)

| Lokasi | Isi & Peran |
|---|---|
| `routes/modul-b.php` | Route halaman web Modul B (`/admin/{jenis}/*` dan `/{jenis}`). Di-`require` dari `routes/web.php` sebelum route placeholder. |
| `routes/modul_b.php` | Seluruh endpoint REST API di bawah prefix `/api/modul-b`. |
| `routes/console.php` | Perintah Artisan `modul-b:perbarui-status-naskah` dan jadwal harian `00:05`. |
| `app/Http/Controllers/Api/ModulB/ModulBController.php` | Base controller API: format respons standar (`success`, `paginated`, `error`), `resolvePerPage()`, `escapeLike()`, dan `tolakUnduhan()`. |
| `app/Http/Controllers/Api/ModulB/NaskahController.php` | CRUD naskah, cek duplikat, perpanjangan, unduh PDF & lampiran. |
| `app/Http/Controllers/Api/ModulB/AdendumController.php` | Daftar adendum, simpan adendum, unduh PDF adendum. |
| `app/Http/Controllers/Api/ModulB/MitraController.php` | CRUD data master mitra. |
| `app/Http/Controllers/Api/ModulB/ImporController.php` | Pratinjau `.xlsx`, riwayat batch, detail batch, eksekusi, dan batal impor. |
| `app/Http/Controllers/Api/ModulB/KontrakModulCController.php` | Endpoint kontrak Modul C (`/kontrak-modul-c`) dan pemicu cron manual (`/cron/perbarui-status`). |
| `app/Http/Controllers/Api/ModulB/ReferensiController.php` | Daftar pejabat penandatangan aktif IT Del (`/referensi/penandatangan`). |
| `app/Http/Requests/ModulB/*.php` | 9 FormRequest validasi (`StoreNaskahRequest`, `UpdateNaskahRequest`, `PerpanjangNaskahRequest`, `CekDuplikatNaskahRequest`, `StoreAdendumRequest`, `StoreMitraRequest`, `UpdateMitraRequest`, `PratinjauImporRequest`, `EksekusiImporRequest`). |
| `app/Http/Resources/ModulB/*.php` | 6 API Resource (`NaskahResource`, `AdendumResource`, `MitraResource`, `ImporBatchResource`, `ImporBarisResource`, `KontrakModulCResource`). |
| `app/Models/ModulB/*.php` | 13 Model Eloquent (`Naskah`, `Mitra`, `Adendum`, `NaskahUnit`, `NaskahTridharma`, `NaskahRiwayat`, `ImporBatch`, `ImporBaris`, `Fakultas`, `Prodi`, `Pengguna`, plus 2 model read-only view: `VNaskah`, `VNaskahUntukModulC`). |
| `app/Services/ModulB/NaskahService.php` | Logika bisnis naskah: syarat terbit, deteksi duplikat, simpan/edit/adendum/perpanjang/hapus draft, riwayat edit, dan simpan berkas privat. |
| `app/Services/ModulB/ImporService.php` | Parser & validator Excel `.xlsx`, cek anomali/duplikat, dan eksekusi batch menjadi Draft. |
| `app/Services/ModulB/FrontendDataService.php` | Menyiapkan props awal untuk semua halaman React Modul B. |
| `app/Services/ModulB/PenggunaContext.php` | Mengambil `pengguna.id` dari user yang sedang login. |
| `app/Services/ModulB/ReferensiPenandatanganService.php` | Membaca daftar jabatan penandatangan IT Del dari struktur organisasi Modul A. |
| `app/Livewire/ModulB/` | 7 komponen Livewire pembungkus (`NaskahListLivewire`, `NaskahDetailLivewire`, `NaskahFormLivewire`, `NaskahEditLivewire`, `NaskahAdendumLivewire`, `NaskahImportLivewire`, `NaskahUserLivewire`). |

### 2.2 Frontend (`resources/js/`, `resources/css/`, `public/templates/`)

| Lokasi | Isi & Peran |
|---|---|
| `resources/js/pages/modul-b/admin/*.jsx` | 6 halaman entry Admin (`AdminListPage`, `AdminDetailPage`, `AdminFormPage`, `AdminEditPage`, `AdminAdendumPage`, `AdminImportPage`). |
| `resources/js/pages/modul-b/user/UserListPage.jsx` | Halaman entry Pengguna Kampus (`NaskahUserListPage` + `NaskahCommentSection`). |
| `resources/js/components/naskah/pages/*.jsx` | Implementasi 7 layar utama (`NaskahListPage`, `NaskahDetailPage`, `NaskahForm`, `NaskahEditForm`, `NaskahAdendumForm`, `NaskahImportPage`, `NaskahUserListPage`). |
| `resources/js/components/naskah/form/*.jsx` | Komponen form: `CompletenessCard`, `FakultasProdiPicker`, `FileDropzone`, `FormControls`, `RelasiNaskahPicker`, `WilayahCombobox`. |
| `resources/js/components/naskah/list/*.jsx` | Komponen tabel/daftar: `ActiveFilterBar`, `FilterPanel`, `StatusChipTabs`, `NaskahActionsMenu`, `NaskahViewDrawer`, `admin-actions.js`, `benefit-actions.js`. |
| `resources/js/components/naskah/shared/*.jsx` | Komponen bersama: `NaskahRelationTree`, `NaskahRelationTreeDialog`, `PdfFrame`, `PdfPreviewDialog`, `RenewalBadge`, `NaskahDuplicateDialog`, `DeleteDraftDialog`, `NaskahConfirmDialog`, `NaskahActionModal`, `BackLink`, `SaveToast`, `NaskahIcon`, `NaskahErrorBoundary`. |
| `resources/js/components/naskah/lib/*.js` | Helper murni: `naskah-utils.js`, `naskah-relation.js`, `naskah-adendum.js`, `naskah-store.js`. |
| `resources/js/lib/modul-b-api.js` | Client HTTP `/api/modul-b/...`, mapping payload FE↔BE, dan penanganan error (`ApiError`, `isDuplicateError`, `isSessionExpired`). |
| `resources/css/modul-b.css` | Styling khusus Modul B (di-import dari `resources/css/app.css`). |
| `resources/js/mocks/modul-b/*.js` | Data contoh untuk mode preview saat `MODUL_B_USE_API=false`. |
| `public/templates/template_{mou,pks,ia}.xlsx` | 3 berkas template Excel 12 kolom untuk halaman Impor. |

### 2.3 Panduan Cepat Lokasi File

| Bagian yang Ingin Diubah | File Utama |
|---|---|
| Validasi & form catat/edit naskah | `StoreNaskahRequest.php`, `UpdateNaskahRequest.php`, `NaskahService.php`, `NaskahForm.jsx` |
| Aturan cek duplikat | `NaskahService::cekDuplikat()`, `NaskahDuplicateDialog.jsx`, `ImporService.php` |
| Kolom atau validasi impor Excel | `ImporService.php`, `PratinjauImporRequest.php`, `NaskahImportPage.jsx`, `public/templates/template_*.xlsx` |
| Menu titik tiga (⋮) di tabel/detail | `admin-actions.js`, `benefit-actions.js`, `NaskahActionsMenu.jsx` |
| Perhitungan status otomatis | Migrasi `v_naskah` & `fn_perbarui_status_naskah`, `naskah-utils.js` |
| Hak unduh PDF per peran | `DocumentModuleAService::canDownload()`, `ModulBController::tolakUnduhan()`, `FrontendDataService.php` |

---

## 3. Skema Basis Data (ERD, PDM, View, & Trigger)

Skema di bawah ini mengacu pada **ERD Final (`ERD_Modul_B_Final_S6_FIX.drawio`)**, **PDM Final (`PDM_Modul_B_Final_FIX.drawio`)**, dan berkas migrasi di `database/migrations/`. Total ada **16 tabel** yang terkait dengan Modul B: **8 tabel inti Modul B**, **3 tabel jembatan Modul B ↔ Modul A**, **1 tabel referensi bersama (`provinsi`)**, **3 tabel eksternal Modul A**, dan **1 tabel sinkronisasi Modul C (`naskah_prodi`)**.

### 3.1 Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    provinsi |o--o{ mitra : "provinsi_kode"
    mitra |o--o{ naskah : "mitra_id"
    naskah ||--o{ adendum : "naskah_id"
    naskah ||--o{ naskah_unit : "naskah_id"
    naskah ||--o{ naskah_tridharma : "naskah_id"
    naskah ||--o{ naskah_riwayat : "naskah_id"
    naskah ||--o{ naskah_prodi : "naskah_id"

    fakultas ||--o{ modul_b_prodi : "fakultas_id"
    fakultas ||--o{ naskah_unit : "fakultas_id"
    modul_b_prodi |o--o{ naskah_unit : "prodi_id"

    pengguna ||--o{ naskah : "dibuat_oleh"
    pengguna ||--o{ adendum : "dibuat_oleh"
    pengguna |o--o{ naskah_riwayat : "dibuat_oleh"
    pengguna ||--o{ impor_batch : "pengguna_id"
    impor_batch ||--|{ impor_baris : "impor_batch_id"
    naskah |o--o{ impor_baris : "naskah_id"

    pengguna |o--o| users : "user_id"
    fakultas |o--o| faculties : "faculty_uuid"
    modul_b_prodi |o--o| prodi : "prodi_uuid"
    faculties ||--o{ prodi : "faculty_id"
    prodi ||--o{ naskah_prodi : "prodi_id"
```

Catatan relasi tambahan (tidak digambar berlapis agar diagram tetap terbaca):
- **Self-reference pada `naskah`:**
  - `naskah.induk_id → naskah.id` (`0..1` ke `0..N`): relasi pohon **MoU → PKS → IA**.
  - `naskah.perpanjangan_dari_id → naskah.id` (`0..1` ke `0..1`): rantai perpanjangan (maksimal 1× per naskah).
- **Relasi kedua pada `impor_baris`:** selain `impor_baris.naskah_id → naskah.id` (naskah hasil eksekusi impor), terdapat `impor_baris.duplikat_naskah_id → naskah.id` (`0..1` ke `0..N`) untuk menunjuk naskah lama yang terdeteksi mirip saat pratinjau.

### 3.2 Tabel Inti Modul B (PDM)

| Tabel | Kolom, Tipe Data PostgreSQL, & Constraint |
|---|---|
| `mitra` | `id` (`BIGSERIAL` PK NN), `nama` (`VARCHAR(255)` NN), `asal_mitra` (`VARCHAR(20)`), `bidang_mitra` (`VARCHAR(20)`), `alamat` (`TEXT`), `negara` (`VARCHAR(100)`), `aktif` (`BOOLEAN` NN), `latitude` (`DECIMAL(10,7)`), `longitude` (`DECIMAL(10,7)`), `provinsi_kode` (`VARCHAR(10)` FK → `provinsi.kode`), `dibuat_pada` (`TIMESTAMP(0)` NN), `diubah_pada` (`TIMESTAMP(0)` NN). |
| `naskah` | `id` (`BIGSERIAL` PK NN), `kode_dokumen` (`VARCHAR(16) GEN` UK NN), `jenis` (`VARCHAR(3)` NN), `induk_id` (`BIGINT` FK → `naskah.id`), `perpanjangan_dari_id` (`BIGINT` FK → `naskah.id`), `mitra_id` (`BIGINT` FK → `mitra.id`), `nomor_dokumen` (`VARCHAR(150)`), `judul` (`TEXT`), `tgl_mulai` (`DATE`), `tgl_berakhir` (`DATE`), `keterangan_tanggal_asli` (`VARCHAR(255)`), `tingkat` (`VARCHAR(10)`), `is_magang` (`BOOLEAN` NN), `is_pembelajaran_luar_kampus` (`BOOLEAN` NN), `is_tanpa_batas_waktu` (`BOOLEAN` NN), `penandatangan_itdel` (`VARCHAR(150)`), `penandatangan_mitra` (`VARCHAR(150)`), `berkas_pdf_path` (`VARCHAR(255)`), `berkas_lampiran_path` (`VARCHAR(500)`), `status` (`VARCHAR(10)` NN), `label_draf` (`VARCHAR(15)`), `alasan_tetap_simpan` (`TEXT`), `dibuat_oleh` (`BIGINT` FK → `pengguna.id` NN), `dibuat_pada` (`TIMESTAMP(0)` NN), `diubah_pada` (`TIMESTAMP(0)` NN). |
| `adendum` | `id` (`BIGSERIAL` PK NN), `naskah_id` (`BIGINT` FK → `naskah.id` NN), `nomor` (`VARCHAR(150)`), `tanggal` (`DATE` NN), `keterangan` (`TEXT`), `berkas_pdf_path` (`VARCHAR(255)` NN), `dibuat_oleh` (`BIGINT` FK → `pengguna.id` NN), `dibuat_pada` (`TIMESTAMP(0)` NN). |
| `naskah_unit` | `id` (`BIGSERIAL` PK NN), `naskah_id` (`BIGINT` FK → `naskah.id` NN), `fakultas_id` (`INTEGER` FK → `fakultas.id` NN), `prodi_id` (`INTEGER` FK → `modul_b_prodi.id`, `NULL` bila tingkat fakultas). |
| `naskah_tridharma` | Composite PK: `naskah_id` (`BIGINT` PK, FK → `naskah.id` NN), `tridharma` (`VARCHAR(12)` PK NN: `Pendidikan`, `Penelitian`, `PKM`). |
| `naskah_riwayat` | `id` (`BIGSERIAL` PK NN), `naskah_id` (`BIGINT` FK → `naskah.id` NN), `aksi` (`VARCHAR(20)` NN, `CHECK: aksi IN ('Edit')`), `ringkasan` (`TEXT` NN), `perubahan` (`JSONB` NN), `dibuat_oleh` (`BIGINT` FK → `pengguna.id`, `NULL` on delete), `dibuat_pada` (`TIMESTAMP(0)` NN). |
| `impor_batch` | `id` (`BIGSERIAL` PK NN), `jenis` (`VARCHAR(3)` NN), `nama_file` (`VARCHAR(255)` NN), `pengguna_id` (`BIGINT` FK → `pengguna.id` NN), `waktu_unggah` (`TIMESTAMP(0)` NN), `jumlah_baris` (`INTEGER` NN), `jumlah_valid` (`INTEGER` NN), `jumlah_anomali` (`INTEGER` NN), `mode_impor` (`VARCHAR(10)`), `status` (`VARCHAR(10)` NN), `diimpor_pada` (`TIMESTAMP(0)`). |
| `impor_baris` | `id` (`BIGSERIAL` PK NN), `impor_batch_id` (`BIGINT` FK → `impor_batch.id` NN), `nomor_baris_excel` (`INTEGER` NN), `data_asli` (`JSONB` NN), `hasil` (`VARCHAR(8)` NN), `alasan` (`JSONB`), `duplikat_naskah_id` (`BIGINT` FK → `naskah.id`), `naskah_id` (`BIGINT` FK → `naskah.id`). |

### 3.3 Tabel Jembatan, Referensi Bersama, & Lintas Modul (PDM)

| Tabel | Kelompok | Kolom & Peran |
|---|---|---|
| `fakultas` | Modul B (jembatan) | `id` (`SERIAL` PK NN), `kode` (`VARCHAR(10)` UK NN), `nama` (`VARCHAR(100)` NN), `faculty_uuid` (`UUID` FK → `faculties.id`). |
| `modul_b_prodi` | Modul B (jembatan) | `id` (`SERIAL` PK NN), `fakultas_id` (`INTEGER` FK → `fakultas.id` NN), `kode` (`VARCHAR(10)` UK NN), `nama` (`VARCHAR(100)` NN), `prodi_uuid` (`UUID` FK → `prodi.id`). |
| `pengguna` | Modul B (jembatan) | `id` (`BIGSERIAL` PK NN), `nama` (`VARCHAR(150)` NN), `peran` (`VARCHAR(20)` NN), `jabatan` (`VARCHAR(100)`), `fakultas_id` (`INTEGER` FK → `fakultas.id`), `prodi_id` (`INTEGER` FK → `modul_b_prodi.id`), `user_id` (`UUID` FK → `users.id`). |
| `provinsi` | Referensi bersama | `kode` (`VARCHAR(10)` PK NN), `nama` (`VARCHAR(100)` UK NN), `ibu_kota` (`VARCHAR(100)` NN), `latitude` (`NUMERIC(9,6)` NN), `longitude` (`NUMERIC(9,6)` NN), `lingkup` (`VARCHAR(20)` NN). |
| `users`, `faculties`, `prodi` | Modul A (eksternal) | Master akun & unit ber-PK `UUID` milik Modul A (`users`: `id`, `sso_user_id`, `name`, `email`, `role_id`, `faculty_id`, `prodi_id`; `faculties`: `id`, `name`; `prodi`: `id`, `faculty_id`, `name`). |
| `naskah_prodi` | Modul C (eksternal) | `naskah_id` (`BIGINT` PK, FK → `naskah.id` NN), `prodi_id` (`UUID` PK, FK → `prodi.id` NN), `peran_prodi` (`VARCHAR(50)` NN), `jumlah_partisipan` (`INTEGER`). Diisi otomatis dari `naskah_unit` oleh trigger. |

### 3.4 PostgreSQL Views

1. **`v_naskah`** (Model: `App\Models\ModulB\VNaskah`)
   - Menggabungkan `naskah` dengan `mitra`, `mou_induk_id`, dan kolom hitung **`status_terkini`** (menjadi `Nonaktif` jika `tgl_berakhir < CURRENT_DATE` dan `is_tanpa_batas_waktu = false`), **`akan_berakhir`** (sisa ≤ 30 hari), `status_perpanjangan`, `is_tanpa_batas_waktu`, `is_pembelajaran_luar_kampus`, serta `keterangan_tanggal_asli`.
2. **`v_naskah_untuk_modul_c`** (Model: `App\Models\ModulB\VNaskahUntukModulC`, Kontrak `KA-B05`)
   - Mengambil baris dari `v_naskah` dengan `WHERE status IN ('Aktif', 'Nonaktif')` (Draft disaring keluar).
   - Menambahkan kolom agregasi JSONB: `units`, `tridharma`, dan `prodi_uuid` (dari `naskah_prodi`).

> **Catatan penting:** Jangan menghapus, mengganti nama, atau mengubah urutan kolom lama pada `v_naskah` dan `v_naskah_untuk_modul_c`. Di PostgreSQL, `CREATE OR REPLACE VIEW` hanya membolehkan penambahan kolom baru di posisi paling akhir. Perubahan di tengah akan mengganggu Modul C (Analisis, AMI, Ekspor Excel, Laporan Dikti).

### 3.5 PostgreSQL Functions & Triggers

| Fungsi / Trigger | Tugas |
|---|---|
| `fn_set_diubah_pada` (`trg_mitra_diubah_pada`, `trg_naskah_diubah_pada`) | Mengisi `diubah_pada` otomatis saat `UPDATE`. |
| `fn_naskah_jenis_immutable` (`trg_naskah_jenis_immutable`) | Mencegah perubahan `naskah.jenis` setelah data dibuat. |
| `fn_naskah_validasi_hierarki_siklus` (`trg_naskah_hierarki_siklus`) | Menjaga hierarki MoU → PKS → IA, menolak siklus induk, dan mencegah perpanjangan ganda. |
| `fn_naskah_proteksi_hapus` (`trg_naskah_proteksi_hapus`) | Melarang `DELETE` pada naskah selain `Draft`. |
| `fn_adendum_wajib_naskah_aktif` (`trg_adendum_wajib_naskah_aktif`) | Memastikan adendum hanya bisa dibuat pada naskah `Aktif`. |
| `fn_naskah_unit_konsistensi_prodi` (`trg_naskah_unit_konsistensi_prodi`) & `fn_validasi_naskah_unit_deferred` | Memastikan `prodi_id` sesuai dengan `fakultas_id`. |
| `fn_sync_naskah_unit_to_naskah_prodi` (`trg_naskah_unit_sync_modul_c`) & `fn_sync_modul_b_prodi_to_naskah_prodi` (`trg_modul_b_prodi_sync_modul_c`) | Menyinkronkan perubahan `naskah_unit` (level prodi maupun fakultas) ke `naskah_prodi`. |
| `fn_naskah_magang_termasuk_mbkm` (`trg_naskah_magang_termasuk_mbkm`) | Menjaga konsistensi `is_magang` dengan `is_pembelajaran_luar_kampus`. |
| `fn_perbarui_status_naskah()` | Mengubah `status` dari `Aktif` ke `Nonaktif` di tabel `naskah` bagi dokumen yang sudah melewati `tgl_berakhir`. |

### 3.6 Seeder Terkait Modul B

- `DataDasarSeeder`: Mengisi peran, provinsi, 4 fakultas, dan 10 prodi (otomatis dijalankan `docker/entrypoint.sh` di `APP_ENV=production`).
- `OrgStructureSeeder`: Mengisi struktur organisasi dan daftar penandatangan IT Del untuk form naskah.
- `ModulBSeeder`: Data contoh mitra dan pengguna untuk kebutuhan pengembangan/testing lokal (tidak dijalankan di production).

---

## 4. Kontrak REST API, Route Web, & Keamanan

### 4.1 Format Respons Standar (`ModulBController`)

Semua endpoint di `/api/modul-b/...` (termasuk error `401`, `403`, `409`, `422`) memakai format JSON yang sama:

```json
{
  "success": true,
  "message": "Berhasil",
  "data": {},
  "meta": {}
}
```

- Pada endpoint berpaginasi, `meta` berisi `{ current_page, per_page, total, last_page }`. Nilai `per_page` dibatasi `1..100` (default `15`), khusus `GET /api/modul-b/kontrak-modul-c` dibatasi `1..200` (default `50`).
- Pencarian teks dilewatkan ke `escapeLike()` agar karakter `%` dan `_` diperlakukan sebagai teks biasa.

### 4.2 Daftar Endpoint REST API (`/api/modul-b`)

Seluruh 25 endpoint di `routes/modul_b.php` memakai middleware sesi `EncryptCookies`, `AddQueuedCookiesToResponse`, `StartSession`, dan `api.session.auth` (tanpa sesi → `401`).

| Method | Endpoint | Akses | Controller@Method | Fungsi |
|---|---|---|---|---|
| `GET` | `/api/modul-b/mitra` | Semua login | `MitraController@index` | Daftar & cari mitra |
| `GET` | `/api/modul-b/mitra/{id}` | Semua login | `MitraController@show` | Detail mitra |
| `GET` | `/api/modul-b/naskah/{id}/unduh-pdf` | Login + `canDownload` | `NaskahController@unduhPdf` | Unduh PDF utama naskah |
| `GET` | `/api/modul-b/naskah/{id}/unduh-lampiran` | Login + `canDownload` | `NaskahController@unduhLampiran` | Unduh lampiran Excel opsional |
| `GET` | `/api/modul-b/adendum/{id}/unduh-pdf` | Login + `canDownload` | `AdendumController@unduhPdf` | Unduh PDF adendum |
| `GET` | `/api/modul-b/naskah` | `role:admin` | `NaskahController@index` | Daftar naskah (filter + paginasi) |
| `GET` | `/api/modul-b/naskah/{id}` | `role:admin` | `NaskahController@show` | Detail naskah, relasi, adendum, & riwayat |
| `POST` | `/api/modul-b/naskah/cek-duplikat` | `role:admin` | `NaskahController@cekDuplikat` | Cek kandidat naskah duplikat |
| `POST` | `/api/modul-b/naskah` | `role:admin` | `NaskahController@store` | Simpan naskah baru (Draft/Aktif, PDF ≤ 25 MB) |
| `PUT` | `/api/modul-b/naskah/{id}` | `role:admin` | `NaskahController@update` | Lanjutkan Draft atau simpan Edit koreksi |
| `POST` | `/api/modul-b/naskah/{id}/perpanjang` | `role:admin` | `NaskahController@perpanjang` | Buat perpanjangan dari naskah Nonaktif |
| `DELETE` | `/api/modul-b/naskah/{id}` | `role:admin` | `NaskahController@destroy` | Hapus Draft yang belum punya turunan |
| `GET` | `/api/modul-b/naskah/{naskahId}/adendum` | `role:admin` | `AdendumController@index` | Daftar adendum satu naskah |
| `POST` | `/api/modul-b/naskah/{naskahId}/adendum` | `role:admin` | `AdendumController@store` | Simpan adendum baru (PDF ≤ 25 MB) |
| `POST` | `/api/modul-b/mitra` | `role:admin` | `MitraController@store` | Tambah mitra baru |
| `PUT` | `/api/modul-b/mitra/{id}` | `role:admin` | `MitraController@update` | Ubah data mitra |
| `DELETE` | `/api/modul-b/mitra/{id}` | `role:admin` | `MitraController@destroy` | Hapus mitra (jika tidak dipakai naskah) |
| `POST` | `/api/modul-b/impor/pratinjau` | `role:admin` | `ImporController@pratinjau` | Unggah & validasi `.xlsx` (≤ 10 MB) |
| `GET` | `/api/modul-b/impor` | `role:admin` | `ImporController@index` | Riwayat batch impor |
| `GET` | `/api/modul-b/impor/{batchId}` | `role:admin` | `ImporController@show` | Detail baris valid/anomali per batch |
| `POST` | `/api/modul-b/impor/{batchId}/eksekusi` | `role:admin` | `ImporController@eksekusi` | Simpan batch (`mode_impor`: `Valid saja` / `Semua`) ke Draft |
| `POST` | `/api/modul-b/impor/{batchId}/batal` | `role:admin` | `ImporController@batal` | Batalkan batch pratinjau |
| `GET` | `/api/modul-b/kontrak-modul-c` | `role:admin` | `KontrakModulCController@index` | Data kontrak `KA-B05` untuk Modul C |
| `GET` | `/api/modul-b/referensi/penandatangan` | `role:admin` | `ReferensiController@penandatangan` | Daftar penandatangan IT Del aktif |
| `POST` | `/api/modul-b/cron/perbarui-status` | `role:admin` | `KontrakModulCController@perbaruiStatus` | Pemicu manual `fn_perbarui_status_naskah()` |

### 4.3 Route Halaman Web (`routes/modul-b.php`)

- **Admin** (`check.auth` + `role:admin`, `{jenis}` = `mou|pks|ia`, `{id}` = `DOC-\d+`, `Doc-\d+`, atau integer):
  - `GET /admin/{jenis}` — Daftar naskah
  - `GET /admin/{jenis}/catat` — Form catat naskah baru
  - `GET /admin/{jenis}/impor` — Impor Excel 3 langkah
  - `GET /admin/{jenis}/{id}` — Detail naskah, pohon relasi, adendum, & riwayat
  - `GET /admin/{jenis}/{id}/lanjutkan-draf` — Lanjutkan Draft
  - `GET /admin/{jenis}/{id}/edit` — Edit koreksi data
  - `GET /admin/{jenis}/{id}/adendum` — Form adendum
- **Pengguna Kampus** (`check.auth`):
  - `GET /{jenis}` — Daftar baca-saja (tanpa Draft), panel pratinjau PDF, pohon relasi, ekspor Excel, dan komentar ketidaksesuaian.

### 4.4 Mekanisme Integrasi Modul C & Keamanan Endpoint Cron

1. **Akses Integrasi Modul C (`KA-B05`):**
   - **Jalur utama (Database):** Karena Modul B dan Modul C berada dalam satu aplikasi Laravel dan database PostgreSQL yang sama, layanan Modul C membaca langsung dari view **`v_naskah_untuk_modul_c`** (hanya `Aktif` dan `Nonaktif`) dan tabel **`naskah_prodi`** (disinkronkan otomatis oleh trigger saat `naskah_unit` berubah).
   - **Jalur HTTP JSON (`GET /api/modul-b/kontrak-modul-c`):** Khusus **Admin** (`api.session.auth` + `role:admin`, non-login → `401`, non-admin → `403`). Mendukung filter `jenis`, `status_terkini`, `tingkat`, `asal_mitra`, `bidang_mitra`, `is_magang`, dan `per_page` (`1..200`, default `50`).
   - **Jalur UI (Ekspor Excel):** Tombol Ekspor di daftar MoU/PKS/IA memanggil `downloadListExcel()` (`resources/js/lib/modul-c/exportExcel.js`) ke `POST /modul-c/ekspor/naskah` agar daftar ID panjang tidak terpotong batas URL `GET`.
2. **Keamanan Endpoint Cron Manual vs Scheduler Otomatis:**
   - **Pemicu manual via HTTP (`POST /api/modul-b/cron/perbarui-status`):** Dilindungi penuh oleh sesi login dan middleware **`role:admin`**, sehingga tidak bisa diakses publik atau cron eksternal tanpa sesi. Responsnya berupa `{ jumlah_diperbarui, dijalankan_pada }` dari hasil `SELECT fn_perbarui_status_naskah() AS jumlah`.
   - **Jadwal otomatis harian:** Berjalan di dalam container `scheduler` (`docker-compose.yml`, `php artisan schedule:work`) pukul **00:05 WIB** lewat perintah Artisan `php artisan modul-b:perbarui-status-naskah` (`routes/console.php`), tanpa melewati HTTP.

---

## 5. Aturan Bisnis Utama

1. **Status Otomatis & Syarat Terbit (`Naskah::STATUS_PILIHAN_KLIEN`, `NaskahService::SYARAT_TERBIT`)**
   - Klien hanya boleh mengirim status `Draft` atau `Aktif`. Status `Nonaktif` ditetapkan sistem ketika `tgl_berakhir` sudah lewat (kecuali `is_tanpa_batas_waktu = true`).
   - Syarat agar naskah bisa `Aktif`: `mitra_id`, `nomor_dokumen`, `judul`, `tgl_mulai`, `tgl_berakhir` (atau `is_tanpa_batas_waktu`), `tingkat`, `induk_id` (wajib untuk IA), minimal 1 `units` (jika `tingkat = Unit`), dan `berkas_pdf`.
   - Jika diminta `Aktif` tetapi belum lengkap, `NaskahService` menyimpannya sebagai `Draft` dengan `label_draf`: `Perlu PDF` (jika hanya PDF yang belum ada) atau `Belum lengkap` (jika ada kolom wajib lain yang kosong).
2. **Kolom Terkunci pada Edit (`NaskahService::KOLOM_TERKUNCI_AKTIF`)**
   - Pada naskah `Aktif`/`Akan berakhir`, kolom `jenis`, `induk_id`, `perpanjangan_dari_id`, `tgl_mulai`, `tgl_berakhir`, `is_tanpa_batas_waktu`, dan `berkas_pdf` terkunci di halaman Edit. Perubahan masa berlaku atau dokumen resmi dilakukan lewat **Adendum** atau **Perpanjang**.
   - Setiap perubahan kolom saat Edit dicatat ke `naskah_riwayat` (mengacu `NaskahService::LABEL_KOREKSI`).
3. **Deteksi Duplikat (`NaskahService::cekDuplikat`)**
   - Dicek pada `jenis` yang sama (case-insensitive) berdasarkan `lower(nomor_dokumen)` yang sama, atau kombinasi `(mitra_id, lower(judul), tgl_mulai)` yang sama.
   - Jika ditemukan kandidat mirip dan `alasan_tetap_simpan` kosong (< 5 karakter), API mengembalikan HTTP **`409 Conflict`** berisi daftar kandidat agar frontend membuka `NaskahDuplicateDialog`.
4. **Hapus Draft & Batas Perpanjangan**
   - Hanya naskah `Draft` yang boleh dihapus, dan ditolak jika sudah dipakai sebagai `induk_id` oleh dokumen lain.
   - Perpanjangan hanya berlaku pada naskah `Nonaktif`, maksimal **1 kali** per naskah.
5. **Validasi Impor Excel (`ImporService`, `PratinjauImporRequest`)**
   - Hanya menerima berkas **`.xlsx`** (maksimal **10 MB**); `.csv`, `.xls`, dan `.txt` ditolak dengan HTTP `422`.
   - Tanggal sebelum `1970-01-01` ditandai anomali.
   - Teks `Masih berlaku`, `Tidak terbatas`, `Tanpa batas`, atau `Tanpa batas waktu` pada `tgl_berakhir` dibaca sebagai `is_tanpa_batas_waktu = true`.
   - Teks bukan tanggal (misalnya `TA 2526-1 & 2`) disimpan ke `keterangan_tanggal_asli` dan baris ditandai Anomali agar dilengkapi manual.
   - Pengecekan duplikat mencakup data di database maupun antarbaris dalam satu file Excel.
   - Semua baris yang dieksekusi masuk sebagai `Draft` (`Perlu PDF` untuk baris valid, `Belum lengkap` untuk baris anomali).

---

## 6. Struktur Frontend & Konvensi UI

- **Design Tokens & Dark Mode (`resources/css/app.css`, `resources/css/modul-b.css`):** Warna, radius, dan bayangan memakai token Tailwind/CSS (`bg-surface`, `text-fg`, `border-border`, `text-fg-muted`, dst.) agar Light Mode dan Dark Mode (`<html class="dark">`) konsisten. Hindari warna hex hardcode di komponen.
- **Registrasi Halaman:** Halaman React baru harus didaftarkan di `resources/js/bridge/pages.js` supaya terbaca oleh `mountReactPages()`.
- **Flag `MODUL_B_USE_API`:** Di production wajib `true` agar `FrontendDataService` membaca dari PostgreSQL. Nilai `false` hanya untuk pratinjau UI memakai mock di `resources/js/mocks/modul-b/`.
- **Standar Build & Lint:** Sebelum commit/push, pastikan `npm run lint` dan `npm run build` selesai tanpa error.

---

## 7. Setup Lokal, Pengujian, & Troubleshooting

### 7.1 Menjalankan di Laptop Lokal

```powershell
# 1. Pasang paket PHP dan Node
composer install
npm install

# 2. Siapkan .env (pastikan DB_CONNECTION=pgsql dan MODUL_B_USE_API=true)
copy .env.example .env
php artisan key:generate

# 3. Migrasi database dan seed data awal
php artisan migrate:fresh --seed

# 4. Jalankan aplikasi (pilih salah satu mode frontend)
# Mode build (stabil, tanpa dev server):
npm run build
php artisan serve

# ATAU mode dev dengan hot reload (2 terminal terpisah):
npm run dev
php artisan serve
```

### 7.2 Pengujian & Verifikasi

```powershell
# Jalankan seluruh 17 test suite Feature Modul B
php artisan test tests/Feature/ModulB

# Verifikasi lint dan build frontend
npm run lint
npm run build
```

Daftar **17 test suite** di `tests/Feature/ModulB/` (memakai 1 kelas dasar abstrak `ModulBTestCase.php`, total 18 file PHP):  
`AksesModulBTest`, `FrontendDataPropsTest`, `FrontendIntegrationTest`, `ImporAndKontrakModulCTest`, `ImporTanggalTeksTest`, `KontrakModulCTest`, `MitraApiTest`, `ModulBHakAksesTest`, `NaskahAndAdendumApiTest`, `NaskahEditApiTest`, `NaskahMbkmTest`, `NaskahPerpanjanganTest`, `NaskahProdiSinkronTest`, `NaskahStatusServerTest`, `NaskahTanpaBatasWaktuTest`, `PostgreSqlTriggersAndConstraintsTest`, `ReferensiPenandatanganTest`.

### 7.3 Masalah Umum Saat Pengembangan

| Gejala | Penyebab | Penanganan |
|---|---|---|
| Halaman tampil tanpa CSS saat `php artisan serve` | Berkas sisa `public/hot` masih ada saat `npm run dev` sudah berhenti | Hapus `public/hot`, jalankan `npm run build`, lalu hard refresh (`Ctrl + F5`). |
| CSS/JS diblokir saat `npm run dev` di Windows | Vite memakai `http://[::1]:5173` yang ditolak parser CSP Chromium/Edge | Pastikan `SecurityHeadersMiddleware.php` melewati header CSP saat `app()->isLocal() && is_file(public_path('hot'))`. |
| Unggah PDF > 2 MB gagal di lokal | Batas bawaan `php.ini` terlalu kecil | Ubah `upload_max_filesize = 32M` dan `post_max_size = 64M` di `php.ini`. |
| Migrasi gagal membuat ekstensi PostgreSQL | User DB bukan pemilik/superuser | Jalankan `CREATE EXTENSION IF NOT EXISTS pgcrypto; CREATE EXTENSION IF NOT EXISTS pg_trgm;` lewat user `postgres`. |

---

## 8. Panduan Pengembangan Rutin (How-To)

### 8.1 Menambah Kolom Baru pada Naskah
1. Buat migrasi `ALTER TABLE naskah ADD COLUMN ...`.
2. Jika perlu tampil di daftar atau dibaca Modul C, perbarui `v_naskah` dan `v_naskah_untuk_modul_c` dengan menaruh kolom baru **di bagian paling akhir**.
3. Daftarkan kolom pada `$fillable` & `$casts` di `Naskah.php` (dan `VNaskahUntukModulC.php` bila masuk kontrak Modul C).
4. Perbarui validasi di `StoreNaskahRequest.php` & `UpdateNaskahRequest.php`, lalu sesuaikan `NaskahService.php` (`LABEL_KOREKSI`).
5. Tambahkan ke `NaskahResource.php` dan `FrontendDataService.php`.
6. Sesuaikan mapping di `resources/js/lib/modul-b-api.js` serta komponen form/detail (`NaskahForm.jsx`, `NaskahEditForm.jsx`, `NaskahDetailPage.jsx`, `NaskahViewDrawer.jsx`).
7. Tambahkan test di `tests/Feature/ModulB/` lalu jalankan `php artisan test tests/Feature/ModulB`, `npm run lint`, dan `npm run build`.

### 8.2 Menambah Endpoint REST API Modul B
1. Daftarkan route di `routes/modul_b.php` pada grup middleware yang sesuai (`api.session.auth` atau `role:admin`).
2. Buat `FormRequest` di `app/Http/Requests/ModulB/`.
3. Taruh logika bisnis di `app/Services/ModulB/` dan kembalikan respons lewat `$this->success(...)` / `$this->error(...)` di controller turunan `ModulBController`.
4. Tambahkan fungsi pemanggil di `resources/js/lib/modul-b-api.js` dan test otorisasi (`401`/`403`) + skenario utama di `tests/Feature/ModulB/`.

### 8.3 Menambah Kolom Template Impor Excel
1. Perbarui 3 file di `public/templates/template_{mou,pks,ia}.xlsx`.
2. Tambahkan pemetaan header & validasinya di `ImporService.php` (`normalizeHeader`, `mapRow`, `pratinjau`, `eksekusi`).
3. Perbarui panduan kolom di `resources/js/components/naskah/pages/NaskahImportPage.jsx`.
4. Tambahkan kasus uji `.xlsx` di `tests/Feature/ModulB/ImporAndKontrakModulCTest.php`.

---

## 9. Deployment Produksi (Docker) & Scheduler

Panduan operasional lengkap server ada di `.docs/DEPLOY.md`. Bagian yang langsung bersinggungan dengan Modul B:

- **`Dockerfile`:** Memakai `dunglas/frankenphp:1-php8.4`, memasang ekstensi PHP yang dibutuhkan, serta menjalankan `composer install --no-dev`, `npm ci`, dan `npm run build` di dalam image.
- **`docker-compose.yml`:** Menjalankan 3 service pada jaringan eksternal `sdi_network`:
  - `postgres` (`postgres:17`, container `itdel-aka-postgres`)
  - `app` (`itdel-aka-app`, port `${APP_PORT:-8000}:8000`, volume `/app` menyimpan `storage/app/private/modul-b/`)
  - `scheduler` (`itdel-aka-scheduler`, menjalankan `php artisan schedule:work` untuk cron `00:05` status naskah, `01:00` hitung AMI, dan `08:00` pengingat H-30)
- **`docker/entrypoint.sh`:** Menyinkronkan kode dari image ke volume tanpa menimpa `storage/`, menjalankan `php artisan migrate --force`, dan menjalankan `DataDasarSeeder` khusus saat `APP_ENV=production`.
- **`docker/preflight.sh`:** Memeriksa kesiapan `.env` sebelum deploy (`APP_ENV=production`, `APP_DEBUG=false`, `KSDAS_DEMO_LOGIN=false`, `MODUL_B_USE_API=true`, dan konfigurasi OIDC).
- **Reverse Proxy Nginx:** Pastikan `client_max_body_size 64m;` terpasang agar unggahan PDF 25 MB dan lampiran tidak terkena HTTP `413`.

---

## 10. Catatan Handover & Saran Pengembangan

Beberapa hal yang belum dikerjakan di fase ini dan bisa dilanjutkan oleh tim berikutnya:

1. **Sinkronisasi Prodi Langsung dari SDI:** Saat ini 4 fakultas dan 10 prodi masih diisi lewat `DataDasarSeeder` karena ID prodi di API SDI belum disepakati pemetaannya dengan skema Modul A dan Modul B.
2. **Notifikasi Email Pengingat H-30:** Saat ini `MAIL_MAILER=log` dan pengingat hanya muncul di lonceng aplikasi. Ke depan bisa disambungkan ke SMTP kampus.
3. **Impor Excel dengan Relasi Induk Otomatis:** Saat ini `ImporService` menolak template berinduk agar hierarki MoU → PKS → IA tidak rusak. Fitur pemetaan induk massal lewat nomor dokumen bisa menjadi pengembangan lanjutan.
4. **Penyimpanan Berkas ke Object Storage (S3/MinIO):** Saat ini PDF disimpan di volume lokal Docker (`storage/app/private/modul-b/`). Jika server dipecah ke lebih dari satu node, disk privat Laravel bisa diarahkan ke S3/MinIO tanpa mengubah alur otorisasi `unduhPdf`.
5. **Pembersihan Mock Data di Bundle Produksi:** Setelah seluruh halaman Modul B dipastikan 100% memakai API di semua lingkungan, prefix `'modul-b/'` bisa ditambahkan ke `DEV_ONLY_MOCK_PREFIXES` di `resources/js/bridge/mount.jsx`.
