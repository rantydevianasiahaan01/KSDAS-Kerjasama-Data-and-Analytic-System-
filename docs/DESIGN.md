# DESIGN.md — Panduan Visual & Design System

> **Catatan untuk AI:** Isi dan lengkapi bagian token di bawah ini setelah membaca file Figma untuk pertama kalinya. Gunakan aturan ini sebagai acuan tetap untuk seluruh halaman agar UI konsisten.

## 1. Prinsip UI
- Utamakan kesesuaian visual (*pixel-faithful*) dengan desain Figma. Frame 1440px adalah acuan.
- Fase 1 hanya menargetkan **laptop & desktop (1280px–2560px)**, sesuai `TASK.md` § 6.4. Tablet dan mobile ditunda.
- Komponen **dilarang memakai hex langsung**. Semua warna lewat utilitas token (`bg-surface`, `text-fg`, `border-border`, dst.) agar dark mode cukup ditangani dengan mengganti variabel.
- Gunakan ikon dari library yang sudah terpasang di `package.json` jika bentuknya identik; gunakan inline SVG hanya untuk ilustrasi/ikon kustom dari Figma.

## 2. Design Tokens (Final — Langkah 1, 27 Nov 2026)

**Sumber nilai:** file `FE_MODUL B_KSDAS.fig` (ekspor 27 Nov 2026 07:24 UTC) yang didekode langsung. Node ID-nya identik dengan Figma online (`docs/figma/metadata.xml`). Figma Variables di file ini kosong (2 koleksi tanpa isi), jadi token diturunkan dari *fill*, *stroke*, dan teks yang benar-benar dipakai. Pemetaan light → dark diambil dengan memasangkan node frame light dengan node frame dark yang strukturnya sama.

**Implementasi:** `resources/css/app.css`, dengan CSS variables `--ksdas-*` di `:root`/`.light` dan `.dark`, dipetakan ke Tailwind v4 lewat `@theme inline`. Nama utilitasnya: `bg-<token>`, `text-<token>`, `border-<token>`. Halaman uji ada di `/dev/tokens`.

### 2.1 Warna

| Token | Light | Dark | Dipakai di (Figma) |
|---|---|---|---|
| `bg` | `#F3F0E8` | `#101722` | Latar halaman (lihat I-8) |
| `surface` | `#FFFFFF` | `#1B2738` | Kartu, panel, input, tabel |
| `surface-muted` | `#F1F5F9` | `#26364C` | Item hover dropdown, notifikasi unread |
| `surface-selected` | `#DDE5F2` | `#30496B` | Item terpilih di dropdown |
| `sidebar` | `#122B54` | `#112B55` | Sidebar |
| `hero` | `#122B54` | `#193455` | Kartu sapaan "Halo, Admin!" |
| `primary` | `#112B55` | `#315D96` | Tombol utama (Masuk, + Tambah akun), panel merek login |
| `primary-border` | `#112B55` | `#607B9F` | Border tombol utama |
| `on-primary` | `#FFFFFF` | `#F2F6FC` | Teks di atas sidebar/hero/tombol |
| `on-primary-muted` | `#D6DCE8` | `#B8C6DA` | Tanggal di hero, deskripsi login |
| `on-primary-subtle` | `#AEB9CE` | `#AEBED5` | Footer panel merek login |
| `highlight` | `#FFC542` | `#FFC542` | Teks tebal "9 kerja sama yang akan berakhir" di hero |
| `fg` | `#122B54` | `#E4ECF7` | Judul, label, angka |
| `fg-ink` | `#000000` | `#FFFFFF` | Isi tabel, teks notifikasi |
| `fg-muted` | `#4A5568` | `#B3C0D3` | Keterangan, placeholder |
| `fg-subtle` | `#64748B` | `#A6B5CA` | Label metrik SPMI, IP di Riwayat |
| `fg-label` | `#263650` | `#D4E0F0` | Label field login |
| `link` | `#2F5FB3` | `#8AB6FF` | "Lihat detail →" |
| `border` | `#D9D3C7` | `#344458` | Border panel & panel notifikasi |
| `border-strong` | `#122B54` | `#607B9F` | Border stat card (1,5px) |
| `border-input` | `#B9B3A3` | `#3B4B61` | Input, filter, kartu tabel, garis tabel |
| `border-soft` | `#E3DED0` | `#3B4B61` | Border kartu login |
| `border-menu` | `#E2E8F0` | `#3B4B61` | Border dropdown/submenu |
| `divider` | `#EEE9DF` | `#344458` | Garis pemisah di panel |
| `success` | `#1E8E5A` | `#52CA90` | Bar "Kerja Sama Aktif", marker peta |
| `success-strong` | `#16A34A` | `#4BD281` | Progress Capaian AMI |
| `danger` | `#C62828` | `#F07780` | Bar "Kedaluwarsa" |
| `danger-strong` | `#FF3B3B` | `#D93F4B` | Tombol LOGOUT |
| `info` | `#2F5FB3` | `#8AB6FF` | Bar "PIC Aktif" |
| `warning` | `#B36B00` | `#99600C` | Bar "Akan Berakhir", badge "30 hari lagi" |
| `warning-icon` | `#B36B00` | `#F4BF68` | Ikon jam di item pengingat |
| `warning-soft` | `#FFF6E3` | `#352C20` | Latar item pengingat |
| `warning-icon-bg` | `#FFE8B8` | `#59411F` | Lingkaran ikon item pengingat |
| `attention` | `#EA580C` | `#FFB16E` | "02 (Minor)" temuan terbuka |
| `notify` | `#DC2626` | `#FF878E` | Titik unread di lonceng |
| `badge-active-bg` / `-fg` | `#E3F4EA` / `#0F5132` | `#163D31` / `#7DDEAE` | Badge "Aktif" |
| `badge-inactive-bg` / `-fg` | `#FBE4E4` / `#7A1F1F` | `#472A32` / `#FFA4AA` | Badge "Tidak Aktif" |
| `badge-valid-bg` / `-fg` | `#DCFCE7` / `#15803D` | `#163D31` / `#7DDEAE` | Badge "Valid" (Riwayat) |
| `badge-event-bg` / `-fg` | `#E0F2FE` / `#122D53` | `#30496B` / `#A5C9FF` | Pill event `FOLLOW_UP_NOTIF` |
| `track` | `#E8E3D8` | `#344458` | Track bar sebaran wilayah |
| `progress-track` | `#ECE8DE` | `#344458` | Track progress AMI |
| `bar` | `#122B54` | `#A1C4F5` | Isi bar sebaran wilayah |
| `map-surface` | `#8FA3C7` @ 25% | `#607BA3` @ 25% | Kotak peta (≈ `#E3E8F1` / `#2C3C53` setelah dicampur) |
| `map-border` | `#8FA3C7` | `#607BA3` | Border kotak peta |
| `avatar` | `#112B55` | `#A1C4F5` | Avatar inisial notifikasi |
| `flow-node` / `flow-node-fg` | `#17304F` / `#D5DEEE` | `#315D96` / `#C4D2E6` | Node MoU (diagram alur) |
| `flow-pill-bg` / `flow-pill-fg` | `#DCE6FA` / `#2B55B5` | `#30496B` / `#A5C9FF` | Pill MoU/PKS |
| `flow-soft` / `flow-soft-fg` | `#B9CCEB` / `#19336C` | `#355681` / `#C6DBFF` | Node IA, border node PKS |
| `flow-card` | `#FFFEFB` | `#1B2738` | Isi node PKS |
| `connector` | `#8E9BB4` | `#8E9BB4` | Garis penghubung diagram |
| `org-1` … `org-4` | `#15305A` `#284E8A` `#4B79C1` `#9AB7E4` | `#193455` `#30496B` `#355681` `#1B2738` | 4 level bagan: Pimpinan, Wakil Rektor, Unit & Fakultas, Program Studi |
| `org-on` / `org-eyebrow` | `#FFFFFF` / `#BFD2EA` | `#F2F6FC` / `#B8C6DA` | Teks di kartu level 1–3 |
| `org-4-fg` | `#003476` | `#A5C9FF` | Teks di kartu Fakultas (label "FAKULTAS" 80%) |
| `org-chip` | `#FFFFFF` | `#30496B` | Chip program studi |
| `org-line` | `#000000` | `#8E9BB4` | Garis bagan |
| `fg-body` | `#334155` | `#D4E0F0` | Teks Resource/Detail (Riwayat) |
| `icon` | `#122B54` | `#A1C4F5` | Ikon vector (PIC, hamburger, lonceng, Akses Cepat) |
| `menu-fg` / `menu-icon` | `#1E293B` / `#475569` | `#E4ECF7` / `#B3C0D3` | Teks & chevron item dropdown/popover |
| `danger-text` | `#DC2626` | `#FF878E` | Aksi "Hapus" |
| `danger-soft` / `danger-icon-bg` | `#FDECEC` / `#F8D4D4` | `#3A232C` / `#5C303C` | Item pengingat kedaluwarsa |
| `danger-badge` | `#C62828` | `#C62828` | Badge "Kedaluwarsa" |
| `info-track` | `#DCE6F7` | `#32435C` | Track bar Capaian AMI (stat card user) |
| `qa-primary` / `qa-tile` | `#122B54` / `#F4F0E9` | `#234675` / `#223047` | Tile Akses Cepat |
| `flow-ia-pill-bg` / `-fg` | `#17304F` / `#B9CCEB` | `#A1C4F5` / `#355681` | Pill "IA" di diagram alur |

### 2.2 Tipografi
- **Font utama:** Plus Jakarta Sans (`font-sans`, default `body`). Dipakai untuk judul, menu, tabel, dan kartu.
- **Font kedua:** Inter (`font-inter`). Dipakai untuk form login, label diagram alur, angka metrik SPMI, dan teks bagan organisasi.
- Keduanya self-hosted lewat `@fontsource-variable/*`, tanpa CDN.

| Peran | Ukuran / berat | Contoh |
|---|---|---|
| Sapaan hero, angka stat | 36 / Bold | "Halo, Admin!", "128" |
| Judul halaman | 32 / Bold | "Hak Akses" |
| Nama sistem (login) | 32 / Bold | "Kerjasama Data Analytics System" |
| Judul login | 28 / Bold | "Masuk" |
| Periode bagan | 24 / ExtraBold | "Periode 2025–2029" |
| Menu sidebar | 18 / Regular (aktif Bold), "Struktur Organisasi" 17 | "MoU", "Hak Akses" |
| Judul panel | 17 / Bold; SPMI 18 / SemiBold | "Informasi Pengingat" |
| Header tabel | 15 / Bold | "Nama" |
| Teks isi, label stat, label field | 14 (Bold untuk label stat/grup sidebar) | "Kerja Sama Aktif" |
| Judul item pengingat | 14,5 / Bold | "MoU dengan PT Umalo" |
| Sel tabel | 13 / Regular | "Samuel Tampubolon" |
| Sub-teks item, wilayah | 12,5–13,5 / Regular | "Berakhir 11 Desember 2026…" |
| Badge, tombol kecil | 12 / Bold atau SemiBold | "Aktif", "+ Tambah akun" |
| Keterangan stat | 11 / Regular | "Naskah masih berlaku" |

Line-height Figma hampir selalu 100% (`leading-none`). Pengecualian: pill diagram 14px, bagan 16–20px.

### 2.3 Radius (`rounded-<nama>`)
| Token | Nilai | Dipakai di |
|---|---|---|
| `map` | 6px | Kotak peta |
| `control-sm` | 8px | Search, tombol "+ Tambah akun", panel notifikasi, chip prodi |
| `control` | 10px | Input & tombol login, filter, LOGOUT, node diagram |
| `tile` | 12px | Kotak logo login, node PKS/IA |
| `item` | 14px | Item pengingat |
| `dialog` | 16px | Kartu login, kartu bagan, badge (pill) |
| `table` | 20px | Kartu tabel Hak Akses/Riwayat |
| `card` | 22px | Stat card, panel Beranda |
| `hero` | 28px | Hero sapaan, panel SPMI |
| `full` | 9999px | Badge hari, progress bar, marker, avatar |

Radius stat card dan panel diukur dari geometri vector yang di-flatten, karena layer-nya tidak punya properti radius.

### 2.4 Shadow
| Token | Nilai (light & dark) | Dipakai di |
|---|---|---|
| `shadow-menu` | `0 4px 12px rgb(0 0 0 / .12)` | Dropdown Peran/Status beserta submenu (ada di frame light dan dark) |
| `shadow-popover` | `0 8px 20px rgb(15 23 42 / .12)` | Popover Ubah/Hapus (hanya di frame light; versi dark tanpa shadow, lihat I-12) |

Kartu, panel, dan modal Tambah Hak Akses tidak memakai shadow; batasnya berupa border.

### 2.5 Layout & breakpoint
- Breakpoint kustom: `laptop` 1280px, `desktop` 1440px, `wide` 1600px (Tailwind v4 `--breakpoint-*`). Di bawah 1280px app shell memakai `min-w-[1280px]` (scroll horizontal, tidak dioptimalkan di Fase 1).
- Sidebar 307px (264px di bawah 1440px), dan sidebar collapse ±80px (K-7).
- Padding konten 32px di 1440px (lihat I-10). Kartu hero dimulai di y=156; header (lonceng, nama, avatar) berada di y≈30.
- Tinggi kontrol: input/filter 44–46px, tombol utama 46px (login) / 41px (Tambah akun), LOGOUT 39px.
- Grid Beranda Admin: 4 stat card 251,5×122,5 dengan jarak 17px; panel kiri 499px dan kanan 543px dengan jarak 18px.

## 3. Komponen Shared (Reusable)
Catat komponen UI bersama yang sudah dibuat di sini agar tidak dibuat ulang secara duplikat (semua di `resources/js/`):

| Komponen | Path | Catatan |
|---|---|---|
| `Icon`, `MaskIcon` | `components/icons/Icon.jsx` (+ `icon-paths.js`) | 25 ikon vector hasil ekspor `.fig` (warna `currentColor`); `MaskIcon` untuk PNG Icons8 agar bisa diwarnai token |
| `Button`, `IconButton` | `components/ui/Button.jsx` | Varian `primary`/`danger`/`ghost`; ukuran `lg` (login) & `md` (Tambah akun) |
| `Badge` | `components/ui/Badge.jsx` | Tone `active`, `inactive`, `valid`, `event`, `warning`, `danger`; prop `shape` |
| `TextField`, `PasswordField` | `components/ui/TextField.jsx` | Gaya form login; toggle tampil/sembunyi kata sandi |
| `SearchInput` | `components/ui/SearchInput.jsx` | 259×41 dengan ikon cari |
| `SelectField` | `components/ui/SelectField.jsx` | Field pilihan modal (select native + ikon panah) |
| `DropdownMenu` | `components/ui/DropdownMenu.jsx` | Submenu bercabang, keyboard (↑↓ Home End → ← Esc), klik di luar menutup, flip/shift via `@floating-ui/react` |
| `RowActionsMenu` | `components/ui/RowActionsMenu.jsx` | Tombol ⋮ + popover aksi |
| `Modal` | `components/ui/Modal.jsx` | `<dialog>` (focus trap + Esc), tanpa backdrop, dipusatkan di area konten, tombol kembali di posisi judul |
| `DataTable` | `components/ui/DataTable.jsx` | Kolom via prop, `truncate` + tooltip, empty state |
| `ProgressBar`, `BarList` | `components/ui/ProgressBar.jsx` | — |
| `ToastProvider`, `useToast` | `components/ui/Toast.jsx` | Umpan balik aksi simulasi (belum didesain) |
| `AppLayout` | `components/layout/AppLayout.jsx` | Sidebar + Header + konten; `min-w-[1280px]`, konten maks 1440 |
| `Sidebar`, `SidebarGroup`, `SidebarItem` | `components/layout/Sidebar.jsx` | Data dari `config/navigation.js`; collapse ke 80px (K-7, `localStorage`) |
| `Header` | `components/layout/Header.jsx` | Hamburger, lonceng, menu akun |
| `NotificationBell`, `NotificationPanel` | `components/layout/NotificationBell.jsx` | Unread/read, klik item = tandai dibaca |
| `UserMenu` | `components/layout/UserMenu.jsx` | Toggle mode gelap (K-2) & keluar |
| `Panel`, `PanelHeader` | `components/dashboard/Panel.jsx` | Kartu panel r22 |
| `GreetingHero` | `components/dashboard/GreetingHero.jsx` | Jam live (`useClock`) |
| `StatCard` | `components/dashboard/StatCard.jsx` | `kind`: active/expired/pic/expiring/ami; `progress` opsional |
| `ReminderList`, `ReminderItem` | `components/dashboard/ReminderList.jsx` | Badge "N hari lagi"/"Kedaluwarsa" dihitung dari `endDate` |
| `DocumentFlow` | `components/dashboard/DocumentFlow.jsx` | Diagram MoU → PKS → IA (posisi %) |
| `PartnerDistribution` | `components/dashboard/PartnerDistribution.jsx` | Peta (crop sesuai Figma) + marker % + `BarList` |
| `SpmiPanel` | `components/dashboard/SpmiPanel.jsx` | — |
| `QuickAccess` | `components/dashboard/QuickAccess.jsx` | Beranda User |
| `OrgChart`, `OrgNode`, `OrgLegend` | `components/org/OrgChart.jsx` | Bagan dari data level; konektor CSS |

Hooks: `hooks/useClock.js`, `hooks/useLocalStorage.js`, `hooks/useTheme.js`. Utilitas: `lib/format.js` (tanggal/jam WIB, sisa hari, waktu relatif), `lib/theme.js`.

## 4. Catatan Teknis (Audit Template — Langkah 0, 27 Nov 2026)
- **Backend:** Laravel 12, Livewire 3.7, PHP 8.5 (lokal). Halaman dirender lewat `pages/app.blade.php` / `pages/auth.blade.php` → `@livewire($livewire)`.
- **Frontend bawaan template:** tema admin **Bootstrap 5.3.2 (Modernize)** prebuilt di `public/assets/`, dimuat statis tanpa bundler. Halaman Livewire lama (login SSO, profil) tetap memakainya.
- **React (dipasang ulang 27 Nov 2026 atas kesepakatan tim, opsi B):** React 19.3, Vite 8.4, Tailwind 4.3, ESLint 9, JavaScript. Versi React/Vite/Tailwind sama dengan commit `0fbbfca`; Inertia tidak dipakai. Commit `af4e8d1` sebelumnya sempat menghapus stack ini.
- **Cara mount (Livewire pembungkus + React):** route → controller → `pages/react.blade.php` (layout `layouts/react.blade.php`, tanpa CSS Bootstrap) → komponen Livewire turunan `App\Livewire\ReactPageLivewire` → `components/react-page.blade.php` (`<div wire:ignore data-react-page data-props>`) → `resources/js/bridge/mount.jsx` me-mount halaman dari registri `resources/js/bridge/pages.js`. Props = mock Fase 1 yang ditimpa `reactProps()` dari Livewire per kunci. `useWire()` memberi akses ke komponen Livewire.
- **Script:** `npm run dev`, `npm run build`, `npm run lint`. Tidak ada typecheck (proyek JS).
- **Menambah halaman React:** (1) buat `resources/js/pages/…Page.jsx` + mock di `resources/js/mocks/`, (2) daftarkan di `bridge/pages.js`, (3) buat kelas Livewire turunan `ReactPageLivewire` (atau `Ksdas\RoleScopedLivewire` bila dipakai admin & user), (4) tambah method di `PreviewController` + route. Fase 2: isi `reactProps()` dengan data asli (bentuk sama dengan mock).
- **Build production** membaca `.env.production` (`ASSET_URL=https://aka.del.ac.id`). Untuk preview lokal, pakai `npm run dev`.
- **Preview lokal tanpa database:** `.env` memakai session/cache `database` (pgsql). Jalankan `SESSION_DRIVER=file CACHE_STORE=file php artisan serve --port=8011` (env proses menimpa `.env`).
- **Ikon bawaan:** Tabler Icons 3.34 (`ti ti-*`), Font Awesome, Bootstrap Icons (di `public/assets/`, khusus halaman Bootstrap).
- **Auth/route:** grup `check.auth` memanggil API SSO eksternal (`UserApi::getMe`). Route preview Fase 1 berada di luar grup itu.
- **Referensi visual:** `docs/figma/renders/<nodeId>.png` adalah render ke-26 frame dari file `.fig` lokal (geometri, gambar, dan font asli), dipakai sebagai pembanding karena kuota Figma MCP habis. Ini **bukan** screenshot resmi Figma, jadi efek yang jarang (blend mode, mask) bisa sedikit berbeda.
