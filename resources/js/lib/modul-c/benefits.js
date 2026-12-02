/** Jenis manfaat = CHECK chk_benefits_type di tabel benefits (BenefitEvidenceService::TYPES). */
export const BENEFIT_TYPES = [
    { id: 'MAGANG', label: 'Magang' },
    { id: 'FASILITAS', label: 'Fasilitas' },
    { id: 'KUNJUNGAN', label: 'Kunjungan' },
    { id: 'KULIAH_TAMU', label: 'Kuliah Tamu' },
    { id: 'RISET', label: 'Riset' },
    { id: 'BEASISWA', label: 'Beasiswa' },
    { id: 'LAINNYA', label: 'Lainnya' },
];

export const benefitLabel = (id) => BENEFIT_TYPES.find((type) => type.id === id)?.label ?? id;

/** Hanya http/https, agar tautan seperti "javascript:" tidak pernah menjadi link yang bisa diklik. */
export function isHttpLink(value) {
    try {
        return ['http:', 'https:'].includes(new URL(value).protocol);
    } catch {
        return false;
    }
}

/** Pesan kesalahan per kolom; objek kosong berarti valid. Link boleh kosong (bukti_dukung_url nullable). */
export function validateBenefit({ date, type, description, link }) {
    const errors = {};
    if (!date) errors.date = 'Tanggal wajib diisi.';
    if (!type) errors.type = 'Jenis manfaat wajib dipilih.';
    if (!description.trim()) errors.description = 'Deskripsi wajib diisi.';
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
