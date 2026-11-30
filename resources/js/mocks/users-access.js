import { notifications } from './notifications';
import { roleOptions, statusOptions } from './role-tree';
import { adminUser } from './session';

/**
 * Daftar akun hak akses (frame #4). Nama & jabatan pejabat mengikuti frame Struktur Organisasi;
 * baris "Samuel Tampubolon" mengikuti baris pertama tabel Figma.
 * @typedef {{ id: number, name: string, username: string, position: string, unit: string, role: 'admin'|'pejabat'|'dekan'|'kaprodi', scope: string|null, status: 'active'|'inactive' }} AccessAccount
 */

/** @type {AccessAccount[]} */
const accounts = [
    { id: 1, name: 'Samuel Tampubolon', username: 'samuel.tampubolon', position: 'Kepala Biro Kerja Sama', unit: 'FTI / S1 Manajemen Rekayasa', role: 'admin', scope: null, status: 'active' },
    { id: 2, name: 'Prof. Dr. Arnaldo Marulitua Sinaga', username: 'arnaldo.sinaga', position: 'Rektor', unit: 'Rektorat', role: 'pejabat', scope: 'rektor', status: 'active' },
    { id: 3, name: 'Good Fried Panggabean, Ph.D.', username: 'goodfried.panggabean', position: 'Wakil Rektor 1', unit: 'Rektorat', role: 'pejabat', scope: 'wr-1', status: 'active' },
    { id: 4, name: 'Dr. Lisbeth Marianna Simajuntak', username: 'lisbeth.simajuntak', position: 'Wakil Rektor 2', unit: 'Rektorat', role: 'pejabat', scope: 'wr-2', status: 'active' },
    { id: 5, name: 'Indra Hartarto Tambunan, Ph.D.', username: 'indra.tambunan', position: 'Dekan', unit: 'FITE', role: 'dekan', scope: 'fite', status: 'active' },
    { id: 6, name: 'Dr. Fitriani Tupa Ronauli Silalahi', username: 'fitriani.silalahi', position: 'Dekan', unit: 'FTI', role: 'dekan', scope: 'fti', status: 'active' },
    { id: 7, name: 'Dr. Merry Meryam Martgrita', username: 'merry.martgrita', position: 'Dekan', unit: 'FB', role: 'dekan', scope: 'fb', status: 'inactive' },
    { id: 8, name: 'Riyanthi Angrainy Sianturi', username: 'riyanthi.sianturi', position: 'Dekan', unit: 'FV', role: 'dekan', scope: 'fv', status: 'active' },
    { id: 9, name: 'Dr Gideon', username: 'gideon', position: 'Kaprodi', unit: 'FITE / S1 Informatika', role: 'kaprodi', scope: 'informatika', status: 'active' },
    { id: 10, name: 'Samuel Tampubolon', username: 'samuel.t', position: 'Kaprodi', unit: 'FV / D4 Teknologi Rekayasa Perangkat Lunak', role: 'kaprodi', scope: 'trpl', status: 'inactive' },
];

/** Pilihan isian modal "Tambahkan Hak Akses" (frame #10). */
const formOptions = {
    people: ['Samuel Tampubolon', 'Dr Gideon', 'Ranty Deviana Siahaan', 'Budi S.', 'Rina A.'],
    positions: ['Kepala Biro Kerja Sama', 'Rektor', 'Wakil Rektor 1', 'Wakil Rektor 2', 'Dekan', 'Kaprodi'],
    units: ['Rektorat', 'FITE', 'FTI', 'FB', 'FV', ...roleOptions.find((option) => option.value === 'kaprodi').children.map((child) => child.label.replace('Kaprodi ', 'Prodi '))],
    accessLevels: ['Admin', 'Pejabat', 'Dekan', 'Kaprodi'],
};

export default {
    layout: { user: adminUser, notifications },
    accounts,
    roleOptions,
    statusOptions,
    formOptions,
};
