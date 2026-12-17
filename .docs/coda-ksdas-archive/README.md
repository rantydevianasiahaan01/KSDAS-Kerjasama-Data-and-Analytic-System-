# Arsip Offline Coda — Proyek KSDAS (Modul B, Kelompok 1)

Folder ini berisi salinan penuh (**100% offline**) dari seluruh dokumentasi proyek **KSDAS (Kerjasama Data and Analytic System)** yang sebelumnya dikelola di Coda/Superhuman (`Proyek KSDAS — Sprint 1 s.d. Sprint 7`).

## Ringkasan Isi Arsip

| Komponen | Jumlah | Lokasi |
|---|---|---|
| Halaman & Subhalaman Coda | **134 halaman** | `index.html` |
| Tabel | **248 tabel** | Tertanam di `index.html` |
| Gambar & Diagram (PNG/JPG/JPEG) | **148 gambar** | `assets/` |
| Lampiran Berkas (`.drawio`, `.docx`, `.xlsx`, `.pdf`, `.zip`, `.sql`) | **60 berkas** (77 tautan) | `files/` |

---

## Cara Menjalankan / Membuka Arsip HTML

> **Catatan:** GitHub hanya menampilkan kode sumber HTML jika `index.html` diklik langsung di web GitHub. Untuk membukanya secara interaktif (lengkap dengan navigasi sidebar, gambar, dan tombol unduh lampiran), jalankan secara lokal di komputer dengan salah satu cara berikut.

### Cara 1 — Langsung Buka di Browser (Paling Mudah, Tanpa Instalasi)

1. **Clone repositori** ini (atau klik tombol hijau **`<> Code` → `Download ZIP`** di GitHub lalu ekstrak):
   ```bash
   git clone https://github.com/rantydevianasiahaan01/KSDAS-Kerjasama-Data-and-Analytic-System-.git
   cd KSDAS-Kerjasama-Data-and-Analytic-System-
   git checkout modul-b-kelompok1
   ```
2. Buka folder **`.docs/coda-ksdas-archive/`** di Finder (macOS) atau File Explorer (Windows).
3. **Klik dua kali (double-click)** file **`index.html`**, atau klik kanan → **Open With → Google Chrome / Edge / Safari / Firefox**.

*(Pastikan folder `assets/` dan `files/` tetap berada satu folder bersama `index.html` agar seluruh gambar dan tautan unduhan berfungsi.)*

---

### Cara 2 — Jalankan Melalui Server Lokal (Opsional)

Jika ingin membuka lewat `http://localhost` (misalnya dari terminal):

```bash
cd .docs/coda-ksdas-archive
python3 -m http.server 8080
```
*(Alternatif bila memakai PHP: `php -S 127.0.0.1:8080`)*

Lalu buka browser ke:
**`http://localhost:8080`**

---

## Panduan Navigasi di Dalam Halaman HTML

- **Sidebar Kiri:** Menampilkan struktur pohon halaman persis seperti di Coda (`Proyek KSDAS` → `Tim dan Peran`, `Analisis Kebutuhan`, `Product Backlog`, `Sprint 1–7`, `Manajemen Risiko`, `Arsip Notulen`, `Quick Access`).
- **Pencarian Instan:** Ketik kata kunci pada kotak pencarian di kiri atas (atau tekan tombol **`/`** di keyboard) untuk mencari judul, isi halaman, maupun nama berkas di seluruh 134 halaman.
- **Mode Tampilan:**
  - **`Per Halaman`**: Membaca satu halaman pada satu waktu (seperti Coda).
  - **`Semua Halaman`**: Menampilkan seluruh 134 halaman dalam satu guliran panjang (cocok untuk membaca cepat atau cetak/PDF via `Ctrl+P` / `Cmd+P`).
- **Semua File & Lampiran (`77`):** Klik tombol pintas di sidebar kiri untuk melihat daftar terpusat seluruh file `.drawio`, `.docx`, `.xlsx`, dan `.pdf` beserta halaman asalnya.
- **Tema Tampilan:** Klik tombol **`Light` / `Dark`** di pojok kiri atas untuk mengganti tema gelap/terang.
- **Zoom Gambar:** Klik gambar mana saja untuk memperbesar (*lightbox*), lalu klik lagi atau tekan **`Esc`** untuk menutup.

---

## Cara Membuka File Lampiran `.drawio`

Seluruh diagram (`Use Case`, `Activity`, `CDM`, `ERD`, `PDM`, `Arsitektur`) tersimpan di folder `files/` dalam format `.drawio`. Untuk membukanya:
1. Unduh file `.drawio` dengan mengklik kartu file pada halaman terkait (atau langsung dari folder `files/`).
2. Buka **[app.diagrams.net](https://app.diagrams.net/)** di browser (atau aplikasi desktop **draw.io**), lalu pilih **Open Existing Diagram** / tarik (*drag & drop*) file `.drawio` ke jendela browser.
