# DESIGN.md — Panduan Visual Modul B

> **Pemilik:** Modul B (kelompok 1, branch `modul-b-kelompok1`). Dokumen tugas: `TASK-MODUL-B_KSDAS.md` (root). Progres: `docs/modul-b/HANDOFF.md`.
> **Hubungan dengan `docs/DESIGN.md`:** file itu adalah design system **bersama**. Isinya token yang sudah terpasang di `resources/css/app.css` dan komponen shared, keduanya dibuat saat Modul A.
> - **Modul B tidak mengubah `docs/DESIGN.md`**, agar tidak bentrok dengan kelompok lain saat merge. Semua catatan khusus Modul B ditulis di file ini.
> - Jika token Modul B nanti disetujui untuk dipakai bersama (K-7), perubahan `docs/DESIGN.md` dan `app.css` dibahas bersama kelompok lain lebih dulu.
>
> **Rujukan I-x/K-x** di file ini merujuk ke `TASK-MODUL-B_KSDAS.md`.

## 1. Prinsip UI Modul B
- Utamakan kesesuaian visual (*pixel-faithful*) dengan Figma Modul B. Frame 1440px adalah acuan.
- **PNG di `docs/modul-b/figma/screens/` adalah acuan utama.** PNG lebih baru dari `metadata.xml` dan `.fig` (I-18).
- Target layar: laptop & desktop 1280–2560px (`TASK-MODUL-B_KSDAS.md` § 6.4). Tablet dan mobile ditunda.
- Figma Modul B tidak punya frame dark, jadi Modul B hanya **light** (K-2).
- Ikuti aturan bersama di `docs/DESIGN.md` § 1: komponen **dilarang memakai hex langsung**, dan semua warna lewat utilitas token.

## 2. Design Tokens

### 2.1 Token yang dipakai
Pakai token terpasang di `docs/DESIGN.md` § 2 (warna, tipografi, radius, shadow, layout). Nilai Figma Modul B yang **sama** dengan token:
- Warna: `surface` `#FFFFFF`, `sidebar` `#122B54`, `bg` `#F3F0E8` (item sidebar aktif), dan `danger-strong` `#FF3B3B` (LOGOUT).
- Menu sidebar: Plus Jakarta Sans 18 / 17 / Bold 14.
- Radius: 6, 8, 10, 12, 16, 20, dan `full`.

### 2.2 Nilai Figma Modul B yang belum ada di token (K-7: opsi b, pemetaan ke token terdekat)
**Sumber:** dekode `FE_MODUL-B_KSDAS.fig` (2 Des 2026 10:42) untuk 86 frame Modul B, lalu dicocokkan dengan PNG ekspor. **Belum diimplementasikan.**

**Keputusan K-7 (2 Des 2026): opsi b.** Halaman Modul B memakai token terdekat di kolom kanan. Baris bertanda "—" (tanpa padanan) memakai variabel `--modul-b-*` di `resources/css/modul-b.css`, yang di-*import* hanya oleh halaman Modul B (`bg-(--modul-b-…)`). `app.css` tidak diubah.

#### Warna
| Peran di Figma B | Nilai | Token terdekat |
|---|---|---|
| Latar halaman | `#EFEEEA` | `bg` |
| Teks utama | `#1F2937` | `menu-fg` / `fg-ink` |
| Teks sekunder, header tabel | `#6B7280` | `fg-subtle` |
| Label kecil / placeholder | `#8A8F98` / `#9AA0A6` | `fg-subtle` / `fg-muted` |
| Navy judul, tombol utama, avatar | `#1C2A4F` (panel Komentar: `#12284F`) | `primary` / `fg` |
| Teks netral lain | `#333333`, `#222222`, `#444444`, `#555555`, `#3B3F48` | `fg-body` |
| Pill jenis MoU/PKS/IA | `#2C3E75` di atas `#E3E8F5` | `flow-pill-fg` / `flow-pill-bg` |
| Link | `#2C4EA8`, `#2F4BB0` | `link` |
| Badge Aktif / Valid | `#2F7A47` di atas `#E3F3E8` | `badge-active-*` |
| Badge Akan berakhir | `#B4561B` di atas `#FDE9D6` | `warning` / `warning-soft` |
| Badge Nonaktif, Opsional | `#55575E` di atas `#E7E7EA` | — |
| Badge Draft | `#8A6510` di atas `#FDF1D3` | `warning` |
| Anomali, Wajib, error | `#A8322B` di atas `#FBE4E2`; tanda `*` `#C0392B` | `danger` / `badge-inactive-bg` |
| Aksi Hapus | `#B42318` | `danger-text` |
| Nonaktif (disabled) | teks `#B3B5BA`/`#A9ADB3`, tombol `#ECEEF1` + border `#E1E3E6` | — |
| Border kartu | `#E5E4DF` | `border` |
| Border input/tombol sekunder | `#D6D5CF` (`#CFC8B8`, `#D9D3C4` di panel Komentar) | `border-input` |
| Garis antar-baris tabel | `#F0EFEB` | `divider` |
| Border popover/chip | `#E3E2DC`, `#D9D8D2`, `#DCDBD5`, `#D3D2CC`, `#CFCEC8` | `border-soft` |
| Chip status tidak aktif | `#F7F6F2` + border `#D9D8D2` | — |
| Sorot baris baru / draf / anomali | `#F3F8F4` + garis kiri 3px `#2F7A47` / `#FDF9EE` + `#D9A72A` / `#FDF7F6` | — |
| Baris dengan menu terbuka | `#F6F5F1` | `surface-muted` |
| Header detail | `#F4F6FB` | — |
| Callout peringatan | teks `#7A3D10`, latar `#FFF4CC`/`#FFFBE8`, border `#D9B84A` | `warning-soft` |
| Banner Akreditator | teks `#22346B`, latar `#E9EEFB`, border `#C9D4F2` | — |
| Panel Komentar | latar `#FFFDF9`, border `#E8E2D4` | — |
| Overlay modal/drawer | `#141C32` @ 45% | — |
| Overlay panel filter | `#1E1E1E` @ 6% | — |

#### Tipografi
- **Inter dipakai untuk seluruh konten Modul B.** Di token bersama, Inter hanya untuk login, diagram, dan bagan. Plus Jakarta Sans hanya dipakai di sidebar dan panel Komentar.
- Ukuran yang tidak ada di skala token:

| Peran | Ukuran / berat |
|---|---|
| Judul halaman | 25 / Bold |
| Angka ringkasan impor | 17 / Bold |
| Judul modal dan drawer | 16 / Bold |
| Judul panel | 14 / Bold |
| Nama header, nama file | 13 / Bold |
| Judul di tabel | 12.5 / Bold |
| Search, item menu | 12.5 / Regular |
| Tombol, ID | 12 / Bold |
| Isi | 12 / Regular |
| Sel, pill turunan | 11.5 |
| Header tabel, chip | 11 |
| Badge | 10.5 / Bold |
| Pill jenis | 10 / Bold |
| Label PDF/XLSX | 9 / Bold |

#### Radius, shadow, layout
- **Radius:** 7px (tombol, search, chip filter; paling sering dipakai), 9px (toast, modal), 11px (panel filter), serta 5, 4.5, 4, 3, dan 2px. Kartu Modul B memakai 10px, bukan 22px (`card`).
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

- **Layout:** sidebar 260px (token 307px), padding konten 36px (token 32px), tinggi tombol 34px dan search 38px, kartu daftar 1128px di area konten 1200px, avatar 30px.

## 3. Komponen

### 3.1 Dipakai ulang
Gunakan komponen shared di `docs/DESIGN.md` § 3 (`AppLayout`, `Button`, `Badge`, `SearchInput`, `DropdownMenu`, `RowActionsMenu`, `Modal`, `DataTable`, `Toast`, dan lainnya). Pemetaannya ke layar Modul B ada di `TASK-MODUL-B_KSDAS.md` § 6.1. Perluasan komponen shared harus **kompatibel ke belakang** agar halaman kelompok lain tidak rusak.

### 3.2 Komponen Modul B
Setelah komponen dibuat, perbarui tabel ini dengan path final.

**Sudah dibuat (2 Des 2026, Daftar MoU Admin `/admin/mou`):**

| Komponen | Path | Catatan |
|---|---|---|
| `NaskahListPage` | `resources/js/components/naskah/NaskahListPage.jsx` | Daftar naskah Admin (search, filter, chip status, tabel, menu ⋮). Prop `type` (`mou`/`pks`/`ia`); saat ini dipakai MoU |
| `StatusChipTabs` | `resources/js/components/naskah/StatusChipTabs.jsx` | Chip Semua/Aktif/Akan berakhir/Nonaktif/Draft; jumlah dihitung dari data |
| `FilterPanel` | `resources/js/components/naskah/FilterPanel.jsx` | Popover 470px dengan overlay; draf filter, diterapkan lewat "Terapkan (n)" |
| `ActiveFilterBar` | `resources/js/components/naskah/ActiveFilterBar.jsx` | "Filter aktif:" + chip ✕ per kelompok + "Hapus semua filter" |
| `NaskahActionsMenu` | `resources/js/components/naskah/NaskahActionsMenu.jsx` | Menu ⋮ 250px dengan keterangan, pemisah, dan item nonaktif bergembok (RowActionsMenu bersama tidak diubah) |
| `NaskahIcon` | `resources/js/components/naskah/NaskahIcon.jsx` | Ikon garis tambahan: filePlus, refresh, lock, check, x, chevronDown |
| `naskah-utils` | `resources/js/components/naskah/naskah-utils.js` | Status dari tanggal (K-4), format "8 Des 2026", logika filter dan pencarian |
| `NaskahDetailPage` | `resources/js/components/naskah/NaskahDetailPage.jsx` | Detail Admin (Figma 2001:1116): Informasi, Relasi, Berkas, Kelengkapan, Riwayat. Kolom tak diketahui tampil "—" |
| `NaskahForm` | `resources/js/components/naskah/NaskahForm.jsx` | Catat & Lanjutkan Draf (Figma 2001:1829, 2001:2229). Kelengkapan dihitung simulasi (K-11) |
| `FormControls` | `resources/js/components/naskah/FormControls.jsx` | `FormField`, `GroupField`, `TextInput`, `DateInput`, `SelectInput`, `CheckChip`, `RadioChip`, `Checkbox` |
| `FakultasProdiPicker` | `resources/js/components/naskah/FakultasProdiPicker.jsx` | Dropdown bercabang + pencarian + "Tingkat institusi" (Figma 2001:2002) |
| `RelasiNaskahPicker` | `resources/js/components/naskah/RelasiNaskahPicker.jsx` | Pilih PKS/IA turunan per mitra; Draft tidak bisa dipilih (Figma 2001:2419) |
| `FileDropzone` | `resources/js/components/naskah/FileDropzone.jsx` | Unggah PDF/Excel; cek jenis & ukuran; hanya metadata berkas disimpan (simulasi) |
| `CompletenessCard` | `resources/js/components/naskah/CompletenessCard.jsx` | Persen + checklist ✓/• |
| `SaveToast` | `resources/js/components/naskah/SaveToast.jsx` | Toast kanan atas Daftar: disimpan, draf, dari draf, dihapus, diimpor (Figma 2001:2630/2892/3155/4244) |
| `NaskahImportPage` | `resources/js/components/naskah/NaskahImportPage.jsx` | Impor Excel 3 langkah + modal konfirmasi (Figma 2001:3438–2001:3950). Baris = contoh dari desain (belum ada pembaca Excel) |
| `naskah-store` | `resources/js/components/naskah/naskah-store.js` | Penyimpanan SIMULASI di sessionStorage + pesan sekali tampil; Fase 2 diganti request ke Laravel |
| `BackLink` | `resources/js/components/naskah/BackLink.jsx` | Tombol "‹" di kiri judul semua halaman naskah (I-24) |
| Halaman generik | `resources/js/pages/modul-b/admin/{AdminList,AdminDetail,AdminForm,AdminImport}Page.jsx`, `pages/modul-b/user/UserListPage.jsx` | Dipakai MoU, PKS, dan IA; `type` dari mock/Livewire |
| `DiscrepancyReportPanel` | `resources/js/components/naskah/DiscrepancyReportPanel.jsx` | Panel Komentar Ketidaksesuaian di bawah Daftar PKS User (Figma 2001:15273/15534/15804); gaya Plus Jakarta Sans (I-13); kirim = simulasi |
| `NaskahUserListPage` | `resources/js/components/naskah/NaskahUserListPage.jsx` | Daftar User (Figma 2001:12615–2001:14781): peran Dekan/Dekan terkunci/Rektor/Akreditator, aturan unduh per cakupan, banner akses |
| `NaskahViewDrawer` | `resources/js/components/naskah/NaskahViewDrawer.jsx` | Drawer "Lihat" 1000px: pratinjau PDF tiruan, 12 kolom, relasi, Tutup/Unduh (Figma 2001:13327, 2001:13641) |

Sambungan backend Fase 1 (generik per jenis `mou` | `pks` | `ia`): `routes/modul-b.php` (di-require dari `routes/web.php`), `App\Http\Controllers\ModulB\PreviewController`, Livewire `App\Livewire\ModulB\Admin\{NaskahList,NaskahDetail,NaskahForm,NaskahImport}Livewire` dan `App\Livewire\ModulB\User\NaskahUserLivewire` (properti `$jenis`), registri `resources/js/bridge/pages-modul-b.js`. Mock: `resources/js/mocks/modul-b/{mou,pks,ia}{,-detail,-form,-import,-user}.js`, `fakultas-prodi.js`, `peran.js`.

**Rencana (belum dibuat):**

| Komponen | Path usulan | Dipakai di |
|---|---|---|

Mock Modul B disimpan terpisah di `resources/js/mocks/modul-b/`. Statusnya **usulan, belum sesuai PDM**.

## 4. Data Desain Modul B (`docs/modul-b/figma/`)
| Path | Isi |
|---|---|
| `screens/<nodeId>.png` | 87 PNG hasil **ekspor manual** dari Figma Modul B (2 Des 2026). Ini acuan utama. Di 19 frame sidebar tidak ikut, karena di Figma sidebarnya berada di luar frame (I-1) |
| `metadata.xml` | Hasil `get_metadata` node `0:1` (2 Des 2026 11:04). Lebih lama dari PNG |
| `renders/` | Kosong. Disediakan untuk render dari `FE_MODUL-B_KSDAS.fig` bila diperlukan |
| `_export/` | Diabaikan git. Tempat sementara hasil ekspor yang belum dicocokkan |

Figma Modul B: file key `YUr9CUj2OQGlAtSzeX5FUi`, Page 1 (`0:1`). Figma MCP dan REST API tidak dipakai lagi. Cara mendekode `.fig` ada di `docs/modul-b/HANDOFF.md` § 4.
