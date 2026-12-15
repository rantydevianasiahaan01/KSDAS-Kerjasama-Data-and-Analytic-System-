import { useRef, useState } from 'react';
import { useWire } from '../../bridge/wire';
import DiscrepancyCommentFieldset from '../../components/modul-c/DiscrepancyCommentFieldset';
import { useToast } from '../../components/ui/Toast';

const offline = { ok: false, message: 'Koneksi ke server belum siap. Muat ulang halaman.' };
/** ASUMSI: teks keadaan database belum siap (tidak ada di desain). */
const UNAVAILABLE = 'Komentar ketidaksesuaian belum dapat digunakan.';

/**
 * Paket pasang panel komentar ketidaksesuaian sisi user (UI-C10, US-5.4) untuk halaman lain, mis. daftar MoU/PKS/IA
 * Modul B (panel di bawah tabel, Figma KSDAS 363:6555). Pasangannya trait PHP WithNaskahComments di komponen Livewire
 * halaman itu; file ini memanggil aksinya lewat useWire (karena itu letaknya di pages/modul-c).
 *
 * Cara pasang (halaman daftar PKS Modul B):
 *   // Livewire: use WithNaskahComments;  reactProps(): [..., 'naskahComments' => $this->naskahCommentProps('pks')]
 *   import NaskahCommentSection from '../../modul-c/NaskahCommentSection';
 *   <NaskahCommentSection type={type} {...naskahComments} />
 *
 * Props (= hasil naskahCommentProps() + jenis halaman):
 * - type: 'mou'|'pks'|'ia'|null = null   jenis halaman → teks "Naskah PKS", "Pilih naskah PKS" (null = "Naskah")
 * - ready: boolean = false               false = tabel komentar Modul C belum siap → panel menampilkan catatan, tidak error
 * - documents: { id, type, title, partner }[] = []
 * - viewer: { id, email, role }|null = null, canComment: boolean = false (false = belum login atau admin)
 * - maxLength, jenisOptions, bagianOptions, statusLabels   (diteruskan ke DiscrepancyCommentFieldset)
 * - initialDocumentId / initialComments / initialCommentable   naskah yang langsung terbuka (opsional, mis. ?naskah=)
 * - onDocumentChange(id)   opsional, dipanggil setelah naskah lain dipilih (mis. menyimpan ?naskah= di URL)
 * Memilih naskah memuat komentar milik pengguna lewat komentarMuat (tanpa memuat ulang halaman).
 */
export default function NaskahCommentSection({
    type = null,
    ready = false,
    documents = [],
    viewer = null,
    canComment = false,
    maxLength,
    jenisOptions = [],
    bagianOptions = [],
    statusLabels = {},
    initialDocumentId = null,
    initialComments = [],
    initialCommentable = true,
    highlightCommentId = null,
    onDocumentChange = () => {},
}) {
    const getWire = useWire();
    const toast = useToast();
    const latest = useRef(0);
    const [documentId, setDocumentId] = useState(initialDocumentId);
    const [comments, setComments] = useState(initialComments);
    const [commentable, setCommentable] = useState(initialCommentable);
    const [loading, setLoading] = useState(false);

    const call = async (method, ...args) => {
        const wire = getWire();
        if (!wire) return offline;
        try {
            return await wire.call(method, ...args);
        } catch (error) {
            return { ok: false, message: error?.message || 'Gagal terhubung ke server.' };
        }
    };

    /** Buka naskah lain; jawaban yang datang terlambat (naskah sudah diganti lagi) diabaikan. */
    const selectDocument = async (id) => {
        const ticket = ++latest.current;
        setDocumentId(id);
        setComments([]);
        setCommentable(true);
        setLoading(true);
        onDocumentChange(id);

        const result = await call('komentarMuat', id);
        if (ticket !== latest.current) return;
        setLoading(false);
        if (result?.ok) {
            setComments(result.comments ?? []);
            setCommentable(result.commentable !== false);
        } else {
            toast.show(result?.message ?? 'Gagal memuat komentar.');
        }
    };

    const submit = async (content, detail = {}) => {
        const result = await call('komentarKirim', documentId, content, detail.jenis ?? null, detail.bagian ?? null);
        if (result?.ok) {
            setComments((current) => [...current, result.comment]);
            window.dispatchEvent(new Event('ksdas:notifications-refresh'));
        }
        return result;
    };

    const update = async (id, content, detail = {}) => {
        const result = await call('komentarUbah', id, content, detail.jenis ?? null, detail.bagian ?? null);
        if (result?.ok) setComments((current) => current.map((item) => (item.id === id ? result.comment : item)));
        return result;
    };

    const remove = async (id) => {
        const result = await call('komentarHapus', id);
        if (result?.ok) setComments((current) => current.filter((item) => item.id !== id));
        return result;
    };

    return (
        <DiscrepancyCommentFieldset
            documentType={type}
            documents={ready ? documents : []}
            documentId={documentId}
            highlightCommentId={highlightCommentId}
            onSelectDocument={selectDocument}
            commentable={commentable}
            comments={comments}
            loading={loading}
            notice={ready ? '' : UNAVAILABLE}
            jenisOptions={jenisOptions}
            bagianOptions={bagianOptions}
            statusLabels={statusLabels}
            viewerId={viewer?.id ?? null}
            canComment={ready && canComment}
            maxLength={maxLength}
            onSubmit={submit}
            onUpdate={update}
            onDelete={remove}
        />
    );
}
