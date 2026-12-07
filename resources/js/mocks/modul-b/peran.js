/**
 * Peran preview sisi User (Fase 1, tanpa login), dipakai bersama MoU dan PKS.
 * ⚠️ USULAN, belum sesuai PDM (K-5). Dipilih lewat `?peran=`: dekan (bawaan), dekan-terkunci
 * (varian "alternatif"), rektor, akreditator. Aturan unduh/cakupan = perilaku UI dari Figma.
 *
 * @typedef {{
 *   user: { id: number, name: string, role: 'user', initials: string }, // inisial avatar header (Figma 150:13753 dst.)
 *   subtitle: string,
 *   fakultasIds: string[]|null,        // cakupan; null = semua fakultas
 *   lockedScope: boolean,              // data & filter dikunci ke cakupan (varian alternatif)
 *   download: 'scope'|'all'|'none',    // scope = hanya naskah dalam cakupan; none = Akreditator
 *   access?: { from: string, to: string },
 * }} PreviewRole
 */

/** @type {Record<string, PreviewRole>} */
export const roles = {
    dekan: {
        user: { id: 21, name: 'Dekan FITE', role: 'user', initials: 'DK' },
        subtitle: 'Fakultas Informatika dan Teknik Elektro',
        fakultasIds: ['fite'],
        lockedScope: false,
        download: 'scope',
    },
    'dekan-terkunci': {
        user: { id: 21, name: 'Dekan FITE', role: 'user', initials: 'DK' },
        subtitle: 'Fakultas Informatika dan Teknik Elektro',
        fakultasIds: ['fite'],
        lockedScope: true,
        download: 'scope',
    },
    rektor: {
        user: { id: 22, name: 'Rektor', role: 'user', initials: 'RK' },
        subtitle: 'Semua fakultas',
        fakultasIds: null,
        lockedScope: false,
        download: 'all',
    },
    akreditator: {
        user: { id: 23, name: 'Akreditator', role: 'user', initials: 'AK' },
        subtitle: 'Akses s.d. 20 Januari 2027',
        fakultasIds: null,
        lockedScope: false,
        download: 'none',
        access: { from: '2026-11-20', to: '2027-01-20' },
    },
};

/** Profil header admin Modul B (Figma KSDAS: "Admin" / "Admin Kerja Sama" / avatar "AD"). */
export const adminProfile = { subtitle: 'Admin Kerja Sama', initials: 'AD' };
