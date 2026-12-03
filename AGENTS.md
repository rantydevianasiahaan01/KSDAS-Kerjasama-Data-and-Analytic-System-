# AGENTS.md — Panduan Proyek Web (Fase 1: Frontend Focus)

## 1. Gambaran Proyek & Tech Stack
Proyek ini adalah aplikasi web berbasis **template Laravel + Livewire + React** yang sudah tersedia di repository ini.
- **Fase Saat Ini:** FASE 1 — IMPLEMENTASI FRONTEND SAJA (dari desain Figma ke komponen React + integrasi view template).
- **Sumber Desain:** Figma (link spesifik ada di `TASK.md`).
- **Keputusan tim (27 Nov 2026):** template dari bang Abdul (Livewire + Bootstrap) tidak membawa React, sehingga stack React dipasang ulang (React 19, Vite 8, Tailwind v4, JavaScript) dengan pola **Livewire sebagai pembungkus + React**. Halaman Livewire/Bootstrap lama tetap dipertahankan. Detail cara mount ada di `docs/DESIGN.md` § 4.

## 2. Aturan Wajib Sebelum Mulai Coding (Pre-Flight Check)
Karena proyek ini menggunakan template yang sudah ada, **JANGAN menebak struktur folder atau menginstal ulang framework**. Sebelum menulis kode apa pun, wajib periksa:
1. `package.json` & `composer.json` (cek versi React, Tailwind/CSS library, Livewire, dan library UI yang sudah terpasang).
2. `vite.config.js` / `vite.config.ts` (cek entry point React dan cara build aset).
3. `resources/views/` & `resources/js/` (pahami bagaimana komponen React di-mount atau dihubungkan ke Blade/Livewire di template ini—misalnya lewat Vite mount point, MingleJS, atau Inertia/custom bridge).
4. File `docs/DESIGN.md` untuk standar visual dan design tokens.

## 3. Batasan Keras (Strict Constraints — FASE 1)
- **FOKUS FRONTEND SAJA:** DILARANG membuat/mengubah database migration, Eloquent Model, Seeder, atau business logic backend yang kompleks.
- **Data Dummy / Mock:** Semua data dinamis (list produk, user profile, statistik, tabel, dll.) wajib menggunakan **mock data** yang rapi di folder `resources/js/mocks/` (atau sesuaikan dengan struktur template). Strukturkan props komponen React dengan bersih agar nanti di Fase 2 mudah disambungkan dengan data asli dari Laravel/Livewire.
- **Route Sementara:** Jika perlu membuat halaman preview/route baru agar tampilan React bisa dibuka di browser, cukup buat route sederhana di `routes/web.php` yang me-return view/Livewire wrapper tanpa logic database.
- **JANGAN MENGARANG DESAIN:** Jika link Figma tidak bisa diakses (misalnya butuh login, Figma MCP belum terhubung, atau permission ditolak), **BERHENTI** dan beri tahu user agar memberikan akses/screenshot. Jangan membuat desain asal-asalan.
- **Konsistensi Template:** Gunakan styling system (misal Tailwind CSS) dan komponen UI yang sudah ada di template sebelum membuat komponen baru dari nol.

## 4. Perintah Verifikasi
Setiap selesai mengerjakan satu halaman/komponen, wajib jalankan verifikasi berikut:
- Build frontend tanpa error: `npm run build` (atau cek `package.json` untuk script build/typecheck/lint yang tersedia).
- Pastikan tidak ada error TypeScript/ESLint dan tidak ada console error.