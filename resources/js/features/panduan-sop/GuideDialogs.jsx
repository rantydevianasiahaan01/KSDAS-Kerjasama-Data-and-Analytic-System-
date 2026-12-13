import { useRef, useState } from 'react';
import UiIcon from '../../components/icons/UiIcon';
import Button from '../../components/ui/Button';
import Dialog from '../../components/ui/Dialog';
import { Field, TextArea, TextInput } from '../../components/ui/FormControls';
import Listbox from '../../components/ui/Listbox';
import { formatDateShort } from '../../lib/format';
import { attachmentOf, audienceLabels, audienceOptions, formatFileSize, parseSteps, statusLabels, summaryOf } from './guides';

export function AudienceBadge({ audience, highlighted, muted = false }) {
    const tone = highlighted && !muted ? 'bg-surface-selected/70 text-fg' : 'bg-bg text-fg-body';
    return <span className={`inline-flex h-6 items-center rounded-[6px] px-2.5 text-[11px] font-semibold whitespace-nowrap ${tone}`}>{audienceLabels[audience] ?? audience}</span>;
}

/** Kartu berkas PDF: tile "PDF", nama, keterangan, dan aksi di kanan. */
function FileCard({ name, caption, children }) {
    return (
        <div className="flex flex-wrap items-center gap-3 rounded-control border border-border-soft bg-bg/40 px-4 py-3.5">
            <span aria-hidden="true" className="flex size-9 shrink-0 items-center justify-center rounded-control-sm bg-surface-selected/70 text-[10.5px] font-bold text-fg">
                PDF
            </span>
            <div className="min-w-0 flex-1 basis-40">
                <p className="truncate text-[13px] font-bold text-fg" title={name}>
                    {name}
                </p>
                <p className="text-[11.5px] text-fg-subtle">{caption}</p>
            </div>
            <div className="flex flex-wrap items-center gap-2">{children}</div>
        </div>
    );
}

function ErrorMessage({ children }) {
    return children ? (
        <p role="alert" className="rounded-control-sm bg-danger-soft px-3 py-2 text-[12px] text-danger-text">
            {children}
        </p>
    ) : null;
}

const joinCaption = (...parts) => parts.filter(Boolean).join(' · ');

/** "Baca": langkah-langkah panduan beserta lampirannya (bila ada). */
export function GuideDetailDialog({ guide, onClose }) {
    const attachment = attachmentOf(guide);
    const sectionTitle = 'text-[11px] font-bold tracking-[0.3px] text-fg-subtle uppercase';

    return (
        <Dialog
            open
            dim={false}
            onClose={onClose}
            title={guide.title}
            width={700}
            description={
                <span className="mt-1.5 flex flex-wrap items-center gap-3">
                    <AudienceBadge audience={guide.audience} highlighted />
                    Diperbarui {formatDateShort(guide.updatedAt)}
                </span>
            }
            actions={
                <Button variant={attachment ? 'ghost' : 'primary'} size="sm" className="min-w-[92px]" onClick={onClose}>
                    Tutup
                </Button>
            }
        >
            <p className="text-[12.5px] leading-5 text-fg-body">{summaryOf(guide)}</p>

            <h3 className={`mt-4 ${sectionTitle}`}>Langkah-langkah</h3>
            <ol className="mt-3 flex flex-col gap-3.5">
                {parseSteps(guide.content).map((step, index) => (
                    <li key={index} className="flex gap-3 text-[13px] leading-5 text-fg">
                        <span aria-hidden="true" className="flex size-5 shrink-0 items-center justify-center rounded-full bg-surface-selected/70 text-[11px] font-bold">
                            {index + 1}
                        </span>
                        <span className="min-w-0 break-words">{step}</span>
                    </li>
                ))}
            </ol>

            {attachment ? (
                <>
                    <h3 className={`mt-6 mb-2.5 ${sectionTitle}`}>Lampiran dokumen</h3>
                    <FileCard name={attachment.fileName} caption={joinCaption(attachment.fileSize && formatFileSize(attachment.fileSize), 'Berkas panduan resmi')}>
                        <a
                            href={attachment.downloadUrl}
                            className="inline-flex h-8 items-center gap-1.5 rounded-control-sm bg-primary px-3 text-[12px] font-semibold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                        >
                            <UiIcon name="download" size={14} /> Unduh PDF
                        </a>
                    </FileCard>
                </>
            ) : null}
        </Dialog>
    );
}

const confirmations = {
    archive: {
        title: 'Arsipkan Panduan?',
        body: 'Panduan yang diarsipkan disembunyikan dari tampilan pengguna, namun tetap tersimpan dan dapat diaktifkan kembali kapan saja.',
        confirm: 'Ya, Arsipkan',
    },
    activate: {
        title: 'Aktifkan Kembali Panduan?',
        body: 'Panduan yang diaktifkan kembali akan tampil lagi pada halaman pengguna sesuai sasaran yang ditentukan.',
        confirm: 'Ya, Aktifkan',
    },
    delete: {
        title: 'Hapus Panduan?',
        body: 'Panduan beserta lampirannya akan dihapus permanen dan tidak dapat dikembalikan.',
        confirm: 'Ya, Hapus',
        variant: 'danger',
    },
};

/** Jalankan aksi sambil mengunci tombol; galat ditampilkan di dalam modal. */
function useSubmit(action) {
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState('');

    const submit = async (...args) => {
        setBusy(true);
        setError('');
        try {
            await action(...args);
        } catch (err) {
            setError(err.message);
            setBusy(false);
        }
    };

    return { busy, error, submit };
}

/** Konfirmasi arsip / aktifkan / hapus. `onConfirm` menutup modal bila berhasil. */
export function GuideConfirmDialog({ kind, guide, onClose, onConfirm }) {
    const { title, body, confirm, variant = 'primary' } = confirmations[kind];
    const { busy, error, submit } = useSubmit(onConfirm);

    return (
        <Dialog
            open
            dim={false}
            onClose={onClose}
            title={title}
            width={470}
            actions={
                <>
                    <Button variant="ghost" size="sm" className="min-w-[92px]" onClick={onClose}>
                        Batal
                    </Button>
                    <Button variant={variant} size="sm" disabled={busy} onClick={() => submit()}>
                        {confirm}
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-3">
                <div className="rounded-control-sm border border-border-soft bg-bg/40 px-4 py-3">
                    <p className="text-[13px] font-bold text-fg">{guide.title}</p>
                    <p className="mt-0.5 text-[12px] text-fg-subtle">
                        Sasaran: {audienceLabels[guide.audience]} · Status saat ini: {statusLabels[guide.status]}
                    </p>
                </div>
                <p className="text-[12.5px] leading-5 text-fg-body">{body}</p>
                <ErrorMessage>{error}</ErrorMessage>
            </div>
        </Dialog>
    );
}

/** Tambah Panduan (tanpa `guide`) atau Ubah Panduan. */
export function GuideFormDialog({ guide, maxUploadBytes, onClose, onSave }) {
    const existing = attachmentOf(guide);
    const [form, setForm] = useState({
        title: guide?.title ?? '',
        audience: guide?.audience ?? '',
        summary: guide ? summaryOf(guide) : '',
        content: guide?.content ?? '',
    });
    const [file, setFile] = useState(null);
    const [removed, setRemoved] = useState(false);
    const [errors, setErrors] = useState({});
    const fileRef = useRef(null);
    const { busy, error, submit } = useSubmit(onSave);

    const set = (key, value) => {
        setForm((current) => ({ ...current, [key]: value }));
        setErrors((current) => ({ ...current, [key]: undefined }));
    };

    const pickFile = (event) => {
        const picked = event.target.files?.[0];
        event.target.value = '';
        if (!picked) return;
        if (!picked.name.toLowerCase().endsWith('.pdf')) return setErrors((current) => ({ ...current, file: 'Berkas harus berformat PDF.' }));
        if (picked.size > maxUploadBytes) return setErrors((current) => ({ ...current, file: `Ukuran berkas melebihi ${formatFileSize(maxUploadBytes)}.` }));
        setErrors((current) => ({ ...current, file: undefined }));
        setFile(picked);
    };

    const save = () => {
        const required = {
            title: 'Judul panduan wajib diisi.',
            audience: 'Pilih sasaran pengguna.',
            summary: 'Ringkasan singkat wajib diisi.',
            content: 'Langkah-langkah panduan wajib diisi.',
        };
        const missing = Object.fromEntries(Object.entries(required).filter(([key]) => !form[key].trim()));
        setErrors(missing);
        if (Object.keys(missing).length) return;
        submit({ ...form, file, removeAttachment: removed && !file });
    };

    let card = null;
    if (file) card = { name: file.name, caption: `${formatFileSize(file.size)} · Siap disimpan` };
    else if (existing && !removed) {
        card = {
            name: existing.fileName,
            caption: joinCaption(existing.fileSize && formatFileSize(existing.fileSize), existing.uploadedAt && `Diunggah ${formatDateShort(existing.uploadedAt)}`),
        };
    }

    return (
        <Dialog
            open
            dim={false}
            onClose={onClose}
            title={guide ? 'Ubah Panduan' : 'Tambah Panduan'}
            description={guide ? 'Perbarui isi panduan atau ganti berkas lampiran PDF yang aktif.' : 'Tambahkan panduan kerja sama atau SOP resmi baru untuk pengguna sistem.'}
            width={670}
            actions={
                <>
                    <Button variant="ghost" size="sm" className="min-w-[92px]" onClick={onClose}>
                        Batal
                    </Button>
                    <Button size="sm" className="min-w-[92px]" disabled={busy} onClick={save}>
                        {busy ? 'Menyimpan…' : guide ? 'Simpan' : 'Simpan Panduan'}
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-3.5">
                <div className="grid gap-x-3 gap-y-3.5 sm:grid-cols-[minmax(0,1fr)_200px]">
                    <Field label="Judul Panduan" required error={errors.title}>
                        <TextInput value={form.title} maxLength={200} invalid={Boolean(errors.title)} onChange={(event) => set('title', event.target.value)} placeholder="Tulis judul panduan" />
                    </Field>
                    <Field label="Sasaran Pengguna" required error={errors.audience}>
                        <Listbox value={form.audience} onChange={(value) => set('audience', value)} options={audienceOptions} placeholder="Pilih sasaran" invalid={Boolean(errors.audience)} placement="bottom-end" />
                    </Field>
                </div>
                <Field label="Ringkasan Singkat" required error={errors.summary}>
                    <TextInput value={form.summary} maxLength={255} invalid={Boolean(errors.summary)} onChange={(event) => set('summary', event.target.value)} placeholder="Jelaskan isi panduan dalam satu kalimat" />
                </Field>
                <Field label="Langkah-Langkah Panduan" required error={errors.content}>
                    <TextArea
                        rows={5}
                        value={form.content}
                        invalid={Boolean(errors.content)}
                        onChange={(event) => set('content', event.target.value)}
                        placeholder={'Satu langkah per baris, misalnya:\n1. Buka menu PKS.\n2. Pilih naskah yang dicari.'}
                    />
                </Field>

                <div role="group" aria-label="Lampiran PDF" className="flex flex-col gap-1.5">
                    <p className="text-[12.5px] leading-4 font-bold text-fg">
                        {existing && !removed && !file ? 'Lampiran PDF Saat Ini' : 'Lampiran PDF'}
                        {existing && !removed ? null : <span className="font-medium text-fg-subtle"> (Opsional)</span>}
                    </p>
                    <input ref={fileRef} type="file" accept="application/pdf,.pdf" className="hidden" onChange={pickFile} />
                    {card ? (
                        <FileCard {...card}>
                            <Button variant="ghost" size="xs" onClick={() => fileRef.current.click()}>
                                Ganti PDF
                            </Button>
                            <button
                                type="button"
                                onClick={() => {
                                    setFile(null);
                                    setRemoved(true);
                                }}
                                className="inline-flex h-8 items-center rounded-control-sm border border-danger/30 bg-danger-soft px-3 text-[11.5px] font-semibold text-danger-text hover:brightness-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                            >
                                Hapus Berkas
                            </button>
                        </FileCard>
                    ) : (
                        <div className="flex flex-wrap items-center justify-between gap-3 rounded-control border border-dashed border-border-input bg-bg/40 px-4 py-3.5">
                            <p className="text-[12px] text-fg-subtle">Belum ada berkas. Format PDF, maksimal {formatFileSize(maxUploadBytes)}.</p>
                            <Button variant="ghost" size="xs" onClick={() => fileRef.current.click()}>
                                <UiIcon name="upload" size={13} /> Pilih PDF
                            </Button>
                        </div>
                    )}
                    {errors.file ? (
                        <p role="alert" className="text-[11.5px] text-danger-text">
                            {errors.file}
                        </p>
                    ) : null}
                </div>
                <ErrorMessage>{error}</ErrorMessage>
            </div>
        </Dialog>
    );
}
