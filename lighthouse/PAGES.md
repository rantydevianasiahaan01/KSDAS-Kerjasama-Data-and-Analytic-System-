# Inventarisasi Halaman & Rute — Aplikasi Kerjasama DEL (KSDAS)

Sumber inventarisasi: [`routes/web.php`](../routes/web.php), [`routes/modul-b.php`](../routes/modul-b.php), [`resources/js/bridge/pages.js`](../resources/js/bridge/pages.js), [`resources/js/bridge/pages-modul-b.js`](../resources/js/bridge/pages-modul-b.js), dan [`resources/js/config/navigation.js`](../resources/js/config/navigation.js).

> Catatan rute redirect & non-HTML (tidak diaudit sebagai halaman langsung, namun dicatat statusnya):
> - `GET /` → redirect `302` ke `/app/beranda` → `/auth/login` (jika belum login) atau `/admin/dashboard` / `/dashboard`
> - `GET /login` → redirect `302` ke `/auth/login`
> - `GET /auth/openid/login`, `/auth/openid/callback`, `/auth/logout` → alur OIDC & logout sesi
> - `GET /app/beranda`, `/app/hak-akses` → redirect sesuai peran ke dashboard / hak akses
> - `GET /app/profile` → rute warisan (`ProfileLivewire`), mengembalikan HTTP `500` (`ErrorException`) pada uji probe `kerjasama.del.ac.id`; tidak tertaut di navigasi sidebar KSDAS
> - Rute unduhan/ekspor API (`GET /modul-c/*`, `/documents/*/download/*`, `/panduan-sop/attachments/*/download`, `/api/*`) → respons biner/JSON, bukan halaman web

---

## 1. Halaman Publik / Autentikasi (`role: public`)

| Slug | Path | Komponen / Layout | Keadaan yang Diuji |
| --- | --- | --- | --- |
| `public-login` | `/auth/login` | `LoginLivewire` (`layouts.auth-ksdas`) | Form login kosong + tombol SSO SDI |
| `public-privacy` | `/legal/privacy` | `features.legal.privacy-page` (`layouts.legal`) | Konten statis kebijakan privasi |
| `public-terms` | `/legal/terms` | `features.legal.terms-page` (`layouts.legal`) | Konten statis ketentuan layanan |
| `public-partnerships` | `/national-partnerships` | `PartnershipMap` (`x-app-layout` / Livewire) | Peta sebaran mitra nasional (data database) |
| `public-tokens` | `/dev/tokens` | `dev/tokens` (`layouts.react`) | Referensi design tokens UI |

---

## 2. Halaman Peran Admin (`role: admin`, login lewat `/auth/login` dengan `LH_ADMIN_USER`)

| Slug | Path | Komponen React (`data-react-page`) | Keadaan yang Diuji |
| --- | --- | --- | --- |
| `admin-dashboard` | `/admin/dashboard` | `admin/dashboard` | KPI ringkas, peta sebaran mitra, grafik & aktivitas |
| `admin-mou` | `/admin/mou` | `modul-b/admin/mou` | Tabel daftar MoU (kosong di server deploy saat ini / berisi data di proyeksi lokal) |
| `admin-mou-catat` | `/admin/mou/catat` | `modul-b/admin/mou-form` | Form pencatatan MoU baru |
| `admin-mou-impor` | `/admin/mou/impor` | `modul-b/admin/mou-import` | Halaman impor Excel MoU |
| `admin-mou-detail` | `/admin/mou/{id}` *(contoh nyata: `1` / ID pertama aktif)* | `modul-b/admin/mou-detail` | Detail naskah MoU + pohon relasi + riwayat (parameter dinamis `{id}`) |
| `admin-mou-adendum` | `/admin/mou/{id}/adendum` | `modul-b/admin/mou-adendum` | Form adendum naskah (parameter dinamis `{id}`) |
| `admin-mou-edit` | `/admin/mou/{id}/edit` | `modul-b/admin/mou-edit` | Form koreksi/edit naskah (parameter dinamis `{id}`) |
| `admin-mou-draf` | `/admin/mou/{draftId}/lanjutkan-draf` *(contoh draf atau fallback `{id}`)* | `modul-b/admin/mou-form` | Lanjutan pengisian draf MoU (parameter dinamis `{id}`) |
| `admin-pks` | `/admin/pks` | `modul-b/admin/pks` | Tabel daftar PKS |
| `admin-pks-catat` | `/admin/pks/catat` | `modul-b/admin/pks-form` | Form pencatatan PKS baru |
| `admin-pks-impor` | `/admin/pks/impor` | `modul-b/admin/pks-import` | Halaman impor Excel PKS |
| `admin-pks-detail` | `/admin/pks/{id}` | `modul-b/admin/pks-detail` | Detail naskah PKS (parameter dinamis `{id}`) |
| `admin-ia` | `/admin/ia` | `modul-b/admin/ia` | Tabel daftar IA |
| `admin-ia-catat` | `/admin/ia/catat` | `modul-b/admin/ia-form` | Form pencatatan IA baru |
| `admin-ia-impor` | `/admin/ia/impor` | `modul-b/admin/ia-import` | Halaman impor Excel IA |
| `admin-ia-detail` | `/admin/ia/{id}` | `modul-b/admin/ia-detail` | Detail naskah IA (parameter dinamis `{id}`) |
| `admin-analisis` | `/admin/analisis` | `modul-c/analysis` | Dashboard analitik & ringkasan multi-prodi (Modul C) |
| `admin-laporan-dikti` | `/admin/analisis/laporan-dikti` | `modul-c/dikti-report` | Laporan Kerja Sama Tridharma / Dikti |
| `admin-bukti-manfaat` | `/admin/bukti-manfaat` | `modul-c/benefit-evidence` | Tabel & form bukti manfaat realisasi kerja sama |
| `admin-spmi-ami` | `/admin/spmi-ami` | `modul-c/ami-analysis` | Scorecard 6 indikator SPMI/AMI, tren & carry-over |
| `admin-spmi-ami-impor` | `/admin/spmi-ami/impor` | `modul-c/ami-import` | Impor & ekspor nilai capaian AMI |
| `admin-struktur` | `/admin/struktur-organisasi` | `admin/struktur-organisasi` | Bagan struktur organisasi & daftar penandatangan |
| `admin-panduan` | `/admin/panduan-sop` | `admin/panduan-sop` | Daftar panduan & SOP kerja sama |
| `admin-hak-akses` | `/admin/hak-akses` | `admin/hak-akses` | Manajemen pengguna, peran & izin |
| `admin-riwayat` | `/admin/riwayat` | `admin/riwayat` | Audit log aktivitas sistem (berisi data log login/CRUD) |

---

## 3. Halaman Peran User (`role: user`, login lewat `/auth/login` dengan `LH_USER_USER`)

| Slug | Path | Komponen React (`data-react-page`) | Keadaan yang Diuji |
| --- | --- | --- | --- |
| `user-dashboard` | `/dashboard` | `user/dashboard` | Beranda user + peta kemitraan + ringkasan prodi |
| `user-mou` | `/mou` | `modul-b/user/mou` | Daftar naskah MoU untuk role user |
| `user-pks` | `/pks` | `modul-b/user/pks` | Daftar naskah PKS untuk role user |
| `user-ia` | `/ia` | `modul-b/user/ia` | Daftar naskah IA untuk role user |
| `user-analisis` | `/analisis` | `modul-c/analysis` | Analisis kerja sama terlingkup prodi user |
| `user-laporan-dikti` | `/analisis/laporan-dikti` | `modul-c/dikti-report` | Laporan Dikti terlingkup prodi user |
| `user-bukti-manfaat` | `/bukti-manfaat` | `modul-c/benefit-evidence` | Bukti manfaat kerja sama untuk user |
| `user-komentar-naskah` | `/komentar-naskah` | `modul-c/naskah-comments` | Daftar & pengiriman komentar ketidaksesuaian naskah |
| `user-spmi-ami` | `/spmi-ami` | `modul-c/ami-analysis` | Capaian SPMI & AMI terlingkup prodi user |
| `user-struktur` | `/struktur-organisasi` | `user/struktur-organisasi` | Bagan struktur organisasi (read-only) |
| `user-panduan` | `/panduan-sop` | `user/panduan-sop` | Panduan & SOP kerja sama (read-only) |
| `user-petunjuk` | `/petunjuk` | `placeholder` | Halaman placeholder petunjuk |
