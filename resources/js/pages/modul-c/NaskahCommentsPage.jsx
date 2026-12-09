import AppLayout from '../../components/layout/AppLayout';
import SelectField from '../../components/ui/SelectField';
import NaskahCommentSection from './NaskahCommentSection';

const NO_USER = 'Belum dipilih';
const commenterLabel = (user) => `${user.email}${user.role ? ` (${user.role})` : ''}`;

/** Muat ulang halaman dengan parameter pratinjau baru (`sebagai`). */
function reloadWith(changes) {
    const params = new URLSearchParams(window.location.search);
    Object.entries(changes).forEach(([key, value]) => (value ? params.set(key, value) : params.delete(key)));
    window.location.assign(`${window.location.pathname}?${params}`);
}

/** Simpan naskah terpilih di URL (?naskah=) tanpa memuat ulang, agar tetap terbuka saat pengguna pratinjau diganti. */
function rememberDocument(id) {
    const params = new URLSearchParams(window.location.search);
    params.set('naskah', String(id));
    window.history.replaceState(null, '', `${window.location.pathname}?${params}`);
}

/**
 * Pratinjau sementara komentar ketidaksesuaian sisi user (US-5.4). Di aplikasi, panel ini dipasang di bawah tabel halaman
 * daftar MoU/PKS/IA Modul B dengan cara yang sama: NaskahCommentSection + trait WithNaskahComments (prop `naskahComments`).
 * Admin tidak punya halaman komentar: tindak lanjut dari notifikasi lonceng (halaman /admin/komentar-naskah dihapus 09/12).
 * Kontrol pratinjau (ASUMSI, dihapus sebelum PR ke main): pengguna lewat ?sebagai= ("Berkomentar sebagai") sampai login
 * SSO dipakai; ?naskah= membuka naskah langsung (props documentId/comments/documentCommentable dari NaskahCommentLivewire).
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
    commenters = [],
}) {
    const frame = layout ?? layoutByRole[role];
    const ready = naskahComments.ready === true;
    const viewer = naskahComments.viewer ?? null;
    const commenterLabels = [NO_USER, ...commenters.map(commenterLabel)];

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            <h1 className="sr-only">{title}</h1>
            {/* ASUMSI: "Berkomentar sebagai" = kontrol pratinjau sampai login SSO dipakai; dihapus sebelum PR ke main. */}
            {ready ? (
                <div className="mt-[22px] flex max-w-[640px] flex-col gap-1">
                    <SelectField
                        label={`${title} · pratinjau: berkomentar sebagai`}
                        value={viewer ? commenterLabel(viewer) : NO_USER}
                        onChange={(label) => reloadWith({ sebagai: commenters.find((user) => commenterLabel(user) === label)?.id })}
                        options={commenterLabels}
                    />
                    {!viewer ? <p className="pl-1 text-[12px] text-fg-muted">Pilih pengguna untuk mengirim komentar.</p> : null}
                </div>
            ) : (
                <p className="mt-[22px] text-[13px] text-fg-muted">Data contoh (database belum siap). Kirim, ubah, dan hapus dinonaktifkan.</p>
            )}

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
