import { layoutByRole } from '../layout';

/**
 * Data contoh (fiktif) komentar ketidaksesuaian, cadangan bila database belum siap atau naskah belum dipilih
 * (halaman jadi baca saja). Bentuk sama dengan props NaskahCommentLivewire (NaskahCommentService::toEntry).
 */
const viewer = { id: '00000000-0000-4000-8000-000000000201', email: 'pengguna.contoh@example.com', role: 'dosen' };

const comments = [
    {
        id: '00000000-0000-4000-8000-000000000301',
        documentId: 1,
        author: viewer,
        content: 'Contoh: nama mitra di sistem berbeda dengan yang tercantum di naskah.',
        status: 'DIBACA',
        createdAt: '2026-11-12T09:12:00+07:00',
        updatedAt: '2026-11-12T09:12:00+07:00',
        isEdited: false,
        readAt: '2026-11-13T10:00:00+07:00',
        canEdit: false,
        canDelete: false,
        canMarkRead: false,
    },
    {
        id: '00000000-0000-4000-8000-000000000302',
        documentId: 1,
        author: viewer,
        content: 'Contoh: masa berlaku di sistem 2024–2027, di dokumen tertulis 2024–2026.',
        status: 'BARU',
        createdAt: '2026-11-25T20:45:00+07:00',
        updatedAt: '2026-11-25T20:45:00+07:00',
        isEdited: false,
        readAt: null,
        canEdit: false,
        canDelete: false,
        canMarkRead: false,
    },
];

/**
 * `documents` (pilihan naskah) sengaja kosong dan `documentId` null: mock digabung dengan props Livewire per kunci,
 * jadi nilai naskah di sini akan "bocor" ke halaman saat database siap tetapi naskah belum dipilih.
 */
export default { layoutByRole, documents: [], documentId: null, viewer, comments, canComment: false, commenters: [] };
