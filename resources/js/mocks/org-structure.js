import { faculties, programs } from './akademik';
import { layoutByRole } from './layout';

/**
 * Bagan Struktur Organisasi (admin.pdf hlm. 2–8), disusun per periode jabatan.
 * Tiap periode punya 4 tingkat: rektor → wakil → unit → fakultas (+ prodi).
 *
 * Node pejabat: { id, title, field, name, duties, pembina?, allowPembina? }
 * Node unit:    { id, title, name, subtitle, duties, emphasis? }
 * Node fakultas:{ id, code, name, dean, programs: [{ id, name }] }
 */
const facultyName = (code) => `${faculties.find((faculty) => faculty.code === code).name} (${code})`;
const facultyPrograms = (code) => programs.filter((program) => program.faculty === code).map((program) => ({ id: program.id, name: program.short ?? program.name }));

/** Urutan prodi di kartu FV mengikuti mockup (D4 lebih dulu). */
const fvPrograms = ['trpl', 'teknologi-informasi', 'teknologi-komputer'].map((id) => facultyPrograms('FV').find((program) => program.id === id));

function structure({ fiteDean = 'Indra Hartarto Tambunan, Ph.D.' } = {}) {
    return {
        rektor: [
            {
                id: 'rektor',
                title: 'REKTOR INSTITUT TEKNOLOGI DEL',
                field: 'Penandatangan Utama MoU',
                name: 'Prof. Dr. Arnaldo Marulitua Sinaga, S.T., M.InfoTech.',
                duties: 'Menandatangani MoU institusi dan menetapkan kebijakan kerja sama tingkat institut.',
            },
        ],
        wakil: [
            {
                id: 'wr-1',
                title: 'WAKIL REKTOR I',
                field: 'Akademik & Kemahasiswaan',
                name: 'Good Fried Panggabean, S.T., M.T., Ph.D.',
                duties: 'Koordinasi kurikulum kerja sama, MBKM, magang bersertifikat & pertukaran mahasiswa.',
            },
            {
                id: 'wr-2',
                title: 'WAKIL REKTOR II',
                field: 'Keuangan & Sumber Daya',
                name: 'Dr. Lisbeth Marianna Simanjuntak',
                duties: 'Tata kelola anggaran kerja sama, sarana laboratorium bersama mitra & SDM pendukung.',
            },
            {
                id: 'wr-3',
                title: 'WAKIL REKTOR III',
                field: 'Kemitraan & Inovasi',
                name: 'Dr. Ellyas Alga Nainggolan, S.TP., M.Sc., Ph.D.',
                duties: 'Membawahi Biro Kerja Sama (UKS), negosiasi mitra strategis & penanggung jawab IKU 6.',
                pembina: true,
                allowPembina: true,
            },
        ],
        unit: [
            {
                id: 'spm',
                title: 'UNIT PENJAMINAN MUTU',
                name: 'Satuan Penjaminan Mutu (SPM)',
                subtitle: 'Penyelenggara SPMI & Auditor Mutu (AMI)',
                duties: 'Audit berkala seluruh naskah kerja sama, memantau siklus PPEPP & capaian 6 indikator AMI tiap program studi.',
            },
            {
                id: 'lppm',
                title: 'UNIT PELAKSANA KEMITRAAN',
                name: 'Lembaga Penelitian & PKM (LPPM)',
                subtitle: 'Pusat Riset Bersama & Pengabdian',
                duties: 'Koordinasi riset bersama (joint research), publikasi bersama, pengabdian masyarakat & hilirisasi inovasi ke industri mitra.',
            },
            {
                id: 'uks',
                title: 'UNIT OPERASIONAL KERJA SAMA',
                name: 'Biro Kerja Sama & Kemitraan (UKS)',
                subtitle: 'Admin Operasional Sistem KSDAS',
                duties: 'Mengelola arsip MoU/PKS/IA, verifikasi data unggahan & impor Excel, memantau masa berlaku H-30 & tindak lanjut komentar.',
                emphasis: true,
            },
        ],
        fakultas: [
            { id: 'fite', code: 'FITE', name: facultyName('FITE'), dean: fiteDean, programs: facultyPrograms('FITE') },
            { id: 'fti', code: 'FTI', name: facultyName('FTI'), dean: 'Dr. Fitriani T. R. Silalahi, M.Si.', programs: facultyPrograms('FTI') },
            { id: 'fb', code: 'FB', name: facultyName('FB'), dean: 'Dr. Merry M. Martgrita, M.Si.', programs: facultyPrograms('FB') },
            { id: 'fv', code: 'FV', name: facultyName('FV'), dean: 'Riyanthi A. Sianturi, S.Sos., M.Ds.', programs: fvPrograms },
        ],
    };
}

/**
 * Periode terbaru lebih dulu. Arsip = salinan dummy; periode 2021–2025 memakai
 * "Mantan Dekan FITE" dari tabel Hak Akses agar perbedaannya terlihat.
 */
export const periods = [
    { id: '2025-2029', start: 2025, end: 2029, status: 'aktif', levels: structure() },
    { id: '2021-2025', start: 2021, end: 2025, status: 'arsip', levels: structure({ fiteDean: 'Dr. Humasak T. A. Simanjuntak' }) },
    { id: '2017-2021', start: 2017, end: 2021, status: 'arsip', levels: structure({ fiteDean: 'Dr. Humasak T. A. Simanjuntak' }) },
];

export default {
    layoutByRole,
    periods,
};
