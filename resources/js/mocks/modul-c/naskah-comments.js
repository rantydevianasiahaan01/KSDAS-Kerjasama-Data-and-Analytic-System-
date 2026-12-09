import { layoutByRole } from '../layout';

/**
 * Cadangan halaman pratinjau komentar ketidaksesuaian bila database belum siap: panel tampil dengan catatan dan semua aksi
 * nonaktif. Bentuk sama dengan props NaskahCommentLivewire (`naskahComments` = WithNaskahComments::naskahCommentProps()).
 * Tidak ada komentar contoh: mock digabung dengan props Livewire per kunci, jadi nilai contoh di sini akan "bocor" ke halaman
 * saat database siap tetapi BE tidak mengirim kunci itu (mis. `comments` saat naskah belum dipilih).
 */
export default {
    layoutByRole,
    naskahComments: { ready: false },
    documentId: null,
    documentCommentable: true,
    comments: [],
    commenters: [],
};
