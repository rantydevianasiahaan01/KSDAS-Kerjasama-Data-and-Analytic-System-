# TASK-MODUL-B_KSDAS.md — Fase 1: Implementasi Frontend Modul B dari Figma

> **Proyek:** Kerja Sama Data & Analytics System — Biro Kerja Sama Institut Teknologi Del
> **Modul B (kelompok 1, branch `modul-b-kelompok1`):** menurut hasil requirement, cakupannya unggah massal, antrean validasi, audit log, impor data lama (Excel), daftar masalah dan duplikat, Draf dan skor kelengkapan, ekstraksi sederhana, kegiatan dan bukti, serta halaman riwayat. Isi Figma Modul B berbeda dari daftar ini (lihat Bagian 1 dan K-1).
> **Stack:** template Laravel + Livewire + React (lihat `AGENTS.md`). **Fase 1 = frontend saja, semua data memakai mock.**
> **Dokumen terkait:** `AGENTS.md` (aturan proyek), `docs/DESIGN.md` (design system **bersama**: token terpasang dan komponen shared; tidak diubah Modul B), `docs/modul-b/DESIGN.md` (panduan visual Modul B), `docs/modul-b/HANDOFF.md` (progres terakhir; hasil requirement ada di Lampiran A), skill `figma-to-frontend` (SOP).
> **Sumber yang sah untuk Modul B:** Figma, **hasil requirement**, dan **keputusan tim**. SRS dan PDM Modul B belum final dan tidak dipakai. Dokumen keputusan tim belum ada di repo (lihat K-17).
> **Acuan gaya dokumen:** struktur 10 bagian TASK Modul A. File itu tidak disalin ke repo atas permintaan user (2 Des 2026), dan isinya bukan aturan untuk Modul B.
> **Status dokumen:** disusun 2 Des 2026. Checklist Langkah 0–4 belum dikerjakan.

---

## 1. Referensi Figma

| Item | Nilai |
|---|---|
| File | **Sejak 7 Des 2026: file tim `KSDAS`, halaman `MODUL B` (`118:32361`).** Isinya 83 frame layar dengan ID baru `150:…` (sidebar baru: Analisis & Mutu, Informasi & Dokumen, Adminsitrasi; menu PKS punya bagian "Manfaat Nyata & Bukti Asesor"). Daftar frame dan gambar: `docs/modul-b/figma/screens/INDEX.md`. File lama `Untitled` (`YUr9CUj2OQGlAtSzeX5FUi`, frame `2001:…`, lokal `FE_MODUL-B_KSDAS.fig`) tidak dipakai lagi; ID `2001:…` di bagian lain dokumen ini masih mengacu ke file lama |
| Link | `https://www.figma.com/design/y4tM3mULBTBEa8JUlLBdiO/KSDAS?node-id=118-32361` |
| File key | `y4tM3mULBTBEa8JUlLBdiO` (lama: `YUr9CUj2OQGlAtSzeX5FUi`) |
| Halaman | File KSDAS: `Page 1`, `MODUL C`, **`MODUL B` (`118:32361`)**, `Modul A` (`50:919`), `Dark Mode`, `Page 3` |
| Format link node | `https://www.figma.com/design/y4tM3mULBTBEa8JUlLBdiO/KSDAS?node-id=<ID dengan ":" diganti "-">` |
| Ukuran frame | Desktop **1440px**. Tinggi 948–1400px. Empat frame lebarnya menyimpang: 1456, 1451, 1429, 1423 (lihat I-3) |
| Data tersimpan | `docs/modul-b/figma/metadata.xml` (hasil `get_metadata` `118:32361` file KSDAS, 7 Des 2026; versi lama 2 Des ada di riwayat git). `docs/modul-b/figma/screens/<nodeId>.png`: 87 PNG (7 Des 2026), yaitu 83 frame layar + 4 layer lepas, dipotong dari render 1x seluruh halaman sehingga sidebar lepas ikut terlihat (cara dan daftar: `screens/INDEX.md`). PNG lama `2001-*.png` dihapus dari folder (masih ada di riwayat git). `docs/modul-b/figma/renders/` masih kosong. Cara mendapat ulang nilai warna dan font dari `.fig`: `docs/modul-b/HANDOFF.md` § 4 |

### Fakta penting hasil audit Figma (2 Des 2026)
1. **Ada 86 frame layar**, semuanya di `Page 1`. Seluruhnya membahas **naskah MoU, PKS, dan IA**: 56 frame Admin dan 30 frame User (Dekan, Rektor, Akreditator). Di luar itu ada 1 frame konten lepas (`2001:44`), 2 popover lepas (`2001:1098`, `2001:1573`), 1 overlay lepas (`2001:12374`), 19 grup sidebar lepas (masing-masing terdiri dari grup menu, vector latar, dan ikon), dan 6 label seksi berukuran 200px ("ADMIN MOU", "ADMIN PKS", "ADMIN IA", "User MoU", "User PKS", "User IA").
2. **Tidak ada frame dark.** Ke-86 frame memakai latar terang `#EFEEEA`. Figma Variables dan Styles kosong.
3. **Tidak ada frame mobile atau tablet.** Semua frame berukuran desktop ±1440px.
4. **Isi Figma tidak sama dengan cakupan requirement Modul B.** Layar unggah massal, antrean validasi, ekstraksi PDF/DOCX, kegiatan dan bukti, serta halaman riwayat perubahan **tidak ada frame-nya**. Sebaliknya, Figma berisi CRUD naskah (daftar, detail, catat, draf, filter, impor Excel) yang menurut requirement bergantung pada "PB-004 (Modul A)". Lihat K-1 dan K-3.
5. **Palet dan font berbeda dari token Modul A.** Konten memakai Inter dengan palet abu-netral (`#1F2937`, `#6B7280`, `#1C2A4F`, `#EFEEEA`). Hanya sidebar yang sama dengan Modul A (`#122B54`, Plus Jakarta Sans). Lihat Bagian 5 dan K-7.
6. **Susunan layer tidak rapi.** Di 19 frame, sidebar berada di luar frame sebagai node lepas di atas kanvas. Konten frame `2001:6` juga berada di frame terpisah `2001:44`. Akibatnya screenshot per frame bisa tidak lengkap (lihat I-1).
7. **Kuota Figma MCP (Starter) habis** setelah `create_session`, `get_metadata`, dan 2 `get_screenshot`. Gambar acuan kemudian diambil lewat **ekspor manual** dari Figma. Sudah ada 84 dari 86 frame layar; yang belum ada `2001:866` dan `2001:2892`, karena saat ekstrak di Windows file-nya tertimpa frame lain yang namanya hanya beda huruf besar/kecil. Rinciannya ada di Bagian 8.
8. **Figma berubah setelah snapshot metadata (11:04).** PNG ekspor (±20:13) menunjukkan perbedaan berikut (lihat I-18):
   - Daftar User punya tombol "Ekspor Excel".
   - Komentar Ketidaksesuaian berupa **panel di bawah tabel**, bukan modal, dan field "Bagian naskah terkait" sudah hilang.
   - Tombol kirim berbunyi "Kirim komentar".
   - Ada **frame baru**: daftar PKS Dekan dengan panel Notification. Node ID-nya belum diketahui (K-19).

   Teks dan warna di dokumen ini berasal dari metadata dan `.fig` yang lebih lama. **Jika berbeda dengan PNG, ikuti PNG.**

---

## 2. Inventaris Frame (Sumber Kebenaran Implementasi)

Node ID ditulis dalam format `a:b`. Untuk link, ganti `:` dengan `-`. Kolom **Dark** kosong untuk semua frame karena tidak ada frame dark.
**Verif.:** `SS` = PNG ada di `docs/modul-b/figma/screens/<nodeId>.png` (ekspor manual; untuk `2001:6` dan `2001:44` dari Figma MCP). `MF` = hanya metadata ditambah dekode `.fig`, tanpa gambar.
Di 19 frame, sidebar tidak ikut di PNG karena berada di luar frame (I-1). Contoh sidebar ada di `2001-6.png`.

Route usulan memakai kebab-case dan sejalan dengan `resources/js/config/navigation.js` yang sudah ada (`/admin/mou`, `/admin/pks`, `/admin/ia`, `/mou`, `/pks`, `/ia`).

### 2.1 Admin — MoU

| # | Halaman / State | Light | Dark | Route usulan | State | Verif. |
|---|---|---|---|---|---|---|
| 1 | Daftar MoU | `2001:6` (sidebar) + `2001:44` (konten) | — | `/admin/mou` | chip status, tabel | SS |
| 2 | Daftar — menu aksi baris Draft | `2001:275` | — | (state) | dropdown aksi | SS |
| 3 | Daftar — menu aksi baris Akan berakhir | `2001:570` | — | (state) | dropdown aksi, aksi nonaktif | SS |
| 4 | Daftar — menu aksi baris Nonaktif | `2001:866` (+ popover lepas `2001:1098`) | — | (state) | dropdown aksi | **belum ada PNG** (MF) |
| 5 | Detail MoU (Doc-53) | `2001:1116` | — | `/admin/mou/{id}` | — | SS |
| 6 | Daftar — panel filter terbuka | `2001:1306` (+ panel lepas `2001:1573`) | — | (state) | panel filter, overlay tipis | SS |
| 7 | Daftar — hasil filter | `2001:1653` | — | (state) | chip filter aktif | SS |
| 8 | Catat MoU | `2001:1829` | — | `/admin/mou/catat` | form, berkas terunggah | SS |
| 9 | Catat MoU — dropdown Fakultas/Prodi | `2001:2002` | — | (state) | dropdown multi-pilih bercabang | SS |
| 10 | Lanjutkan Draf MoU (Doc-17) | `2001:2229` | — | `/admin/mou/{id}/lanjutkan-draf` | form draf, tombol Simpan nonaktif | SS |
| 11 | Lanjutkan Draf MoU — dropdown PKS turunan | `2001:2419` | — | (state) | dropdown multi-pilih | SS |
| 12 | Setelah Simpan | `2001:2630` | — | `/admin/mou` | toast sukses, baris baru disorot | SS |
| 13 | Setelah Simpan sebagai draf | `2001:2892` | — | `/admin/mou` | toast draf, baris draf disorot | **belum ada PNG** (MF) |
| 14 | Setelah Simpan dari draf | `2001:3155` | — | `/admin/mou` | toast sukses | SS |
| 15 | Impor Excel — 1. Unggah template | `2001:3438` | — | `/admin/mou/impor` | stepper, dropzone kosong | SS |
| 16 | Impor Excel — file terpilih | `2001:3593` | — | (state) | file terbaca | SS |
| 17 | Impor Excel — 2. Preview & Validasi | `2001:3709` | — | (state) | tab Semua/Valid/Anomali, baris terbuka | SS |
| 18 | Impor Excel — 3. Konfirmasi | `2001:3950` | — | (state) | modal + overlay | SS |
| 19 | Impor berhasil (nama frame "PKS Impor Berhasil", isinya MoU) | `2001:4244` | — | `/admin/mou` | toast + baris impor | SS |

### 2.2 Admin — PKS

| # | Halaman / State | Light | Dark | Route usulan | State | Verif. |
|---|---|---|---|---|---|---|
| 20 | Daftar PKS | `2001:4576` | — | `/admin/pks` | chip status, tabel | SS |
| 21 | Daftar — menu aksi Draft | `2001:4838` | — | (state) | dropdown aksi | SS |
| 22 | Daftar — menu aksi Aktif | `2001:5115` | — | (state) | dropdown aksi | SS |
| 23 | Daftar — menu aksi Nonaktif (nama frame "MoU Aksi Nonaktif") | `2001:5400` | — | (state) | dropdown aksi | SS |
| 24 | Detail PKS (Doc-16) | `2001:5681` | — | `/admin/pks/{id}` | callout relasi | SS |
| 25 | Daftar — panel filter | `2001:5820` | — | (state) | panel filter | SS |
| 26 | Daftar — hasil filter | `2001:6164` | — | (state) | chip filter aktif | SS |
| 27 | Catat PKS | `2001:6336` | — | `/admin/pks/catat` | form | SS |
| 28 | Catat PKS — dropdown Fakultas/Prodi | `2001:6520` | — | (state) | dropdown | SS |
| 29 | Lanjutkan Draf PKS (Doc-73) | `2001:6753` | — | `/admin/pks/{id}/lanjutkan-draf` | form draf | SS |
| 30 | Lanjutkan Draf PKS — dropdown MoU induk | `2001:6948` | — | (state) | dropdown satu pilihan | SS |
| 31 | Setelah Simpan | `2001:7120` | — | `/admin/pks` | toast | SS |
| 32 | Setelah Simpan sebagai draf | `2001:7377` | — | `/admin/pks` | toast | SS |
| 33 | Setelah Simpan dari draf | `2001:7670` | — | `/admin/pks` | toast | SS |
| 34 | Impor Excel — Unggah | `2001:7941` | — | `/admin/pks/impor` | stepper | SS |
| 35 | Impor Excel — file terpilih | `2001:8105` | — | (state) | — | SS |
| 36 | Impor Excel — Preview | `2001:8267` | — | (state) | tab, baris terbuka | SS |
| 37 | Impor Excel — Konfirmasi | `2001:8508` | — | (state) | modal | SS |
| — | Impor PKS berhasil | *(tidak ada)* | — | — | — | — |

### 2.3 Admin — IA

| # | Halaman / State | Light | Dark | Route usulan | State | Verif. |
|---|---|---|---|---|---|---|
| 38 | Daftar IA | `2001:8797` | — | `/admin/ia` | chip status, tabel | SS |
| 39 | Daftar — menu aksi Draft | `2001:8994` | — | (state) | dropdown aksi | SS |
| 40 | Daftar — menu aksi Aktif | `2001:9211` | — | (state) | dropdown aksi | SS |
| 41 | Daftar — menu aksi Nonaktif | `2001:9431` | — | (state) | dropdown aksi | SS |
| 42 | Detail IA (Doc-136) | `2001:9647` | — | `/admin/ia/{id}` | callout peringatan | SS |
| 43 | Daftar — panel filter | `2001:9827` | — | (state) | panel filter | SS |
| 44 | Daftar — hasil filter | `2001:10102` | — | (state) | chip filter aktif | SS |
| 45 | Catat IA | `2001:10264` | — | `/admin/ia/catat` | form | SS |
| 46 | Catat IA — dropdown Fakultas/Prodi | `2001:10441` | — | (state) | dropdown | SS |
| 47 | Lanjutkan Draf IA (Doc-132) | `2001:10639` | — | `/admin/ia/{id}/lanjutkan-draf` | form draf, error kolom wajib | SS |
| 48 | Lanjutkan Draf IA — dropdown PKS induk (kosong) | `2001:10798` | — | (state) | dropdown, **empty state** | SS |
| 49 | Setelah Simpan | `2001:10965` | — | `/admin/ia` | toast | SS |
| 50 | Setelah Simpan sebagai draf | `2001:11156` | — | `/admin/ia` | toast | SS |
| 51 | Setelah Simpan dari draf | `2001:11383` | — | `/admin/ia` | toast | SS |
| 52 | Impor Excel — Unggah | `2001:11593` | — | `/admin/ia/impor` | stepper | SS |
| 53 | Impor Excel — file terpilih | `2001:11721` | — | (state) | — | SS |
| 54 | Impor Excel — Preview | `2001:11847` | — | (state) | tab, anomali | SS |
| 55 | Impor Excel — Konfirmasi | `2001:12104` | — | (state) | modal | SS |
| 56 | Impor IA berhasil | `2001:12375` | — | `/admin/ia` | toast + baris impor | SS |

### 2.4 User (Dekan, Rektor, Akreditator) — MoU

| # | Halaman / State | Light | Dark | Route usulan | State | Verif. |
|---|---|---|---|---|---|---|
| 57 | Daftar MoU — Dekan FITE | `2001:12615` | — | `/mou` | chip status, tabel | SS |
| 58 | Menu aksi — naskah dalam cakupan | `2001:12838` | — | (state) | dropdown aksi | SS |
| 59 | Menu aksi — naskah luar cakupan | `2001:13080` | — | (state) | dropdown, Unduh nonaktif | SS |
| 60 | Drawer Lihat — dalam cakupan | `2001:13327` | — | (state) | drawer + overlay, pratinjau PDF | SS |
| 61 | Drawer Lihat — luar cakupan | `2001:13641` | — | (state) | drawer + overlay | SS |
| 62 | Panel filter — Dekan | `2001:13947` | — | (state) | panel filter | SS |
| 63 | Akreditator — hanya lihat | `2001:14244` | — | (state per peran) | banner akses, dropdown aksi | SS |
| 64 | Rektor — filter semua fakultas | `2001:14484` | — | (state per peran) | panel filter | SS |
| 65 | Dekan — filter terkunci (alternatif) | `2001:14781` | — | (state per peran) | filter terkunci | SS |

### 2.5 User — PKS

| # | Halaman / State | Light | Dark | Route usulan | State | Verif. |
|---|---|---|---|---|---|---|
| 66 | Daftar PKS — Dekan FITE | `2001:15058` | — | `/pks` | chip status, tabel | SS |
| 67 | Menu aksi — dalam cakupan | `2001:16087` | — | (state) | dropdown | SS |
| 68 | Menu aksi — luar cakupan | `2001:16321` | — | (state) | dropdown | SS |
| 69 | Drawer Lihat — dalam cakupan | `2001:16560` | — | (state) | drawer | SS |
| 70 | Drawer Lihat — luar cakupan | `2001:16858` | — | (state) | drawer | SS |
| 71 | Panel filter — Dekan | `2001:17137` | — | (state) | panel filter | SS |
| 72 | Akreditator — hanya lihat | `2001:17426` | — | (state per peran) | banner, dropdown | SS |
| 73 | Rektor — filter semua fakultas | `2001:17658` | — | (state per peran) | panel filter | SS |
| 74 | Dekan — filter terkunci (alternatif) | `2001:17947` | — | (state per peran) | filter terkunci | SS |
| 75 | Daftar PKS + panel "Komentar Ketidaksesuaian" di bawah tabel (nama frame "User PKS Daftar Dekan") | `2001:15273` | — | `/pks` | **panel** form (bukan modal) | SS |
| 76 | Panel Komentar — dropdown Jenis ketidaksesuaian | `2001:15534` | — | (state) | panel + dropdown | SS |
| 77 | Panel Komentar — dropdown Naskah PKS | `2001:15804` | — | (state) | panel + dropdown | SS |
| 77a | Daftar PKS + dropdown **Notification** terbuka (frame baru, tidak ada di metadata 11:04) | *(node ID belum diketahui, K-19)* | — | (state) | dropdown notifikasi | PNG di `docs/modul-b/figma/_export/User PKS Daftar Dekan_x-1.png` |

### 2.6 User — IA

| # | Halaman / State | Light | Dark | Route usulan | State | Verif. |
|---|---|---|---|---|---|---|
| 78 | Daftar IA — Dekan FITE | `2001:18218` | — | `/ia` | chip status, tabel | SS |
| 79 | Menu aksi — dalam cakupan | `2001:18389` | — | (state) | dropdown | SS |
| 80 | Menu aksi — luar cakupan | `2001:18578` | — | (state) | dropdown | SS |
| 81 | Drawer Lihat — dalam cakupan | `2001:18777` | — | (state) | drawer | SS |
| 82 | Drawer Lihat — luar cakupan | `2001:19030` | — | (state) | drawer | SS |
| 83 | Panel filter — Dekan | `2001:19228` | — | (state) | panel filter | SS |
| 84 | Akreditator — hanya lihat | `2001:19434` | — | (state per peran) | banner, dropdown | SS |
| 85 | Rektor — filter semua fakultas | `2001:19621` | — | (state per peran) | panel filter | SS |
| 86 | Dekan — filter terkunci (alternatif) | `2001:19827` | — | (state per peran) | filter terkunci | SS |

**Ringkasan state yang ada di Figma:** dropdown menu aksi (9 varian), panel filter (9), chip filter aktif (3), dropdown Fakultas/Prodi (3), dropdown relasi naskah (3, termasuk 1 empty state), toast sukses atau draf (9 + 2 impor), stepper impor dengan tab Semua/Valid/Anomali, modal konfirmasi impor (3), drawer Lihat (6), panel Komentar Ketidaksesuaian beserta 2 dropdown, dropdown Notification (1, frame baru), banner akses Akreditator, dan filter terkunci. **Tidak ada** state loading, error jaringan, empty state daftar (0 naskah), maupun error unggah (jenis atau ukuran file salah).

### Rincian konten per halaman (hanya yang terlihat di Figma)
- **Kerangka layar (semua frame):** sidebar navy 260px berisi logo Del dan nama "Kerja Sama Data & Analytics System". Grup menu: Umum (Beranda), Naskah Kerjasama (MoU, PKS, IA), Analisis (Analisis, SPMI & AMI), "Struktur Organiasi & Dokumen" (Struktur Organisasi & Dokumen), dan tombol LOGOUT merah. Header kanan berisi ikon hamburger, lonceng, nama dan peran ("Admin / Admin Kerja Sama", "Dekan FITE / Fakultas Informatika dan Teknik Elektro", "Rektor / Semua fakultas", "Akreditator / Akses s.d. 20 Januari 2027"), serta avatar inisial (AD, DK, RK, AK).
- **Daftar naskah (Admin):** judul "Memorandum of Understanding (MoU)" / "Perjanjian Kerja Sama (PKS)" / "Implementation Arrangement (IA)" dengan subjudul "Daftar semua naskah … Data contoh dari Data Kerja Sama AMI TA 25/26 (rev IV)". Di bawahnya: search "Cari nomor, judul, atau mitra …", tombol filter, tombol "Ekspor Excel", "Impor Excel", dan "+ Catat …". Chip status: Semua, Aktif, Akan berakhir, Nonaktif, Draft (beserta jumlah). Panel "Daftar …" berisi teks "Menampilkan N …". Kolom tabel: ID, Jenis (pill), Judul & mitra, Turunan (MoU: "1 PKS"/"Belum ada") atau Induk (PKS/IA: "MoU Doc-15"/"Belum ditautkan"), Berlaku ("s.d. …" dan "mulai …"/"sisa 8 hari"), Status (badge), dan Aksi (⋮).
- **Menu aksi (Admin):** isinya bergantung pada status baris.
  - Draft: Lihat detail; Lanjutkan draf ("Semua kolom boleh diubah"); Hapus ("Hapus permanen, belum punya turunan").
  - Aktif/Akan berakhir: Lihat detail; Edit (koreksi data) ("Salah ketik mitra, penandatangan, Fakultas/Prodi"); Adendum ("Ubah isi atau tanggal naskah"); Perpanjang ("Buat naskah baru, tersambung ke riwayat", hanya di MoU Akan berakhir); Hapus nonaktif ("Tidak bisa: naskah masih berlaku").
  - Nonaktif: Lihat detail ("Hanya lihat, tidak bisa diedit"); Perpanjang; Hapus nonaktif ("Tidak bisa: riwayat kerja sama yang sudah berakhir tetap disimpan").
- **Panel filter (Admin):**
  - Bagian umum: Status ("2 dipilih": Aktif, Akan berakhir ≤ 30 hari, Nonaktif, Draft), Masa berlaku (Tahun mulai – Tahun berakhir, "Menampilkan … yang berlaku di rentang tahun ini"), Fakultas (FV, FITE, FTI, FB; "… tingkat institusi ikut tampil"), Program Studi ("Pilih program studi (opsional)", "Daftar prodi menyesuaikan fakultas yang dipilih"), Bidang mitra, Asal mitra, serta tombol Reset filter, Batal, dan Terapkan (n).
  - Bagian khusus per jenis: MoU punya "Turunan dokumen" (Sudah diteruskan ke PKS / ke IA / Belum punya turunan). PKS punya "Relasi dokumen" (Memiliki MoU / Tanpa MoU / Sudah diteruskan ke IA / Belum punya IA). IA punya "Induk dokumen" (Induk PKS / Induk MoU langsung / Belum ditautkan).
- **Hasil filter:** baris "Filter aktif:" berisi chip "Status: Aktif, Akan berakhir ✕" dan "Fakultas: FITE ✕", link "Hapus semua filter", badge jumlah filter di tombol, dan teks "Menampilkan 4 dari 8 MoU".
- **Detail (Admin):** breadcrumb "MoU / Doc-53", judul, tombol "Edit (koreksi)" dan "Adendum", baris meta (ID · nomor · mitra), serta badge status. Isinya terdiri dari kartu-kartu berikut:
  - Informasi MoU ("12 kolom, sama dengan template impor"): Nomor dokumen ("Dari kolom No.Kerjasama"), Tanggal mulai, Berlaku s.d. (durasi "5 tahun"), Judul.
  - Mitra (Nama, Asal, Bidang), Cakupan (Fakultas/Prodi, Tri Dharma, Kerjasama magang), Penandatangan (IT Del dan mitra, "Belum ada di Excel AMI").
  - Berkas (PDF naskah dan ukurannya).
  - Kelengkapan (90%, beserta checklist).
  - Relasi naskah (daftar PKS/IA dan "Lihat pohon relasi lengkap →").
  - Riwayat (linimasa aksi, contoh "Diimpor dari Excel AMI TA 25/26 (baris 53)", "PKS Doc-55 ditautkan", lengkap dengan pelaku dan waktu).
  - Varian per jenis: PKS punya callout "Relasi ditautkan dari nama mitra yang sama" + "Lihat MoU". IA punya callout kuning "IA ini langsung di bawah MoU (tidak ada PKS)… Perlu keputusan tim" + "Tautkan PKS".
- **Catat / Lanjutkan Draf (Admin):** breadcrumb dan judul. Kolom kiri "Data …": Jenis Dokumen (otomatis sesuai menu), Nama Mitra, Asal mitra, Bidang mitra, Judul Dokumen, Nomor Dokumen ("Nomor asli di naskah. Berbeda dengan ID sistem"), Tanggal mulai, Berlaku s.d., Fakultas/Prodi (dropdown bercabang dengan pencarian, opsi "Tingkat institusi (semua fakultas)", centang fakultas memilih semua prodinya, "9 prodi sesuai Data Kerja Sama AMI TA 25/26"), Tri Dharma (Pendidikan/Penelitian/Pengabdian, "Boleh lebih dari satu"), Kerjasama magang (Ya/Tidak, "Dipakai untuk indikator AMI"), Penandatangan IT Del dan Mitra, serta Relasi Naskah:
  - MoU: centang "Diteruskan dengan PKS/IA" atau pilih PKS turunan.
  - PKS: "Memiliki MoU" (pilih satu MoU induk; "MoU yang masih Draft belum bisa dipilih") dan IA.
  - IA: PKS induk; empty state "Tidak ada PKS dengan mitra ini. Catat PKS dulu, atau biarkan kosong bila tim memutuskan IA boleh tanpa PKS".

  Kolom kanan: "Berkas …" berisi Berkas PDF* (dropzone "Tarik PDF ke sini", "Format PDF · maks. 25 MB", file terunggah dengan ✓/✕) dan Berkas Excel opsional ("Format .xlsx · maks. 10 MB"), lalu kartu Kelengkapan (persen beserta checklist "✓ Data wajib terisi", "• Penandatangan belum diisi", "• Berkas PDF belum diunggah"). Footer: "Hapus draf" (khusus draf), Batal, Simpan sebagai draf, Simpan. Tombol Simpan nonaktif sampai kolom wajib terisi dan PDF terunggah. Draf menampilkan "belum disimpan. Terakhir disimpan sebagai draf oleh Admin …" dan error kolom ("Tanggal mulai kosong (wajib)", "Kolom wajib. Kosong di Excel.").
- **Toast setelah simpan:** "MoU berhasil disimpan · Doc-75 … sudah masuk ke Daftar MoU" dengan link "Lihat detail". Varian draf: "Disimpan sebagai draf … belum diajukan. Draf hanya terlihat oleh Admin sampai disimpan" dengan link "Lanjutkan mengisi". Varian dari draf: "… tidak lagi Draft dan sekarang berstatus Aktif". Baris terkait diberi label "Baru" dan disorot.
- **Impor Excel (Admin, 3 langkah):**
  1. Unggah template. Kartu Template ("template_mou.xlsx", "Sheet Data + sheet Petunjuk", tombol Unduh) dan daftar kolom beserta label Wajib/Opsional dan tipe (tanggal, pilihan, kode, dropdown): **12 kolom MoU, 13 kolom PKS/IA**. Dropzone "Format .xlsx · maks. 10 MB · hanya data MoU", catatan "Semua baris di file ini akan dicatat sebagai MoU", lalu tombol Batal dan Lanjut ke Preview.
  2. Preview & Validasi. Ringkasan (File, Jumlah baris, Valid, Anomali, Jenis), tab Semua/Valid/Anomali, dan tabel baris (Baris, Judul & mitra, Nomor dokumen, Berlaku, Fakultas/Prodi, Bidang · Asal atau Induk, Cek). Baris anomali bisa dibuka lewat "Detail ▾" dan memuat pesan seperti "Nomor "_094" sama dengan baris 76 dan Doc-77 (calon duplikat nomor)", "Nomor dokumen hanya "_"", "Berlaku s.d. berupa teks "TA Genap 25/26"", "Judul dokumen kosong (kolom wajib)", "ID naskah induk kosong (wajib untuk IA)", "Induk DOC-6 (PKS Privy) masih Draft", "Mitra IAKN Tarutung punya 2 baris dengan judul sama", serta saran "Perbaiki di Excel lalu Ganti file, atau impor sebagai Draft "Belum lengkap"".
  3. Konfirmasi (modal). "Impor semua (N baris)" atau "Impor yang valid saja", "Status awal: Draft", "Berkas PDF: Belum ada, diunggah per naskah", "Impor bisa dibatalkan lewat Rollback di Riwayat impor", tombol "Ya, impor N baris".

  Setelah berhasil: toast "7 MoU berhasil diimpor … Semua masuk sebagai Draft sampai PDF diunggah" dengan link "Lihat riwayat impor · Rollback". Baris hasil impor diberi label "Baru", "Perlu PDF", dan "Belum lengkap".
- **Daftar naskah (User):** subjudul "Daftar naskah … yang sudah disimpan (Draft tidak ditampilkan)". Di bawah search ada tombol **"Ekspor Excel" bergaya utama (navy)** untuk semua peran User (Dekan, Rektor, Akreditator); tombol Impor dan Catat tidak ada. Chip: Semua, Aktif, Akan berakhir (≤ 30 hari), Nonaktif. Kolom "Judul, mitra & nomor dokumen" menampilkan nomor dokumen di bawah mitra. Menu aksi: Lihat ("Detail dan pratinjau PDF"), Lihat pohon relasi ("MoU → PKS → IA"), dan Unduh PDF. Di luar cakupan, Unduh nonaktif dengan alasan "Hanya bisa diunduh oleh Fakultas FB. Anda tetap bisa melihat naskah ini".
- **Drawer Lihat (User):** drawer kanan dengan overlay gelap, berisi judul (ID · judul), meta (jenis · mitra · nomor), pratinjau PDF (nama file, navigasi halaman "‹ 1 / 5 ›", zoom 100%, kutipan isi naskah), "DATA NASKAH · 12 KOLOM", relasi ("RELASI · 1 IA"), dan footer Tutup + Unduh. Varian luar cakupan menampilkan catatan "Unduh hanya untuk Fakultas FV dan Rektor…".
- **Varian peran (User):**
  - Rektor: filter Fakultas "pilih satu atau lebih", ditambah filter Bidang dan Asal mitra.
  - Dekan: filter Fakultas sendiri. Varian "alternatif" menguncinya: "terkunci", "Terkunci sesuai cakupan Anda (Dekan FITE)", "Menampilkan 5 MoU · Fakultas FITE".
  - Akreditator: banner "Akses Akreditator berlaku 20 November 2026 – 20 Januari 2027 (tersisa 51 hari)… Naskah tidak dapat diunduh". Menu aksi tanpa Unduh.
- **Panel Komentar Ketidaksesuaian (User PKS, Dekan):** kartu di **bawah tabel Daftar PKS**, bukan modal.
  - Kepala panel: ikon, judul "Komentar Ketidaksesuaian", deskripsi "Laporkan bagian naskah PKS yang tidak sesuai. Laporan diteruskan ke Admin untuk ditanggapi.", dan catatan kanan "ⓘ Admin akan menerima notifikasi laporan ini".
  - Field Naskah PKS: dropdown dengan ID, judul, dan mitra. Isinya Doc-07 Program magang bersertifikat (PT Telkom Indonesia), Doc-14 Riset energi terbarukan (PLN Persero), Doc-12 Pelatihan cloud (Amazon Web Services), Doc-05 Penguatan riset bioteknologi (PT Telkom Indonesia), dan Doc-17 Pengabdian Danau Toba (Pemkab Toba). Item terpilih diberi ✓.
  - Field Jenis ketidaksesuaian: Data tidak sesuai, Masa berlaku keliru, Nama mitra / pihak keliru, Pasal / isi klausul tidak sesuai, Dokumen tidak lengkap, Lainnya.
  - Field Komentar ("Jelaskan ketidaksesuaian yang Anda temukan..."), serta tombol Batal dan **Kirim komentar**.
  - Field "Bagian naskah terkait" yang ada di metadata 11:04 **sudah tidak ada** di PNG.
  - Panel hanya muncul di frame `2001:15273`/`15534`/`15804`, tidak di `2001:15058` (lihat K-13).
- **Notification (User, frame baru):** dropdown dari ikon lonceng di daftar PKS Dekan. Item berisi avatar inisial "A", judul "Admin menanggapi komentar ketidaksesuaian Anda pada MoU Riset energi terbarukan", kutipan tanggapan ("Terima kasih atas laporannya. Nama mitra sudah diperbaiki menjadi PLN Persero sesuai naskah asli." / "… Masa berlaku sudah diperbaiki menjadi 2024–2027."), waktu ("Baru saja", "1 hari yang lalu"), dan ikon centang status baca (outline vs hijau).

---

## 3. Inkonsistensi Desain yang Ditemukan

Untuk setiap inkonsistensi, ikuti default di kolom kanan kecuali user menentukan lain. Default dipilih yang paling setia pada Figma.

| ID | Temuan | Keputusan default |
|---|---|---|
| I-1 | Susunan layer tidak rapi. Konten `2001:6` berada di frame terpisah `2001:44`. Di 19 frame, sidebar berupa grup lepas di atas frame (mis. `2001:20050`/`2001:20051` di atas `2001:5681`). Popover `2001:1098` dan panel filter `2001:1573` juga lepas dari frame-nya. | Gabungkan secara visual berdasarkan koordinat. Satu frame = node frame ditambah node lepas yang menumpuk di atasnya (cocokkan koordinat di `docs/modul-b/figma/metadata.xml`). Akibatnya, 19 PNG ekspor tidak memuat sidebar; acuan sidebar ada di `2001-6.png`. |
| I-2 | Nama frame tidak sesuai isi: `2001:4244` bernama "PKS Impor Berhasil" padahal isinya MoU, `2001:5400` bernama "MoU Aksi Nonaktif" padahal isinya PKS, empat frame bernama "User PKS Daftar Dekan" (`15058`, `15273`, `15534`, `15804`) padahal isinya berbeda, dua frame bernama "MoU Lanjutkan Draf" (`2229`, `2419`), dan ada typo nama ("Dilter", "Al ternatif", "Lanjutan Draf"). | Ikuti **isi** frame, bukan namanya. Inventaris Bagian 2 sudah memakai nama berdasarkan isi. |
| I-3 | Lebar frame menyimpang: `2001:1653` 1456, `2001:4838` 1451, `2001:6336` 1429, `2001:19434` 1423. | Anggap 1440px. |
| I-4 | Sidebar Modul B 260px dengan grup Umum/Naskah Kerjasama/Analisis/Struktur. Modul A (`config/navigation.js`) memakai sidebar 307px dan admin punya grup "Admin" (Hak Akses, Riwayat). Header Modul B (hamburger, lonceng, nama + peran, avatar) mirip header Modul A, tetapi teksnya berbeda. | Area konten mengikuti Figma Modul B. Sidebar dan header **memakai `AppLayout` bersama** yang sudah ada, karena aplikasi hanya punya satu kerangka. Konfirmasi di K-6. |
| I-5 | Typo label grup sidebar "Struktur Organiasi & Dokumen" (sama dengan I-3 Modul A). | Perbaiki menjadi "Organisasi". |
| I-6 | Persen kelengkapan tidak cocok dengan isinya: Detail menampilkan "90%" bersama "10 dari 12 kolom terisi" (10/12 = 83%). Hasil requirement menyebut rumus "kolom inti terisi ÷ 10". | Tampilkan persen dari mock apa adanya, tanpa menghitung sendiri. Rumus masuk K-11. |
| I-7 | Di dropdown PKS turunan (`2001:2419`), opsi berstatus "Aktif" memakai warna merah (`#A8322B` di atas `#FBE4E2`), padahal badge "Aktif" di tempat lain hijau. | Pakai badge Aktif hijau. |
| I-8 | Overlay modal/drawer tidak seragam: penuh 1440px (`#141C32` 45%) di sebagian frame, tetapi hanya 987/986/419px di `16560`, `16858`, `19030`. Overlay panel filter memakai warna lain (`#1E1E1E` 6%). | Overlay modal/drawer selalu menutup seluruh viewport. Overlay filter dipertahankan sesuai Figma. |
| I-9 | Ada anotasi perancang yang ikut tampil di frame: label 200px "ADMIN MOU" dan seterusnya, kode layar abu-abu ("P-06a · PKS · Filter terbuka", "P-10d …", "I-06b …", "UI-01 …", "UP-09 …"), coretan "Berkas Excel: tidak ada · Usulan dihapus" di Detail, dan sejumlah label "BARU". | Kode layar, label seksi, dan coretan "Usulan dihapus" **tidak dirender**. Label "BARU" masuk K-14. |
| I-10 | Jumlah pada chip status tidak konsisten antar-frame. Contoh: setelah impor MoU, "Aktif" turun dari 5 ke 3 dan "Nonaktif" dari 1 ke 0, padahal impor hanya menambah Draft. | Jumlah chip dihitung dari data mock, bukan disalin dari Figma. |
| I-11 | Label status berbeda antar-peran dan antar-elemen: "Akan berakhir" (Admin) vs "Akan berakhir (≤ 30 hari)" (User), lalu badge "Draft" vs teks aksi "Simpan sebagai draf"/"Lanjutkan draf" (dan "Draf" di requirement). | Ikuti teks persis per elemen dan per peran. |
| I-12 | Typo pada data contoh: "PT Helber Elekronika Indonesia", "Huria Kristen Batas Protestan (HKBP)", "trasnf…". | Mock mengikuti teks Figma. Laporkan sebagai kemungkinan typo data. |
| I-13 | Panel Komentar Ketidaksesuaian memakai gaya lain: Plus Jakarta Sans, navy `#12284F`, latar fieldset `#FFFDF9`, border `#E8E2D4`/`#D9D3C4`. Layar Modul B lain memakai Inter dan `#1C2A4F`. | Ikuti Figma per elemen, tetapi warnanya dipetakan ke token terdekat (Bagian 5, K-7). |
| I-14 | Daftar prodi berbeda antar-modul. Modul B memakai 9 prodi ("sesuai Data Kerja Sama AMI TA 25/26"): FV (D3 TK, D3 TI, D4 TRPL), FITE (S1 Informatika, S1 SI, S1 TE), FTI (S1 MR, S1 Teknik Metalurgi), FB (S1 Teknik Bioproses). Mock Modul A `mocks/role-tree.js` berisi 10 prodi dan memasukkan Bioteknologi. | Modul B memakai 9 prodi sesuai Figma B, disimpan di mock Modul B sendiri. Selisihnya dilaporkan (K-15). |
| I-15 | Aksi tanpa frame tujuan: Ekspor Excel (Admin dan User), Edit (koreksi), Adendum, Perpanjang, Lihat pohon relasi, Lihat riwayat impor, Rollback, Tautkan PKS, Lihat MoU, dan Ganti file. Panel lonceng hanya ada di frame notifikasi baru (77a); untuk Admin tidak ada. | Tombol tetap tampil. Aksi tanpa frame cukup memunculkan toast "belum didesain". Lonceng memakai `NotificationBell` Modul A; isi notifikasi User mengikuti frame 77a. Daftar ini masuk K-18. |
| I-16 | Tidak ada frame "PKS Impor Berhasil" untuk PKS. Frame yang bernama demikian berisi MoU. | Pakai pola toast dari MoU/IA dengan teks PKS. |
| I-17 | Sidebar frame User sama dengan Admin (tidak ada perbedaan menu). | Pakai konfigurasi `user` yang sudah ada di `config/navigation.js`. |
| I-18 | Figma berubah setelah snapshot metadata dan `.fig` (2 Des 11:04). PNG ekspor (±20:13) berbeda dari metadata: tombol Ekspor Excel di daftar User, Komentar berupa panel (bukan modal), field "Bagian naskah terkait" hilang, opsi "Lainnya" dan Doc-17 bertambah, tombol "Kirim komentar", dan frame notifikasi baru. Perubahan lain yang belum terdeteksi mungkin ada. | **PNG adalah acuan utama.** Teks, warna, dan ukuran dari metadata/`.fig` (Bagian 2 dan 5) dipakai hanya jika PNG tidak bertentangan. Cek ulang tiap halaman terhadap PNG saat implementasi. |
| I-19 | Gaya tombol "Ekspor Excel" berbeda: Admin memakai tombol sekunder (putih, border), User memakai tombol utama (navy). | Ikuti Figma per peran. |
| I-20 | Data contoh di panel Komentar tidak cocok dengan data lain. Opsi Naskah PKS (Doc-07, Doc-14, Doc-12, Doc-05, Doc-17) tidak ada di tabel daftar PKS yang sama (Doc-16, Doc-54, Doc-81, …). Notifikasi tanggapan menyebut "MoU Riset energi terbarukan", padahal Doc-14 "Riset energi terbarukan" adalah opsi Naskah **PKS**. | Opsi dropdown diambil dari mock daftar PKS yang sama agar konsisten. Teks Figma dianggap data contoh. Label jenis di notifikasi mengikuti jenis naskah yang dilaporkan. |
| I-21 | Dropdown Fakultas/Prodi (`2001-2002.png`, ekspor terbaru) menampilkan **10 prodi** (FB: S1 Teknik Bioproses dan S1 Bioteknologi), tetapi teks bantuannya masih "9 prodi …" dan penghitung FB "0/1". Metadata 11:04 hanya punya 9 prodi. | Ikuti PNG (I-18): 10 prodi. Teks bantuan menghitung jumlah dari data. |
| I-22 | Daftar MoU User (`2001:12615` dan semua varian User) hanya berisi 6 MoU: Doc-77 (Aktif, terlihat di Daftar Admin) tidak ada, padahal subjudulnya hanya menyebut Draft yang disembunyikan. Hal yang sama terjadi di PKS User (`2001:15058`: 6 PKS, Doc-72 tidak ada). | Tampilkan semua naskah non-Draft (MoU 7, PKS 7), agar data User dan Admin konsisten. |
| I-23 | Data yang sama berbeda antar-frame: ukuran PDF Doc-53 "1,8 MB" (drawer User) vs "2,4 MB" (Detail Admin); judul PKS Doc-55 "Program rekrutmen" (drawer) vs "Pelaksanaan program rekrutmen dalam rangka pengembangan…" (Detail). | Satu sumber data mock untuk kedua halaman (nilai Detail Admin). |
| I-24 | Tombol kembali "‹" di kiri judul tidak konsisten: Figma terbaru (screenshot user 3 Des 2026, frame 2001:275) menampilkannya di Daftar MoU, tetapi PNG ekspor 2 Des tidak memuatnya di frame Daftar mana pun; Detail, Catat, Lanjutkan Draf, dan Impor sudah punya. | **Diputuskan user (3 Des 2026): semua halaman naskah punya "‹"** dengan bentuk sama (`components/naskah/BackLink.jsx`). Daftar Admin → `/admin/dashboard`, Daftar User → `/dashboard`, Detail/Catat/Lanjutkan Draf/Impor → Daftar jenisnya. |

---

## 4. Keputusan yang Perlu Dikonfirmasi User

Selama belum ada jawaban, pekerjaan memakai **default** di bawah. Default dicatat di laporan akhir agar mudah direvisi. **Aturan bisnis hanya diambil dari hasil requirement dan keputusan tim.** Perilaku yang terlihat di Figma tetapi tidak tercantum di sana ditandai "belum diketahui".

| ID | Pertanyaan | Default sementara |
|---|---|---|
| K-1 | **Cakupan halaman naskah untuk Fase 1 Modul B.** Figma Modul B berisi 86 frame naskah MoU/PKS/IA (Admin dan User), sedangkan hasil requirement Modul B berfokus pada unggah massal, antrean validasi, audit log, impor, Draf/kelengkapan, ekstraksi, kegiatan/bukti, dan riwayat. Requirement juga menyebut daftar naskah sebagai bagian Modul A ("PB-004 (Modul A)", "dipakai Modul A (daftar naskah)"). | ✅ **Diputuskan user (2 Des 2026): disetujui.** Fase 1 Modul B mengimplementasikan halaman naskah MoU/PKS/IA (Admin: daftar, detail, catat, lanjutkan draf, filter, impor Excel; User: daftar, drawer Lihat, filter per peran) di route `/admin/{mou,pks,ia}` dan `/{mou,pks,ia}`, menggantikan placeholder Modul A di route yang sama. Alasannya, hanya layar inilah yang punya desain, dan layar impor/Draf/kelengkapan menjawab PB-004–PB-007. Pembagian dengan Modul A perlu dikonfirmasi tim (lihat juga K-6). Pemetaan requirement → Figma ada di tabel di bawah. |
| K-2 | Tidak ada frame dark. Apakah Modul B wajib mendukung dark mode? | Implementasi **light saja** sesuai Figma. Komponen tetap memakai utilitas token agar dark mode tidak rusak, tetapi tampilan dark **tidak diverifikasi** dan tidak menjadi kriteria selesai. |
| K-3 | Layar requirement yang **tidak ada di Figma**: antrean validasi (PB-001), unggah massal (PB-002), halaman audit log/riwayat perubahan (PB-003, PB-009), ekstraksi dan tinjau usulan (PB-010), kegiatan (PB-008), bukti pelaksanaan (PB-011). Rencana rilis menyebut mockup layar-layar ini sebagai luaran Sprint 3. | **Tidak dibuat** di Fase 1. Tidak ada placeholder berisi desain karangan. Minta perancang menambahkan frame-nya. |
| K-4 | **Model status.** Figma memakai Aktif / Akan berakhir (≤ 30 hari) / Nonaktif / Draft, dengan label tambahan "Belum lengkap", "Perlu PDF", dan "Baru". Requirement (PB-001) memakai status validasi Draf / Perlu ditinjau / Tervalidasi / Ditolak. Di Figma, "Simpan" langsung membuat naskah berstatus Aktif tanpa validasi. | UI mengikuti status Figma. Status validasi requirement **belum diketahui** bentuk tampilannya. Field `validationStatus` disiapkan di mock (6.2) tanpa ditampilkan. |
| K-5 | **Peran.** Figma menampilkan Admin ("Admin Kerja Sama"), Dekan, Rektor, dan Akreditator (akses berbatas waktu). Requirement menyebut Admin (Kepala Biro, Staf Biro, WR3), Kaprodi, Dekan, Tim SDI, dan Dosen. Rektor dan Akreditator tidak ada di requirement, sedangkan Kaprodi, Tim SDI, dan Dosen tidak ada di Figma. | Implementasikan 4 tampilan peran yang ada di Figma sebagai varian mock session. Hak akses Kaprodi, Tim SDI, dan Dosen **belum diketahui**. |
| K-6 | **Kerangka bersama.** Sidebar dan header Modul B berbeda dari Modul A (I-4), dan route naskah saat ini milik placeholder Modul A. Siapa pemilik `config/navigation.js` dan route `/admin/mou` dst.? | Pakai `AppLayout`/`Sidebar`/`Header` Modul A tanpa diubah. Modul B hanya mengisi halaman konten di route yang sudah ada. |
| K-7 | **Palet berbeda dengan Modul A.** Konten Modul B memakai Inter dan palet netral (Bagian 5). Hampir semua warna konten tidak ada di token `docs/DESIGN.md`. Pilihannya: (a) tim menambah token Modul B, atau (b) warna Modul B dipetakan ke token Modul A yang terdekat. Risikonya, tampilan Modul B akan berbeda dari Figma B kalau dipetakan, atau berbeda dari Modul A kalau token ditambah. | ✅ **Diputuskan (2 Des 2026, user menyerahkan pilihan; rekomendasi diterapkan): opsi (b), pemetaan ke token terdekat.**<br>• `resources/css/app.css` dan `docs/DESIGN.md` (milik bersama) **tidak diubah**.<br>• Warna Modul B memakai token terdekat (kolom kanan Bagian 5.1). Font konten memakai `font-inter` sesuai Figma B.<br>• Peran yang tidak punya padanan token (badge Nonaktif/Draft, sorot baris, overlay, tombol nonaktif, banner Akreditator, panel Komentar) memakai variabel `--modul-b-*` di file terpisah `resources/css/modul-b.css`. File ini hanya di-*import* oleh halaman Modul B dan dipakai lewat sintaks Tailwind v4 `bg-(--modul-b-…)`, tanpa hex di komponen.<br>• Selisih visual terhadap Figma B dicatat di laporan. |
| K-8 | **Siapa yang menyesuaikan mock saat PDM final?** Mock di 6.2 adalah usulan yang diturunkan dari Figma dan hasil requirement. | Penanggung jawab **belum ditentukan**, usulan: kelompok B (frontend). Aturannya: perubahan **hanya di folder `resources/js/mocks/modul-b/`** (bentuk data dan adaptor), tanpa merombak komponen. Komponen hanya membaca props yang sudah didefinisikan di JSDoc mock. |
| K-9 | Penomoran PB tidak konsisten. Rencana rilis memakai PB-007, -008, -014, -015, -028, -030, -033, -038, -039, -042, -046, -047, -049, dan -050 (backlog v2), sedangkan tabel item memakai PB-001 s.d. PB-021. Kolom "Bergantung pada" mencampur keduanya (mis. PB-001 bergantung pada "PB-050"). | Dokumen ini merujuk ID tabel item (PB-001 s.d. PB-021). Pemetaan ke backlog v2 **belum diketahui**. |
| K-10 | **Format impor.** Figma memakai template per jenis (.xlsx saja; MoU 12 kolom, PKS/IA 13 kolom). Requirement PB-005 menyebut Excel/CSV atau tabel yang ditempel, dengan pemetaan 29 kolom file Data Kerja Sama. | UI mengikuti Figma (template per jenis, .xlsx). CSV, tempel tabel, dan pemetaan 29 kolom **belum diketahui** desainnya, jadi tidak dibuat. |
| K-11 | **Skor kelengkapan.** Requirement: "kolom inti terisi ÷ 10" dan ambang 40% agar data lama bisa diajukan validasi. Figma: persen tanpa rumus, "N dari 12 kolom", tanpa ambang 40%. | Persen dibaca dari mock (`completeness`), tidak dihitung di komponen. Ambang 40% tidak ditampilkan karena belum ada desainnya. |
| K-12 | **IA tanpa PKS.** Figma sendiri menulis "Perlu keputusan tim: boleh IA tanpa PKS, atau PKS dicatat dulu". | Ikuti Figma: IA boleh disimpan tanpa PKS dan ditandai "Belum ditautkan". Aturan finalnya **belum diketahui**. Diterapkan di form IA (3 Des 2026): "PKS induk" boleh kosong; IA yang langsung di bawah MoU tetap tampil "Induk MoU · tanpa PKS". |
| K-13 | **Komentar Ketidaksesuaian** (User PKS) tidak ada di hasil requirement. Di Figma, komentar ini berupa panel di bawah tabel Daftar PKS Dekan, tetapi hanya muncul di 3 frame (`2001:15273`/`15534`/`15804`) dan tidak di daftar PKS biasa (`2001:15058`). Belum jelas apakah panel selalu tampil, hanya untuk peran tertentu, atau dibuka lewat tombol. Panel ini juga hanya ada untuk PKS. Alurnya bersambung ke notifikasi "Admin menanggapi komentar…" (77a), tetapi layar Admin untuk menanggapi tidak ada. | Panel **selalu tampil di bawah tabel Daftar PKS untuk Dekan**, sesuai frame `2001:15273`. Kirim komentar = simulasi (toast). Untuk MoU, IA, Rektor, dan Akreditator tidak dibuat. Aturan bisnisnya **belum diketahui**. |
| K-14 | Label "BARU" muncul di samping beberapa field (Asal mitra, Bidang mitra, dropdown Fakultas). Ini bagian UI atau anotasi perancang? | Dianggap anotasi dan tidak dirender (I-9). |
| K-15 | Daftar fakultas dan prodi Modul B (9 prodi) berbeda dari mock Modul A (10 prodi). Sumber resminya yang mana? | Modul B memakai 9 prodi Figma B di mock sendiri. |
| K-16 | **Duplikat saat impor.** Requirement PB-006 meminta admin memilih "gabung atau lewati" untuk calon duplikat, termasuk nama mitra yang ditulis berbeda. Figma hanya menyediakan "Impor semua" / "Impor yang valid saja" dan menandai "(calon duplikat nomor)". Kegunaan "Berkas Excel (opsional)" di form Catat juga tidak dijelaskan. | UI mengikuti Figma. Opsi gabung/lewati dan pencocokan nama mitra **belum diketahui** desainnya. Field Berkas Excel ditampilkan, unggahannya disimulasikan. |
| K-17 | Dokumen **keputusan tim** Modul B belum ada di repo. | Semua aturan yang hanya terlihat di Figma (tabel di bawah) diperlakukan sebagai perilaku UI simulasi, bukan aturan bisnis final. |
| K-18 | Aksi tanpa frame tujuan (I-15): Ekspor Excel, Edit (koreksi), Adendum, Perpanjang, pohon relasi, riwayat impor, Rollback, dan Unduh PDF. | Toast "belum didesain". Unduh PDF memakai berkas contoh jika ada; kalau tidak ada, toast. |
| K-19 | **Frame notifikasi baru** (77a) belum punya node ID, dan ada 2 frame tanpa PNG (`2001:866`, `2001:2892`; tertimpa saat ekstrak). | Minta node ID frame 77a (klik kanan → *Copy link*), lalu simpan PNG-nya ke `docs/modul-b/figma/screens/<nodeId>.png`. Ekspor ulang `2001:866` dan `2001:2892` satu per satu dengan nama berbeda. Sampai saat itu, `2001:866` mengacu ke `2001:5400` (pola menu Nonaktif yang sama, versi PKS) dan `2001:2892` ke `2001:7377` (toast draf, versi PKS). |

### Pemetaan hasil requirement → Figma (bahan K-1 dan K-3)
| Item | Ringkas | Ada di Figma? |
|---|---|---|
| PB-001 | Antrean validasi (Draf/Perlu ditinjau/Tervalidasi/Ditolak) | **Tidak** |
| PB-002 | Unggah massal berkas naskah | **Tidak** (hanya unggah 1 PDF per naskah di form Catat) |
| PB-003 | Audit log otomatis | Sebagian: panel "Riwayat" per naskah di Detail. Halaman log tidak ada |
| PB-004 | Draf + skor kelengkapan (≥ 40%) | Sebagian: Draf dan persen kelengkapan ada; ambang 40% tidak ada (K-11) |
| PB-005 | Impor Excel/CSV/tempel, 29 kolom | Sebagian: impor .xlsx per jenis 12/13 kolom (K-10) |
| PB-006 | Peringatan duplikat, gabung/lewati | Sebagian: anomali "calon duplikat nomor"; gabung/lewati tidak ada (K-16) |
| PB-007 | Daftar masalah data saat impor | **Ya**: tab Anomali dan pesan per baris |
| PB-008 | Catat kegiatan dari detail naskah | **Tidak** |
| PB-009 | Halaman riwayat perubahan dengan filter | **Tidak** (Modul A punya halaman Riwayat) |
| PB-010 | Usulan isi dari PDF/DOCX | **Tidak** |
| PB-011 | Unggah bukti pelaksanaan | **Tidak** |
| PB-012 | Tampilan mirip CIS, warna dan logo IT Del | Ya: sidebar dan logo Del |
| PB-015 | Data sesuai hak akses (Dekan: fakultasnya) | **Ya**: dalam/luar cakupan, filter terkunci |

### Perilaku yang terlihat di Figma tetapi tidak tercantum di hasil requirement (aturan bisnis: belum diketahui)
Semuanya diimplementasikan sebagai **simulasi UI sesuai Figma** dan tidak dianggap aturan final:
- Hapus hanya untuk Draft yang belum punya turunan; naskah berlaku dan naskah berakhir tidak bisa dihapus.
- Aksi Edit (koreksi), Adendum, dan Perpanjang tersedia menurut status.
- "Akan berakhir" berarti ≤ 30 hari sebelum Berlaku s.d.
- Draft hanya terlihat oleh Admin.
- Simpan mensyaratkan kolom wajib terisi dan PDF terunggah; PDF maks. 25 MB, Excel maks. 10 MB.
- Hasil impor selalu berstatus Draft, dan impor bisa di-rollback.
- PKS harus memilih MoU induk yang bukan Draft.
- Unduh PDF hanya untuk fakultas dalam cakupan dan Rektor; Akreditator hanya lihat dalam periode akses.
- Filter Dekan dikunci ke fakultasnya (varian "alternatif").

---

## 5. Design Tokens (Bandingkan dengan `docs/DESIGN.md`)

> Sumber nilai: dekode `FE_MODUL-B_KSDAS.fig` lokal (nilai persis dari *fill*, *stroke*, *effect*, dan teks yang terlihat di 86 frame). Cara mengekstrak ulang: `docs/modul-b/HANDOFF.md` § 4. File `.fig` ini lebih lama dari PNG ekspor (I-18), jadi nilai di bawah perlu dicocokkan dengan PNG saat Langkah 1.
> `docs/DESIGN.md` adalah design system bersama (token terpasang, 27 Nov 2026). Nilai di bawah juga dicatat di `docs/modul-b/DESIGN.md` § 2.2. Tabel di bawah **hanya memuat nilai Figma B yang tidak ada di token**. **Tidak ada token baru yang dibuat**, karena keputusannya ada di K-7.
> Dark mode: tidak ada frame dark (K-2), jadi tidak ada nilai dark yang bisa dibandingkan.

**Sudah ada di token (cukup dipakai ulang):** `surface` `#FFFFFF`, `sidebar` `#122B54`, `bg` `#F3F0E8` (dipakai untuk item sidebar aktif), `danger-strong` `#FF3B3B` (LOGOUT), menu sidebar Plus Jakarta Sans 18 / 17 / Bold 14, serta nilai radius 6, 8, 10, 12, 16, 20, dan `full`.

### 5.1 Warna yang tidak ada di token (light)
| Peran di Figma B | Nilai Figma B | Token Modul A terdekat (bukan nilai yang sama) |
|---|---|---|
| Latar halaman | `#EFEEEA` | `bg` `#F3F0E8` |
| Teks utama (isi, tombol sekunder, nama header) | `#1F2937` | `fg-ink` `#000000` / `menu-fg` `#1E293B` |
| Teks sekunder (subjudul, header tabel, "mulai …") | `#6B7280` | `fg-subtle` `#64748B` |
| Label kecil / caption | `#8A8F98` | `fg-subtle` |
| Placeholder | `#9AA0A6` (`#8A8F9C` di panel Komentar) | `fg-muted` `#4A5568` |
| Navy judul, tombol utama, avatar | `#1C2A4F` | `primary` `#112B55` / `fg` `#122B54` |
| Navy panel Komentar dan `Button/Primary` | `#12284F` | `primary` |
| Teks netral lain | `#333333`, `#222222`, `#444444`, `#555555`, `#3B3F48` | `fg-body` `#334155` |
| Pill jenis (MoU/PKS/IA), label BARU | teks `#2C3E75` / latar `#E3E8F5` | `flow-pill-fg` `#2B55B5` / `flow-pill-bg` `#DCE6FA` |
| Link ("Lihat detail", "Hapus semua filter", "Reset filter") | `#2C4EA8`, `#2F4BB0` | `link` `#2F5FB3` |
| Badge Aktif / Valid | teks `#2F7A47` / latar `#E3F3E8` | `badge-active-fg` `#0F5132` / `-bg` `#E3F4EA` |
| Badge Akan berakhir, "sisa 8 hari" | teks `#B4561B` / latar `#FDE9D6` | `warning` `#B36B00` / `warning-soft` `#FFF6E3` |
| Badge Nonaktif, "Opsional" | teks `#55575E` / latar `#E7E7EA` | — (`badge-inactive` Modul A berwarna merah) |
| Badge Draft | teks `#8A6510` / latar `#FDF1D3` | `warning` |
| Anomali, "Wajib", error | teks `#A8322B` / latar `#FBE4E2`; tanda wajib `*` `#C0392B` | `danger` `#C62828` / `badge-inactive-bg` `#FBE4E4` |
| Aksi Hapus | `#B42318` | `danger-text` `#DC2626` |
| Teks/aksi nonaktif | `#B3B5BA`, `#A9ADB3`, tombol nonaktif `#ECEEF1` + border `#E1E3E6` | — |
| Border kartu/panel | `#E5E4DF` | `border` `#D9D3C7` |
| Border input, search, tombol sekunder | `#D6D5CF` (`#CFC8B8` di `Button/Secondary`, `#D9D3C4` di panel Komentar) | `border-input` `#B9B3A3` |
| Garis antar-baris tabel | `#F0EFEB` | `divider` `#EEE9DF` |
| Border popover, chip, dan lainnya | `#E3E2DC`, `#D9D8D2`, `#DCDBD5`, `#D3D2CC`, `#CFCEC8` | `border-soft` `#E3DED0` |
| Chip status tidak aktif | latar `#F7F6F2`, border `#D9D8D2` | — |
| Sorot baris: baru disimpan | latar `#F3F8F4` + garis kiri 3px `#2F7A47` | — |
| Sorot baris: draf baru | latar `#FDF9EE` + garis kiri 3px `#D9A72A` | — |
| Sorot baris: anomali | latar `#FDF7F6` | — |
| Baris dengan menu terbuka | latar `#F6F5F1` | `surface-muted` `#F1F5F9` |
| Header detail | latar `#F4F6FB` | — |
| Callout peringatan (IA tanpa PKS) | teks `#7A3D10`, latar `#FFF4CC`/`#FFFBE8`, border `#D9B84A` | `warning-soft` |
| Banner Akreditator | teks `#22346B`, latar `#E9EEFB`, border `#C9D4F2` | — |
| Fieldset panel Komentar | latar `#FFFDF9`, border `#E8E2D4` | — |
| Overlay modal/drawer | `#141C32` @ 45% | — (Modal Modul A tanpa backdrop) |
| Overlay panel filter | `#1E1E1E` @ 6% | — |
| Anotasi perancang (tidak dirender) | `#9B9A94` | — |

### 5.2 Tipografi yang tidak ada di token
- **Inter dipakai untuk seluruh konten** (judul, tabel, form, tombol). Di token, Inter hanya untuk form login, diagram, dan bagan. Plus Jakarta Sans hanya dipakai di sidebar dan panel Komentar.
- Ukuran yang tidak ada di skala token:

| Peran | Ukuran / berat |
|---|---|
| Judul halaman | Inter 25 / Bold (token: 32 / Bold) |
| Angka ringkasan impor | Inter 17 / Bold |
| Judul modal konfirmasi, judul drawer | Inter 16 / Bold |
| Judul panel ("Daftar MoU", "Informasi MoU") | Inter 14 / Bold |
| Nama header, nama file | Inter 13 / Bold |
| Judul naskah di tabel | Inter 12.5 / Bold |
| Search, item menu aksi | Inter 12.5 / Regular |
| Tombol, ID "Doc-324" | Inter 12 / Bold |
| Subjudul, isi | Inter 12 / Regular |
| Teks sel, pill turunan | Inter 11.5 / Regular dan Bold |
| Header tabel, chip, meta | Inter 11 / Regular dan Bold |
| Badge status | Inter 10.5 / Bold |
| Keterangan item menu aksi | Inter 10.5 / Regular |
| Pill jenis | Inter 10 / Bold |
| Label PDF/XLSX/BARU, kutipan naskah | Inter 9 / Bold dan Regular |

### 5.3 Radius, shadow, dan layout yang tidak ada di token
- **Radius:** 7px (tombol, search, chip filter; paling sering dipakai: 607×), 9px (toast, modal konfirmasi), 11px (panel filter), 5px, 4.5px, 4px, 3px, 2px (progress dan checkbox). Kartu panel memakai 10px; nilai ini ada di token, tetapi untuk `control`, bukan `card` 22px.
- **Shadow:**

| Dipakai di | Nilai |
|---|---|
| Menu aksi | `0 8 24 #000 @12%` |
| Panel filter | `0 14 34 #000 @14%` / `@16%` |
| Toast | `0 12 30 #000 @14%` |
| Modal | `0 24 60 #000 @30%` |
| Dropdown | `0 6 18 #000 @20%` |
| Kartu | `0 2 8 #000 @8%` |
| Dropdown panel Komentar | `0 8 24 #12294F @14%` |
| Ring fokus | `0 0 0 3 #1C2A4F @12%` |

  Token Modul A hanya punya `shadow-menu` dan `shadow-popover`.
- **Layout:** sidebar 260px (token: 307px di 1440, 264px di bawah 1440); padding konten 36px (token 32px); tinggi tombol 34px dan search 38px (token 41–46px); kartu daftar selebar 1128px di area konten 1200px; avatar 30px.

---

## 6. Rancangan Implementasi

### 6.1 Komponen

#### Dipakai ulang (path dari `docs/DESIGN.md` § 3, semua di `resources/js/`, sudah dicek ada)
| Komponen | Path | Dipakai untuk |
|---|---|---|
| `AppLayout`, `Sidebar`, `Header`, `NotificationBell`, `UserMenu` | `components/layout/*.jsx` | Kerangka semua halaman (K-6, I-4) |
| `Button`, `IconButton` | `components/ui/Button.jsx` | Ekspor/Impor/Catat, Simpan/Batal |
| `Badge` | `components/ui/Badge.jsx` | Status, pill jenis, Wajib/Opsional (tone baru = keputusan K-7) |
| `SearchInput` | `components/ui/SearchInput.jsx` | Search daftar naskah |
| `TextField`, `SelectField` | `components/ui/TextField.jsx`, `components/ui/SelectField.jsx` | Form Catat dan panel Komentar |
| `DropdownMenu` | `components/ui/DropdownMenu.jsx` | Dropdown satu pilihan (MoU induk, Jenis ketidaksesuaian) |
| `RowActionsMenu` | `components/ui/RowActionsMenu.jsx` | Menu ⋮. Perlu dukungan keterangan per item dan item nonaktif |
| `Modal` | `components/ui/Modal.jsx` | Konfirmasi impor (overlay: I-8) |
| `DataTable` | `components/ui/DataTable.jsx` | Tabel daftar naskah dan preview impor |
| `ProgressBar` | `components/ui/ProgressBar.jsx` | Kelengkapan |
| `ToastProvider`, `useToast` | `components/ui/Toast.jsx` | Toast simpan/impor dan aksi tanpa frame |
| `Panel`, `PanelHeader` | `components/dashboard/Panel.jsx` | Kartu Detail/Form (radius Figma B 10px, lihat 5.3) |
| `Icon`, `MaskIcon` | `components/icons/Icon.jsx` | Ikon |
| `PlaceholderPage` | `pages/PlaceholderPage.jsx` | Digantikan oleh halaman naskah (K-1) |
| `lib/format.js` | `lib/format.js` | Tanggal WIB, sisa hari ("sisa 8 hari") |

#### Komponen baru (usulan, di `components/naskah/` kecuali disebut lain)
| Komponen | Dipakai di | Catatan |
|---|---|---|
| `NaskahListPage` | Daftar Admin dan User (MoU/PKS/IA) | Satu komponen yang dikonfigurasi lewat `jenis` dan `role`. Kolom Turunan/Induk dan isi filter mengikuti jenis |
| `StatusChipTabs` | Daftar | Chip Semua/Aktif/Akan berakhir/Nonaktif/Draft dengan jumlah dihitung dari data (I-10) |
| `FilterPanel` | Daftar (9 varian) | Seksi dikonfigurasi per jenis dan peran; mendukung mode terkunci (Dekan alternatif) |
| `ActiveFilterBar` | Hasil filter | Chip filter dengan ✕ dan "Hapus semua filter" |
| `NaskahDetailPage` | Detail Admin | Kartu Informasi/Mitra/Cakupan/Penandatangan/Berkas/Kelengkapan/Relasi/Riwayat, plus callout |
| `NaskahForm` | Catat dan Lanjutkan Draf | Dua kolom: data dan berkas/kelengkapan; footer aksi |
| `FakultasProdiPicker` | Form, filter | Dropdown bercabang multi-pilih dengan pencarian dan opsi "Tingkat institusi" |
| `RelasiNaskahPicker` | Form | Pilih MoU induk / PKS turunan / PKS induk, termasuk empty state |
| `FileDropzone` | Form, impor | Dropzone, file terunggah ✓/✕, batas format dan ukuran |
| `CompletenessCard` | Form, detail | Persen dan checklist (K-11) |
| `ImportStepper`, `ImportTemplateCard`, `ImportPreviewTable`, `ImportConfirmModal` | Impor Excel | 3 langkah dengan tab Semua/Valid/Anomali dan baris yang bisa dibuka |
| `NaskahViewDrawer` | Lihat (User) | Drawer kanan, pratinjau PDF (gambar halaman contoh), data 12 kolom, relasi |
| `AccessBanner` | Akreditator | Banner periode akses |
| `DiscrepancyReportPanel` | Daftar PKS User (Dekan) | Panel Komentar Ketidaksesuaian di bawah tabel, dengan 2 dropdown dan tombol Batal / Kirim komentar (K-13) |
| `RowHighlight` (gaya baris) | Daftar | Sorot baris baru/draf/anomali (Bagian 5.1) |

### 6.2 Mock data — **SEMENTARA**

> ⚠️ **Usulan, belum sesuai PDM.** PDM Modul B belum final. Bentuk data di bawah diturunkan dari Figma dan hasil requirement saja. Semua mock Modul B disimpan **terpisah** di `resources/js/mocks/modul-b/` agar mudah diganti saat PDM final (K-8), tanpa merombak komponen.

Gaya mengikuti mock yang sudah ada: kunci camelCase berbahasa Inggris, tipe didokumentasikan dengan JSDoc `@typedef`, tanggal ISO 8601, dan **tanpa teks turunan** ("sisa 8 hari", "Akan berakhir", dan jumlah chip dihitung di komponen).

| File | Isi (dari Figma) |
|---|---|
| `mocks/modul-b/naskah.js` | Daftar naskah MoU, PKS, dan IA dari tabel Figma (Doc-324, Doc-15, Doc-53, …) |
| `mocks/modul-b/naskah-detail.js` | Riwayat per naskah, isi berkas, dan relasi (Doc-53, Doc-16, Doc-136) |
| `mocks/modul-b/fakultas-prodi.js` | 4 fakultas dan 9 prodi (I-14, K-15) |
| `mocks/modul-b/impor.js` | Template per jenis (12/13 kolom), file contoh, baris preview beserta anomali |
| `mocks/modul-b/peran.js` | Session Admin, Dekan FITE, Rektor, Akreditator (periode akses) |
| `mocks/modul-b/ketidaksesuaian.js` | 6 opsi jenis ketidaksesuaian (termasuk "Lainnya") untuk panel Komentar; opsi naskah diambil dari `naskah.js` (I-20) |
| `mocks/modul-b/notifikasi.js` | Notifikasi tanggapan Admin untuk User (frame 77a), dengan bentuk yang sama dengan `mocks/notifications.js` Modul A |

Bentuk usulan satu naskah:
```js
/**
 * USULAN — belum sesuai PDM (lihat TASK-MODUL-B_KSDAS.md § 6.2, K-8).
 * @typedef {{
 *   id: string,                     // "Doc-53" (ID sistem)
 *   type: 'mou'|'pks'|'ia',
 *   documentNumber: string|null,    // "058/ITDel/MoU/VI/2026"; null = "Nomor belum tercatat"
 *   title: string|null,
 *   partner: { name: string, origin: 'internasional'|'nasional'|'lokal'|null, field: 'pendidikan'|'industri'|'pemerintah'|'lembaga'|'organisasi'|null },
 *   startDate: string|null,         // ISO 8601
 *   endDate: string|null,           // ISO 8601; null bila teks
 *   endDateText: string|null,       // mis. "selesai penelitian" (teks asli Excel)
 *   scope: { institutionLevel: boolean, prodiIds: string[] },
 *   triDharma: Array<'pendidikan'|'penelitian'|'pengabdian'>,
 *   internship: boolean|null,
 *   signatoryItDel: string|null, signatoryPartner: string|null,
 *   pdf: { name: string, sizeBytes: number, uploadedAt: string }|null,
 *   parentId: string|null, childIds: string[],
 *   isDraft: boolean,               // status Aktif/Akan berakhir/Nonaktif dihitung dari endDate (K-4)
 *   validationStatus: null,         // disiapkan untuk PB-001; bentuk belum diketahui (K-4)
 *   completeness: number|null,      // persen dari sumber, tidak dihitung di komponen (K-11)
 *   importSource: { file: string, row: number }|null,
 *   flags: Array<'perlu-pdf'|'belum-lengkap'|'baru'>,
 *   downloadableBy: string[],       // kode fakultas yang boleh unduh (simulasi cakupan)
 * }} Naskah
 */
```

### 6.3 Aset dari Figma
| Aset | Sumber | Catatan |
|---|---|---|
| Logo Del, ikon sidebar | Sudah ada di Modul A (`public/images/ksdas/`, `components/icons/`) | Pakai ulang |
| Ikon naskah, filter, ⋮, unggah, PDF/XLSX | Layer vector/IMAGE di frame (680 paint IMAGE di file) | Pakai `Icon` jika bentuknya identik; sisanya diekspor nanti. `download_assets` belum dipanggil (kuota) |
| Pratinjau halaman PDF di drawer | Teks naskah contoh di frame (kutipan "Pasal 1 · Maksud dan Tujuan") | Dirender sebagai teks/HTML contoh, bukan PDF asli |

### 6.4 Penyesuaian ukuran (scope Fase 1)
Mengikuti aturan TASK Modul A dan `docs/DESIGN.md` § 2.5: rentang 1280–2560px, frame 1440 sebagai acuan, `min-width: 1280px` di app shell. Ketentuan khusus Modul B:
- Tabel daftar: kolom "Judul & mitra" fleksibel dan dipotong `truncate` + tooltip (Figma sudah memakai "…"); kolom ID, Jenis, Status, dan Aksi berlebar tetap.
- Form Catat: dua kolom (data ±744px, berkas ±330px) tetap di 1280px; kolom berkas tidak boleh terpotong.
- Drawer Lihat: lebar mengikuti Figma; overlay menutup seluruh viewport (I-8).
- Tabel preview impor: baris yang dibuka tidak boleh membuat scroll horizontal di level halaman.

---

## 7. Tahapan Pengerjaan

Kerjakan langkah secara berurutan. Centang `[x]` hanya jika DoD langkah tersebut terpenuhi.

### Langkah 0 — Audit Template
- [ ] Baca ulang `package.json`, `vite.config.js`, `resources/js/bridge/`, `config/navigation.js`, `routes/web.php`, dan `PreviewController` (pola mount dari Modul A, `docs/DESIGN.md` § 4).
- [ ] Pastikan route `/admin/{mou,pks,ia}` dan `/{mou,pks,ia}` saat ini mengarah ke placeholder, dan tentukan apakah ada bentrok dengan pekerjaan Modul A (K-6).
- **DoD:** ringkasan ≤ 15 baris di laporan.

### Langkah 1 — Design System
- [ ] Buat `resources/css/modul-b.css` berisi variabel `--modul-b-*` untuk peran tanpa padanan token (K-7 opsi b). Isi tabel pemetaan final di `docs/modul-b/DESIGN.md` § 2.2.
- [ ] Jika disetujui tim, bahas dulu bersama kelompok lain, karena token di `resources/css/app.css` dan `docs/DESIGN.md` milik bersama. Setelah itu tambahkan token dan perbarui status di `docs/modul-b/DESIGN.md` § 2.2. **Bukan bagian tugas dokumen ini.**
- [ ] Cocokkan nilai Bagian 5 dengan PNG di `docs/modul-b/figma/screens/` (I-18), lalu lengkapi PNG yang belum ada (K-19).
- **DoD:** tidak ada hex langsung di komponen Modul B; selisih visual yang tersisa dicatat.

### Langkah 2 — Komponen Dasar Modul B
- [ ] `StatusChipTabs`, `FilterPanel`, `ActiveFilterBar`, `FakultasProdiPicker`, `RelasiNaskahPicker`, `FileDropzone`, `CompletenessCard`.
- [ ] Perluasan `RowActionsMenu` (keterangan per item dan item nonaktif) dan `Modal` (overlay) tanpa merusak Modul A.
- [ ] Mock `resources/js/mocks/modul-b/` sesuai 6.2.
- **DoD:** komponen tampil di halaman uji `/dev/...` dan `npm run build` lulus.

### Langkah 3 — Halaman (urut prioritas)
Urutan mengikuti sprint pada hasil requirement (Sprint 5: impor, daftar masalah, Draf/kelengkapan). Dasarnya adalah daftar naskah, karena impor dan draf bermuara ke sana. Prioritas ini berlaku **dengan asumsi usulan K-1 disetujui**.
- [ ] **3.1 Daftar MoU Admin** (`2001:6`+`2001:44`, `2001:275`, `2001:570`, `2001:866`) → `/admin/mou`. Chip status, search, menu aksi per status, sorot baris.
- [ ] **3.2 Filter MoU Admin** (`2001:1306`, `2001:1653`). Filter benar-benar menyaring mock di sisi klien.
- [ ] **3.3 Catat MoU dan Lanjutkan Draf MoU** (`2001:1829`, `2001:2002`, `2001:2229`, `2001:2419`, toast `2001:2630`, `2001:2892`, `2001:3155`) → `/admin/mou/catat`, `/admin/mou/{id}/lanjutkan-draf`. Simpan = simulasi (PB-004).
- [ ] **3.4 Impor Excel MoU** (`2001:3438`, `2001:3593`, `2001:3709`, `2001:3950`, `2001:4244`) → `/admin/mou/impor` (PB-005, PB-006, PB-007).
- [ ] **3.5 Detail MoU** (`2001:1116`) → `/admin/mou/{id}`.
- [ ] **3.6 PKS Admin** (`2001:4576` s.d. `2001:8508`) → `/admin/pks/*`. Pakai ulang 3.1–3.5 dengan konfigurasi PKS.
- [ ] **3.7 IA Admin** (`2001:8797` s.d. `2001:12375`) → `/admin/ia/*`, termasuk callout IA tanpa PKS (K-12).
- [ ] **3.8 Daftar dan Drawer Lihat User** MoU/PKS/IA (`2001:12615` s.d. `2001:19827`, kecuali panel Komentar) → `/mou`, `/pks`, `/ia`. Varian Dekan, Rektor, Akreditator, dan filter terkunci lewat mock session (K-5).
- [ ] **3.9 Panel Komentar Ketidaksesuaian dan Notification User** (`2001:15273`, `2001:15534`, `2001:15804`, frame 77a). Panel di bawah tabel Daftar PKS Dekan; notifikasi tanggapan Admin di lonceng. Default K-13 dipakai sampai dijawab.
- **DoD per halaman:** (a) dibandingkan berdampingan dengan PNG di `docs/modul-b/figma/screens/` pada 1440×900; frame tanpa PNG memakai acuan di K-19; (b) dicek di ukuran uji 1280×720 s.d. 2560×1440 tanpa overflow horizontal di level halaman, (c) data hanya dari `mocks/modul-b/`, (d) `npm run build` lulus.

### Langkah 4 — Verifikasi & Laporan
- [ ] `npm run build` dan `npm run lint` lulus; tidak ada console error.
- [ ] Perbarui `docs/modul-b/DESIGN.md` § 3.2 dengan path final komponen Modul B.
- [ ] Laporan akhir: file dibuat/diubah, URL route, aset placeholder, default K-x yang dipakai, I-x, dan frame yang belum diverifikasi visual.

---

## 8. Strategi Pemakaian Figma MCP (Kuota Terbatas)

**Keputusan user (2 Des 2026): Figma MCP dan REST API tidak dipakai lagi.** Gambar acuan diambil lewat **ekspor manual** dari Figma.

**Ekspor manual (2 Des 2026 ±20:13):** semua layer di Page 1 diekspor sebagai PNG 1x ke `docs/modul-b/figma/_export/` (folder ini diabaikan git). Hasil pencocokan:
- **87 PNG cocok.** File diganti namanya ke node ID dan dipindah ke `docs/modul-b/figma/screens/`. Pencocokan memakai nama frame dan ukuran piksel. Lima kelompok nama dobel dicocokkan dengan membandingkan gambarnya.
- PNG biasanya 2–68px lebih besar dari frame Figma karena shadow dan dropdown yang keluar dari batas frame ikut terekspor.
- **2 frame tidak ada** (`2001:866`, `2001:2892`). File-nya tertimpa saat ekstrak di Windows karena namanya hanya beda huruf besar/kecil dengan `2001:5400` dan `2001:3155`.
- **1 PNG tanpa node ID:** frame notifikasi baru, masih di `_export/` (K-19).
- **97 file sisa dihapus:** label seksi, grup sidebar lepas, ikon, vector, dan overlay lepas.

**Catatan pemakaian Figma MCP (2 Des 2026):** 11 panggilan dalam satu sesi (`sessionId` dipakai ulang):

| Panggilan | Hasil |
|---|---|
| `create_session` ×1 | Berhasil |
| `get_metadata` pada `0:1` ×1 | Berhasil; disimpan ke `docs/modul-b/figma/metadata.xml` |
| `get_screenshot` `2001:6` dan `2001:44` | Berhasil |
| `get_screenshot` ×7 berikutnya | **Ditolak karena batas paket Starter** |

`get_design_context` dan `download_assets` tidak dipanggil.

Aturan selanjutnya:
1. Jangan memanggil Figma MCP maupun REST API. Pakai `docs/modul-b/figma/metadata.xml` (snapshot 11:04) dan PNG di `docs/modul-b/figma/screens/`.
2. PNG baru disimpan di `docs/modul-b/figma/screens/<nodeId>.png` dengan `:` diganti `-` (nama file Windows tidak boleh memuat `:`).
3. Saat mengekspor frame yang namanya hanya beda huruf besar/kecil, ekspor satu per satu dan beri nama berbeda sebelum diekstrak.
4. File lokal `FE_MODUL-B_KSDAS.fig` (10:42) bisa didekode untuk nilai warna, font, radius, dan shadow persis (`docs/modul-b/HANDOFF.md` § 4). Namun file ini lebih lama dari PNG (I-18), jadi **PNG tetap acuan utama**.
5. Jika acuan desain untuk suatu state tidak ada, berhenti dan tanyakan ke user. Jangan menebak detail yang belum pernah dilihat.

---

## 9. Kriteria Selesai (Acceptance Criteria)

1. Halaman yang disetujui di K-1 bisa diakses lewat route Bagian 2 dan tampil sesuai Figma pada 1440px. Toleransi spacing ±4px. Warna dan tipografi lewat token sesuai keputusan K-7.
2. Semua state interaktif di Figma berfungsi pada mock: chip status, search, panel filter dan chip filter aktif, menu aksi per status (termasuk item nonaktif dan alasannya), dropdown Fakultas/Prodi, dropdown relasi (termasuk empty state), form Catat/Lanjutkan Draf (tombol Simpan aktif hanya jika syarat Figma terpenuhi), toast simpan, 3 langkah impor dengan tab dan baris anomali, modal konfirmasi impor, drawer Lihat, tombol Ekspor Excel (toast), panel Komentar Ketidaksesuaian dengan 2 dropdown, dropdown Notification User, dan varian peran Dekan/Rektor/Akreditator.
3. Tampilan rapi di ukuran uji 1280×720 s.d. 2560×1440 tanpa overflow horizontal di level halaman.
4. Semua data berasal dari `resources/js/mocks/modul-b/` lewat props; tidak ada data hard-coded di JSX. Mock diberi catatan "usulan, belum sesuai PDM".
5. `npm run build` dan `npm run lint` lulus tanpa error, dan tidak ada console error.
6. Komponen bersama Modul A tidak rusak; halaman Modul A tetap lulus cek visualnya.
7. Laporan memuat daftar default K-x yang dipakai dan frame yang belum diverifikasi visual.

## 10. Di Luar Scope Fase 1
- Layar requirement yang belum didesain: antrean validasi, unggah massal, ekstraksi PDF/DOCX dan tinjau usulan, kegiatan, bukti pelaksanaan, halaman riwayat/audit log Modul B (K-3).
- Dark mode untuk Modul B (K-2), tablet, dan mobile.
- Aturan bisnis final (status validasi, rumus kelengkapan, duplikat gabung/lewati, hak akses Kaprodi/Tim SDI/Dosen, IA tanpa PKS) sampai ada keputusan tim.
- Impor CSV dan tempel tabel, pemetaan 29 kolom, ekspor Excel, rollback impor, pohon relasi, Edit/Adendum/Perpanjang (belum ada frame).
- Backend: migration, model, seeder, enkripsi berkas (PB-018), autentikasi nyata, dan penyimpanan berkas. Semua aksi simpan, impor, unggah, dan kirim adalah simulasi di sisi klien.
- Perubahan `AGENTS.md`, `docs/DESIGN.md`, dan token di `resources/css/app.css` (milik bersama) sebelum K-7 diputuskan bersama kelompok lain.
