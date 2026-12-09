import { dekanFilterOrder, kaprodiFilterOrder, officials, programs } from './akademik';

/**
 * Pohon filter peran & filter status Hak Akses (admin.pdf hlm. 9–10).
 * value opsi daun berformat "peran:lingkup" sehingga mudah dicocokkan dengan data akun.
 * @typedef {{ value: string, label: string, children?: RoleOption[] }} RoleOption
 */

/** @type {RoleOption[]} */
export const roleOptions = [
    { value: 'all', label: 'Semua Peran' },
    { value: 'admin', label: 'Admin' },
    { value: 'pejabat', label: 'Pejabat', children: officials.map((official) => ({ value: `pejabat:${official.id}`, label: official.short })) },
    { value: 'dekan', label: 'Dekan', children: dekanFilterOrder.map((code) => ({ value: `dekan:${code.toLowerCase()}`, label: code })) },
    {
        value: 'kaprodi',
        label: 'Kaprodi',
        children: kaprodiFilterOrder.map((id) => ({ value: `kaprodi:${id}`, label: programs.find((program) => program.id === id).kaprodi })),
    },
    { value: 'pegawai', label: 'Pegawai' },
];

export const statusOptions = [
    { value: 'all', label: 'Semua Status' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Tidak Aktif' },
];
