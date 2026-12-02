import { layoutByRole } from '../layout';

/**
 * Data contoh (fiktif) panel bukti manfaat, cadangan bila database belum siap (halaman jadi baca saja).
 * Bentuk sama dengan props BenefitEvidenceLivewire (BenefitEvidenceService::documents() & toEntry()).
 * @typedef {{ id: number, type: string, title: string, partner: string, canUploadReport: boolean }} EvidenceDocument
 * @typedef {{ id: string, name: string, size: number|null, url: string }} EvidenceReport
 * @typedef {{ id: string, documentId: number, date: string|null, type: string, description: string,
 *   link: string|null, report: EvidenceReport|null }} BenefitEntry  id = UUID
 */

/** @type {EvidenceDocument[]} */
const documents = [
    { id: 1, type: 'PKS', title: 'Naskah contoh 1', partner: 'Mitra Contoh A', canUploadReport: true },
    { id: 2, type: 'IA', title: 'Naskah contoh 2', partner: 'Mitra Contoh B', canUploadReport: true },
];

/** Naskah contoh 2 sengaja tanpa entri agar tampilan kosong bisa dilihat. @type {BenefitEntry[]} */
const entries = [
    { id: '00000000-0000-4000-8000-000000000101', documentId: 1, date: '2026-03-10', type: 'MAGANG', description: 'Contoh: lima mahasiswa mengikuti magang selama satu semester di Mitra Contoh A.', link: 'https://example.com/bukti-magang.pdf', report: null },
    { id: '00000000-0000-4000-8000-000000000102', documentId: 1, date: '2026-05-22', type: 'KUNJUNGAN', description: 'Contoh: kunjungan industri mahasiswa dan dosen ke Mitra Contoh A.', link: 'https://example.com/bukti-kunjungan.pdf', report: null },
    { id: '00000000-0000-4000-8000-000000000103', documentId: 1, date: '2026-09-02', type: 'FASILITAS', description: 'Contoh: peminjaman perangkat laboratorium dari Mitra Contoh A.', link: null, report: null },
];

export default { layoutByRole, documents, entries };
