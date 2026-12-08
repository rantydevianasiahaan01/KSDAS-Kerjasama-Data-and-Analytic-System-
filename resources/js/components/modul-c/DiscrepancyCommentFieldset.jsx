import { useId, useRef, useState } from 'react';
import { initialOf } from '../../lib/format';
import {
    DEFAULT_MAX_COMMENT_LENGTH,
    documentOptionLabel,
    documentTypeLabel,
    formatCommentTime,
    formatReportedTime,
    optionLabel,
    statusOf,
    textLength,
    toOptions,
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
import infoSmallIcon from './icons/info-small.svg';

const ICONS = {
    msg: { src: msgIcon, box: 18, width: 18, height: 18 },
    reply: { src: replyIcon, box: 18, width: 18, height: 18 },
    info: { src: infoSmallIcon, box: 14, width: 14, height: 14 },
};

const unavailable = async () => ({ ok: false, message: 'Aksi belum tersedia.' });
const cardClass = 'flex flex-col gap-3 rounded-tile border border-border-soft bg-surface p-5 font-inter';
const labelClass = 'pl-1 text-[12px] leading-[23px] font-bold text-fg-ink';
const textareaClass =
    'w-full rounded-control-sm border border-border-input bg-surface px-3 py-2.5 text-[13px] leading-5 text-fg-ink placeholder:text-fg-subtle focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30 disabled:cursor-not-allowed disabled:bg-surface-muted';

/** Pesan galat isian dari BE: isi komentar dulu, lalu jenis/bagian. */
const fieldError = (result) => result?.errors?.content ?? result?.errors?.jenis ?? result?.errors?.bagian ?? null;

/** "Dibaca admin" (readAt) & "Ditindaklanjuti admin" (followedUpAt) dari BE. */
function followUpNotes(comment) {
    return [
        comment.readAt ? { key: 'read', label: 'Dibaca admin', at: comment.readAt } : null,
        comment.followedUpAt ? { key: 'followed', label: 'Ditindaklanjuti admin', at: comment.followedUpAt } : null,
    ].filter(Boolean);
}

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

/** Catatan kanan atas form user (Figma KSDAS 363:6565): ikon info 14, jarak 6, teks. Notifikasi dikirim otomatis oleh BE. */
function NotificationNote() {
    return (
        <p className="flex shrink-0 items-center gap-1.5 text-[11.5px] leading-normal text-fg-subtle">
            <AssetIcon icon={ICONS.info} />
            Admin akan menerima notifikasi laporan ini
        </p>
    );
}

function StatusPill({ status, label = null }) {
    const pill = statusOf(status, label);

    return <span className={`inline-flex shrink-0 items-center rounded-full px-2.5 py-[3px] text-[11.5px] leading-normal font-semibold ${pill.className}`}>{pill.label}</span>;
}

/**
 * Chip jenis + "Bagian: …" (Figma KSDAS 1:4997): chip #e3e9f6/#12284f → surface-selected/fg, Plus Jakarta SemiBold 11,
 * padding 8/3, jarak 6; "Bagian" Regular 11 #6b7280 → fg-subtle. Tidak tampil bila keduanya kosong.
 */
function ReportChips({ comment, options }) {
    const jenis = optionLabel(options.jenis, comment.jenis);
    const bagian = optionLabel(options.bagian, comment.bagian);
    if (!jenis && !bagian) return null;

    return (
        <div className="flex flex-wrap items-center gap-1.5 font-sans text-[11px] leading-[normal]">
            {jenis ? <span className="rounded-full bg-surface-selected px-2 py-[3px] font-semibold text-fg">{jenis}</span> : null}
            {bagian ? <span className="text-fg-subtle">Bagian: {bagian}</span> : null}
        </div>
    );
}

/** Dropdown pilihan dari BE (`{ value, label }[]`); '' = belum dipilih. ui/SelectField memakai teks label sebagai nilai. */
function OptionSelect({ label, placeholder, options, value, onChange }) {
    return (
        <SelectField
            label={label}
            value={optionLabel(options, value)}
            onChange={(text) => onChange(options.find((option) => option.label === text)?.value ?? '')}
            options={options.map((option) => option.label)}
            placeholder={placeholder}
        />
    );
}

/**
 * Jenis ketidaksesuaian (Figma KSDAS 363:6579) + Bagian naskah. ASUMSI: field Bagian tidak ada di form desain (hanya chip
 * "Bagian: …" di kartu admin 1:4997), jadi diletakkan di samping Jenis. Field tanpa pilihan dari BE disembunyikan.
 */
function DetailSelects({ options, value, onChange }) {
    const fields = [
        options.jenis.length ? (
            <OptionSelect
                key="jenis"
                label="Jenis ketidaksesuaian"
                placeholder="Pilih jenis ketidaksesuaian"
                options={options.jenis}
                value={value.jenis}
                onChange={(jenis) => onChange({ ...value, jenis })}
            />
        ) : null,
        options.bagian.length ? (
            <OptionSelect
                key="bagian"
                label="Bagian naskah"
                placeholder="Pilih bagian naskah"
                options={options.bagian}
                value={value.bagian}
                onChange={(bagian) => onChange({ ...value, bagian })}
            />
        ) : null,
    ].filter(Boolean);

    if (fields.length === 0) return null;

    return <div className={`grid min-w-0 gap-4 ${fields.length === 2 ? 'grid-cols-2' : 'grid-cols-1'}`}>{fields}</div>;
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

/**
 * Pilihan naskah (Figma 105:6930). Memilih naskah = halaman dimuat ulang untuk naskah itu (BE mengunci naskah per halaman).
 * `typeLabel` = 'PKS' di halaman daftar PKS → "Naskah PKS" / "Pilih naskah PKS" (desain); '' → "Naskah" / "Pilih naskah".
 */
function DocumentSelect({ documents, documentId, onSelect, typeLabel }) {
    const current = documents.find((document) => document.id === documentId);
    const labels = documents.map(documentOptionLabel);
    const suffix = typeLabel ? ` ${typeLabel}` : '';

    return (
        <SelectField
            label={`Naskah${suffix}`}
            value={current ? documentOptionLabel(current) : ''}
            onChange={(label) => onSelect(documents[labels.indexOf(label)].id)}
            options={labels}
            placeholder={`Pilih naskah${suffix}`}
        />
    );
}

const EMPTY_DETAIL = { jenis: '', bagian: '' };

/**
 * Form kirim komentar (Figma KSDAS 363:6555): baris 1 = Naskah + Jenis ketidaksesuaian (+ Bagian naskah, ASUMSI);
 * baris 2 = Komentar + tombol Batal / Kirim komentar sejajar bawah.
 */
function CommentForm({ documentSelect, options, maxLength, disabledReason, onSubmit }) {
    const [text, setText] = useState('');
    const [detail, setDetail] = useState(EMPTY_DETAIL);
    const [error, setError] = useState(null);
    const [sending, setSending] = useState(false);
    const disabled = Boolean(disabledReason);
    const dirty = text !== '' || detail.jenis !== '' || detail.bagian !== '';

    const reset = () => {
        setText('');
        setDetail(EMPTY_DETAIL);
        setError(null);
    };

    const submit = async (event) => {
        event.preventDefault();
        const found = validateComment(text, maxLength);
        setError(found);
        if (found) return;

        setSending(true);
        const result = await onSubmit(text.trim(), { jenis: detail.jenis || null, bagian: detail.bagian || null });
        setSending(false);
        if (result?.ok) reset();
        else setError(fieldError(result));
    };

    return (
        <form onSubmit={submit} noValidate aria-label="Kirim komentar ketidaksesuaian" className="flex flex-col gap-3">
            <div className="grid grid-cols-2 gap-4">
                {documentSelect}
                <DetailSelects options={options} value={detail} onChange={setDetail} />
            </div>
            <div className="flex items-start gap-4">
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
                    <Button variant="ghost" onClick={reset} disabled={sending || disabled || !dirty}>
                        Batal
                    </Button>
                    <Button type="submit" disabled={sending || disabled} aria-busy={sending || undefined}>
                        {sending ? 'Mengirim…' : 'Kirim komentar'}
                    </Button>
                </div>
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

/**
 * Satu komentar milik user: status, waktu, jenis/bagian, isi. Ubah/hapus mengikuti `canEdit`/`canDelete` dari BE
 * (BE 08/12: masih boleh saat status Dibaca). ASUMSI: mode ubah ikut menampilkan Jenis & Bagian (tidak ada di desain).
 */
function OwnComment({ comment, options, statusLabels, maxLength, onUpdate, onAskDelete }) {
    const initialDetail = { jenis: comment.jenis ?? '', bagian: comment.bagian ?? '' };
    const [editing, setEditing] = useState(false);
    const [text, setText] = useState(comment.content);
    const [detail, setDetail] = useState(initialDetail);
    const [error, setError] = useState(null);
    const [busy, setBusy] = useState(false);

    const cancel = () => {
        setEditing(false);
        setText(comment.content);
        setDetail(initialDetail);
        setError(null);
    };

    const save = async () => {
        const found = validateComment(text, maxLength);
        setError(found);
        if (found) return;
        setBusy(true);
        const result = await onUpdate(text.trim(), { jenis: detail.jenis || null, bagian: detail.bagian || null });
        setBusy(false);
        if (result?.ok) setEditing(false);
        else setError(fieldError(result));
    };

    return (
        <li className="flex flex-col gap-2 border-t border-border-soft py-3.5 first:border-t-0">
            <div className="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11.5px] leading-normal text-fg-subtle">
                <StatusPill status={comment.status} label={comment.statusLabel || statusLabels[comment.status]} />
                <span>
                    {formatCommentTime(comment.createdAt)}
                    {comment.isEdited ? ' · diubah' : ''}
                </span>
                {followUpNotes(comment).map((note) => (
                    <span key={note.key}>
                        · {note.label} {formatCommentTime(note.at)}
                    </span>
                ))}
            </div>
            {editing ? (
                <div className="flex flex-col gap-2">
                    <DetailSelects options={options} value={detail} onChange={setDetail} />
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
                        <Button variant="ghost" disabled={busy} onClick={cancel}>
                            Batal
                        </Button>
                        <Button onClick={save} disabled={busy} aria-busy={busy || undefined}>
                            {busy ? 'Menyimpan…' : 'Simpan'}
                        </Button>
                    </div>
                </div>
            ) : (
                <>
                    <ReportChips comment={comment} options={options} />
                    <p className="text-[12.5px] leading-[18px] break-words whitespace-pre-line text-fg">{comment.content}</p>
                </>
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

/** Blok laporan pengguna (Figma 1:4990): inisial, pengirim, waktu lapor, chip jenis + bagian (1:4997), isi. */
function ReportBlock({ comment, options, aside = null }) {
    const name = comment.author?.email ?? 'Pengguna';
    const notes = followUpNotes(comment);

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
            <ReportChips comment={comment} options={options} />
            <p className="text-[12.5px] leading-[18px] break-words whitespace-pre-line text-fg">{comment.content}</p>
            {notes.length ? (
                <div className="flex flex-col gap-0.5 text-[11px] text-fg-subtle">
                    {notes.map((note) => (
                        <p key={note.key}>
                            {note.label} · {formatCommentTime(note.at)}
                        </p>
                    ))}
                </div>
            ) : null}
        </div>
    );
}

/**
 * UI-C10 DiscrepancyCommentFieldset (US-5.4): komentar ketidaksesuaian naskah (Figma KSDAS: user 363:6555 / 105:6913,
 * kartu admin 1:4979). Data lewat props, aksi lewat callback; bisa dipasang Modul B di daftar/detail naskah.
 * User: form (naskah + jenis + bagian + komentar) + riwayat komentar miliknya (ASUMSI: riwayat tidak ada di desain,
 * dipertahankan). Admin: daftar laporan naskah itu + tombol "Tandai dibaca" / "Ditindaklanjuti" (arahan PM 08/12, modal
 * Status/Tanggapan Admin tidak dipakai; ASUMSI: gaya tombol & warna pil Dibaca belum ada di desain).
 * AC US-5.4 resmi belum ada; perilaku mengikuti BE NaskahCommentLivewire.
 *
 * Props:
 * - documentType: 'MoU'|'PKS'|'IA' (atau 'mou'|'pks'|'ia') | null = null   jenis halaman tempat panel dipasang (daftar MoU,
 *     PKS, atau IA). Mengisi teks "Naskah PKS", "Pilih naskah PKS", "Laporkan bagian naskah PKS …" seperti desain.
 *     Kosong/tidak dikenal → teks umum "Naskah" (mis. halaman pratinjau yang memuat semua jenis).
 * - documents: { id, type, title, partner }[] = []   pilihan naskah (BE: hanya MoU/PKS/IA)
 * - documentId: number|null = null                   naskah yang sedang dibuka
 * - onSelectDocument(id)                              dipanggil saat naskah lain dipilih (halaman memuat ulang)
 * - commentable: boolean = true    false = naskah terpilih tidak bisa dikomentari (bukan MoU/PKS/IA) → form disembunyikan
 * - comments: { id, author: { id, email, role }|null, content, jenis, bagian, status: 'MENUNGGU'|'DIBACA'|'DITINDAKLANJUTI',
 *     statusLabel, createdAt, isEdited, readAt, followedUpAt, canEdit, canDelete, canMarkRead, canFollowUp }[] = []
 *     (bentuk NaskahCommentService::toEntry)
 * - jenisOptions / bagianOptions: (string | { value, label })[] = []   pilihan dropdown dari BE; kosong = field disembunyikan
 * - statusLabels: { [status]: label } = {}   label status dari BE (cadangan bila komentar tidak membawa `statusLabel`)
 * - viewerId: string|null = null   pengguna yang melihat; user hanya melihat komentar miliknya
 * - isAdmin: boolean = false
 * - canComment: boolean = false    false = form nonaktif (admin, baca saja, pengguna belum dipilih)
 * - maxLength: number = 2000
 * - onSubmit(content, { jenis, bagian }) / onUpdate(id, content, { jenis, bagian }) / onDelete(id) / onMarkRead(id) / onFollowUp(id)
 *     → Promise<{ ok: boolean, comment?, message?, status?, errors?: { content?, jenis?, bagian? } }>
 *
 * Contoh (halaman daftar PKS Modul B): <DiscrepancyCommentFieldset documentType="PKS" documents={docs} documentId={12}
 *   onSelectDocument={buka} comments={comments} jenisOptions={jenis} bagianOptions={bagian} viewerId={viewer.id}
 *   canComment onSubmit={kirim} ... />
 */
export default function DiscrepancyCommentFieldset({
    documentType = null,
    documents = [],
    documentId = null,
    onSelectDocument = () => {},
    commentable = true,
    comments = [],
    jenisOptions = [],
    bagianOptions = [],
    statusLabels = {},
    viewerId = null,
    isAdmin = false,
    canComment = false,
    maxLength = DEFAULT_MAX_COMMENT_LENGTH,
    onSubmit = unavailable,
    onUpdate = unavailable,
    onDelete = unavailable,
    onMarkRead = unavailable,
    onFollowUp = unavailable,
}) {
    const toast = useToast();
    const boundsRef = useRef(null);
    const titleId = useId();
    const historyId = useId();
    const [deleting, setDeleting] = useState(null);
    const [busyId, setBusyId] = useState(null);
    const shown = documentId ? visibleComments(comments, { viewerId, isAdmin }) : [];
    const document = documents.find((item) => item.id === documentId) ?? null;
    const options = { jenis: toOptions(jenisOptions), bagian: toOptions(bagianOptions) };
    const labels = statusLabels ?? {};

    const notify = (result, success) => {
        toast.show(result?.ok ? success : (result?.message ?? 'Gagal menyimpan. Coba lagi.'));
        return Boolean(result?.ok);
    };
    const withToast = (action, success) => async (...args) => {
        const result = await action(...args);
        notify(result, success);
        return result;
    };

    const typeLabel = documentTypeLabel(documentType);
    const noun = typeLabel ? `naskah ${typeLabel}` : 'naskah';
    const select = <DocumentSelect documents={documents} documentId={documentId} onSelect={onSelectDocument} typeLabel={typeLabel} />;

    if (isAdmin) {
        const act = async (action, comment, success) => {
            setBusyId(comment.id);
            notify(await action(comment.id), success);
            setBusyId(null);
        };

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
                        {shown.map((comment) => {
                            const busy = busyId === comment.id;

                            return (
                                <li key={comment.id}>
                                    <ReportBlock
                                        comment={comment}
                                        options={options}
                                        aside={
                                            <div className="flex shrink-0 items-center gap-2.5">
                                                <StatusPill status={comment.status} label={comment.statusLabel || labels[comment.status]} />
                                                {comment.canMarkRead ? (
                                                    <Button variant="ghost" disabled={busy} onClick={() => act(onMarkRead, comment, 'Komentar ditandai dibaca.')}>
                                                        Tandai dibaca
                                                    </Button>
                                                ) : null}
                                                {comment.canFollowUp ? (
                                                    <Button disabled={busy} aria-busy={busy || undefined} onClick={() => act(onFollowUp, comment, 'Komentar ditandai sudah ditindaklanjuti.')}>
                                                        Ditindaklanjuti
                                                    </Button>
                                                ) : null}
                                            </div>
                                        }
                                    />
                                </li>
                            );
                        })}
                    </ul>
                )}
            </section>
        );
    }

    const disabledReason = !documentId ? `Pilih ${noun} terlebih dahulu.` : !canComment ? 'Komentar belum dapat dikirim.' : '';
    const formHidden = documentId !== null && commentable === false;

    return (
        <div ref={boundsRef} className="flex flex-col gap-4">
            <section aria-labelledby={titleId} className={cardClass}>
                {/* Desain: "Laporkan bagian naskah PKS …"; jenis mengikuti halaman (documentType). Tanpa jenis → "naskah". */}
                <CardHeader
                    icon="msg"
                    titleId={titleId}
                    title="Komentar Ketidaksesuaian"
                    subtitle={`Laporkan bagian ${noun} yang tidak sesuai. Laporan diteruskan ke Admin untuk ditanggapi.`}
                    aside={<NotificationNote />}
                />
                <hr className="border-border-soft" />
                {formHidden ? (
                    <>
                        <div className="grid grid-cols-2 gap-4">{select}</div>
                        {/* ASUMSI: teks catatan (desain tidak menunjukkan keadaan ini). */}
                        <p role="status" className="rounded-control bg-surface-muted px-4 py-3 text-[12.5px] leading-normal text-fg-muted">
                            Komentar ketidaksesuaian hanya untuk naskah MoU, PKS, atau IA.
                        </p>
                    </>
                ) : (
                    <CommentForm
                        documentSelect={select}
                        options={options}
                        maxLength={maxLength}
                        disabledReason={disabledReason}
                        onSubmit={withToast(onSubmit, 'Komentar berhasil dikirim.')}
                    />
                )}
            </section>

            {/* ASUMSI: riwayat komentar milik pengguna tidak ada di desain; dipertahankan (keputusan Panji 07/12) agar komentar
                yang dikirim bisa dilihat, diubah, atau dihapus selama BE mengizinkan. */}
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
                                    options={options}
                                    statusLabels={labels}
                                    maxLength={maxLength}
                                    onUpdate={withToast((content, detail) => onUpdate(comment.id, content, detail), 'Komentar diperbarui.')}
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
