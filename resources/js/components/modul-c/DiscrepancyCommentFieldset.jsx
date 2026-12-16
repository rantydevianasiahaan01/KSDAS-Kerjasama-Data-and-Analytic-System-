import { useEffect, useId, useRef, useState } from 'react';
import {
    DEFAULT_MAX_COMMENT_LENGTH,
    DEFAULT_MAX_NILAI_LENGTH,
    documentOptionLabel,
    documentTypeLabel,
    formatCommentTime,
    isConflict,
    optionLabel,
    statusOf,
    textLength,
    toOptions,
    validateComment,
    validateNilai,
    visibleComments,
} from '../../lib/modul-c/comments';
import Icon from '../icons/Icon';
import Button from '../ui/Button';
import Modal from '../ui/Modal';
import SelectField from '../ui/SelectField';
import { useToast } from '../ui/Toast';
import AssetIcon from './AssetIcon';
import msgIcon from './icons/comment-msg.svg';
import infoSmallIcon from './icons/info-small.svg';

const ICONS = {
    msg: { src: msgIcon, box: 18, width: 18, height: 18 },
    info: { src: infoSmallIcon, box: 14, width: 14, height: 14 },
};

const unavailable = async () => ({ ok: false, message: 'Aksi belum tersedia.' });
const cardClass = 'flex flex-col gap-3 rounded-tile border border-border-soft bg-surface p-5 font-inter';
const labelClass = 'pl-1 text-[12px] leading-[23px] font-bold text-fg-ink';
const textareaClass =
    'w-full rounded-control-sm border border-border-input bg-surface px-3 py-2.5 text-[13px] leading-5 text-fg-ink placeholder:text-fg-subtle focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30 disabled:cursor-not-allowed disabled:bg-surface-muted';
/** Kotak isian satu baris, sama dengan BenefitFormModal (tinggi 34, seperti ui/SelectField di sampingnya). */
const inputClass =
    'h-[34px] w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg-ink placeholder:text-fg-subtle focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30 disabled:cursor-not-allowed disabled:bg-surface-muted';

/** Pesan galat isian dari BE: `text` (isi komentar, lalu jenis/bagian) tampil di bawah Komentar, `nilai` di bawah Nilai seharusnya. */
const fieldErrors = (result) => ({
    text: result?.errors?.content ?? result?.errors?.jenis ?? result?.errors?.bagian ?? null,
    nilai: result?.errors?.nilaiSeharusnya ?? null,
});

/** Isi detail yang dikirim ke BE; '' → null (BE menganggap kosong = tidak diisi). */
const toDetail = (detail, nilai) => ({ jenis: detail.jenis || null, bagian: detail.bagian || null, nilaiSeharusnya: nilai.trim() || null });

/** "Dibaca admin" (readAt) & "Ditindaklanjuti admin" (followedUpAt) dari BE. */
function followUpNotes(comment) {
    return [
        comment.readAt ? { key: 'read', label: 'Dibaca admin', at: comment.readAt } : null,
        comment.followedUpAt ? { key: 'followed', label: 'Ditindaklanjuti admin', at: comment.followedUpAt } : null,
    ].filter(Boolean);
}

/** Kepala kartu (Figma 105:6914): ikon 18 di kotak 32, judul Bold 15, subjudul 11,5. */
function CardHeader({ icon, titleId, title, subtitle, aside = null }) {
    return (
        <div className="flex items-center gap-2.5 max-sm:flex-wrap">
            <span aria-hidden="true" className="flex size-8 shrink-0 items-center justify-center rounded-control-sm bg-surface-selected">
                <AssetIcon icon={ICONS[icon]} />
            </span>
            <div className="flex min-w-0 flex-1 flex-col gap-0.5 leading-normal max-sm:basis-[calc(100%-42px)]">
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
 * Chip jenis + "Bagian: …" (gaya Figma KSDAS 1:4997): chip #e3e9f6/#12284f → surface-selected/fg, Plus Jakarta SemiBold 11,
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

    return <div className={`grid min-w-0 gap-4 ${fields.length === 2 ? 'grid-cols-2 max-sm:grid-cols-1' : 'grid-cols-1'}`}>{fields}</div>;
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
 * "Nilai seharusnya" (H9): nilai yang benar menurut pelapor, mis. nama mitra atau tanggal. Opsional, maks dari BE (500).
 * ASUMSI: field tidak ada di desain UI-C10 (kata "seharusnya" hanya muncul di contoh isi komentar); gaya mengikuti
 * ui/SelectField di form yang sama (label 12 bold, kotak 34). Wajib atau tidaknya menunggu keputusan PM.
 */
function NilaiField({ value, onChange, maxLength, error, disabled = false }) {
    const id = useId();
    const length = textLength(value.trim());

    return (
        <div className="flex min-w-0 flex-col">
            <label htmlFor={id} className={labelClass}>
                Nilai seharusnya <span className="font-normal text-fg-subtle">(opsional)</span>
            </label>
            <input
                id={id}
                type="text"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder="Mis. nama mitra atau tanggal yang benar"
                disabled={disabled}
                aria-invalid={error ? true : undefined}
                aria-describedby={`${id}-count${error ? ` ${id}-error` : ''}`}
                className={inputClass}
            />
            <div className="mt-1 flex items-start justify-between gap-3 pl-1">
                {error ? (
                    <p id={`${id}-error`} role="alert" className="text-[12px] leading-4 text-danger-text">
                        {error}
                    </p>
                ) : (
                    <span />
                )}
                <span id={`${id}-count`} className={`shrink-0 text-[11.5px] leading-4 ${length > maxLength ? 'text-danger-text' : 'text-fg-subtle'}`}>
                    {length} / {maxLength}
                </span>
            </div>
        </div>
    );
}

/** "Nilai seharusnya: …" di bawah isi komentar (ASUMSI: tampilan tidak ada di desain). Tidak tampil bila kosong. */
function NilaiNote({ value }) {
    if (!value) return null;

    return (
        <p className="text-[12px] leading-[18px] break-words whitespace-pre-line text-fg-muted">
            <span className="font-semibold text-fg">Nilai seharusnya:</span> {value}
        </p>
    );
}

/**
 * Pilihan naskah (Figma 105:6930). Memilih naskah memanggil onSelectDocument (NaskahCommentSection memuat komentarnya).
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
 * baris 2 = Nilai seharusnya (H9, ASUMSI, selebar kolom Naskah); baris 3 = Komentar + tombol Batal / Kirim komentar sejajar bawah.
 */
function CommentForm({ documentSelect, options, maxLength, maxNilaiLength, disabledReason, onSubmit }) {
    const [text, setText] = useState('');
    const [detail, setDetail] = useState(EMPTY_DETAIL);
    const [nilai, setNilai] = useState('');
    const [error, setError] = useState(null);
    const [nilaiError, setNilaiError] = useState(null);
    const [sending, setSending] = useState(false);
    const disabled = Boolean(disabledReason);
    const dirty = text !== '' || nilai !== '' || detail.jenis !== '' || detail.bagian !== '';

    const reset = () => {
        setText('');
        setDetail(EMPTY_DETAIL);
        setNilai('');
        setError(null);
        setNilaiError(null);
    };

    const submit = async (event) => {
        event.preventDefault();
        const found = validateComment(text, maxLength);
        const foundNilai = validateNilai(nilai, maxNilaiLength);
        setError(found);
        setNilaiError(foundNilai);
        if (found || foundNilai) return;

        setSending(true);
        const result = await onSubmit(text.trim(), toDetail(detail, nilai));
        setSending(false);
        if (result?.ok) {
            reset();
        } else {
            const errors = fieldErrors(result);
            setError(errors.text);
            setNilaiError(errors.nilai);
        }
    };

    return (
        <form onSubmit={submit} noValidate aria-label="Kirim komentar ketidaksesuaian" className="flex flex-col gap-3">
            <div className="grid grid-cols-2 gap-4 max-sm:grid-cols-1">
                {documentSelect}
                <DetailSelects options={options} value={detail} onChange={setDetail} />
            </div>
            <div className="grid grid-cols-2 gap-4 max-sm:grid-cols-1">
                <NilaiField
                    value={nilai}
                    onChange={(value) => {
                        setNilai(value);
                        setNilaiError(null);
                    }}
                    maxLength={maxNilaiLength}
                    error={nilaiError}
                    disabled={disabled || sending}
                />
            </div>
            {/* Di HP (< 640 px) tombol turun ke bawah kotak Komentar agar kotak tidak terjepit; desktop tetap sejajar. */}
            <div className="flex items-start gap-4 max-sm:flex-col max-sm:items-stretch max-sm:gap-2">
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
                <div className="mt-[54px] flex shrink-0 gap-2 max-sm:mt-0 max-sm:justify-end">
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
 * Satu komentar milik user: status, waktu, jenis/bagian, isi, nilai seharusnya, tanggapan admin. Ubah/hapus mengikuti
 * `canEdit`/`canDelete` dari BE (keputusan PM, audit M7: hanya saat Menunggu Konfirmasi; terkunci setelah dibaca admin).
 * ASUMSI: mode ubah ikut menampilkan Jenis, Bagian, dan Nilai seharusnya (tidak ada di desain). Status 409 (admin sudah
 * membaca/menindaklanjuti) menutup mode ubah; daftar dimuat ulang induk.
 */
function OwnComment({ comment, options, statusLabels, maxLength, maxNilaiLength, highlighted = false, onUpdate, onAskDelete }) {
    const itemRef = useRef(null);
    const initialDetail = { jenis: comment.jenis ?? '', bagian: comment.bagian ?? '' };
    const [editing, setEditing] = useState(false);
    const [text, setText] = useState(comment.content);
    const [detail, setDetail] = useState(initialDetail);
    const [nilai, setNilai] = useState(comment.nilaiSeharusnya ?? '');
    const [error, setError] = useState(null);
    const [nilaiError, setNilaiError] = useState(null);
    const [busy, setBusy] = useState(false);

    /** Dibuka dari lonceng (?komentar=): gulir ke komentar yang dimaksud (Modul A, notifikasi admin-user). */
    useEffect(() => {
        if (highlighted && itemRef.current) {
            itemRef.current.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }, [highlighted]);

    const cancel = () => {
        setEditing(false);
        setText(comment.content);
        setDetail(initialDetail);
        setNilai(comment.nilaiSeharusnya ?? '');
        setError(null);
        setNilaiError(null);
    };

    const save = async () => {
        const found = validateComment(text, maxLength);
        const foundNilai = validateNilai(nilai, maxNilaiLength);
        setError(found);
        setNilaiError(foundNilai);
        if (found || foundNilai) return;
        setBusy(true);
        const result = await onUpdate(text.trim(), toDetail(detail, nilai));
        setBusy(false);
        if (result?.ok) {
            setEditing(false);
        } else if (isConflict(result)) {
            cancel();
        } else {
            const errors = fieldErrors(result);
            setError(errors.text);
            setNilaiError(errors.nilai);
        }
    };

    return (
        <li
            ref={itemRef}
            id={`komentar-${comment.id}`}
            className={`flex flex-col gap-2 border-t border-border-soft py-3.5 first:border-t-0 ${
                highlighted ? 'rounded-control-sm bg-surface-selected/60 px-3 ring-2 ring-success-strong/50' : ''
            }`}
        >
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
                    <NilaiField
                        value={nilai}
                        onChange={(value) => {
                            setNilai(value);
                            setNilaiError(null);
                        }}
                        maxLength={maxNilaiLength}
                        error={nilaiError}
                        disabled={busy}
                    />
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
                    <NilaiNote value={comment.nilaiSeharusnya} />
                    {/* Balasan admin saat menindaklanjuti (kolom reply_message, NaskahCommentService::followUp). ASUMSI: kotak ini
                        tidak ada di desain UI-C10; tidak tampil bila admin tidak menulis balasan. */}
                    {comment.replyMessage ? (
                        <div className="rounded-control-sm border border-border-soft bg-surface-muted px-3 py-2 text-[12px] leading-5 text-fg">
                            <span className="font-semibold text-fg-ink">Tanggapan Admin: </span>
                            <span className="whitespace-pre-line">{comment.replyMessage}</span>
                        </div>
                    ) : null}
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

/**
 * UI-C10 DiscrepancyCommentFieldset (US-5.4): komentar ketidaksesuaian sisi user (Figma KSDAS 363:6555 / 105:6913), dipasang
 * di bawah tabel halaman daftar MoU, PKS, dan IA (Modul B). Data lewat props, aksi lewat callback. Cara pasang paling mudah:
 * NaskahCommentSection (pages/modul-c) + trait PHP WithNaskahComments, yang sudah menyambungkan semua aksi ke BE.
 * Isi: form (naskah + jenis + bagian + komentar) + riwayat komentar milik pengguna (ASUMSI: riwayat tidak ada di desain,
 * dipertahankan). Admin tidak memakai panel ini: komentar ditindaklanjuti dari notifikasi lonceng (arahan Panji 09/12;
 * halaman admin /admin/komentar-naskah dihapus). AC US-5.4 di Product Backlog: Menunggu Konfirmasi → Sudah Ditindaklanjuti.
 *
 * Props:
 * - documentType: 'MoU'|'PKS'|'IA' (atau 'mou'|'pks'|'ia') | null = null   jenis halaman tempat panel dipasang (daftar MoU,
 *     PKS, atau IA). Mengisi teks "Naskah PKS", "Pilih naskah PKS", "Laporkan bagian naskah PKS …" seperti desain.
 *     Kosong/tidak dikenal → teks umum "Naskah" (mis. halaman pratinjau yang memuat semua jenis).
 * - documents: { id, type, title, partner }[] = []   pilihan naskah (BE: hanya MoU/PKS/IA)
 * - documentId: number|null = null                   naskah yang sedang dibuka
 * - highlightCommentId: string|null = null   komentar yang dibuka dari lonceng notifikasi (?komentar=): digulir ke tengah
 *     layar dan diberi bingkai hijau
 * - onSelectDocument(id)                              dipanggil saat naskah lain dipilih
 * - commentable: boolean = true    false = naskah terpilih tidak bisa dikomentari (bukan MoU/PKS/IA) → form disembunyikan
 * - comments: { id, author: { id, email, role }|null, content, jenis, bagian, nilaiSeharusnya, replyMessage, status:
 *     'MENUNGGU'|'DIBACA'|'DITINDAKLANJUTI', statusLabel, createdAt, isEdited, readAt, followedUpAt, canEdit, canDelete }[] = []
 *     (bentuk NaskahCommentService::toEntry; replyMessage = tanggapan admin, null bila tidak ada)
 * - loading: boolean = false       true = komentar naskah terpilih sedang dimuat
 * - notice: string = ''            diisi = panel belum bisa dipakai (mis. database belum siap); teks ini tampil, form disembunyikan
 * - jenisOptions / bagianOptions: (string | { value, label })[] = []   pilihan dropdown dari BE; kosong = field disembunyikan
 * - statusLabels: { [status]: label } = {}   label status dari BE (cadangan bila komentar tidak membawa `statusLabel`)
 * - viewerId: string|null = null   pengguna yang melihat; hanya komentar miliknya yang tampil
 * - canComment: boolean = false    false = form nonaktif (belum login, admin, baca saja)
 * - maxLength: number = 2000
 * - maxNilaiLength: number = 500   batas "Nilai seharusnya" (H9, opsional; BE NaskahCommentService::MAX_NILAI_LENGTH)
 * - onSubmit(content, { jenis, bagian, nilaiSeharusnya }) / onUpdate(id, content, { jenis, bagian, nilaiSeharusnya }) /
 *   onDelete(id) → Promise<{ ok: boolean, comment?, message?, status?, errors?: { content?, jenis?, bagian?, nilaiSeharusnya? } }>
 *     status 409 = komentar sudah dibaca/ditindaklanjuti admin: pesan tampil sebagai toast, mode ubah / dialog hapus ditutup, dan
 *     pemanggil sebaiknya memuat ulang `comments` (NaskahCommentSection sudah melakukannya). 403 = bukan pemilik: hanya pesan.
 *
 * Contoh (tanpa NaskahCommentSection): <DiscrepancyCommentFieldset documentType="PKS" documents={docs} documentId={12}
 *   onSelectDocument={buka} comments={comments} jenisOptions={jenis} bagianOptions={bagian} viewerId={viewer.id}
 *   canComment onSubmit={kirim} onUpdate={ubah} onDelete={hapus} />
 */
export default function DiscrepancyCommentFieldset({
    documentType = null,
    documents = [],
    documentId = null,
    highlightCommentId = null,
    onSelectDocument = () => {},
    commentable = true,
    comments = [],
    loading = false,
    notice = '',
    jenisOptions = [],
    bagianOptions = [],
    statusLabels = {},
    viewerId = null,
    canComment = false,
    maxLength = DEFAULT_MAX_COMMENT_LENGTH,
    maxNilaiLength = DEFAULT_MAX_NILAI_LENGTH,
    onSubmit = unavailable,
    onUpdate = unavailable,
    onDelete = unavailable,
}) {
    const toast = useToast();
    const boundsRef = useRef(null);
    const titleId = useId();
    const historyId = useId();
    const [deleting, setDeleting] = useState(null);
    const shown = documentId ? visibleComments(comments, viewerId) : [];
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
                {notice ? (
                    <p role="status" className="rounded-control bg-surface-muted px-4 py-3 text-[12.5px] leading-normal text-fg-muted">
                        {notice}
                    </p>
                ) : formHidden ? (
                    <>
                        <div className="grid grid-cols-2 gap-4 max-sm:grid-cols-1">{select}</div>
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
                        maxNilaiLength={maxNilaiLength}
                        disabledReason={disabledReason}
                        onSubmit={withToast(onSubmit, 'Komentar berhasil dikirim.')}
                    />
                )}
            </section>

            {/* ASUMSI: riwayat komentar milik pengguna tidak ada di desain; dipertahankan (keputusan Panji 07/12) agar komentar
                yang dikirim bisa dilihat, diubah, atau dihapus selama BE mengizinkan. */}
            {documentId && !notice ? (
                <section aria-labelledby={historyId} aria-busy={loading || undefined} className={cardClass}>
                    <h3 id={historyId} className="text-[13.5px] leading-normal font-bold text-fg">
                        Komentar Anda untuk naskah ini{loading ? '' : ` (${shown.length})`}
                    </h3>
                    {loading ? (
                        <p role="status" className="py-4 text-center text-[12.5px] leading-normal text-fg-subtle">
                            Memuat komentar…
                        </p>
                    ) : shown.length === 0 ? (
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
                                    maxNilaiLength={maxNilaiLength}
                                    highlighted={Boolean(highlightCommentId) && comment.id === highlightCommentId}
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
                        const result = await onDelete(deleting.id);
                        // 409: komentar sudah dibaca/ditindaklanjuti admin, tidak bisa dihapus lagi → dialog ditutup (pesan tampil di toast).
                        const done = notify(result, 'Komentar dihapus.') || isConflict(result);
                        if (done) setDeleting(null);
                        return done;
                    }}
                />
            ) : null}
        </div>
    );
}
