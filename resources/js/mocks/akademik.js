/**
 * Data master akademik IT Del (admin.pdf hlm. 9–14). Satu sumber untuk filter peran,
 * pilihan "Cakupan Data" di Hak Akses, dan daftar prodi di Struktur Organisasi.
 */

/** Urutan mengikuti dropdown Cakupan Data Dekan. */
export const faculties = [
    { code: 'FITE', name: 'Fakultas Informatika & Teknik Elektro' },
    { code: 'FTI', name: 'Fakultas Teknologi Industri' },
    { code: 'FB', name: 'Fakultas Bioteknologi' },
    { code: 'FV', name: 'Fakultas Vokasi' },
];

/** Urutan mengikuti dropdown Cakupan Data Kaprodi. `short` = nama di kartu bagan. */
export const programs = [
    { id: 'informatika', faculty: 'FITE', name: 'S1 Informatika', kaprodi: 'Kaprodi Informatika' },
    { id: 'sistem-informasi', faculty: 'FITE', name: 'S1 Sistem Informasi', kaprodi: 'Kaprodi Sistem Informasi' },
    { id: 'teknik-elektro', faculty: 'FITE', name: 'S1 Teknik Elektro', kaprodi: 'Kaprodi Teknik Elektro' },
    { id: 'manajemen-rekayasa', faculty: 'FTI', name: 'S1 Manajemen Rekayasa', kaprodi: 'Kaprodi Manajemen Rekayasa' },
    { id: 'teknik-metalurgi', faculty: 'FTI', name: 'S1 Teknik Metalurgi', kaprodi: 'Kaprodi Teknik Metalurgi' },
    { id: 'teknologi-informasi', faculty: 'FV', name: 'D3 Teknologi Informasi', kaprodi: 'Kaprodi Teknologi Informasi' },
    { id: 'teknologi-komputer', faculty: 'FV', name: 'D3 Teknologi Komputer', kaprodi: 'Kaprodi Teknologi Komputer' },
    { id: 'trpl', faculty: 'FV', name: 'D4 Teknologi Rekayasa Perangkat Lunak', short: 'D4 Tek. Rekayasa Perangkat Lunak', kaprodi: 'Kaprodi Teknologi Rekayasa Perangkat Lunak' },
    { id: 'teknik-bioproses', faculty: 'FB', name: 'S1 Teknik Bioproses', kaprodi: 'Kaprodi Teknik Bioproses' },
    { id: 'bioteknologi', faculty: 'FB', name: 'S1 Bioteknologi', kaprodi: 'Kaprodi Bioteknologi' },
];

/** Urutan submenu Kaprodi pada filter peran (admin.pdf hlm. 10). */
export const kaprodiFilterOrder = [
    'informatika',
    'teknik-elektro',
    'teknik-bioproses',
    'bioteknologi',
    'teknologi-informasi',
    'teknologi-komputer',
    'sistem-informasi',
    'trpl',
    'manajemen-rekayasa',
    'teknik-metalurgi',
];

/** Urutan submenu Dekan pada filter peran. */
export const dekanFilterOrder = ['FV', 'FITE', 'FB', 'FTI'];

export const officials = [
    { id: 'rektor', label: 'Rektor', short: 'Rektor' },
    { id: 'wr-1', label: 'Wakil Rektor I', short: 'WR I' },
    { id: 'wr-2', label: 'Wakil Rektor II', short: 'WR II' },
    { id: 'wr-3', label: 'Wakil Rektor III', short: 'WR III' },
];

export const programLabel = (program) => `${program.faculty} · ${program.name}`;
export const facultyLabel = (faculty) => `${faculty.code} — ${faculty.name}`;
