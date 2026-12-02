import { layoutByRole } from '../layout';

/**
 * Data contoh (fiktif) halaman Analisis Modul C. Nama & jumlah prodi mengikuti panel filter Figma.
 * @typedef {{ id: string, name: string }} Program
 * @typedef {{ id: number, type: 'LoI'|'MoU'|'MoA'|'PKS'|'CA'|'IA', title: string, partnerId: number,
 *   partnerScope: 'nasional'|'lokal'|'internasional', startDate: string, endDate: string|null,
 *   programIds: string[] }} AnalysisDocument
 */

/** @type {Program[]} */
const programs = [
    { id: 'informatika', name: 'S1 Informatika' },
    { id: 'sistem-informasi', name: 'S1 Sistem Informasi' },
    { id: 'teknik-elektro', name: 'S1 Teknik Elektro' },
    { id: 'teknik-metalurgi', name: 'S1 Teknik Metalurgi' },
    { id: 'manajemen-rekayasa', name: 'S1 Manajemen Rekayasa' },
    { id: 'teknik-bioproses', name: 'S1 Teknik Bioproses' },
    { id: 'bioteknologi', name: 'S1 Bioteknologi' },
    { id: 'trpl', name: 'D4 Teknologi Rekayasa Perangkat Lunak' },
    { id: 'teknologi-informasi', name: 'D3 Teknologi Informasi' },
    { id: 'teknologi-komputer', name: 'D3 Teknologi Komputer' },
];

/** @type {AnalysisDocument[]} */
const documents = [
    { id: 1, type: 'MoU', title: 'Naskah contoh 1', partnerId: 1, partnerScope: 'nasional', startDate: '2024-01-12', endDate: '2028-01-12', programIds: ['informatika', 'sistem-informasi', 'teknik-elektro'] },
    { id: 2, type: 'PKS', title: 'Naskah contoh 2', partnerId: 1, partnerScope: 'nasional', startDate: '2024-03-01', endDate: '2027-03-01', programIds: ['informatika'] },
    { id: 3, type: 'IA', title: 'Naskah contoh 3', partnerId: 1, partnerScope: 'nasional', startDate: '2025-02-10', endDate: '2027-02-10', programIds: ['informatika', 'trpl', 'teknologi-informasi'] },
    { id: 4, type: 'MoU', title: 'Naskah contoh 4', partnerId: 2, partnerScope: 'internasional', startDate: '2023-06-01', endDate: '2028-06-01', programIds: ['informatika', 'teknik-elektro'] },
    { id: 5, type: 'MoU', title: 'Naskah contoh 5', partnerId: 3, partnerScope: 'lokal', startDate: '2022-08-15', endDate: '2026-12-20', programIds: ['manajemen-rekayasa', 'sistem-informasi'] },
    { id: 6, type: 'PKS', title: 'Naskah contoh 6', partnerId: 3, partnerScope: 'lokal', startDate: '2023-01-20', endDate: '2026-12-11', programIds: ['manajemen-rekayasa'] },
    { id: 7, type: 'PKS', title: 'Naskah contoh 7', partnerId: 4, partnerScope: 'nasional', startDate: '2022-11-01', endDate: '2026-11-01', programIds: ['bioteknologi', 'teknik-bioproses'] },
    { id: 8, type: 'IA', title: 'Naskah contoh 8', partnerId: 4, partnerScope: 'nasional', startDate: '2025-05-05', endDate: '2027-05-05', programIds: ['teknik-bioproses'] },
    { id: 9, type: 'MoU', title: 'Naskah contoh 9', partnerId: 5, partnerScope: 'nasional', startDate: '2025-07-01', endDate: '2029-07-01', programIds: ['teknik-metalurgi', 'teknik-elektro'] },
    { id: 10, type: 'PKS', title: 'Naskah contoh 10', partnerId: 5, partnerScope: 'nasional', startDate: '2025-09-12', endDate: '2028-09-12', programIds: ['teknik-metalurgi'] },
    { id: 11, type: 'PKS', title: 'Naskah contoh 11', partnerId: 6, partnerScope: 'internasional', startDate: '2026-02-02', endDate: '2029-02-02', programIds: ['bioteknologi'] },
    { id: 12, type: 'IA', title: 'Naskah contoh 12', partnerId: 7, partnerScope: 'lokal', startDate: '2026-04-18', endDate: '2027-04-18', programIds: ['trpl', 'teknologi-informasi'] },
    { id: 13, type: 'MoU', title: 'Naskah contoh 13', partnerId: 8, partnerScope: 'nasional', startDate: '2026-05-30', endDate: null, programIds: ['teknologi-komputer', 'teknologi-informasi'] },
    { id: 14, type: 'IA', title: 'Naskah contoh 14', partnerId: 2, partnerScope: 'internasional', startDate: '2026-08-21', endDate: '2027-08-21', programIds: ['teknik-elektro'] },
    { id: 15, type: 'PKS', title: 'Naskah contoh 15', partnerId: 9, partnerScope: 'lokal', startDate: '2022-03-10', endDate: '2025-03-10', programIds: ['sistem-informasi'] },
    { id: 16, type: 'IA', title: 'Naskah contoh 16', partnerId: 8, partnerScope: 'nasional', startDate: '2024-10-07', endDate: '2026-10-07', programIds: ['teknologi-komputer'] },
];

/**
 * `defaultProgramIds`: prodi yang otomatis tercentang (prodi sendiri saat Kaprodi login, dari sesi login/BE).
 * Kosong = semua prodi sesuai otorisasi. Uji manual Kaprodi: isi sementara `['informatika']`, jangan di-commit.
 */
export default { layoutByRole, programs, documents, defaultProgramIds: [] };
