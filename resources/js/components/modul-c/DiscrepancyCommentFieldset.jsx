import { useId, useRef, useState } from 'react';
import { initialOf } from '../../lib/format';
import {
    DEFAULT_MAX_COMMENT_LENGTH,
    documentOptionLabel,
    formatCommentTime,
    formatReportedTime,
    statusOf,
    textLength,
    validateComment,
    visibleComments,
} from '../../lib/modul-c/comments';
import Icon from '../icons/Icon';
import Button from '../ui/Button';
import Modal from '../ui/Modal';
import SelectField from '../ui/SelectField';
import { useToast } from '../ui/Toast';
import AssetIcon from './AssetIcon';
import msgIcon from './icons/comment-msg.svg';
import replyIcon from './icons/comment-reply.svg';

const ICONS = {
    msg: { src: msgIcon, box: 18, width: 18, height: 18 },
    reply: { src: replyIcon, box: 18, width: 18, height: 18 },
};

const unavailable = async () => ({ ok: false, message: 'Aksi belum tersedia.' });
const cardClass = 'flex flex-col gap-3 rounded-tile border border-border-soft bg-surface p-5 font-inter';
const labelClass = 'pl-1 text-[12px] leading-[23px] font-bold text-fg-ink';
const textareaClass =
    'w-full rounded-control-sm border border-border-input bg-surface px-3 py-2.5 text-[13px] leading-5 text-fg-ink placeholder:text-fg-subtle focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30 disabled:cursor-not-allowed disabled:bg-surface-muted';

/** Kepala kartu (Figma 105:6914 / 1:4980): ikon 18 di kotak 32, judul Bold 15, subjudul 11,5. */
function CardHeader({ icon, titleId, title, subtitle, aside = null }) {
    return (
        <div className="flex items-center gap-2.5">
            <span aria-hidden="true" className="flex size-8 shrink-0 items-center justify-center rounded-control-sm bg-surface-selected">
                <AssetIcon icon={ICONS[icon]} />
            </span>
            <div className="flex min-w-0 flex-1 flex-col gap-0.5 leading-normal">
                <h2 id={titleId} className="text-[15px] font-bold text-fg">
                    {title}
                </h2>
                {subtitle ? <p className="truncate text-[11.5px] text-fg-subtle">{subtitle}</p> : null}
            </div>
            {aside}
        </div>
    );
}

function StatusPill({ status }) {
    const { label, className } = statusOf(status);

    return <span className={`inline-flex shrink-0 items-center rounded-full px-2.5 py-[3px] text-[11.5px] leading-normal font-semibold ${className}`}>{label}</span>;
}

/** Textarea + hitungan karakter (maks dari BE) + pesan error. */
function CommentTextarea({ label, value, onChange, maxLength, error, disabled = false, autoFocus = false, footer = null }) {
    const id = useId();
    const length = textLength(value);

    return (
        <div className="flex min-w-0 flex-1 flex-col">
            <label htmlFor={id} className={labelClass}>
                {label}
            </label>
            <textarea
                id={id}
                rows={3}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder="Jelaskan ketidaksesuaian yang Anda temukan..."
                disabled={disabled}
                autoFocus={autoFocus}
                aria-invalid={error ? true : undefined}
                aria-describedby={`${id}-count${error ? ` ${id}-error` : ''}`}
                className={textareaClass}
            />
            <div className="mt-1 flex items-start justify-between gap-3 pl-1">
                {error ? (
                    <p id={`${id}-error`} role="alert" className="text-[12px] leading-4 text-danger-text">
                        {error}
                    </p>
                ) : (
                    (footer ?? <span />)
                )}
                <span id={`${id}-count`} className={`shrink-0 text-[11.5px] leading-4 ${length > maxLength ? 'text-danger-text' : 'text-fg-subtle'}`}>
                    {length} / {maxLength}
                </span>
            </div>
        </div>
    );
}

/** Pilihan naskah (Figma 105:6930). Memilih naskah = halaman dimuat ulang untuk naskah itu (BE mengunci naskah per halaman). */
function DocumentSelect({ documents, documentId, onSelect }) {
    const current = documents.find((document) => document.id === documentId);
    const labels = documents.map(documentOptionLabel);

    return (
        <SelectField
            // ASUMSI: label "Naskah" (desain "Naskah PKS") karena panel dipakai untuk semua jenis naskah.
            label="Naskah"
            value={current ? documentOptionLabel(current) : ''}
            onChange={(label) => onSelect(documents[labels.indexOf(label)].id)}
            options={labels}
            placeholder="Pilih naskah"
        />
    );
}

/** Form kirim komentar (Figma 105:6944): komentar + tombol Batal / Kirim komentar sejajar bawah. */
function CommentForm({ maxLength, disabledReason, onSubmit }) {
    const [text, setText] = useState('');
    const [error, setError] = useState(null);
    const [sending, setSending] = useState(false);
    const disabled = Boolean(disabledReason);

    const submit = async (event) => {
        event.preventDefault();
        const found = validateComment(text, maxLength);
        setError(found);
        if (found) return;

        setSending(true);
        const result = await onSubmit(text.trim());
        setSending(false);
        if (result?.ok) setText('');
        else setError(result?.errors?.content ?? null);
    };

    return (
        <form onSubmit={submit} noValidate aria-label="Kirim komentar ketidaksesuaian" className="flex items-start gap-4">
            <CommentTextarea
                label="Komentar"
                value={text}
                onChange={(value) => {
                    setText(value);
                    setError(null);
                }}
                maxLength={maxLength}
                error={error}
                disabled={disabled || sending}
                footer={disabled ? <span className="text-[11.5px] leading-4 text-fg-subtle">{disabledReason}</span> : null}
            />
            <div className="mt-[54px] flex shrink-0 gap-2">
                <Button variant="ghost" onClick={() => setText('')} disabled={sending || disabled || text === ''}>
                    Batal
                </Button>
                <Button type="submit" disabled={sending || disabled} aria-busy={sending || undefined}>
                    {sending ? 'Mengirim…' : 'Kirim komentar'}
                </Button>
            </div>
        </form>
    );
}

/** Konfirmasi hapus komentar (ui/Modal). */
function DeleteDialog({ onConfirm, onClose, boundsRef }) {
    const [busy, setBusy] = useState(false);

    return (
        <Modal
            open
            onClose={onClose}
            boundsRef={boundsRef}
            width={460}
            title="Hapus komentar"
            footer={
                <>
                    <Button variant="ghost" onClick={onClose} disabled={busy}>
                        Batal
                    </Button>
                    <Button
                        variant="danger"
                        disabled={busy}
                        aria-busy={busy || undefined}
                        onClick={async () => {
                            setBusy(true);
                            if (!(await onConfirm())) setBusy(false);
                        }}
                    >
                        {busy ? 'Menghapus…' : 'Ya, hapus'}
                    </Button>
                </>
            }
        >
            <p className="font-inter text-[13px] leading-5 text-fg">Hapus komentar ini? Komentar yang dihapus tidak dapat dikembalikan.</p>
        </Modal>
    );
}

/** Satu komentar milik user: status, waktu, isi; ubah/hapus selama status Menunggu (BE: BARU). */
function OwnComment({ comment, maxLength, onUpdate, onAskDelete }) {
    const [editing, setEditing] = useState(false);
    const [text, setText] = useState(comment.content);
    const [error, setError] = useState(null);
    const [busy, setBusy] = useState(false);

    const save = async () => {
        const found = validateComment(text, maxLength);
        setError(found);
        if (found) return;
        setBusy(true);
        const result = await onUpdate(text.trim());
        setBusy(false);
        if (result?.ok) setEditing(false);
        else setError(result?.errors?.content ?? null);
    };

    return (
        <li className="flex flex-col gap-2 border-t border-border-soft py-3.5 first:border-t-0">
            <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11.5px] leading-normal text-fg-subtle">
                <StatusPill status={comment.status} />
                <span>
                    {formatCommentTime(comment.createdAt)}
                    {comment.isEdited ? ' · diubah' : ''}
                </span>
                {comment.readAt ? <span>· Ditindaklanjuti admin {formatCommentTime(comment.readAt)}</span> : null}
            </div>
            {editing ? (
                <div className="flex flex-col gap-2">
                    <CommentTextarea
                        label="Ubah komentar"
                        value={text}
                        onChange={(value) => {
                            setText(value);
                            setError(null);
                        }}
                        maxLength={maxLength}
                        error={error}
                        autoFocus
                    />
                    <div className="flex justify-end gap-2">
                        <Button
                            variant="ghost"
                            disabled={busy}
                            onClick={() => {
                                setEditing(false);
                                setText(comment.content);
                                setError(null);
                            }}
                        >
                            Batal
                        </Button>
                        <Button onClick={save} disabled={busy} aria-busy={busy || undefined}>
                            {busy ? 'Menyimpan…' : 'Simpan'}
                        </Button>
                    </div>
                </div>
            ) : (
                <p className="text-[12.5px] leading-[18px] break-words whitespace-pre-line text-fg">{comment.content}</p>
            )}
            {!editing && (comment.canEdit || comment.canDelete) ? (
                <div className="flex justify-end gap-2">
                    {comment.canEdit ? (
                        <Button variant="ghost" onClick={() => setEditing(true)}>
                            <Icon name="edit" size={14} />
                            Ubah
                        </Button>
                    ) : null}
                    {comment.canDelete ? (
                        <Button variant="ghost" onClick={onAskDelete}>
                            <Icon name="trash" size={14} />
                            Hapus
                        </Button>
                    ) : null}
                </div>
            ) : null}
        </li>
    );
}

/** Blok laporan pengguna (Figma 1:4990): inisial, pengirim, waktu lapor, isi. */
function ReportBlock({ comment, aside = null }) {
    const name = comment.author?.email ?? 'Pengguna';

    return (
        <div className="flex flex-col gap-2.5 rounded-control bg-bg p-3.5 leading-normal">
            <div className="flex items-center gap-2.5">
                <span aria-hidden="true" className="flex size-7 shrink-0 items-center justify-center rounded-full bg-primary text-[12px] font-bold text-on-primary">
                    {initialOf(name)}
                </span>
                <div className="flex min-w-0 flex-1 flex-col">
                    <p className="truncate text-[12px] font-semibold text-fg">
                        {name}
                        {comment.author?.role ? <span className="font-normal text-fg-subtle"> · {comment.author.role}</span> : null}
                    </p>
                    <p className="text-[11px] text-fg-subtle">
                        {formatReportedTime(comment.createdAt)}
                        {comment.isEdited ? ' · diubah' : ''}
                    </p>
                </div>
                {aside}
            </div>
            {/* ASUMSI: chip jenis ketidaksesuaian & "Bagian: …" (Figma 1:4997) disembunyikan, belum ada di BE. */}
            <p className="text-[12.5px] leading-[18px] break-words whitespace-pre-line text-fg">{comment.content}</p>
            {comment.readAt ? <p className="text-[11px] text-fg-subtle">Ditindaklanjuti admin · {formatCommentTime(comment.readAt)}</p> : null}
        </div>
    );
}

/**
 * Modal "Tanggapi Komentar Ketidaksesuaian" (Figma KSDAS 1:4979, kartu "Admin/Form Tanggapan"), memakai ui/Modal.
 * ASUMSI: "Status tindak lanjut" (Menunggu/Diproses/Selesai/Ditolak), "Tanggapan Admin" (≤ 500), dan catatan notifikasi
 * disembunyikan karena BE hanya punya tandai dibaca; tombol utama "Kirim tanggapan" menjadi "Tandai ditindaklanjuti".
 */
function RespondDialog({ comment, document, onConfirm, onClose, boundsRef }) {
    const [busy, setBusy] = useState(false);

    return (
        <Modal
            open
            onClose={onClose}
            boundsRef={boundsRef}
            width={720}
            title="Tanggapi Komentar Ketidaksesuaian"
            footer={
                <>
                    <Button variant="ghost" onClick={onClose} disabled={busy}>
                        Batal
                    </Button>
                    <Button
                        disabled={busy}
                        aria-busy={busy || undefined}
                        onClick={async () => {
                            setBusy(true);
                            if (!(await onConfirm())) setBusy(false);
                        }}
                    >
                        {busy ? 'Menyimpan…' : 'Tandai ditindaklanjuti'}
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-4 font-inter">
                <div className="flex items-center gap-2.5">
                    <p className="min-w-0 flex-1 truncate text-[11.5px] leading-normal text-fg-subtle">{document ? `Doc-${document.id} · ${document.title}` : ''}</p>
                    <StatusPill status={comment.status} />
                </div>
                <ReportBlock comment={comment} />
                <p className="text-[11.5px] leading-normal text-fg-subtle">Setelah ditandai, status menjadi “Ditindaklanjuti” dan komentar tidak dapat diubah atau dihapus lagi oleh pengirimnya.</p>
            </div>
        </Modal>
    );
}

/**
 * UI-C10 DiscrepancyCommentFieldset (US-5.4): komentar ketidaksesuaian naskah (Figma KSDAS: user 105:6913,
 * admin 1:4979). Data lewat props, aksi lewat callback; bisa dipasang Modul B di daftar/detail naskah.
 * User: form (pilih naskah + komentar) + riwayat komentar miliknya (ASUMSI: riwayat tidak ada di desain, dipertahankan).
 * Admin: daftar laporan naskah itu + modal Tanggapi (hanya "Tandai ditindaklanjuti", sesuai BE).
 * AC US-5.4 resmi belum ada; perilaku mengikuti BE NaskahCommentLivewire.
 *
 * Props:
 * - documents: { id, type, title, partner }[] = []   pilihan naskah
 * - documentId: number|null = null                   naskah yang sedang dibuka
 * - onSelectDocument(id)                              dipanggil saat naskah lain dipilih (halaman memuat ulang)
 * - comments: { id, author: { id, email, role }|null, content, status: 'BARU'|'DIBACA', createdAt, isEdited,
 *     readAt, canEdit, canDelete, canMarkRead }[] = []   (bentuk NaskahCommentService::toEntry)
 * - viewerId: string|null = null   pengguna yang melihat; user hanya melihat komentar miliknya
 * - isAdmin: boolean = false
 * - canComment: boolean = false    false = form nonaktif (admin, baca saja, pengguna belum dipilih)
 * - maxLength: number = 2000
 * - onSubmit(content) / onUpdate(id, content) / onDelete(id) / onMarkRead(id)
 *     → Promise<{ ok: boolean, comment?, message?, errors?: { content } }>
 *
 * Contoh: <DiscrepancyCommentFieldset documents={docs} documentId={12} onSelectDocument={buka} comments={comments} viewerId={viewer.id} canComment onSubmit={kirim} ... />
 */
export default function DiscrepancyCommentFieldset({
    documents = [],
    documentId = null,
    onSelectDocument = () => {},
    comments = [],
    viewerId = null,
    isAdmin = false,
    canComment = false,
    maxLength = DEFAULT_MAX_COMMENT_LENGTH,
    onSubmit = unavailable,
    onUpdate = unavailable,
    onDelete = unavailable,
    onMarkRead = unavailable,
}) {
    const toast = useToast();
    const boundsRef = useRef(null);
    const titleId = useId();
    const historyId = useId();
    const [deleting, setDeleting] = useState(null);
    const [responding, setResponding] = useState(null);
    const shown = documentId ? visibleComments(comments, { viewerId, isAdmin }) : [];
    const document = documents.find((item) => item.id === documentId) ?? null;

    const notify = (result, success) => {
        toast.show(result?.ok ? success : (result?.message ?? 'Gagal menyimpan. Coba lagi.'));
        return Boolean(result?.ok);
    };
    const withToast = (action, success) => async (...args) => {
        const result = await action(...args);
        notify(result, success);
        return result;
    };

    const select = <DocumentSelect documents={documents} documentId={documentId} onSelect={onSelectDocument} />;

    if (isAdmin) {
        return (
            <section ref={boundsRef} aria-labelledby={titleId} className={cardClass}>
                <CardHeader
                    icon="reply"
                    titleId={titleId}
                    title="Tanggapi Komentar Ketidaksesuaian"
                    subtitle={document ? `Doc-${document.id} · ${document.title}` : 'Pilih naskah untuk melihat laporan ketidaksesuaian.'}
                />
                <hr className="border-border-soft" />
                <div className="grid grid-cols-2 gap-4">{select}</div>
                {!documentId ? null : shown.length === 0 ? (
                    <p className="py-6 text-center text-[12.5px] leading-normal text-fg-subtle">Belum ada komentar untuk naskah ini.</p>
                ) : (
                    <ul aria-label="Laporan ketidaksesuaian" className="flex flex-col gap-3">
                        {shown.map((comment) => (
                            <li key={comment.id}>
                                <ReportBlock
                                    comment={comment}
                                    aside={
                                        <div className="flex shrink-0 items-center gap-2.5">
                                            <StatusPill status={comment.status} />
                                            {comment.canMarkRead ? (
                                                <Button variant="ghost" onClick={() => setResponding(comment)}>
                                                    Tanggapi
                                                </Button>
                                            ) : null}
                                        </div>
                                    }
                                />
                            </li>
                        ))}
                    </ul>
                )}
                {responding ? (
                    <RespondDialog
                        comment={responding}
                        document={document}
                        boundsRef={boundsRef}
                        onClose={() => setResponding(null)}
                        onConfirm={async () => {
                            const ok = notify(await onMarkRead(responding.id), 'Komentar ditandai ditindaklanjuti.');
                            if (ok) setResponding(null);
                            return ok;
                        }}
                    />
                ) : null}
            </section>
        );
    }

    const disabledReason = !documentId ? 'Pilih naskah terlebih dahulu.' : !canComment ? 'Komentar belum dapat dikirim.' : '';

    return (
        <div ref={boundsRef} className="flex flex-col gap-4">
            <section aria-labelledby={titleId} className={cardClass}>
                {/* ASUMSI: subjudul memakai "naskah" (desain: "naskah PKS"); catatan "Admin akan menerima notifikasi laporan ini"
                    disembunyikan karena BE belum mengirim notifikasi. */}
                <CardHeader icon="msg" titleId={titleId} title="Komentar Ketidaksesuaian" subtitle="Laporkan bagian naskah yang tidak sesuai. Laporan diteruskan ke Admin untuk ditanggapi." />
                <hr className="border-border-soft" />
                <div className="grid grid-cols-2 gap-4">
                    {select}
                    {/* ASUMSI: "Jenis ketidaksesuaian" (6 pilihan, Figma 105:6937) disembunyikan, belum ada kolomnya di BE. */}
                </div>
                <CommentForm maxLength={maxLength} disabledReason={disabledReason} onSubmit={withToast(onSubmit, 'Komentar berhasil dikirim.')} />
            </section>

            {/* ASUMSI: riwayat komentar milik pengguna tidak ada di desain; dipertahankan (keputusan Panji 07/12) agar komentar
                yang dikirim bisa dilihat, diubah, atau dihapus selama masih "Menunggu". */}
            {documentId ? (
                <section aria-labelledby={historyId} className={cardClass}>
                    <h3 id={historyId} className="text-[13.5px] leading-normal font-bold text-fg">
                        Komentar Anda untuk naskah ini ({shown.length})
                    </h3>
                    {shown.length === 0 ? (
                        <p className="py-4 text-center text-[12.5px] leading-normal text-fg-subtle">Anda belum mengirim komentar untuk naskah ini.</p>
                    ) : (
                        <ul aria-label="Riwayat komentar" className="flex flex-col">
                            {shown.map((comment) => (
                                <OwnComment
                                    key={comment.id}
                                    comment={comment}
                                    maxLength={maxLength}
                                    onUpdate={withToast((content) => onUpdate(comment.id, content), 'Komentar diperbarui.')}
                                    onAskDelete={() => setDeleting(comment)}
                                />
                            ))}
                        </ul>
                    )}
                </section>
            ) : null}

            {deleting ? (
                <DeleteDialog
                    boundsRef={boundsRef}
                    onClose={() => setDeleting(null)}
                    onConfirm={async () => {
                        const ok = notify(await onDelete(deleting.id), 'Komentar dihapus.');
                        if (ok) setDeleting(null);
                        return ok;
                    }}
                />
            ) : null}
        </div>
    );
}
