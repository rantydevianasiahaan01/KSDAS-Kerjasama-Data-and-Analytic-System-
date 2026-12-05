import { notifications } from './notifications';
import { roleOptions, statusOptions } from './role-tree';
import { sdiDirectory } from './sdi-directory';
import { adminUser } from './session';

/**
 * Daftar hak akses (admin.pdf hlm. 9). Baris & urutan persis mengikuti mockup.
 * - peran: 'admin' | 'pejabat' | 'dekan' | 'kaprodi' | 'pegawai'
 * - scope: lingkup peran (lihat mocks/role-tree.js), null untuk admin/pegawai
 * - akses: 'admin' (kelola naskah, data, hak akses) | 'user' (sesuai peran & cakupan)
 * @typedef {{ id: number, name: string, email: string, peran: string, scope: string|null, akses: 'admin'|'user', jabatan: string, cakupan: string, status: 'active'|'inactive' }} AccessAccount
 */

/** @type {AccessAccount[]} */
const accounts = [
    {
        id: 1,
        name: 'Dr. Ellyas Alga Nainggolan',
        email: 'ellyas.nainggolan@del.ac.id',
        peran: 'pejabat',
        scope: 'wr-3',
        akses: 'admin',
        jabatan: 'Wakil Rektor III',
        cakupan: 'Seluruh Institusi',
        status: 'active',
    },
    {
        id: 2,
        name: 'Samuel Tampubolon',
        email: 'samuel.tampubolon@del.ac.id',
        peran: 'admin',
        scope: null,
        akses: 'admin',
        jabatan: 'Kepala Biro Kerja Sama',
        cakupan: 'Seluruh Institusi',
        status: 'active',
    },
    {
        id: 3,
        name: 'Dr. Arnaldo Marulitua Sinaga',
        email: 'arnaldo.sinaga@del.ac.id',
        peran: 'pejabat',
        scope: 'rektor',
        akses: 'user',
        jabatan: 'Rektor',
        cakupan: 'Seluruh Institusi',
        status: 'active',
    },
    {
        id: 4,
        name: 'Indra Hartarto Tambunan, Ph.D.',
        email: 'indra.tambunan@del.ac.id',
        peran: 'dekan',
        scope: 'fite',
        akses: 'user',
        jabatan: 'Dekan FITE',
        cakupan: 'Fakultas FITE',
        status: 'active',
    },
    {
        id: 5,
        name: 'Ranty Deviana Siahaan, S.Kom., M.Eng.',
        email: 'ranty.siahaan@del.ac.id',
        peran: 'kaprodi',
        scope: 'informatika',
        akses: 'user',
        jabatan: 'Kaprodi',
        cakupan: 'FITE · S1 Informatika',
        status: 'active',
    },
    { id: 6, name: 'Togu Novriansyah Turnip', email: 'togu.turnip@del.ac.id', peran: 'pegawai', scope: null, akses: 'user', jabatan: 'Pegawai', cakupan: 'FV · D4 TRPL', status: 'active' },
    {
        id: 7,
        name: 'Dr. Humasak T. A. Simanjuntak',
        email: 'humasak.simanjuntak@del.ac.id',
        peran: 'dekan',
        scope: 'fite',
        akses: 'user',
        jabatan: 'Mantan Dekan FITE',
        cakupan: 'Fakultas FITE',
        status: 'inactive',
    },
];

export default {
    layout: { user: adminUser, notifications },
    accounts,
    roleOptions,
    statusOptions,
    directory: sdiDirectory,
};
