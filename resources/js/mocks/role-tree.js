/**
 * Pohon filter peran (frame #6–#8) dan filter status (frame #9).
 * value opsi daun berformat "peran:lingkup" sehingga mudah dicocokkan dengan data akun.
 * @typedef {{ value: string, label: string, children?: RoleOption[] }} RoleOption
 */

const kaprodi = [
    ['informatika', 'Informatika'],
    ['teknik-elektro', 'Teknik Elektro'],
    ['teknik-bioproses', 'Teknik Bioproses'],
    ['bioteknologi', 'Bioteknologi'],
    ['teknologi-informasi', 'Teknologi Informasi'],
    ['teknologi-komputer', 'Teknologi Komputer'],
    ['sistem-informasi', 'Sistem Informasi'],
    ['trpl', 'Teknologi Rekayasa Perangkat Lunak'],
    ['manajemen-rekayasa', 'Manajemen Rekayasa'],
    ['teknik-metalurgi', 'Teknik Metalurgi'],
];

/** @type {RoleOption[]} */
export const roleOptions = [
    { value: 'all', label: 'Semua peran' },
    { value: 'admin', label: 'Admin' },
    {
        value: 'pejabat',
        label: 'Pejabat',
        children: [
            { value: 'pejabat:rektor', label: 'Rektor' },
            { value: 'pejabat:wr-1', label: 'WR 1' },
            { value: 'pejabat:wr-2', label: 'WR 2' },
        ],
    },
    {
        value: 'dekan',
        label: 'Dekan',
        children: [
            { value: 'dekan:fv', label: 'FV' },
            { value: 'dekan:fite', label: 'FITE' },
            { value: 'dekan:fb', label: 'FB' },
            { value: 'dekan:fti', label: 'FTI' },
        ],
    },
    {
        value: 'kaprodi',
        label: 'Kaprodi',
        children: kaprodi.map(([scope, name]) => ({ value: `kaprodi:${scope}`, label: `Kaprodi ${name}` })),
    },
];

/** I-4: label filter "Nonaktif", badge tabel "Tidak Aktif" — keduanya mengikuti Figma. */
export const statusOptions = [
    { value: 'all', label: 'Semua status' },
    { value: 'active', label: 'Aktif' },
    { value: 'inactive', label: 'Nonaktif' },
];
