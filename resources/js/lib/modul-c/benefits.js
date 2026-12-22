/**
 * Kategori manfaat. `id` = kode yang disimpan BE (CHECK chk_benefits_type, BenefitEvidenceService::TYPES) dan tidak
 * berubah; `label` & `description` mengikuti pilihan "Kategori manfaat" di Figma KSDAS (modal 105:1822), urutan desain.
 */
export const BENEFIT_TYPES = [
    { id: 'MAGANG', label: 'Magang / praktik kerja', description: 'Mahasiswa magang di pihak mitra' },
    { id: 'FASILITAS', label: 'Penggunaan fasilitas', description: 'Laboratorium, platform, atau peralatan mitra' },
    { id: 'BEASISWA', label: 'Beasiswa / pendanaan', description: 'Dana atau uang saku bagi penerima' },
    { id: 'KULIAH_TAMU', label: 'Dosen tamu / pelatihan', description: 'Pengajar atau pelatih dari mitra' },
    { id: 'RISET', label: 'Penelitian bersama', description: 'Publikasi, proyek, atau hibah bersama' },
    { id: 'LAINNYA', label: 'Lainnya', description: 'Manfaat lain yang dapat dibuktikan' },
    // ASUMSI: KUNJUNGAN masih ada di BE tetapi tidak ada di pilihan desain (kunjungan pindah ke tab "Kegiatan & Kunjungan").
    // Tidak ditawarkan untuk entri baru; entri lama tetap tampil "Kunjungan" dan nilainya tidak berubah saat diubah.
    { id: 'KUNJUNGAN', label: 'Kunjungan', description: 'Jenis lama, tidak dipakai untuk catatan baru', legacy: true },
];

export const benefitLabel = (id) => BENEFIT_TYPES.find((type) => type.id === id)?.label ?? id;

/** Pilihan kategori di form: kategori desain, ditambah jenis lama hanya bila entri yang diubah memakainya. */
export const categoryOptions = (currentType = null) => BENEFIT_TYPES.filter((type) => !type.legacy || type.id === currentType);

/** "08 Jun 2026" (format tanggal tabel di desain 154:1823); tanggal 'YYYY-MM-DD' dari BE, zona WIB. */
export function formatShortDate(value) {
    return new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', day: '2-digit', month: 'short', year: 'numeric' }).format(new Date(value));
}

/**
 * "DOC-05", "DOC-136": sama dengan kolom naskah.kode_dokumen Modul B ('DOC-' + id, minimal 2 angka), sehingga kode yang
 * terlihat sama dengan daftar & detail naskah (desain menulis "Doc-136"). Dibentuk dari id karena BE Modul C hanya mengirim id.
 */
export const documentCode = (document) => `DOC-${String(document.id).padStart(2, '0')}`;

/** Jumlah berkas bukti satu entri: tautan bukti (http/https) + PDF laporan; BE menyimpan paling banyak satu masing-masing. */
export const evidenceCount = (entry) => (isHttpLink(entry.link) ? 1 : 0) + (entry.report ? 1 : 0);

/**
 * BUG-C-004: apakah tombol "Unduh" PDF laporan entri ini boleh tampil. `downloadableDocumentIds` dikirim BE
 * (BenefitEvidenceLivewire) dengan aturan yang sama dengan route unduhan (ProdiScope, keputusan N22):
 * null = semua naskah boleh (admin/wr atau tanpa data BE), [] = tidak ada (mis. akun tanpa jabatan).
 * Yang dicek naskah asal entri (`entry.documentId`), termasuk bukti IA turunan di halaman MoU/PKS.
 */
export function canDownloadReport(entry, downloadableDocumentIds = null) {
    return downloadableDocumentIds === null || downloadableDocumentIds.some((id) => String(id) === String(entry.documentId));
}

/**
 * Angka kartu ringkasan (Figma 105:3767) yang bisa dihitung dari data BE:
 * files = jumlah berkas bukti, withEvidence = manfaat yang punya ≥ 1 bukti, percent = kelengkapan (dibulatkan).
 */
export function summarizeBenefits(entries) {
    const withEvidence = entries.filter((entry) => evidenceCount(entry) > 0).length;

    return {
        total: entries.length,
        files: entries.reduce((sum, entry) => sum + evidenceCount(entry), 0),
        withEvidence,
        percent: entries.length === 0 ? 0 : Math.round((withEvidence / entries.length) * 100),
    };
}

/** Hanya http/https, agar tautan seperti "javascript:" tidak pernah menjadi link yang bisa diklik. */
export function isHttpLink(value) {
    try {
        return ['http:', 'https:'].includes(new URL(value).protocol);
    } catch {
        return false;
    }
}

/**
 * Pesan kesalahan per kolom; objek kosong berarti valid. Nama kolom = nama field BE (date, type, description, link)
 * agar error dari BE tampil di tempat yang sama. Link boleh kosong (nullable).
 */
export function validateBenefit({ date, type, description, link = '' }) {
    const errors = {};
    if (!type) errors.type = 'Kategori manfaat wajib dipilih.';
    if (!description.trim()) errors.description = 'Uraian manfaat wajib diisi.';
    if (!date) errors.date = 'Periode mulai wajib diisi.';
    if (link.trim() && !isHttpLink(link.trim())) errors.link = 'Link harus diawali http:// atau https://.';
    return errors;
}

/** Batas ukuran PDF laporan bawaan (KB); nilai asli dikirim BE (`maxReportKb`). */
export const DEFAULT_MAX_REPORT_KB = 10240;

/**
 * Tanggal terbaru dulu; entri tanpa tanggal di akhir. ID dari BE berupa UUID, jadi tidak ikut diurutkan:
 * sort JavaScript stabil, sehingga entri bertanggal sama tetap mengikuti urutan dari server.
 */
export function sortByNewest(entries) {
    return [...entries].sort((a, b) => (b.date ?? '').localeCompare(a.date ?? ''));
}

/** Cek awal file laporan sebelum diunggah (BE tetap memeriksa ulang). Pesan sama dengan BenefitEvidenceLivewire. */
export function validateReportFile(file, maxKb = DEFAULT_MAX_REPORT_KB) {
    if (!file) return 'Pilih file PDF laporan tindak lanjut.';
    const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
    if (!isPdf) return 'Laporan harus berupa file PDF.';
    if (file.size > maxKb * 1024) return `Ukuran laporan maksimal ${Math.round(maxKb / 1024)} MB.`;
    return null;
}

/** "350 KB", "2,4 MB". */
export function formatFileSize(bytes) {
    if (!Number.isFinite(bytes)) return '';
    const format = (value) => value.toLocaleString('id-ID', { maximumFractionDigits: 1 });
    return bytes >= 1024 * 1024 ? `${format(bytes / (1024 * 1024))} MB` : `${format(Math.max(1, Math.round(bytes / 1024)))} KB`;
}

/**
 * Jenis bukti yang ada di BE (evidence_files.jenis_bukti): PDF laporan tindak lanjut & tautan bukti pendukung.
 * ASUMSI: jenis lain di desain (Dokumentasi foto, Daftar hadir, Surat tugas, Berita acara, …) belum ada di BE.
 */
export const EVIDENCE_KINDS = [
    { id: 'LAPORAN', label: 'Laporan tindak lanjut' },
    { id: 'TAUTAN', label: 'Tautan eksternal' },
];

export const evidenceKindLabel = (id) => EVIDENCE_KINDS.find((kind) => kind.id === id)?.label ?? id;

/**
 * Daftar berkas tab "Bukti Dukung" (Figma 105:3848 / 154:2017) dari entri manfaat: tiap entri punya paling banyak
 * satu PDF laporan dan satu tautan. Urut tanggal manfaat terbaru. `entry` = manfaat yang ditautkan.
 */
export function evidenceFiles(entries) {
    return sortByNewest(entries).flatMap((entry) => [
        ...(entry.report ? [{ key: `${entry.id}:laporan`, kind: 'LAPORAN', name: entry.report.name, size: entry.report.size, url: entry.report.url, entry }] : []),
        ...(isHttpLink(entry.link) ? [{ key: `${entry.id}:tautan`, kind: 'TAUTAN', name: entry.link, size: null, url: entry.link, entry }] : []),
    ]);
}

/** Saring berkas: `search` dicocokkan ke nama berkas & uraian manfaat (tanpa beda huruf besar/kecil), `kind` = ALL atau id jenis. */
export function filterEvidence(files, { search = '', kind = 'ALL' }) {
    const words = search.trim().toLowerCase();

    return files.filter((file) => (kind === 'ALL' || file.kind === kind) && (!words || `${file.name} ${file.entry.description}`.toLowerCase().includes(words)));
}

/**
 * Validasi modal Unggah Bukti Dukung. Harus memilih manfaat, lalu ada perubahan: PDF baru dipilih atau tautan diubah.
 * Nama kolom error: entry, report (sama dengan BE), link.
 */
export function validateEvidenceUpload({ entry, file, link, maxKb = DEFAULT_MAX_REPORT_KB }) {
    const errors = {};
    const nextLink = link.trim();
    if (!entry) {
        errors.entry = 'Pilih manfaat nyata yang ditautkan.';
        return errors;
    }
    if (file) {
        const fileError = validateReportFile(file, maxKb);
        if (fileError) errors.report = fileError;
    }
    if (nextLink && !isHttpLink(nextLink)) errors.link = 'Link harus diawali http:// atau https://.';
    if (!file && nextLink === (entry.link ?? '')) errors.report = 'Pilih berkas PDF atau isi tautan eksternal.';
    return errors;
}

/**
 * Alamat halaman Bukti Manfaat untuk satu naskah. Dipakai menu ⋮ daftar IA Modul B.
 * `action`: 'kegiatan' (form Catat kegiatan), 'manfaat' (form Catat manfaat), 'bukti' (unggah bukti), 'telusur' (tab Telusur Asesor), atau null.
 */
export const benefitEvidenceHref = (role, naskahId, action = null) =>
    `${role === 'admin' ? '/admin' : ''}/bukti-manfaat?naskah=${naskahId}${action ? `&buka=${action}` : ''}`;
