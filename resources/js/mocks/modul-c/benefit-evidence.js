import { layoutByRole } from '../layout';

/**
 * Data contoh (fiktif) panel bukti manfaat, cadangan bila database belum siap (halaman jadi baca saja).
 * Bentuk sama dengan props BenefitEvidenceLivewire (BenefitEvidenceService::documents() & toEntry()).
 * S5-04: bukti kegiatan hanya untuk naskah IA (canAddEvidence/canUploadReport); entri di naskah lain editable = false.
 * @typedef {{ id: number, type: string, title: string, partner: string, canAddEvidence: boolean, canUploadReport: boolean }} EvidenceDocument
 * @typedef {{ id: string, name: string, size: number|null, url: string }} EvidenceReport
 * @typedef {{ id: string, documentId: number, date: string|null, type: string, description: string,
 *   link: string|null, editable: boolean, report: EvidenceReport|null }} BenefitEntry  id = UUID
 */

/** @type {EvidenceDocument[]} */
const documents = [
    { id: 2, type: 'IA', title: 'Naskah contoh 2', partner: 'Mitra Contoh B', canAddEvidence: true, canUploadReport: true },
    { id: 3, type: 'IA', title: 'Naskah contoh 3', partner: 'Mitra Contoh C', canAddEvidence: true, canUploadReport: true },
    { id: 1, type: 'PKS', title: 'Naskah contoh 1', partner: 'Mitra Contoh A', canAddEvidence: false, canUploadReport: false },
];

/** Naskah contoh 3 sengaja tanpa entri agar tampilan kosong bisa dilihat; entri naskah 1 (PKS) = entri lama terkunci. @type {BenefitEntry[]} */
const entries = [
    { id: '00000000-0000-4000-8000-000000000101', documentId: 2, date: '2026-03-10', type: 'MAGANG', description: 'Contoh: lima mahasiswa mengikuti magang selama satu semester di Mitra Contoh B.', link: 'https://example.com/bukti-magang.pdf', editable: true, report: null },
    { id: '00000000-0000-4000-8000-000000000102', documentId: 2, date: '2026-05-22', type: 'KUNJUNGAN', description: 'Contoh: kunjungan industri mahasiswa dan dosen ke Mitra Contoh B.', link: 'https://example.com/bukti-kunjungan.pdf', editable: true, report: null },
    { id: '00000000-0000-4000-8000-000000000103', documentId: 2, date: '2026-09-02', type: 'FASILITAS', description: 'Contoh: peminjaman perangkat laboratorium dari Mitra Contoh B.', link: null, editable: true, report: null },
    { id: '00000000-0000-4000-8000-000000000104', documentId: 1, date: '2026-02-14', type: 'RISET', description: 'Contoh: entri lama di naskah PKS (hanya dapat dihapus).', link: null, editable: false, report: null },
];

export default { layoutByRole, documents, entries };
