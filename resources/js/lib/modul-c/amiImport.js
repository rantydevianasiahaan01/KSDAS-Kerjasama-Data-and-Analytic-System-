/**
 * Logika impor/ekspor data perhitungan SPMI/AMI (S4-04, persiapan US-3.2).
 * BE: AmiImportLivewire (periksa/simpan/batal) dan GET /modul-c/ekspor/ami, /modul-c/ami/template.
 * Sengaja tidak memuat rumus atau capaian AMI: angka hasil hitungan BE (`values`) tidak ditampilkan.
 */

/** Batas ukuran file impor bawaan (KB); nilai asli dikirim BE (`maxFileKb`, AmiImportLivewire::MAX_FILE_KB). */
export const DEFAULT_MAX_AMI_KB = 5120;

/** Filter dialog pilih file: hanya .xlsx. */
export const AMI_FILE_ACCEPT = '.xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

/** Pilihan "semua tahun" pada ekspor (tanpa parameter tahun_akademik). */
export const ALL_YEARS = 'Semua tahun akademik';

/** Cek awal sebelum diunggah (BE tetap memeriksa ulang). Pesan sama dengan AmiImportLivewire::guard(). */
export function validateAmiFile(file, maxKb = DEFAULT_MAX_AMI_KB) {
    if (!file) return 'Unggah file Excel terlebih dahulu.';
    // Tipe MIME dari browser bisa kosong, jadi yang dicek ekstensinya.
    if (!/\.xlsx$/i.test(file.name)) return 'File harus berformat .xlsx.';
    if (file.size > maxKb * 1024) return `Ukuran file maksimal ${Math.round(maxKb / 1024)} MB.`;
    return null;
}

/** Alamat ekspor data AMI; tanpa tahun = semua tahun akademik. */
export function buildAmiExportUrl(baseUrl, academicYearId = null) {
    if (academicYearId === null || academicYearId === undefined) return baseUrl;
    const params = new URLSearchParams({ tahun_akademik: String(academicYearId) });
    return `${baseUrl}?${params}`;
}

/**
 * Hasil pemeriksaan per baris. `action` dari BE: 'baru' | 'timpa' | null (null = ada error).
 * `className` = warna pil gaya Modul C (hijau/kuning/merah, sama dengan pil status komentar & naskah).
 */
const ROW_RESULTS = {
    baru: { key: 'baru', label: 'Baru', className: 'bg-badge-active-bg text-badge-active-fg' },
    timpa: { key: 'timpa', label: 'Menimpa data lama', className: 'bg-warning-soft text-warning-icon' },
    error: { key: 'error', label: 'Error', className: 'bg-danger-soft text-danger-text' },
};

/** Urutan pil ringkasan hasil pemeriksaan. */
export const RESULT_KINDS = [ROW_RESULTS.baru, ROW_RESULTS.timpa, ROW_RESULTS.error];

export function rowResult(row) {
    return row.errors?.length ? ROW_RESULTS.error : (ROW_RESULTS[row.action] ?? ROW_RESULTS.error);
}

/** "3 baris diperiksa: 2 baru, 1 menimpa data lama, 0 error." */
export function inspectionSummary({ total, baru, timpa, error }) {
    return `${total} baris diperiksa: ${baru} baru, ${timpa} menimpa data lama, ${error} error.`;
}

/** Pesan setelah simpan berhasil. */
export function savedMessage({ baru, timpa }) {
    return `Data AMI tersimpan: ${baru} baris baru, ${timpa} baris menimpa data lama.`;
}

/** Simpan hanya boleh bila file terbaca dan tidak ada baris error. */
export function canSavePreview(preview) {
    return Boolean(preview) && preview.fileErrors.length === 0 && preview.counts.error === 0 && preview.counts.total > 0;
}
