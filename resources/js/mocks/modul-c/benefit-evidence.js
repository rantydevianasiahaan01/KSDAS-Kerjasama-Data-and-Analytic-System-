import { layoutByRole } from '../layout';

/**
 * Data contoh (fiktif) panel bukti manfaat.
 * @typedef {{ id: number, type: string, title: string, partner: string }} EvidenceDocument
 * @typedef {{ id: number, documentId: number, date: string, type: string, description: string, link: string|null }} BenefitEntry
 */

/** @type {EvidenceDocument[]} */
const documents = [
    { id: 1, type: 'PKS', title: 'Naskah contoh 1', partner: 'Mitra Contoh A' },
    { id: 2, type: 'IA', title: 'Naskah contoh 2', partner: 'Mitra Contoh B' },
];

/** Naskah contoh 2 sengaja tanpa entri agar tampilan kosong bisa dilihat. @type {BenefitEntry[]} */
const entries = [
    { id: 1, documentId: 1, date: '2026-03-10', type: 'MAGANG', description: 'Contoh: lima mahasiswa mengikuti magang selama satu semester di Mitra Contoh A.', link: 'https://example.com/bukti-magang.pdf' },
    { id: 2, documentId: 1, date: '2026-05-22', type: 'KUNJUNGAN', description: 'Contoh: kunjungan industri mahasiswa dan dosen ke Mitra Contoh A.', link: 'https://example.com/bukti-kunjungan.pdf' },
    { id: 3, documentId: 1, date: '2026-09-02', type: 'FASILITAS', description: 'Contoh: peminjaman perangkat laboratorium dari Mitra Contoh A.', link: null },
];

export default { layoutByRole, documents, entries };
