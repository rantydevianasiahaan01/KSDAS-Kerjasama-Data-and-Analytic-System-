# HANDOFF — Progres Fase 1 Frontend Modul B KSDAS (per 2 Des 2026)

> Baca file ini dulu sebelum melanjutkan. Urutan baca berikutnya: `AGENTS.md` → `TASK-MODUL-B_KSDAS.md` → `docs/modul-b/DESIGN.md` → `docs/DESIGN.md` (bersama).
> Status: **dokumen tugas selesai, belum ada kode Modul B.** Langkah 0–4 di `TASK-MODUL-B_KSDAS.md` § 7 belum dimulai. K-1 dan K-7 sudah diputuskan (lihat § 1). K-4, K-5, dan K-8 masih menunggu tim.

## 1. Keputusan yang sudah final
- **Sumber yang sah untuk Modul B:** Figma, hasil requirement (Lampiran A), dan keputusan tim. Dokumen keputusan tim belum ada. SRS dan PDM Modul B belum final dan tidak dipakai.
- **Figma MCP dan REST API tidak dipakai lagi** (kuota Starter habis, keputusan user 2 Des 2026). Gambar acuan diperoleh lewat **ekspor manual** dari Figma.
- **Struktur dokumen Modul B** mengikuti pola Modul A, tetapi diletakkan di `docs/modul-b/` (`figma/{renders,screens,metadata.xml}`, `DESIGN.md`, `HANDOFF.md`) agar **tidak bentrok** dengan kelompok lain saat merge.
- **`docs/DESIGN.md` adalah milik bersama** (token terpasang dan komponen shared dari Modul A) dan **tidak diubah oleh Modul B**. Catatan visual khusus Modul B ada di `docs/modul-b/DESIGN.md`.
- **Git (2 Des 2026):** branch `modul-b-kelompok1` di-*fast-forward* ke `origin/hotfix/develop` (`f77df2e`), sehingga kode Frontend Modul A (`4988788`) kini ter-*track*. File lokal yang identik dengan branch itu (292 file) disingkirkan sebelum merge. Cadangan seluruh 394 file lokal sempat dibuat di scratchpad sesi.
- **K-1 (disetujui user):** Modul B mengerjakan halaman naskah MoU/PKS/IA (Admin dan User) di route `/admin/{mou,pks,ia}` dan `/{mou,pks,ia}`.
- **K-7 (opsi b):** warna dipetakan ke token terdekat; `app.css` dan `docs/DESIGN.md` tidak diubah. Peran tanpa padanan token memakai variabel `--modul-b-*` di `resources/css/modul-b.css`, yang di-*import* hanya oleh halaman Modul B.
- **TASK Modul A tidak disalin ke repo.** Dokumen itu hanya dipakai sebagai acuan gaya.

## 2. File yang sudah dibuat/diubah
| File | Isi |
|---|---|
| `TASK-MODUL-B_KSDAS.md` (root) | Dokumen tugas Modul B, 10 bagian: inventaris frame, I-x, K-x, token, rancangan, tahapan |
| `docs/modul-b/figma/metadata.xml` | Hasil `get_metadata` node `0:1` (snapshot 2 Des 2026 pukul 11:04 WIB) |
| `docs/modul-b/figma/screens/<nodeId>.png` | 87 PNG ekspor manual Figma (2 Des 2026 ±20:13), nama diganti ke node ID dengan `:` → `-` |
| `docs/modul-b/figma/renders/` | **Kosong.** Disediakan untuk render dari file `.fig` lokal bila nanti diperlukan |
| `docs/modul-b/DESIGN.md` | Panduan visual Modul B: nilai Figma B yang belum ada di token (§ 2.2), rencana komponen (§ 3.2), dan data desain (§ 4) |
| `docs/DESIGN.md` | Design system bersama, dipulihkan ke isi asli (salinan Desktop) dan **tidak diubah** |
| `docs/modul-b/figma/_export/` | Diabaikan git (`.gitignore`). Isinya tinggal 1 file ambigu (lihat § 3) |

## 2a. Progres kode (3 Des 2026) — halaman MoU Admin selesai (Fase 1, mock)
| Route | Figma | Status |
|---|---|---|
| `/admin/mou` | 2001:6/44, 275, 570, 866, 1306/1573, 1653, toast 2630/2892/3155/4244 | Selesai |
| `/admin/mou/{id}` | 2001:1116 | Selesai |
| `/admin/mou/catat` | 2001:1829, 2002 | Selesai |
| `/admin/mou/{id}/lanjutkan-draf` | 2001:2229, 2419 | Selesai |
| `/admin/mou/impor` | 2001:3438, 3593, 3709, 3950 | Selesai (baris = contoh desain; pembaca Excel belum ada) |
| `/mou?peran=dekan` (+ `dekan-terkunci`, `rektor`, `akreditator`) | 2001:12615, 12838, 13080, 13327, 13641, 13947, 14244, 14484, 14781 | Selesai (User; peran dipilih lewat URL karena Fase 1 tanpa login) |
| `/admin/pks`, `/admin/pks/{id}`, `/admin/pks/catat`, `/admin/pks/{id}/lanjutkan-draf`, `/admin/pks/impor` | 2001:4576–8508 | Selesai (Induk MoU, filter Relasi dokumen, template 13 kolom) |
| `/pks?peran=…` | 2001:15058–17947, panel Komentar 2001:15273/15534/15804, notifikasi (frame baru) | Selesai |
| `/admin/ia`, `/admin/ia/{id}`, `/admin/ia/catat`, `/admin/ia/{id}/lanjutkan-draf`, `/admin/ia/impor`, `/ia?peran=…` | 2001:8797–12375, 2001:18218–19827 | Selesai (induk MoU/PKS, "Induk dokumen", berlaku berupa teks, PKS induk → MoU otomatis, peringatan non-blokir di impor) |

- Diuji 3 Des 2026: `npm run lint` bersih, `npm run build` lulus, dan uji alur otomatis lewat Chrome DevTools Protocol (Catat → Simpan, Lanjutkan Draf → Simpan sebagai draf, Impor → Ya, impor 7 baris, Detail MoU baru) tanpa error console.
- Simpan/hapus/impor = SIMULASI di `sessionStorage` (hilang saat tab ditutup). Aksi tanpa frame (Edit, Adendum, Perpanjang, Ekspor, Rollback, unduh template) = toast "belum didesain".
- Jalankan: `npm run dev` + `$env:SESSION_DRIVER="file"; $env:CACHE_STORE="file"; php artisan serve` → `http://127.0.0.1:8000/admin/mou` (port 8000 sesuai `APP_URL`/`ASSET_URL`).
- Sisi User MoU diuji 3 Des 2026 lewat CDP: 4 peran, menu dalam/luar cakupan + tooltip, drawer, filter bebas & terkunci; tanpa error console.
- PKS diuji 3 Des 2026 lewat CDP (Admin: daftar, menu, filter "4 dari 8" = Figma 2001:6164, detail, catat + pilih MoU induk, impor; User: kolom Induk, panel Komentar, drawer luar cakupan, Dekan terkunci "5 PKS · FITE") + regresi MoU; tanpa error console.
- Halaman, Livewire, dan route sekarang generik per jenis (`mou`, `pks`); IA tinggal menambah mock `ia*.js`, entri registri, dan `ia` di pola route.
- IA diuji 3 Des 2026 lewat CDP: filter "3 dari 5" = Figma 2001:10102, impor "Valid 2 · Anomali 4" = Figma 2001:11847, Dekan terkunci "3 IA · FITE"; regresi MoU/PKS; tanpa error console.
- **Semua frame naskah di Figma Modul B (MoU, PKS, IA; Admin dan User) sudah diimplementasikan.** Sisa: layar yang belum didesain (K-3, I-15/K-18), pengecekan ukuran layar 1280–2560px, 2 PNG yang belum ada (K-19).
- Ikon hamburger header bersama diperbaiki 3 Des 2026 (`components/icons/icon-paths.js`, viewBox `menu` 0 0 27.65 24): dulu garis ke-3 terpotong. Ini perubahan file bersama — beri tahu kelompok lain saat merge.

## 2b. Pengecekan ukuran layar (3 Des 2026)
Otomatis lewat Chrome DevTools Protocol: 10 halaman (`/admin/mou`, `/admin/mou/Doc-53`, `/admin/mou/catat`, `/admin/mou/impor` langkah preview, `/mou`, `/admin/pks`, `/admin/pks/Doc-16`, `/pks`, `/admin/ia`, `/admin/ia/Doc-136`) × 6 ukuran (1280×720, 1366×768, 1440×900, 1536×864, 1920×1080, 2560×1440).

| Pemeriksaan | Hasil |
|---|---|
| Scroll horizontal di level halaman | 0 dari 60 |
| Elemen keluar dari area konten | 0 dari 60 |
| Tabel lebih lebar dari kartunya | 0 dari 60 |
| Panel filter di layar 720/768px | Muat; isi panel discroll, tombol Terapkan tetap terlihat |
| Drawer Lihat di layar 720/768px | Muat; footer Tutup/Unduh tetap terlihat |
| Lebar area konten | 968px (1280) s.d. 1440px (≥ 1920, batas maksimum) |

Catatan: di 2560px area konten berhenti di 1440px rata kiri (perilaku `AppLayout` bersama dan aturan TASK § 6.4), sehingga ada ruang kosong ±800px di kanan dan ikon header ikut berhenti di 1440px. Berlaku untuk semua modul; perubahan perlu disepakati bersama kelompok lain.

## 2c. Tombol kembali (3 Des 2026, I-24)
Semua 24 halaman naskah (3 jenis × Daftar Admin, Detail, Catat, Lanjutkan Draf, Impor, Daftar User untuk 3 peran) kini punya "‹" di kiri judul (`BackLink`, ikon 18px), diuji lewat CDP: tujuan benar dan HTTP 200. Daftar → Beranda sesuai peran; halaman lain → Daftar jenisnya.

## 2d. Penyesuaian ke Figma baru (7 Des 2026, file KSDAS halaman MODUL B `118:32361`)
- **Sidebar baru khusus Modul B.** `AppLayout sidebar="modul-b"` memakai `config/navigation-modul-b.js` dengan lebar 260px dan urutan Beranda, Naskah Kerja Sama, Analisis & Mutu, Informasi & Dokumen, Administrasi (admin). Halaman modul lain tetap memakai `navigation.js` lama.
- **Hanya MoU/PKS/IA yang berupa tautan.** Menu lain hanya ditampilkan namanya, tanpa tautan dan tanpa halaman.
- **Teks Figma "Adminsitrasi" ditampilkan sebagai "Administrasi".**
- **Ikon baru:** `public/images/ksdas/nav-home.png` (Beranda) dan `nav-panduan.png` (Panduan & SOP).
- **Header Modul B** kini berisi nama, keterangan, dan avatar inisial: Admin / Admin Kerja Sama / AD, Dekan FITE / Fakultas Informatika dan Teknik Elektro / DK, Rektor / Semua fakultas / RK, Akreditator / Akses s.d. 20 Januari 2027 / AK. Varian ini muncul hanya bila `user.initials` ada; datanya dari `mocks/modul-b/peran.js` (`adminProfile`).
- **Panel Komentar Ketidaksesuaian di daftar PKS User dihapus** karena tidak ada lagi di Figma. `DiscrepancyReportPanel.jsx` masih ada di repo, tetapi tidak dipakai.
- **Menu aksi ⋮ di daftar Admin (MoU, PKS, IA)** mengikuti pembaruan desain dari screenshot tim, yang diterima saat Figma MCP tidak tersambung:
  - Menu ringkas selebar 200px, isinya hanya **Edit** dan **Hapus** (merah), sama untuk semua status. Di kode memakai `NaskahActionsMenu size="sm"`.
  - **Edit** pada Draf membuka Lanjutkan draf. Untuk status lain halaman edit belum ada, jadi hanya muncul toast.
  - **Hapus** aktif untuk semua status, dengan data mock.
  - Lihat detail tidak ada lagi di menu. Detail dibuka dengan mengklik judul naskah di baris.
  - Menu PKS 300px versi sebelumnya, yang berisi Manfaat nyata, sudah diganti dan masih bisa diambil dari git.

## 3. ⚠️ Pekerjaan yang belum selesai
1. **Dua frame belum punya PNG:** `2001:866` (MoU aksi Nonaktif) dan `2001:2892` (MoU Setelah Simpan Draf). Nama keduanya hanya beda huruf besar/kecil dengan `2001:5400` dan `2001:3155`, jadi saat ekstrak di Windows file-nya tertimpa. Ekspor ulang satu per satu dengan nama berbeda.
2. **Frame baru tanpa node ID:** `docs/modul-b/figma/_export/User PKS Daftar Dekan_x-1.png` berisi daftar PKS Dekan dengan panel *Notification* terbuka. Frame ini tidak ada di metadata 11:04. Minta node ID-nya (klik kanan frame → *Copy link*), lalu simpan sebagai `docs/modul-b/figma/screens/<nodeId>.png`.
3. **Figma berubah setelah snapshot metadata.** Perubahan yang terlihat di PNG:
   - Daftar User punya tombol "Ekspor Excel".
   - Field "Bagian naskah terkait" hilang dari panel Komentar.
   - Tombol panel Komentar berbunyi "Kirim komentar".
   - Ada frame notifikasi baru.

   Jika PNG dan `metadata.xml` berbeda, **ikuti PNG**. Perubahan yang belum terdeteksi mungkin masih ada.

## 4. Cara memperoleh ulang data desain tanpa Figma MCP
- **Teks per frame:** baca `docs/modul-b/figma/metadata.xml`. Nama layer teks sama dengan isi teksnya. Posisi anak relatif terhadap induk, jadi jumlahkan `x`/`y` ke atas untuk mendapat posisi absolut. Di 19 frame, sidebar berupa grup lepas di atas frame (I-1).
- **Warna, font, radius, dan shadow persis:** dekode `FE_MODUL-B_KSDAS.fig` di root repo (snapshot 2 Des 10:42 WIB).
  - File itu adalah ZIP. Ambil `canvas.fig`, yang diawali header `fig-kiwi` (8 byte) dan versi (uint32), lalu diikuti chunk `[uint32 panjang][data]`.
  - Chunk 0 adalah skema kiwi, chunk 1 adalah data. Keduanya terkompresi zstd; Node 24 punya `zlib.zstdDecompressSync` bawaan.
  - Decode pesan `Message` → `nodeChanges`. Node ID = `guid.sessionID:guid.localID`, sama dengan Figma online.
  - Skrip dekoder dari sesi 2 Des ada di scratchpad dan sudah hilang. Tulis ulang bila perlu (±80 baris).
- Ringkasan nilai yang sudah diekstrak ada di `TASK-MODUL-B_KSDAS.md` § 5. Jangan diulang kecuali Figma berubah.

## 5. Sisa checklist
Lihat `TASK-MODUL-B_KSDAS.md` § 7. Belum ada yang dicentang.

---

## Lampiran A — Hasil Requirement Modul B
> Disalin dari pesan user (2 Des 2026). Rujukan F-xx, KF-xx, BR-xx, NF-xx, IS-xx, A-xx, dan "SRS Lampiran B" belum tersedia isinya. Penomoran PB di rencana rilis (backlog v2) berbeda dari tabel item (lihat K-9).

### A.1 Rencana rilis
| Sprint | Item Modul B | Fokus |
|---|---|---|
| Sprint 3 | (desain UI semua layar Modul B, PB-029) | Sprint UI/UX: mockup layar unggah massal, tinjau ekstraksi, impor, antrean validasi, kegiatan/bukti, riwayat |
| Sprint 4 | PB-039, PB-046, PB-050 | Fondasi: unggah massal, antrean validasi, audit log (bersama login dan skema dari Modul A) |
| Sprint 5 | PB-007, PB-014, PB-015, PB-038 | Migrasi data lama: impor Excel, daftar masalah, duplikat, Draf dan skor kelengkapan |
| Sprint 6 | PB-008, PB-028, PB-047, PB-049 | Ekstraksi sederhana, kegiatan, bukti, halaman riwayat |
| Sprint 7 | PB-030 (bersama), PB-033 | Enkripsi berkas dan pengujian penuh Modul B |
| Cadangan | PB-042 | Status dan tautan publikasi, bila kapasitas tersisa |

### A.2 Item Product Backlog
| ID | Modul | Cakupan kelompok kami | Epik | Item (user story) | Prioritas | Sprint target | Status | Bergantung pada | Kebutuhan terkait | Perubahan Sprint 2 | Catatan |
|---|---|---|---|---|---|---|---|---|---|---|---|
| PB-001 | B | Dikerjakan (Modul B) | EP-01 | Sebagai admin (Kepala Biro, Staf Biro, WR3), saya membuka antrean validasi berstatus Draf, Perlu ditinjau, Tervalidasi, dan Ditolak, lalu memvalidasi atau menolak naskah dengan catatan alasan, agar hanya data benar yang menjadi data resmi | Must | Sprint 4 | Belum dimulai | PB-004 (Modul A), PB-050 | F-11, F-24; KF-17; BR-09; IS-07 | Diubah | Should → Must, Sprint 6 → Sprint 4: status validasi adalah inti Modul B dan dipakai Modul A (daftar naskah) serta Modul C (hanya hitung Tervalidasi). Estimasi 5 → 8 karena mencakup antrean. |
| PB-002 | B | Dikerjakan (Modul B) | EP-02 | Sebagai admin, saya mengunggah banyak berkas naskah sekaligus (pilih atau seret), dan sistem membuat satu calon naskah berstatus Draf untuk setiap berkas | Must | Sprint 4 | Belum dimulai | PB-004 (Modul A) | F-23; KF-14; NF-04 | Baru | Belum punya PB di backlog v2 (lihat Pembagian 3 Modul, 3.5). Berkas yang gagal (jenis/ukuran) dilaporkan tanpa menggagalkan berkas lain. |
| PB-003 | B | Dikerjakan (Modul B) | EP-03 | Sebagai pemilik sistem, saya ingin setiap tambah, ubah, nonaktifkan, unggah, validasi, dan tolak tercatat otomatis di audit log | Must | Sprint 4 | Belum dimulai | Skema bersama (Modul A) | F-22; KF-46; NF-11 | Baru | Dipisah dari PB-028 agar log aktif sejak fitur pertama dibuat (catatan PB-028 lama). Dipakai juga oleh Modul A. |
| PB-004 | B | Dikerjakan (Modul B) | EP-04 | Sebagai admin, saya menyimpan naskah yang belum lengkap sebagai Draf dengan skor kelengkapan, dan data lama bisa diajukan validasi bila skornya minimal 40% | Should | Sprint 5 | Belum dimulai | PB-014 | F-25; KF-16; BR-04 | Diperjelas | Skor = kolom inti terisi ÷ 10 (SRS Lampiran B). |
| PB-005 | B | Dikerjakan (Modul B) | EP-05 | Sebagai admin, saya mengimpor data lama dari Excel/CSV atau tabel yang ditempel, dengan pemetaan 29 kolom file Data Kerja Sama ke atribut sistem | Must | Sprint 5 | Belum dimulai | PB-034, PB-036 (Modul A) | F-12; KF-27 | Diperjelas | Butuh master mitra dan penanda prodi dari Modul A. Hasil impor masuk sebagai Draf (A-25). |
| PB-006 | B | Dikerjakan (Modul B) | EP-06 | Sebagai admin, saya mendapat peringatan saat data impor terindikasi duplikat, termasuk nama mitra yang ditulis berbeda (mis. "PT Alvaro Utama Group" dan "Alvaro Utama Group") dan nomor naskah yang sama | Should | Sprint 5 | Belum dimulai | PB-014, PB-034 (Modul A) | F-26; KF-10, KF-30 | Tetap | Pencocokan nama mitra memakai master mitra Modul A. Admin memilih gabung atau lewati. |
| PB-007 | B | Dikerjakan (Modul B) | EP-07 | Sebagai admin, saya melihat daftar masalah data saat impor dan memperbaikinya sebelum disimpan (nomor naskah kosong atau "_", judul kosong, tanggal berupa teks seperti "TA 2526-1", magang berisi 1900-01-01, spasi berlebih) | Must | Sprint 5 | Belum dimulai | PB-014 | F-26; KF-28, KF-29 | Tetap | Teks tanggal asli disimpan di kolom keterangan (KF-29). |
| PB-008 | B | Dikerjakan (Modul B) | EP-08 | Sebagai admin, saya mencatat kegiatan atau kunjungan kerja sama (tanggal, uraian, pihak terlibat) dari halaman detail naskah | Must | Sprint 6 | Belum dimulai | PB-004 (Modul A) | F-27; KF-18; BR-12 | Diubah | Cadangan → Sprint 6, Should → Must: pencatatan kegiatan termasuk lingkup Modul B. Diisi Biro (BR-12). |
| PB-009 | B | Dikerjakan (Modul B) | EP-09 | Sebagai admin, saya melihat dan menyaring riwayat perubahan data (siapa, kapan, aksi, data lama, data baru) | Should | Sprint 6 | Belum dimulai | PB-050 | F-22; KF-46 | Diperjelas | Halaman tampilan saja; pencatatan otomatisnya dipisah ke PB-050 (Sprint 4). |
| PB-010 | B | Dikerjakan (Modul B) | EP-10 | Sebagai admin, saya mendapat usulan isi formulir (nomor, judul, nama mitra, tanggal mulai, tanggal berakhir) dari berkas PDF/DOCX yang diunggah, lalu meninjau dan membetulkannya sebelum disimpan | Must | Sprint 6 | Belum dimulai | PB-046 | F-13; KF-20; A-14 | Baru | F-13 naik C → M: ekstraksi sederhana (teks PDF/DOCX) wajib. Usulan tidak pernah langsung jadi data resmi. Pakai ulang pustaka ekstraksi lokal prototipe. |
| PB-011 | B | Dikerjakan (Modul B) | EP-11 | Sebagai admin, saya mengunggah bukti pelaksanaan (foto, laporan, LPJ, daftar hadir) dan menautkannya ke naskah atau kegiatan | Must | Sprint 6 | Belum dimulai | PB-008 | F-28; KF-14, KF-18; NF-03, NF-04 | Baru | Berkas bukti hanya bisa dibuka pengguna berwenang (IS-16) dan nantinya terenkripsi (PB-030). |
| PB-012 | Bersama | Bersama 3 kelompok | EP-12 | Sebagai pengguna, saya memakai tampilan mirip CIS dengan warna dan logo IT Del | Must | Sprint 3 | Belum dimulai | | NF-06, NF-07 | Tetap (Sprint 2) | Tetap Sprint 3 karena Sprint 3 adalah sprint UI/UX: luarannya mockup/desain semua halaman. Implementasi tampilan ikut di setiap item Sprint 4 sampai 7. |
| PB-013 | Bersama | Bersama 3 kelompok | EP-13 | Sebagai pengguna, saya login memakai akun CIS agar tidak perlu akun baru | Must | Sprint 4 | Belum dimulai | | F-01 | Tetap (Sprint 2) | Pastikan ke IT Del apakah tim boleh memakai API/SSO CIS. Jika belum ada akses, siapkan login akun lokal sebagai cadangan (asumsi A-16). |
| PB-014 | Bersama | Bersama 3 kelompok | EP-14 | Sebagai admin, saya mengatur peran pengguna (Admin, Kaprodi, Dekan, Tim SDI, Dosen) agar akses sesuai kewenangan | Must | Sprint 4 | Belum dimulai | PB-001 | F-02 | Tetap (Sprint 2) | Peran disesuaikan 11 Nov 2026. |
| PB-015 | Bersama | Bersama 3 kelompok | EP-15 | Sebagai Kaprodi, Dekan, atau Dosen, saya hanya melihat data sesuai hak akses (Kaprodi dan Dekan: fakultas saya; Dosen: terbatas) | Must | Sprint 4 | Belum dimulai | PB-002, PB-035 | F-19 | Tetap (Sprint 2) | Sprint 5 → Sprint 4: pembatasan akses dibangun bersama login dan peran, bukan sesudahnya. Peran disesuaikan 11 Nov 2026. |
| PB-016 | Bersama | Bersama 3 kelompok | EP-16 | Sebagai pengguna, saya ingin proses login dan sesi aman (password di-hash, batas waktu sesi) | Must | Sprint 4 | Belum dimulai | PB-001 | NF-01 | Tetap (Sprint 2) | Sprint 7 → Sprint 4: keamanan login harus dibangun bersama login, bukan ditambal di akhir. |
| PB-017 | Bersama | Bersama 3 kelompok | EP-17 | Sebagai pemilik sistem, saya ingin API terlindungi dari akses tidak sah (token dan pembatasan per peran) | Must | Sprint 4 | Belum dimulai | PB-002 | NF-02 | Tetap (Sprint 2) | Sprint 7 → Sprint 4: setiap API yang dibuat sejak Sprint 4 sudah memakai token. |
| PB-018 | Bersama | Bersama 3 kelompok | EP-18 | Sebagai admin, saya ingin data dan berkas tersimpan terenkripsi agar aman | Must | Sprint 7 | Belum dimulai | PB-006 | NF-03 | Tetap (Sprint 2) | Bersama, paling dekat Modul B karena Modul B paling banyak menyimpan berkas (unggah massal dan bukti). Usul: kelompok B memegang item ini. Uji dan perlihatkan di Sprint 7 (keamanan terlihat). |
| PB-019 | Bersama | Bersama 3 kelompok | EP-19 | Sebagai tim, kami mendokumentasikan test plan dan hasil pengujian | Must | Sprint 7 | Belum dimulai | | | Tetap (Sprint 2) | Setiap kelompok menulis kasus uji modulnya sendiri; kelompok B menulis kasus uji Modul B mulai Sprint 4. Kasus uji ditulis tiap sprint sejak Sprint 4; Sprint 7 untuk eksekusi penuh dan laporan. |
| PB-020 | Bersama | Bersama 3 kelompok | EP-20 | Sebagai pemilik sistem, saya ingin database dicadangkan berkala dan bisa dipulihkan | Should | Sprint 7 | Belum dimulai | | NF-08 | Tetap (Sprint 2) | Pengganti menu Penyimpanan & Memori di prototipe. |
| PB-021 | Bersama | Bersama 3 kelompok | EP-21 | Sebagai dosen, saya mengirim dan menerima pesan | Could | Cadangan | Belum dimulai | | | Tetap (Sprint 2) | Sprint 6 → Cadangan (Could). Tanyakan ke klien apakah benar dibutuhkan. |
