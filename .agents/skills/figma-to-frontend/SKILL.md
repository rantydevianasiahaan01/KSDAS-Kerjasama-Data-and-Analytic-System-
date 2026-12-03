---
name: figma-to-frontend
description: Gunakan skill ini setiap kali diminta mengunjungi link Figma, mengekstrak design tokens/layout, dan mengimplementasikan tampilan UI frontend ke komponen React dalam template Laravel + Livewire.
---

# SOP Implementasi Desain Figma ke Frontend (React + Laravel/Livewire)

Ikuti langkah-langkah berikut secara berurutan setiap kali mengimplementasikan halaman atau komponen dari Figma:

## Langkah 1: Kunjungi & Ekstrak Desain Figma
1. Buka/baca link atau Node ID Figma yang diberikan di `TASK.md` atau prompt user menggunakan tool Figma (Figma MCP / Browser tool) yang tersedia.
2. Jika akses Figma gagal atau diblokir, hentikan proses dan laporkan error spesifik ke user (jangan menebak desain).
3. Catat detail desain berikut sebelum menulis kode:
   - **Design Tokens:** Warna utama/sekunder, warna teks, background, border radius, shadow, dan font family/ukuran.
   - **Layout & Spacing:** Grid, flexbox, gap, padding, margin, serta versi responsive (Desktop vs Mobile jika ada di Figma).
   - **Interaktivitas & State:** Hover state, active state, empty state, loading state, modal/dropdown.
   - **Aset:** Ikon (cek apakah proyek sudah punya Lucide/Heroicons yang cocok, atau perlu export SVG) dan gambar (gunakan placeholder image jika aset belum di-export).
4. Update ringkasan token warna/tipografi ke `docs/DESIGN.md` agar konsisten untuk halaman berikutnya.

## Langkah 2: Analisis Integrasi dengan Template
1. Cek bagaimana halaman lain pada template ini me-render React di dalam Laravel/Livewire (misal: `<div id="...">`, Blade directive, atau Livewire component wrapper).
2. Ikuti pola penamaan file, struktur folder komponen (misal `components/`, `pages/`, `layouts/`), dan konvensi CSS/Tailwind yang sudah dipakai template.

## Langkah 3: Implementasi Komponen React (Frontend Only)
1. Pecah UI dari Figma menjadi komponen React yang modular dan reusable (contoh: `Navbar`, `Sidebar`, `StatCard`, `DataTable`, dll.).
2. Pisahkan data dummy ke dalam file terpisah di folder mock data (misal `resources/js/mocks/...`).
3. Pastikan komponen menerima data melalui `props` dengan struktur yang masuk akal agar di Fase Backend nanti data dari Livewire/Laravel tinggal dioper ke React tanpa merombak ulang komponen.
4. Implementasikan tampilan hingga presisi dengan Figma (warna, jarak, tipografi, dan responsivitas mobile/desktop).
5. Hubungkan komponen React tersebut ke Blade/Livewire view agar bisa diakses di browser melalui route web Laravel.

## Langkah 4: Verifikasi Kualitas
1. Jalankan `npm run build` (dan `npm run lint` / `tsc --noEmit` jika tersedia di `package.json`).
2. Pastikan tidak ada broken import, warning fatal, atau layout yang berantakan.
3. Laporkan ke user:
   - File mana saja yang dibuat/diubah.
   - URL route lokal untuk melihat hasil tampilannya.
   - Daftar aset/gambar (jika ada) yang masih memakai placeholder dan perlu di-export manual dari Figma.