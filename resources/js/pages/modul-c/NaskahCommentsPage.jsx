import AppLayout from '../../components/layout/AppLayout';
import NaskahCommentSection from './NaskahCommentSection';

/** Simpan naskah terpilih di URL (?naskah=) tanpa memuat ulang, agar tetap terbuka saat halaman dimuat ulang. */
function rememberDocument(id) {
    const params = new URLSearchParams(window.location.search);
    params.set('naskah', String(id));
    window.history.replaceState(null, '', `${window.location.pathname}?${params}`);
}

/**
 * Pratinjau sementara komentar ketidaksesuaian sisi user (US-5.4). Di aplikasi, panel ini dipasang di bawah tabel halaman
 * daftar MoU/PKS/IA Modul B dengan cara yang sama: NaskahCommentSection + trait WithNaskahComments (prop `naskahComments`).
 * Admin tidak punya halaman komentar: tindak lanjut dari notifikasi lonceng (halaman /admin/komentar-naskah dihapus 09/12).
 * Pemberi komentar = pengguna login (viewer dari BE). ?naskah= membuka naskah langsung (props documentId/comments/
 * documentCommentable dari NaskahCommentLivewire).
 */
export default function NaskahCommentsPage({
    layout,
    layoutByRole,
    role,
    title,
    naskahComments = {},
    documentId = null,
    documentCommentable = true,
    comments = [],
}) {
    const frame = layout ?? layoutByRole[role];
    const ready = naskahComments.ready === true;
    const viewer = naskahComments.viewer ?? null;

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            <h1 className="sr-only">{title}</h1>
            {/* ASUMSI (teks): akun login yang belum ada di tabel users belum bisa berkomentar (peran Hak Akses = Bagian 2). */}
            {!ready ? (
                <p className="mt-[22px] text-[13px] text-fg-muted">Data contoh (database belum siap). Kirim, ubah, dan hapus dinonaktifkan.</p>
            ) : !viewer ? (
                <p className="mt-[22px] text-[13px] text-fg-muted">Akun Anda belum terhubung ke data pengguna, jadi komentar belum dapat dikirim.</p>
            ) : null}

            <div className="mt-5">
                <NaskahCommentSection
                    {...naskahComments}
                    initialDocumentId={documentId}
                    initialComments={comments}
                    initialCommentable={documentCommentable !== false}
                    onDocumentChange={rememberDocument}
                />
            </div>
        </AppLayout>
    );
}
