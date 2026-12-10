import { faculties, facultyLabel, officials, programLabel, programs } from '../../mocks/akademik';

/**
 * Aturan modal Tambah Akses (admin.pdf hlm. 10–14).
 * Pilihan "Cakupan Data" bergantung pada Peran:
 *   Kaprodi → 10 prodi, Dekan → 4 fakultas, Pejabat → WR I–III, Admin/Pegawai → tidak perlu.
 */
export const peranOptions = [
    { value: 'admin', label: 'Admin' },
    { value: 'pejabat', label: 'Pejabat' },
    { value: 'dekan', label: 'Dekan' },
    { value: 'kaprodi', label: 'Kaprodi' },
    { value: 'pegawai', label: 'Pegawai' },
];

export const aksesOptions = [
    { value: 'admin', title: 'Admin', description: 'Kelola naskah, data, & hak akses' },
    { value: 'user', title: 'User', description: 'Akses data sesuai peran & cakupan' },
];

export const needsScope = (peran) => peran === 'pejabat' || peran === 'dekan' || peran === 'kaprodi';

/** Pilihan Cakupan Data per peran. `currentScope` di luar daftar (mis. Rektor saat mengubah data lama) tetap disertakan. */
export function cakupanOptions(peran, currentScope = null) {
    let options = [];
    if (peran === 'kaprodi') options = programs.map((program) => ({ value: program.id, label: programLabel(program) }));
    if (peran === 'dekan') options = faculties.map((faculty) => ({ value: faculty.code.toLowerCase(), label: facultyLabel(faculty) }));
    if (peran === 'pejabat') options = officials.filter((official) => official.id !== 'rektor').map((official) => ({ value: official.id, label: official.label }));

    const extra = peran === 'pejabat' && currentScope && !options.some((option) => option.value === currentScope) ? officials.find((official) => official.id === currentScope) : null;
    return extra ? [{ value: extra.id, label: extra.label }, ...options] : options;
}

/** Teks kolom "Peran & Akses" (jabatan) dan "Cakupan Data" dari peran + lingkup. */
export function describeAccess(peran, scope) {
    if (peran === 'pejabat') return { jabatan: officials.find((official) => official.id === scope)?.label ?? 'Pejabat', cakupan: 'Seluruh Institusi' };
    if (peran === 'dekan') {
        const code = scope.toUpperCase();
        return { jabatan: `Dekan ${code}`, cakupan: `Fakultas ${code}` };
    }
    if (peran === 'kaprodi') return { jabatan: 'Kaprodi', cakupan: programLabel(programs.find((program) => program.id === scope)) };
    if (peran === 'admin') return { jabatan: 'Admin Kerja Sama', cakupan: 'Seluruh Institusi' };
    return { jabatan: 'Pegawai', cakupan: 'Sesuai unit kerja' };
}

/** Cocokkan akun dengan filter peran ("all", "admin", "pejabat:wr-1", ...). Filter Admin juga mencakup hak akses Admin. */
export function matchesRole(account, filter) {
    if (filter === 'all') return true;
    if (filter === 'admin') return account.peran === 'admin' || account.akses === 'admin';
    if (!filter.includes(':')) return account.peran === filter;
    return `${account.peran}:${account.scope}` === filter;
}
