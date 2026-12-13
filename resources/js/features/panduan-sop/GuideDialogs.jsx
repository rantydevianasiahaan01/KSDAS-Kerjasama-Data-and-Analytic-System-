import { useId, useRef, useState } from 'react';
import UiIcon from '../../components/icons/UiIcon';
import Button from '../../components/ui/Button';
import Dialog from '../../components/ui/Dialog';
import { Field, TextArea, TextInput } from '../../components/ui/FormControls';
import Listbox from '../../components/ui/Listbox';
import { formatShortDate } from '../../lib/format';
import { formatFileSize } from '../../lib/modul-c/benefits';
import { audienceLabel, audiences, MAX_PDF_BYTES, parseSteps, statusLabel } from './guides';

const joinInfo = (...parts) => parts.filter(Boolean).join(' · ');

/** Galat dari server ditampilkan di dalam dialog: toast berada di belakang lapisan <dialog>. */
function ErrorMessage({ children }) {
    return children ? (
        <p role="alert" className="rounded-control-sm bg-danger-soft px-3.5 py-2.5 text-[12px] text-danger-text">
            {children}
        </p>
    ) : null;
}

function FileCard({ name, info, children }) {
    return (
        <div className="flex flex-wrap items-center gap-3 rounded-control border border-border-soft bg-bg/40 px-4 py-3.5">
            <span aria-hidden="true" className="flex size-10 shrink-0 items-center justify-center rounded-control-sm bg-surface-selected text-[10.5px] font-bold text-fg">
                PDF
            </span>
            <div className="min-w-0 flex-1 basis-40">
                <p className="truncate text-[13px] font-bold text-fg" title={name}>
                    {name}
                </p>
                <p className="text-[11.5px] text-fg-subtle">{info}</p>
            </div>
            <div className="flex shrink-0 items-center gap-2">{children}</div>
        </div>
    );
}

/** "Baca": ringkasan, langkah bernomor, dan lampiran (bila ada). */
export function GuideReadDialog({ guide, onClose }) {
    const steps = parseSteps(guide.content);
    const hasFile = guide.attachments.length > 0;
    const sectionTitle = 'text-[11px] font-bold tracking-[0.4px] text-fg-subtle uppercase';

    return (
        <Dialog
            open
            onClose={onClose}
            width={760}
            title={guide.title}
            description={
                <>
                    <span className="mr-2.5 inline-flex h-6 items-center rounded-[6px] bg-surface-selected px-2.5 text-[11.5px] font-bold text-fg">{audienceLabel(guide.audience)}</span>
                    Diperbarui {formatShortDate(guide.updatedAt)}
                </>
            }
            actions={
                <Button variant={hasFile ? 'ghost' : 'primary'} size="sm" className="min-w-[96px]" onClick={onClose}>
                    Tutup
                </Button>
            }
        >
            <p className="text-[13px] leading-5 text-fg-body">{guide.summary}</p>
            <h3 className={`mt-4 ${sectionTitle}`}>Langkah-langkah</h3>
            <ol className="mt-3 flex flex-col gap-3">
                {steps.map((step, index) => (
                    <li key={index} className="flex gap-3 text-[13px] leading-5 text-fg">
                        <span aria-hidden="true" className="flex size-5 shrink-0 items-center justify-center rounded-full bg-surface-selected text-[11px] font-bold">
                            {index + 1}
                        </span>
                        <span className="min-w-0 break-words">{step}</span>
                    </li>
                ))}
            </ol>
            {hasFile ? (
                <>
                    <h3 className={`mt-5 ${sectionTitle}`}>Lampiran dokumen</h3>
                    <div className="mt-2.5 flex flex-col gap-2">
                        {guide.attachments.map((file) => (
                            <FileCard key={file.id} name={file.fileName} info={joinInfo(formatFileSize(file.size), 'Berkas panduan resmi')}>
                                <a
                                    href={file.downloadUrl}
                                    className="inline-flex h-9 items-center gap-2 rounded-control-sm bg-primary px-4 text-[12.5px] font-semibold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                                >
                                    <UiIcon name="download" size={14} /> Unduh PDF
                                </a>
                            </FileCard>
                        ))}
                    </div>
                </>
            ) : null}
        </Dialog>
    );
}

function FileActions({ name, disabled, onReplace, onRemove }) {
    return (
        <>
            <Button variant="ghost" size="xs" disabled={disabled} onClick={onReplace} aria-label={`Ganti PDF ${name}`}>
                Ganti PDF
            </Button>
            <Button variant="ghostDanger" size="xs" disabled={disabled} onClick={onRemove} aria-label={`Hapus berkas ${name}`}>
                Hapus Berkas
            </Button>
        </>
    );
}

/** "Tambah Panduan" (tanpa `guide`) dan "Ubah Panduan". */
export function GuideFormDialog({ guide, onClose, onSave }) {
    const editing = Boolean(guide);
    const formId = useId();
    const fileRef = useRef(null);
    const [form, setForm] = useState(() => ({ title: guide?.title ?? '', audience: guide?.audience ?? '', summary: guide?.summary ?? '', content: guide?.content ?? '' }));
    const [kept, setKept] = useState(() => guide?.attachments ?? []);
    const [file, setFile] = useState(null);
    const [replacing, setReplacing] = useState(null); // id lampiran tersimpan yang akan diganti
    const [errors, setErrors] = useState({});
    const [saving, setSaving] = useState(false);

    const change = (key) => (value) => {
        setForm((current) => ({ ...current, [key]: value }));
        setErrors((current) => ({ ...current, [key]: undefined, form: undefined }));
    };

    const pickFile = (attachmentId = null) => {
        setReplacing(attachmentId);
        fileRef.current?.click();
    };

    const chooseFile = (picked) => {
        if (!picked) return;
        let error;
        if (!/\.pdf$/i.test(picked.name)) error = 'Lampiran harus berupa berkas PDF.';
        else if (picked.size > MAX_PDF_BYTES) error = 'Ukuran lampiran maksimal 10 MB.';
        setErrors((current) => ({ ...current, file: error, form: undefined }));
        if (error) return;
        setFile(picked);
        if (replacing !== null) setKept((list) => list.filter((item) => item.id !== replacing));
    };

    const submit = async (event) => {
        event.preventDefault();
        if (saving) return;
        const next = {};
        if (!form.title.trim()) next.title = 'Judul panduan wajib diisi.';
        if (!form.audience) next.audience = 'Pilih sasaran pengguna.';
        if (!form.summary.trim()) next.summary = 'Ringkasan singkat wajib diisi.';
        if (!form.content.trim()) next.content = 'Langkah-langkah panduan wajib diisi.';
        setErrors(next);
        if (Object.keys(next).length) return;

        setSaving(true);
        try {
            const keptIds = new Set(kept.map((item) => item.id));
            await onSave({ ...form, file, removeAttachments: (guide?.attachments ?? []).filter((item) => !keptIds.has(item.id)).map((item) => item.id) });
        } catch (error) {
            const fields = error.fields ?? {};
            setErrors(Object.keys(fields).length ? fields : { form: error.message });
            setSaving(false);
        }
    };

    return (
        <Dialog
            open
            onClose={saving ? () => {} : onClose}
            width={760}
            title={editing ? 'Ubah Panduan' : 'Tambah Panduan'}
            description={editing ? 'Perbarui isi panduan atau ganti berkas lampiran PDF yang aktif.' : 'Tambahkan panduan kerja sama atau SOP resmi baru untuk pengguna sistem.'}
            actions={
                <>
                    <Button variant="ghost" size="sm" onClick={onClose} disabled={saving}>
                        Batal
                    </Button>
                    <Button type="submit" size="sm" form={formId} disabled={saving} aria-busy={saving || undefined}>
                        {saving ? 'Menyimpan…' : editing ? 'Simpan' : 'Simpan Panduan'}
                    </Button>
                </>
            }
        >
            <form id={formId} onSubmit={submit} noValidate className="flex flex-col gap-4">
                <ErrorMessage>{errors.form}</ErrorMessage>
                <div className="grid gap-4 sm:grid-cols-[minmax(0,1fr)_220px]">
                    <Field label="Judul Panduan" required error={errors.title}>
                        <TextInput value={form.title} maxLength={200} invalid={Boolean(errors.title)} onChange={(event) => change('title')(event.target.value)} />
                    </Field>
                    <Field label="Sasaran Pengguna" required error={errors.audience}>
                        <Listbox value={form.audience} onChange={change('audience')} options={audiences} placeholder="Pilih sasaran" invalid={Boolean(errors.audience)} />
                    </Field>
                </div>
                <Field label="Ringkasan Singkat" required error={errors.summary}>
                    <TextInput value={form.summary} maxLength={255} invalid={Boolean(errors.summary)} onChange={(event) => change('summary')(event.target.value)} />
                </Field>
                <Field label="Langkah-Langkah Panduan" required error={errors.content} hint="Tulis satu langkah per baris.">
                    <TextArea
                        rows={6}
                        value={form.content}
                        invalid={Boolean(errors.content)}
                        placeholder={'1. Langkah pertama\n2. Langkah kedua'}
                        onChange={(event) => change('content')(event.target.value)}
                    />
                </Field>

                <div role="group" aria-labelledby={`${formId}-lampiran`} className="flex flex-col gap-2">
                    <p id={`${formId}-lampiran`} className="text-[12.5px] leading-4 font-bold text-fg">
                        {kept.length && !file ? (
                            'Lampiran PDF Saat Ini'
                        ) : (
                            <>
                                Lampiran PDF <span className="text-fg-subtle">(Opsional)</span>
                            </>
                        )}
                    </p>
                    {kept.map((item) => (
                        <FileCard key={item.id} name={item.fileName} info={joinInfo(formatFileSize(item.size), item.uploadedAt ? `Diunggah ${formatShortDate(item.uploadedAt)}` : 'Tersimpan')}>
                            <FileActions name={item.fileName} disabled={saving} onReplace={() => pickFile(item.id)} onRemove={() => setKept((list) => list.filter((entry) => entry.id !== item.id))} />
                        </FileCard>
                    ))}
                    {file ? (
                        <FileCard name={file.name} info={`${formatFileSize(file.size)} · Siap disimpan`}>
                            <FileActions name={file.name} disabled={saving} onReplace={() => pickFile()} onRemove={() => setFile(null)} />
                        </FileCard>
                    ) : null}
                    {!kept.length && !file ? (
                        <button
                            type="button"
                            disabled={saving}
                            onClick={() => pickFile()}
                            onDragOver={(event) => event.preventDefault()}
                            onDrop={(event) => {
                                event.preventDefault();
                                chooseFile(event.dataTransfer.files?.[0]);
                            }}
                            className="flex flex-col items-center gap-1 rounded-control border border-dashed border-border-input bg-bg/40 px-4 py-5 text-center hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-link"
                        >
                            <span className="inline-flex items-center gap-2 text-[12.5px] font-semibold text-fg">
                                <UiIcon name="upload" size={15} /> Pilih atau seret berkas PDF
                            </span>
                            <span className="text-[11.5px] text-fg-subtle">Format PDF · maks. 10 MB</span>
                        </button>
                    ) : null}
                    {errors.file ? (
                        <p role="alert" className="text-[11.5px] text-danger-text">
                            {errors.file}
                        </p>
                    ) : null}
                    <input
                        ref={fileRef}
                        type="file"
                        accept="application/pdf,.pdf"
                        tabIndex={-1}
                        aria-hidden="true"
                        className="hidden"
                        onChange={(event) => {
                            chooseFile(event.target.files?.[0]);
                            event.target.value = '';
                        }}
                    />
                </div>
            </form>
        </Dialog>
    );
}

const confirmations = {
    archive: {
        title: 'Arsipkan Panduan?',
        message: 'Panduan yang diarsipkan disembunyikan dari tampilan pengguna, namun tetap tersimpan dan dapat diaktifkan kembali kapan saja.',
        confirm: 'Ya, Arsipkan',
    },
    activate: {
        title: 'Aktifkan Kembali Panduan?',
        message: 'Panduan yang diaktifkan kembali akan tampil lagi pada halaman pengguna sesuai sasaran yang ditentukan.',
        confirm: 'Ya, Aktifkan',
    },
    delete: {
        title: 'Hapus Panduan?',
        message: 'Panduan beserta lampirannya dihapus permanen dan tidak dapat dikembalikan.',
        confirm: 'Ya, Hapus',
        danger: true,
    },
};

/** Konfirmasi Arsipkan / Aktifkan Kembali / Hapus (`kind`: kunci `confirmations`). */
export function GuideConfirmDialog({ kind, guide, onClose, onConfirm }) {
    const text = confirmations[kind];
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState(null);

    const confirm = async () => {
        setBusy(true);
        setError(null);
        try {
            await onConfirm();
        } catch (failure) {
            setError(failure.message);
            setBusy(false);
        }
    };

    return (
        <Dialog
            open
            onClose={busy ? () => {} : onClose}
            width={480}
            title={text.title}
            actions={
                <>
                    <Button variant="ghost" size="sm" onClick={onClose} disabled={busy}>
                        Batal
                    </Button>
                    <Button variant={text.danger ? 'danger' : 'primary'} size="sm" onClick={confirm} disabled={busy} aria-busy={busy || undefined}>
                        {text.confirm}
                    </Button>
                </>
            }
        >
            <div className="rounded-control-sm border border-border-soft bg-bg/40 px-4 py-3">
                <p className="text-[12.5px] font-bold text-fg">{guide.title}</p>
                <p className="mt-0.5 text-[11.5px] text-fg-subtle">
                    Sasaran: {audienceLabel(guide.audience)} · Status saat ini: {statusLabel(guide.status)}
                </p>
            </div>
            <p className="mt-3.5 text-[12.5px] leading-5 text-fg-body">{text.message}</p>
            {error ? (
                <div className="mt-3">
                    <ErrorMessage>{error}</ErrorMessage>
                </div>
            ) : null}
        </Dialog>
    );
}
