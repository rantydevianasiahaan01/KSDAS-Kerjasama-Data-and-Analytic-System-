/** Jenis manfaat mengikuti kolom kegiatan_hasil.jenis_manfaat (schema_modul_c). */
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

export function sortByNewest(entries) {
    return [...entries].sort((a, b) => b.date.localeCompare(a.date) || b.id - a.id);
}
