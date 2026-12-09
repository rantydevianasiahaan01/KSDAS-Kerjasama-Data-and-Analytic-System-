import pksDetail from './pks-detail';
import { roles } from './peran';

const minutesAgo = (minutes) => new Date(Date.now() - minutes * 60_000).toISOString();

/**
 * Mock Daftar PKS User (Figma 2001:15058 dan state-nya s.d. 2001:17947, panel Komentar 2001:15273).
 * ⚠️ USULAN, belum sesuai PDM.
 * Notifikasi = frame baru "Notification" (node ID belum diketahui, K-19): tanggapan Admin atas komentar.
 * Label jenis naskah ditulis "PKS" karena Doc-14 adalah PKS (I-20).
 */
const notifications = [
    {
        id: 101,
        actor: { id: 1, name: 'Admin' },
        action: 'menanggapi komentar ketidaksesuaian Anda pada',
        target: 'PKS Riset energi terbarukan',
        excerpt: 'Terima kasih atas laporannya. Nama mitra sudah diperbaiki menjadi PLN Persero sesuai naskah asli.',
        createdAt: minutesAgo(1),
        read: false,
    },
    {
        id: 102,
        actor: { id: 1, name: 'Admin' },
        action: 'menanggapi komentar ketidaksesuaian Anda pada',
        target: 'PKS Riset energi terbarukan',
        excerpt: 'Terima kasih atas laporannya. Masa berlaku sudah diperbaiki menjadi 2024–2027.',
        createdAt: minutesAgo(24 * 60),
        read: true,
    },
];

/** Figma 2001:15534. */
const discrepancyKinds = [
    { id: 'data', label: 'Data tidak sesuai' },
    { id: 'masa-berlaku', label: 'Masa berlaku keliru' },
    { id: 'mitra', label: 'Nama mitra / pihak keliru' },
    { id: 'pasal', label: 'Pasal / isi klausul tidak sesuai' },
    { id: 'dokumen', label: 'Dokumen tidak lengkap' },
    { id: 'lainnya', label: 'Lainnya' },
];

export default {
    ...pksDetail,
    roles,
    role: 'dekan',
    notifications,
    discrepancyKinds,
    /** Figma: Doc-16 "1 / 4", Doc-119 "1 / 3". */
    pdfPages: { 'Doc-16': 4, 'Doc-119': 3 },
};
