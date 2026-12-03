import { useId, useState } from 'react';
import { DEFAULT_MAX_COMMENT_LENGTH, formatCommentTime, statusOf, textLength, validateComment, visibleComments } from '../../lib/modul-c/comments';
import Panel from '../dashboard/Panel';
import Icon from '../icons/Icon';
import Badge from '../ui/Badge';
import Button from '../ui/Button';
import { useToast } from '../ui/Toast';

const unavailable = async () => ({ ok: false, message: 'Aksi belum tersedia.' });
const textareaClass =
    'w-full rounded-control-sm border border-border-input bg-surface px-3 py-2 text-[13px] leading-5 text-fg-ink placeholder:text-fg-subtle focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30';

/** Textarea + hitungan karakter + pesan error (dipakai form kirim dan ubah). */
function CommentInput({ label, value, onChange, maxLength, error, autoFocus = false }) {
    const id = useId();
    const length = textLength(value);

    return (
        <div className="flex flex-col">
            <label htmlFor={id} className="pl-1 text-[12px] leading-[23px] font-bold text-fg-ink">
                {label}
            </label>
            <textarea
                id={id}
                rows={3}
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder="Jelaskan ketidaksesuaian yang Anda temukan..."
                aria-invalid={error ? true : undefined}
                aria-describedby={`${id}-count${error ? ` ${id}-error` : ''}`}
                autoFocus={autoFocus}
                className={textareaClass}
            />
            <div className="mt-1 flex items-start justify-between gap-3 pl-1">
                {error ? (
                    <p id={`${id}-error`} role="alert" className="text-[12px] leading-4 text-danger-text">
                        {error}
                    </p>
                ) : (
                    <span />
                )}
                <span id={`${id}-count`} className={`shrink-0 text-[12px] leading-4 ${length > maxLength ? 'text-danger-text' : 'text-fg-subtle'}`}>
                    {length} / {maxLength}
                </span>
            </div>
        </div>
    );
}

/** Form kirim komentar (user non-admin). */
function CommentForm({ maxLength, onSubmit }) {
    const [text, setText] = useState('');
    const [error, setError] = useState(null);
    const [sending, setSending] = useState(false);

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
        <form onSubmit={submit} noValidate aria-label="Kirim komentar ketidaksesuaian" className="mt-4">
            <CommentInput
                label="Komentar"
                value={text}
                onChange={(value) => {
                    setText(value);
                    setError(null);
                }}
                maxLength={maxLength}
                error={error}
            />
            <div className="mt-3 flex justify-end gap-3">
                <Button variant="ghost" onClick={() => setText('')} disabled={sending || text === ''}>
                    Batal
                </Button>
                <Button type="submit" disabled={sending} aria-busy={sending || undefined}>
                    {sending ? 'Mengirim…' : 'Kirim komentar'}
                </Button>
            </div>
        </form>
    );
}

/** Satu komentar di Riwayat: ubah/hapus (pemilik, status BARU) atau tandai ditindaklanjuti (admin). */
function CommentItem({ comment, isAdmin, maxLength, onUpdate, onDelete, onMarkRead }) {
    const [mode, setMode] = useState('view'); // view | edit | confirm
    const [text, setText] = useState(comment.content);
    const [error, setError] = useState(null);
    const [busy, setBusy] = useState(false);
    const status = statusOf(comment.status);

    const save = async () => {
        const found = validateComment(text, maxLength);
        setError(found);
        if (found) return;
        setBusy(true);
        const result = await onUpdate(text.trim());
        setBusy(false);
        if (result?.ok) setMode('view');
        else setError(result?.errors?.content ?? null);
    };

    const run = async (action) => {
        setBusy(true);
        const ok = await action();
        // Komentar yang terhapus langsung hilang dari daftar; selain itu kembali ke tampilan biasa.
        setBusy(false);
        if (ok) setMode('view');
    };

    return (
        <li className="border-t border-divider py-3.5 first:border-t-0">
            <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                <Badge tone={status.tone} className="h-[24px] px-2.5 text-[12px]">
                    {status.label}
                </Badge>
                <span className="text-[12.5px] leading-5 text-fg-muted">
                    {formatCommentTime(comment.createdAt)}
                    {comment.isEdited ? ' · diubah' : ''}
                </span>
                {isAdmin && comment.author ? (
                    <span className="text-[12.5px] leading-5 text-fg-muted">
                        oleh <span className="font-semibold text-fg">{comment.author.email}</span>
                        {comment.author.role ? ` (${comment.author.role})` : ''}
                    </span>
                ) : null}
            </div>

            {mode === 'edit' ? (
                <div className="mt-2">
                    <CommentInput label="Ubah komentar" value={text} onChange={(value) => { setText(value); setError(null); }} maxLength={maxLength} error={error} autoFocus />
                    <div className="mt-2 flex justify-end gap-2">
                        <Button variant="ghost" onClick={() => { setMode('view'); setText(comment.content); setError(null); }} disabled={busy}>
                            Batal
                        </Button>
                        <Button onClick={save} disabled={busy} aria-busy={busy || undefined}>
                            {busy ? 'Menyimpan…' : 'Simpan'}
                        </Button>
                    </div>
                </div>
            ) : (
                <p className="mt-1.5 text-[13px] leading-5 break-words whitespace-pre-line text-fg">{comment.content}</p>
            )}

            {comment.readAt ? <p className="mt-1.5 text-[12px] leading-4 text-fg-subtle">Ditindaklanjuti admin · {formatCommentTime(comment.readAt)}</p> : null}

            {mode === 'confirm' ? (
                <div role="group" aria-label="Konfirmasi hapus komentar" className="mt-2 flex items-center justify-between gap-3 rounded-control-sm border border-danger bg-danger-soft px-3 py-2.5">
                    <p className="text-[13px] leading-5 text-fg">Hapus komentar ini?</p>
                    <div className="flex shrink-0 gap-2">
                        <Button variant="ghost" onClick={() => setMode('view')} disabled={busy}>
                            Batal
                        </Button>
                        <Button variant="danger" onClick={() => run(onDelete)} disabled={busy}>
                            {busy ? 'Menghapus…' : 'Ya, hapus'}
                        </Button>
                    </div>
                </div>
            ) : null}

            {mode === 'view' && (comment.canEdit || comment.canDelete || comment.canMarkRead) ? (
                <div className="mt-2 flex justify-end gap-2">
                    {comment.canEdit ? (
                        <Button variant="ghost" onClick={() => setMode('edit')}>
                            <Icon name="edit" size={14} />
                            Ubah
                        </Button>
                    ) : null}
                    {comment.canDelete ? (
                        <Button variant="ghost" onClick={() => setMode('confirm')}>
                            <Icon name="trash" size={14} />
                            Hapus
                        </Button>
                    ) : null}
                    {comment.canMarkRead ? (
                        <Button onClick={() => run(onMarkRead)} disabled={busy} aria-busy={busy || undefined}>
                            <Icon name="check" size={14} />
                            {busy ? 'Menyimpan…' : 'Tandai ditindaklanjuti'}
                        </Button>
                    ) : null}
                </div>
            ) : null}
        </li>
    );
}

/**
 * UI-C10 DiscrepancyCommentFieldset (US-5.4): komentar ketidaksesuaian satu naskah. Dipasang di Detail Naskah (Modul B).
 * Hanya bagian desain yang ada di BE: kirim, Riwayat Komentar + status, ubah/hapus milik sendiri (status BARU),
 * admin tandai ditindaklanjuti (lalu terkunci). Jenis ketidaksesuaian, balasan admin, dan notifikasi belum ada di BE.
 *
 * Props:
 * - comments: { id, author: { id, email, role }|null, content, status: 'BARU'|'DIBACA', createdAt, isEdited,
 *     readAt, canEdit, canDelete, canMarkRead }[] = []   (bentuk NaskahCommentService::toEntry)
 * - viewerId: string|null = null   pengguna yang melihat; user hanya melihat komentar miliknya
 * - isAdmin: boolean = false       admin melihat semua komentar dan dapat menandai ditindaklanjuti
 * - canComment: boolean = false    false = tanpa form (admin, baca saja, pengguna belum dipilih)
 * - maxLength: number = 2000
 * - onSubmit(content) / onUpdate(id, content) / onDelete(id) / onMarkRead(id)
 *     → Promise<{ ok: boolean, comment?, message?, errors?: { content } }>
 *
 * Contoh: <DiscrepancyCommentFieldset comments={comments} viewerId={viewer.id} canComment onSubmit={kirim} ... />
 */
export default function DiscrepancyCommentFieldset({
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
    const titleId = useId();
    const historyId = useId();
    const shown = visibleComments(comments, { viewerId, isAdmin });

    const notify = (result, success) => {
        toast.show(result?.ok ? success : (result?.message ?? 'Gagal menyimpan. Coba lagi.'));
        return Boolean(result?.ok);
    };
    const withToast = (action, success) => async (...args) => {
        const result = await action(...args);
        notify(result, success);
        return result;
    };

    return (
        <Panel aria-labelledby={titleId} className="px-[23px] py-5">
            <h2 id={titleId} className="text-[17px] leading-[21px] font-bold text-fg">
                Komentar Ketidaksesuaian
            </h2>
            <p className="mt-[5px] text-[12.5px] leading-4 text-fg-muted">
                {isAdmin ? 'Laporan ketidaksesuaian dari pengguna untuk naskah ini.' : 'Laporkan bagian naskah yang tidak sesuai. Laporan diteruskan ke Admin untuk ditanggapi.'}
            </p>

            {canComment ? (
                <div className="mt-4 border-t border-divider">
                    <CommentForm maxLength={maxLength} onSubmit={withToast(onSubmit, 'Komentar berhasil dikirim.')} />
                </div>
            ) : null}

            <section aria-labelledby={historyId} className="mt-5 border-t border-divider pt-4">
                <h3 id={historyId} className="text-[15px] leading-5 font-bold text-fg">
                    Riwayat Komentar ({shown.length})
                </h3>
                <p className="mt-0.5 text-[12.5px] leading-4 text-fg-muted">{isAdmin ? 'Semua komentar untuk naskah ini.' : 'Komentar yang Anda kirim untuk naskah ini.'}</p>

                {shown.length === 0 ? (
                    <p className="mt-4 rounded-item border-[1.5px] border-dashed border-border-input px-4 py-6 text-center text-[13px] leading-5 text-fg-muted">
                        {isAdmin ? 'Belum ada komentar untuk naskah ini.' : 'Anda belum mengirim komentar untuk naskah ini.'}
                    </p>
                ) : (
                    <ul aria-label="Riwayat komentar" className="mt-2">
                        {shown.map((comment) => (
                            <CommentItem
                                key={comment.id}
                                comment={comment}
                                isAdmin={isAdmin}
                                maxLength={maxLength}
                                onUpdate={withToast((content) => onUpdate(comment.id, content), 'Komentar diperbarui.')}
                                onDelete={async () => notify(await onDelete(comment.id), 'Komentar dihapus.')}
                                onMarkRead={async () => notify(await onMarkRead(comment.id), 'Komentar ditandai ditindaklanjuti.')}
                            />
                        ))}
                    </ul>
                )}
            </section>
        </Panel>
    );
}
