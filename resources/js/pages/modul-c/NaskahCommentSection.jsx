import { useRef, useState } from 'react';
import { useWire } from '../../bridge/wire';
import DiscrepancyCommentFieldset from '../../components/modul-c/DiscrepancyCommentFieldset';
import { useToast } from '../../components/ui/Toast';
import { isConflict } from '../../lib/modul-c/comments';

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
 * - maxLength, maxNilaiLength, jenisOptions, bagianOptions, statusLabels   (diteruskan ke DiscrepancyCommentFieldset)
 * - initialDocumentId / initialComments / initialCommentable   naskah yang langsung terbuka (opsional, mis. ?naskah=)
 * - onDocumentChange(id)   opsional, dipanggil setelah naskah lain dipilih (mis. menyimpan ?naskah= di URL)
 * Memilih naskah memuat komentar milik pengguna lewat komentarMuat (tanpa memuat ulang halaman). Jawaban status 409
 * (komentar sudah dibaca/ditindaklanjuti admin saat diubah/dihapus) memuat ulang komentar naskah itu agar status di layar benar (H9).
 */
export default function NaskahCommentSection({
    type = null,
    ready = false,
    documents = [],
    viewer = null,
    canComment = false,
    maxLength,
    maxNilaiLength,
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
    /** Naskah yang sedang terbuka saat jawaban server tiba (state `documentId` di closure bisa sudah usang). */
    const openDocument = useRef(initialDocumentId);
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
        openDocument.current = id;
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

    /**
     * Muat ulang komentar naskah `id` tanpa mengosongkan daftar (setelah status 409). Diabaikan bila pengguna sudah membuka
     * naskah lain atau sedang memuat naskah lain.
     */
    const reload = async (id) => {
        if (openDocument.current !== id) return;
        const ticket = ++latest.current;
        const result = await call('komentarMuat', id);
        if (ticket !== latest.current || !result?.ok) return;
        setComments(result.comments ?? []);
        setCommentable(result.commentable !== false);
    };

    /** Jawaban aksi untuk naskah `id`: perbarui daftar hanya bila naskah itu masih terbuka; 409 → muat ulang. */
    const settle = (id, result, apply) => {
        if (result?.ok && openDocument.current === id) setComments(apply);
        else if (isConflict(result)) reload(id);
        return result;
    };

    const submit = async (content, detail = {}) => {
        const id = documentId;
        const result = await call('komentarKirim', id, content, detail.jenis ?? null, detail.bagian ?? null, detail.nilaiSeharusnya ?? null);
        if (result?.ok) window.dispatchEvent(new Event('ksdas:notifications-refresh'));
        return settle(id, result, (current) => [...current, result.comment]);
    };

    const update = async (commentId, content, detail = {}) => {
        const id = documentId;
        const result = await call('komentarUbah', commentId, content, detail.jenis ?? null, detail.bagian ?? null, detail.nilaiSeharusnya ?? null);
        return settle(id, result, (current) => current.map((item) => (item.id === commentId ? result.comment : item)));
    };

    const remove = async (commentId) => {
        const id = documentId;
        const result = await call('komentarHapus', commentId);
        return settle(id, result, (current) => current.filter((item) => item.id !== commentId));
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
            maxNilaiLength={maxNilaiLength}
            onSubmit={submit}
            onUpdate={update}
            onDelete={remove}
        />
    );
}
