import { layoutByRole } from '../layout';

/**
 * Data contoh (fiktif) komentar ketidaksesuaian, cadangan bila database belum siap atau naskah belum dipilih
 * (halaman jadi baca saja). Bentuk sama dengan props NaskahCommentLivewire (NaskahCommentService::toEntry, BE 08/12:
 * status MENUNGGU/DIBACA/DITINDAKLANJUTI, jenis, bagian, statusLabel, readAt, followedUpAt).
 */
const viewer = { id: '00000000-0000-4000-8000-000000000201', email: 'pengguna.contoh@example.com', role: 'dosen' };

const comments = [
    {
        id: '00000000-0000-4000-8000-000000000301',
        documentId: 1,
        author: viewer,
        content: 'Contoh: nama mitra di sistem berbeda dengan yang tercantum di naskah.',
        jenis: 'Nama mitra / pihak keliru',
        bagian: 'Para pihak',
        status: 'DITINDAKLANJUTI',
        statusLabel: 'Sudah Ditindaklanjuti',
        createdAt: '2026-11-12T09:12:00+07:00',
        updatedAt: '2026-11-12T09:12:00+07:00',
        isEdited: false,
        readAt: '2026-11-13T10:00:00+07:00',
        followedUpAt: '2026-11-14T08:30:00+07:00',
        canEdit: false,
        canDelete: false,
        canMarkRead: false,
        canFollowUp: false,
    },
    {
        id: '00000000-0000-4000-8000-000000000302',
        documentId: 1,
        author: viewer,
        content: 'Contoh: masa berlaku di sistem 2024–2027, di dokumen tertulis 2024–2026.',
        jenis: 'Masa berlaku keliru',
        bagian: null,
        status: 'MENUNGGU',
        statusLabel: 'Menunggu Konfirmasi',
        createdAt: '2026-11-25T20:45:00+07:00',
        updatedAt: '2026-11-25T20:45:00+07:00',
        isEdited: false,
        readAt: null,
        followedUpAt: null,
        canEdit: false,
        canDelete: false,
        canMarkRead: false,
        canFollowUp: false,
    },
];

/**
 * `documents`, `jenisOptions`, `bagianOptions` sengaja kosong dan `documentId` null: mock digabung dengan props Livewire
 * per kunci, jadi nilai contoh di sini akan "bocor" ke halaman saat database siap tetapi BE tidak mengirim kunci itu.
 * Form di mode contoh memang nonaktif.
 */
export default {
    layoutByRole,
    documents: [],
    documentId: null,
    viewer,
    comments,
    jenisOptions: [],
    bagianOptions: [],
    canComment: false,
    commenters: [],
};
