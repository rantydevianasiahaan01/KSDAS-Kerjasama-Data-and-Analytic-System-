# Laporan Pengujian Backend (SQA) — KSDAS (Modul C & Integrasi)

- **Proyek**: Kerjasama Data and Analytic System (KSDAS) — Institut Teknologi Del
- **Peran**: Software Quality Assurance (SQA) Backend
- **Penguji**: Toman Sihombing
- **Tanggal Laporan**: 17 Desember 2026 (finalisasi Sprint 7 — verifikasi Kriptografi `S7-01` & UAT `S7-02`)
- **Branch / Commit**: `modul-c-kelompok2` / `a34a868e` (+ Sprint 7 S7-01)
- **Lingkungan Pengujian**: Windows 11, Laravel 12 (`^12.0`), PHP (`^8.2`), PHPUnit `11.5.3`, PostgreSQL (`itdel_kerjasama_testing` untuk uji fungsional & `itdel_kerjasama_perf` untuk uji performa)

---

## 1. Ringkasan Eksekutif

Pengujian backend dilakukan untuk memverifikasi kebenaran fungsional, keamanan akses (RBAC & isolasi cakupan prodi/fakultas), integritas data, *code coverage*, serta performa layanan dan *endpoint* pada **Modul C (Analisis, Capaian AMI, Bukti Manfaat, Komentar Naskah, Ekspor Excel, dan Laporan Dikti)** beserta integrasinya dengan Modul A dan Modul B.

Hasil utama pengujian:
1. **Functional & Unit Test Modul C**: **198 dari 198 test case lulus (100%)** pada eksekusi terisolasi Modul C ([hasil-tes-modul-c.txt](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/hasil-tes-modul-c.txt)).
2. **Full Test Suite (Seluruh Proyek)**: **425 dari 428 test case lulus** (3.553 *assertions*, 0 *error*, durasi 647 detik) ([hasil-tes-semua.xml](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/hasil-tes-semua.xml)). Terdapat 3 kegagalan berstatus `404` pada eksekusi gabungan yang perlu dicatat pada bagian keterbatasan.
3. **Code Coverage Modul C**: Seluruh *service* inti Modul C mencapai **93,33% – 100,00% line coverage**, dan mayoritas *controller* serta komponen Livewire Modul C berada di kisaran **88,00% – 100,00% line coverage** ([coverage-ringkasan.txt](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/coverage-ringkasan.txt)).
4. **Performa HTTP (3.006 Naskah)**: Seluruh *endpoint* utama Modul C mengembalikan HTTP `200` dengan rata-rata waktu respons **851 ms – 1.003 ms** ([hasil-respons.csv](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/hasil-respons.csv)).
5. **Uji API Manual**: Koleksi Postman disiapkan untuk 5 *endpoint* ekspor dan unduhan Modul C ([KSDAS-Modul C.postman_collection.json](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/KSDAS-Modul%20C.postman_collection.json)).
6. **Verifikasi Keamanan Kriptografi Sprint 7 (`S7-01` / `NFR-SEC`)**: **33 dari 33 test case lulus (100%, 354 assertions)** mencakup HTTPS/TLS & HSTS, enkripsi token sesi CIS (`AES-256-CBC` + OIDC PKCE `S256` + JWT `RS256`), proteksi RBAC HTTP `403`, enkripsi data sensitif (`SodiumHelper` + `Crypt` + `Bcrypt`), hash integritas `SHA-256` laporan ekspor (`X-Content-SHA256`), dan rantai `HMAC-SHA256` audit log ([BUKTI-KEAMANAN-KRIPTOGRAFI-SPRINT7.md](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/BUKTI-KEAMANAN-KRIPTOGRAFI-SPRINT7.md), [hasil-tes-sprint7-kriptografi.txt](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/hasil-tes-sprint7-kriptografi.txt)). Uji regresi ekspor, akses, & QA integrasi Sprint 4–5 lulus **51/51 (470 assertions)**.

---

## 2. Ruang Lingkup & Artefak Pengujian

### 2.1 Cakupan Fitur Backend yang Diuji
- **Perhitungan & Analisis AMI**: Tahun akademik (`AcademicYearService`), perhitungan 6 indikator AMI (`AmiCalculationService`), *carry-over* & kedaluwarsa, impor/ekspor capaian AMI, serta *drawer* bukti naskah & IA turunan.
- **Laporan Analisis & Beranda Drill-down**: Agregasi dokumen naskah (`NaskahAnalyticsService`), filter lintas prodi/jenis/status/tahun akademik (`AnalysisReportService`), serta konsistensi angka dengan peta sebaran mitra dan ekspor Excel.
- **Bukti Manfaat & Dokumen Laporan**: Validasi file PDF berdasarkan isi (*magic bytes*/header PDF, bukan ekstensi semata), batas ukuran file, hak akses admin vs non-admin, serta penghapusan otomatis file bukti ketika naskah dihapus.
- **Komentar & Tindak Lanjut Naskah**: Hak kepemilikan komentar, penguncian komentar setelah dibaca/ditindaklanjuti admin, notifikasi lonceng admin, serta penolakan akun nonaktif.
- **Ekspor Excel & Laporan Dikti**: Pencegahan *Excel Formula Injection*, ekspor kosong yang tetap menghasilkan header informatif, rollback atomik saat impor gagal di tengah, serta *audit log* per unduhan Laporan Dikti.
- **Keamanan & RBAC**: Penolakan *role spoofing* dari browser (parameter `sebagai` diabaikan), pembatasan cakupan prodi/fakultas untuk Kaprodi & Dekan, serta penolakan akun yang dinonaktifkan.

### 2.2 Skrip & Alat Pengujian yang Dibuat
| Artefak | Fungsi | Lokasi |
|---|---|---|
| QA Integration Tests Sprint 4 & 5 | Pengujian integrasi skenario QA (`IT01`–`IT08`, `BUG04`, `IT5-01`–`IT5-07`) | [QaSprint4IntegrationTest.php](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/tests/Feature/ModulC/QaSprint4IntegrationTest.php), [QaSprint5IntegrationTest.php](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/tests/Feature/ModulC/QaSprint5IntegrationTest.php) |
| QA Cryptography & Security Test Sprint 7 | Verifikasi otomatis 5 pilar NFR-SEC (`SEC-01`–`SEC-06`: HTTPS/HSTS, enkripsi sesi CIS, RBAC 403, Sodium/AES-256, SHA-256 laporan, HMAC-SHA256 audit log) | [QaSprint7CryptographySecurityTest.php](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/tests/Feature/ModulC/QaSprint7CryptographySecurityTest.php), [BUKTI-KEAMANAN-KRIPTOGRAFI-SPRINT7.md](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/BUKTI-KEAMANAN-KRIPTOGRAFI-SPRINT7.md) |
| Koleksi Postman Modul C | Uji API 5 *endpoint* ekspor & unduhan (Naskah, Dikti Excel/PDF, AMI, Unduh Laporan) | [KSDAS-Modul C.postman_collection.json](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/KSDAS-Modul%20C.postman_collection.json) |
| Skrip Cek Query N+1 | Mengukur jumlah query DB & waktu eksekusi service Modul C | [ukur-layanan.php](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/ukur-layanan.php) |
| Skrip Ukur Respons HTTP | Mengukur rata-rata, min, maks latensi HTTP (5x pengulangan per endpoint) | [ukur-respons.ps1](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/ukur-respons.ps1) |
| Skrip Uji Beban k6 | Simulasi beban 10 VU halaman analisis & 3 VU ekspor Excel | [uji-beban-modul-c.js](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/uji-beban-modul-c.js) |
| Generator Data Performa & Sesi | Menyiapkan dataset ±3.000 naskah dan cookie sesi uji | [buat-data-performa.sql](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/buat-data-performa.sql), [buat-sesi-uji.php](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/buat-sesi-uji.php) |

---

## 3. Hasil Functional & Unit Test

### 3.1 Ringkasan Eksekusi
| Cakupan Eksekusi | Jumlah Tes | Lulus | Gagal | Error | Assertions | Durasi | Bukti |
|---|---:|---:|---:|---:|---:|---:|---|
| Modul C (Unit + Feature terisolasi) | 198 | 198 | 0 | 0 | — | — | [hasil-tes-modul-c.txt](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/hasil-tes-modul-c.txt) |
| Seluruh Suite Proyek (`Unit` + `Feature`) | 428 | 425 | 3 | 0 | 3.553 | 647,00 dtk | [hasil-tes-semua.xml](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/hasil-tes-semua.xml) |
| — Suite `Unit` (keseluruhan) | 50 | 50 | 0 | 0 | 168 | 11,01 dtk | [hasil-tes-semua.xml](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/hasil-tes-semua.xml) |
| — Suite `Feature` (keseluruhan) | 378 | 375 | 3 | 0 | 3.385 | 635,99 dtk | [hasil-tes-semua.xml](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/hasil-tes-semua.xml) |

### 3.2 Rincian Suite Pengujian Modul C (dari `hasil-tes-semua.xml`)
Total **24 test suite** terkait Modul C (210 *test cases*, 1.548 *assertions*, durasi 276,75 detik):

| Kategori | Test Suite | Tes | Assertions | Gagal | Waktu (dtk) |
|---|---|---:|---:|---:|---:|
| Unit | `Tests\Unit\ModulC\AmiCalculationTest` | 10 | 32 | 0 | 3,01 |
| Unit | `Tests\Unit\ModulC\BenefitEvidenceRulesTest` | 9 | 12 | 0 | 2,37 |
| Unit | `Tests\Unit\ModulC\CommentPermissionTest` | 6 | 19 | 0 | 1,43 |
| Unit | `Tests\Unit\ModulC\ExcelFormulaInjectionTest` | 6 | 78 | 0 | 1,70 |
| Feature (Integrasi B–C) | `Tests\Feature\ModulB\ImporAndKontrakModulCTest` | 6 | 83 | 0 | 10,84 |
| Feature (Integrasi B–C) | `Tests\Feature\ModulB\KontrakModulCTest` | 6 | 74 | 0 | 8,66 |
| Feature | `Tests\Feature\ModulC\AcademicYearServiceTest` | 5 | 13 | 0 | 2,83 |
| Feature | `Tests\Feature\ModulC\AmiAnalysisTest` | 10 | 91 | 0 | 14,52 |
| Feature | `Tests\Feature\ModulC\AmiCalculationTest` | 10 | 47 | 0 | 7,56 |
| Feature | `Tests\Feature\ModulC\AnalysisPageTest` | 6 | 39 | 0 | 4,87 |
| Feature | `Tests\Feature\ModulC\AnalysisReportTest` | 8 | 111 | 0 | 13,21 |
| Feature | `Tests\Feature\ModulC\BenefitEvidenceTest` | 16 | 60 | 0 | 11,72 |
| Feature | `Tests\Feature\ModulC\BerandaDrillDownTest` | 5 | 48 | 0 | 6,87 |
| Feature | `Tests\Feature\ModulC\DiktiReportTest` | 7 | 86 | 0 | 19,12 |
| Feature | `Tests\Feature\ModulC\ExcelExportImportTest` | 22 | 186 | 0 | 74,10 |
| Feature | `Tests\Feature\ModulC\ModulCAccessTest` | 4 | 43 | 1* | 6,14 |
| Feature | `Tests\Feature\ModulC\ModulCContohSeederTest` | 1 | 4 | 0 | 1,46 |
| Feature | `Tests\Feature\ModulC\NaskahAnalyticsServiceTest` | 3 | 17 | 0 | 1,03 |
| Feature | `Tests\Feature\ModulC\NaskahCommentFollowUpEndpointTest` | 9 | 42 | 0 | 6,71 |
| Feature | `Tests\Feature\ModulC\NaskahCommentSectionTest` | 12 | 63 | 0 | 12,61 |
| Feature | `Tests\Feature\ModulC\NaskahCommentTest` | 26 | 154 | 0 | 27,43 |
| Feature | `Tests\Feature\ModulC\ProdiScopeTest` | 7 | 112 | 0 | 9,36 |
| Feature | `Tests\Feature\ModulC\QaSprint4IntegrationTest` | 9 | 35 | 0 | 8,71 |
| Feature | `Tests\Feature\ModulC\QaSprint5IntegrationTest` | 7 | 99 | 0 | 20,51 |

> **Catatan (*):** `ModulCAccessTest::test_user_tetap_bisa_membaca_dan_mengunduh` gagal (`404` vs `200`) saat seluruh suite dijalankan bersamaan, namun **lulus** pada eksekusi Modul C terisolasi (`hasil-tes-modul-c.txt`). Dua kegagalan lain pada suite penuh berasal dari modul lain dengan gejala `404` serupa (`ModuleAPdmFeaturesTest::test_admin_can_crud_guides_and_attachments` dan `PanduanSopTest::test_user_cannot_download_attachments_of_hidden_guides`).

### 3.3 Pemetaan Cakupan QA Sprint 5 (`S5-08`: `IT5-01` – `IT5-07`)

Verifikasi terhadap 4 test suite developer (`BerandaDrillDownTest`, `AmiCalculationTest`, `AmiAnalysisTest`, `DiktiReportTest`) beserta `BenefitEvidenceTest` dan `ModulCAccessTest` dilengkapi dengan skenario celah (*edge cases*) pada [QaSprint5IntegrationTest.php](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/tests/Feature/ModulC/QaSprint5IntegrationTest.php). Eksekusi gabungan 6 suite Sprint 5 lulus **44/44 tes (428 assertions)**, termasuk **7/7 tes (99 assertions)** pada `QaSprint5IntegrationTest`.

| ID | US | Cakupan Test Developer (Sudah Tercakup) | Celah Tambahan di `QaSprint5IntegrationTest` | Status |
|---|---|---|---|---|
| `IT5-01` | `US-1.1`, `US-2.12` | `BerandaDrillDownTest::test_tautan_lihat_detail_beranda_membuka_analisis`, `test_lihat_detail_membuka_analisis_dengan_prodi_terpilih_sesuai_peran`, `test_batas_prodi_per_peran` | `test_it5_01_lihat_detail_beranda_sampai_analisis_per_peran` (alur utuh `/admin/dashboard` -> `spmi.detailHref` + `?prodi[]`, tampering URL Kaprodi & `muat()`, penolakan peran `dosen`) | **PASS** |
| `IT5-02` | `US-3.2` | `AmiCalculationTest::test_angka_mentah_institusi_dan_per_prodi`, `test_nilai_dan_status_tersimpan_dengan_sumber_kalkulasi`, `test_mou_unik_dihitung_sekali_dan_naskah_tercatat_sebagai_bukti` | `test_it5_02_hitung_manual_enam_indikator_dan_batas_tanggal_ts` (hitung manual 3 MoU unik, 1 MoU dipakai 2 PKS -> `IND-6 = 33,33%`, batas tepat awal/akhir TS, Draft & di luar TS tidak dihitung, drawer IND-6 unik) | **PASS** |
| `IT5-03` | `US-3.1` | `AmiCalculationTest::test_carry_over_dan_retensi_otomatis`, `AmiAnalysisTest::test_carryover_baru_terbawa_dan_kedaluwarsa` | `test_it5_03_carry_over_multi_tahun_tanpa_batas_dan_kedaluwarsa` (naskah multi-tahun 2024–2027, tanpa batas waktu `is_tanpa_batas_waktu`, kedaluwarsa 2025-07-31, dan berakhir tepat di awal TS 2025-08-01) | **PASS** |
| `IT5-04` | `US-3.3` | `AmiAnalysisTest::test_data_awal_admin_berisi_rumus_bar_chart_dan_tren`, `test_muat_entitas_dan_tahun_lain` | `test_it5_04_tren_tahun_tanpa_data_null_bukan_nol` (membedakan tahun belum dihitung = `null` tampil `"-"` vs tahun dihitung tanpa naskah = `0` untuk `IND-1..3` dan `null` untuk `IND-4..6` di IF, SI, & Institusi) | **PASS** |
| `IT5-05` | `US-2.15`, `US-3.6` | `BenefitEvidenceTest::test_pengguna_non_admin_tidak_bisa_mengubah_data`, `test_bukti_dan_pdf_ditolak_untuk_naskah_selain_ia`, `ModulCAccessTest::test_user_tidak_bisa_mengubah_bukti_kegiatan` | `test_it5_05_matriks_hak_bukti_kegiatan_admin_dan_user` (matriks lengkap Admin vs User pada MoU/PKS/IA untuk simpan/ubah/hapus, mode read-only user, serta keterbacaan bukti IA di drawer MoU leluhur) | **PASS** |
| `IT5-06` | `US-3.5`, `US-3.6` | `AmiCalculationTest::test_endpoint_hitung_khusus_admin`, `ModulCAccessTest::test_user_tidak_bisa_mengimpor_atau_menghitung_ami`, `AmiAnalysisTest::test_capaian_untuk_admin_pejabat_dekan_kaprodi`, `test_capaian_ditolak_untuk_peran_dosen` | `test_it5_06_rbac_capaian_mengikuti_peran_di_database` (peran mengikuti tabel `users` bukan route, anti-spoofing `?sebagai=admin` -> `403`, catatan PM 14/12: hitung ulang khusus Admin, capaian read-only untuk Admin/WR/Dekan/Kaprodi, `dosen` ditolak `403`) | **PASS** |
| `IT5-07` | `US-2.14`, `US-2.13` | `DiktiReportTest::test_isian_kosong_ditandai_data_belum_lengkap`, `test_unduh_excel_mengarsipkan_dan_mencatat_log`, `test_unduh_pdf_dan_progres_penyusunan`, `test_laporan_dikti_hanya_admin_dan_kaprodi`, `test_pratinjau_dan_batas_peran` | `test_it5_07_laporan_dikti_tanpa_batas_isian_kosong_dan_log_per_unduhan` (naskah tanpa batas waktu + manfaat IA cucu dianggap lengkap, sel kosong berisi `"Data belum lengkap"` di Excel, tiap unduhan xlsx/pdf menambah 1 baris `export_logs` & `accreditation_reports`, unduhan Dekan yang ditolak `403` tidak dicatat) | **PASS** |

---

## 4. Temuan Bug & Verifikasi Perbaikan (QA Findings)

Selama pengujian Sprint 4, Sprint 5, hingga finalisasi, temuan backend yang diverifikasi dan diperbaiki meliputi:

| ID / Commit | Deskripsi Temuan | Dampak | Status Verifikasi |
|---|---|---|---|
| `B-06` (`70c2af4e`) | File bukti manfaat masih tertinggal di *storage* ketika naskah dihapus | *Orphan files* menumpuk di penyimpanan server | **Fixed & Verified** (`QaSprint4IntegrationTest::test_it04_hapus_naskah_ikut_menghapus_bukti_manfaat`) |
| `1eacf999` | Akun yang sudah dinonaktifkan masih berpotensi mengakses ekspor naskah | Kebocoran akses ekspor data naskah | **Fixed & Verified** (tes penolakan akun nonaktif lulus) |
| `BUG04` | Tren 0% pada perhitungan AMI sempat dianggap tercapai | Salah klasifikasi status capaian indikator | **Fixed & Verified** (`AmiCalculationTest` & `QaSprint4IntegrationTest::test_bug04_tren_nol_persen_belum_tercapai`) |
| `IT01`–`IT03` | Validasi PDF harus memeriksa isi file (*magic bytes*), bukan hanya ekstensi | Mencegah unggahan file non-PDF yang diubah ekstensinya | **Verified** (`QaSprint4IntegrationTest`) |
| `IT06` | Kegagalan impor Excel di tengah proses tidak boleh menyisakan data parsial | Menjamin atomisitas transaksi database saat impor | **Verified** (`QaSprint4IntegrationTest`) |
| Temuan 15/12 (`5cb3dc6c`) | Format respons `403` API Modul B belum seragam dengan standar `{success, message, data, meta}` | Inkonsistensi kontrak API lintas modul | **Fixed & Verified** (`AksesModulBTest::test_format_403_api_modul_b_sama_dengan_respons_lain`) |

---

## 5. Code Coverage

Pengukuran *code coverage* dijalankan pada **15 Desember 2026 pukul 20:33:04** ([coverage-ringkasan.txt](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/coverage-ringkasan.txt)).

- **Ringkasan Keseluruhan Proyek**:
  - **Classes**: `8,70%` (12 / 138)
  - **Methods**: `29,90%` (235 / 786)
  - **Lines**: `35,13%` (3.211 / 9.141)
  *(Angka global rendah karena sebagian besar kelas di luar Modul C belum memiliki unit/feature test dengan cakupan baris penuh).*

### 5.1 Rincian Coverage Komponen Modul C

| Layer | Class / Komponen | Method % | Line % | Catatan Baris Belum Dites |
|---|---|---:|---:|---|
| **Controller** | `LaporanTindakLanjutController` | 100,00% (1/1) | 100,00% (10/10) | — |
| **Controller** | `NaskahCommentController` | 100,00% (2/2) | 100,00% (23/23) | — |
| **Controller** | `ModulCExportController` | 91,67% (11/12) | 99,27% (136/137) | 1 baris cabang ekspor |
| **Controller** | `ModulCPageController` | 22,22% (2/9) | 88,89% (56/63) | Beberapa *handler* halaman sekunder |
| **Model** | `BenefitModel` | 100,00% (2/2) | 100,00% (5/5) | — |
| **Model** | `CommentModel` | 100,00% (4/4) | 100,00% (9/9) | — |
| **Model** | `EvidenceFileModel` | 100,00% (1/1) | 100,00% (4/4) | — |
| **Service** | `AcademicYearService` | 100,00% (2/2) | 100,00% (11/11) | — |
| **Service** | `LoginUser` | 100,00% (6/6) | 100,00% (20/20) | — |
| **Service** | `ModulCAccess` | 100,00% (4/4) | 100,00% (19/19) | — |
| **Service** | `ModulCExcelBuilder` | 100,00% (9/9) | 100,00% (164/164) | — |
| **Service** | `DiktiReportGenerator` | 88,89% (8/9) | 99,31% (143/144) | 1 baris *edge case* |
| **Service** | `AmiCalculationService` | 87,50% (7/8) | 99,17% (120/121) | 1 baris *edge case* |
| **Service** | `NaskahCommentService` | 89,47% (17/19) | 99,10% (219/221) | 2 baris cabang minor |
| **Service** | `AnalysisReportService` | 90,91% (10/11) | 98,91% (91/92) | 1 baris *edge case* |
| **Service** | `NaskahAnalyticsService` | 90,91% (10/11) | 98,89% (89/90) | 1 baris *edge case* |
| **Service** | `AmiAnalysisService` | 80,00% (8/10) | 98,25% (168/171) | 3 baris cabang minor |
| **Service** | `ProdiScope` | 83,33% (5/6) | 97,06% (33/34) | 1 baris cabang minor |
| **Service** | `BenefitEvidenceService` | 80,00% (12/15) | 94,49% (120/127) | 7 baris cabang *fallback* |
| **Service** | `AmiService` | 72,73% (8/11) | 93,92% (170/181) | 11 baris cabang impor/helper |
| **Service** | `NaskahModulB` | 83,33% (5/6) | 93,33% (14/15) | 1 baris cabang minor |
| **Livewire** | `NaskahCommentLivewire` | 83,33% (20/24) | 95,97% (119/124) | 5 baris UI/render |
| **Livewire** | `AnalysisLivewire` | 70,00% (7/10) | 95,60% (87/91) | 4 baris UI/render |
| **Livewire** | `AmiAnalysisLivewire` | 77,78% (7/9) | 95,16% (59/62) | 3 baris UI/render |
| **Livewire** | `BenefitEvidenceLivewire` | 73,33% (11/15) | 94,55% (104/110) | 6 baris UI/render |
| **Livewire** | `AmiImportLivewire` | 75,00% (6/8) | 92,86% (52/56) | 4 baris UI/render |
| **Livewire** | `DiktiReportLivewire` | 50,00% (2/4) | 92,31% (60/65) | 5 baris UI/render |
| **Livewire** | `WithNaskahComments` (Trait) | 69,57% (16/23) | 88,00% (132/150) | 18 baris cabang interaksi UI |

---

## 6. Hasil Performance Testing

### 6.1 Waktu Respons HTTP Manual (Dataset 3.006 Naskah)
Pengukuran dilakukan menggunakan [ukur-respons.ps1](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/ukur-respons.ps1) (5 kali pengulangan per *endpoint* pada database `itdel_kerjasama_perf` berisi **3.006 naskah**), tercatat di [hasil-respons.csv](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/hasil-respons.csv):

| Data | Endpoint | HTTP Status | Rata-rata (ms) | Min (ms) | Maks (ms) | Ukuran (KB) |
|---|---|---:|---:|---:|---:|---:|
| 3006 naskah | Halaman Analisis (`GET /admin/analisis`) | 200 | 851 | 778 | 911 | 7,4 |
| 3006 naskah | Ekspor Excel naskah (semua) | 200 | 1.003 | 965 | 1.080 | 8,3 |
| 3006 naskah | Ekspor Excel capaian AMI | 200 | 993 | 867 | 1.072 | 8,2 |
| 3006 naskah | Template impor AMI | 200 | 891 | 832 | 988 | 9,6 |

Seluruh *endpoint* berada di bawah **1,1 detik** pada beban data 3.006 naskah.

### 6.2 Uji Beban k6 (`uji-beban-modul-c.js`)
Skenario yang disiapkan pada [uji-beban-modul-c.js](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/uji-beban-modul-c.js):
- `halaman_analisis`: 10 VU selama 1 menit (target `p(95) < 2000 ms`).
- `ekspor_excel`: 3 VU selama 1 menit (target `p(95) < 10000 ms`).
- `http_req_failed`: target `rate < 0.01`.

**Hasil pada [hasil-k6.json](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/hasil-k6.json)**:
- Total iterasi/request: **690** (`600` analisis, `90` ekspor), **780 checks gagal (`passes: 0`, `fails: 780`)**, `http_req_failed: 100%` (`value: 1`), `http_req_duration: 0 ms`, `data_received: 0`.
- **Analisis**: Pengujian k6 pada run tersebut gagal menjangkau server target / sesi tidak valid (`status 0` atau koneksi ditolak), sehingga metrik latensi beban bersamaan belum dapat digunakan untuk menyimpulkan kapasitas konkurensi sebelum diulang dengan server & cookie sesi aktif.

---

## 7. Keterbatasan Pengujian

1. **Perbedaan Hasil Suite Penuh vs Terisolasi**: Tiga test case (`ModulCAccessTest::test_user_tetap_bisa_membaca_dan_mengunduh`, `ModuleAPdmFeaturesTest::test_admin_can_crud_guides_and_attachments`, `PanduanSopTest::test_user_cannot_download_attachments_of_hidden_guides`) mengalami `404` pada eksekusi gabungan 428 tes, padahal `ModulCAccessTest` lulus pada eksekusi Modul C terisolasi (`198/198`).
2. **Uji Beban k6 Belum Tervalidasi**: File `hasil-k6.json` mencatat 100% request gagal terhubung ke server uji (sebelum *guard* `setup()` ditambahkan di `uji-beban-modul-c.js`).
3. **Pengukuran Query N+1 & Perbandingan 6 Naskah**: Skrip [ukur-layanan.php](file:///d:/SEM%205/PROYEK%20GABUNGAN/KSDAS-Kerjasama-Data-and-Analytic-System-/.docs/pengujian/ukur-layanan.php) sudah tersedia di repositori, namun output terukurnya belum tersimpan sebagai log pembanding antara dataset kecil (6 naskah) dan dataset besar (3.006 naskah).

---

## 8. Kesimpulan & Tindak Lanjut

### Kesimpulan
- Secara fungsional dan keamanan (*access control*, validasi file, transaksi atomik impor, perhitungan AMI, dan ekspor data), **backend Modul C siap untuk didemonstrasikan/seminar** dengan tingkat kelulusan **198/198 (100%)** pada suite Modul C dan **line coverage 93%–100%** di seluruh *service* inti.
- Pada dataset uji skala besar (**3.006 naskah**), waktu respons *endpoint* analisis dan ekspor Excel terjaga stabil di **851 ms – 1.003 ms**.

### Tindak Lanjut
1. Menjalankan ulang `uji-beban-modul-c.js` terhadap server lokal aktif (`php artisan serve`) dengan cookie sesi admin valid untuk melengkapi metrik konkurensi `p(95)` k6.
2. Menyimpan output eksekusi `ukur-layanan.php` untuk dokumentasi perbandingan jumlah query (verifikasi bebas N+1) pada dataset 6 naskah vs 3.006 naskah.
3. Menginvestigasi isolasi *state*/route pada 3 test case yang menghasilkan `404` saat seluruh 428 test suite dijalankan bersamaan.

---

## 9. Panduan Reproduksi & Perintah Pengujian (Terminal)

Perintah berikut dapat dijalankan langsung pada terminal PowerShell di direktori proyek:

### 9.1 Functional & Unit Test
- **Modul C (Unit + Feature, 198 tes — 100% lulus):**
  ```powershell
  php artisan test tests/Unit/ModulC tests/Feature/ModulC
  ```
- **Tes QA Integration Sprint 4, 5 & Kriptografi Sprint 7 (`S7-01`):**
  ```powershell
  php artisan test tests/Feature/ModulC/QaSprint4IntegrationTest.php
  php artisan test tests/Feature/ModulC/QaSprint5IntegrationTest.php
  php artisan test tests/Feature/ModulC/QaSprint7CryptographySecurityTest.php --testdox
  ```
- **Suite Keamanan & Kriptografi Lengkap (33 tes, 354 assertions — 100% lulus):**
  ```powershell
  vendor\bin\phpunit tests/Feature/ModulC/QaSprint7CryptographySecurityTest.php tests/Unit/JwtVerifierTest.php tests/Feature/OidcLoginTest.php tests/Feature/RbacMiddlewareTest.php --testdox
  ```
- **Seluruh Suite Proyek (428 tes) & Ekspor Log XML:**
  ```powershell
  php artisan test
  vendor\bin\phpunit --testdox
  vendor\bin\phpunit --log-junit .docs/pengujian/hasil-tes-semua.xml
  ```

### 9.2 Code Coverage
- **Cek Coverage Modul C di Terminal (memerlukan Xdebug/PCOV):**
  ```powershell
  php artisan test tests/Unit/ModulC tests/Feature/ModulC --coverage-text
  ```
- **Generate Laporan Coverage Lengkap (Teks + HTML):**
  ```powershell
  php artisan test --coverage-text=.docs/pengujian/coverage-ringkasan.txt --coverage-html=coverage
  ```

### 9.3 Uji Performa: Cek Query N+1
```powershell
$env:DB_DATABASE="itdel_kerjasama_perf"; php artisan tinker --execute="require '.docs/pengujian/ukur-layanan.php';"
```

### 9.4 Uji Performa: Waktu Respons HTTP
- **Terminal 1 (Server DB Performa):**
  ```powershell
  $env:DB_DATABASE="itdel_kerjasama_perf"; php artisan serve
  ```
- **Terminal 2 (Buat Sesi Admin Demo & Ukur 4 Endpoint):**
  ```powershell
  $env:DB_DATABASE="itdel_kerjasama_perf"; $COOKIE = php artisan tinker --execute="require '.docs/pengujian/buat-sesi-uji.php';"
  powershell -File .docs/pengujian/ukur-respons.ps1 -Session $COOKIE -Label "3006 naskah"
  ```

### 9.5 Uji Beban (Load Testing k6)
Dengan server pada Terminal 1 tetap berjalan dan variabel `$COOKIE` aktif:
```powershell
k6 run -e BASE_URL=http://127.0.0.1:8000 -e SESSION=$COOKIE .docs/pengujian/uji-beban-modul-c.js
```

### 9.6 Uji API Manual (Postman)
Import koleksi `.docs/KSDAS-Modul C.postman_collection.json` ke Postman untuk menguji 5 *endpoint* ekspor dan unduhan Modul C.

