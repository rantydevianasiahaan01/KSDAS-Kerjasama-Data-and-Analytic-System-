import { useId, useRef, useState } from 'react';
import { DEFAULT_MAX_REPORT_KB, benefitLabel, documentCode, evidenceCount, formatFileSize, validateEvidenceUpload } from '../../lib/modul-c/benefits';
import Button from '../ui/Button';
import Modal from '../ui/Modal';
import ProgressBar from '../ui/ProgressBar';
import SelectField from '../ui/SelectField';
import AssetIcon from './AssetIcon';
import closeSmallIcon from './icons/close-small.svg';
import fileIcon from './icons/file.svg';
import linkInputIcon from './icons/link-input.svg';
import uploadIcon from './icons/upload.svg';

const ICONS = {
    upload: { src: uploadIcon, box: 20, width: 20, height: 20 },
    file: { src: fileIcon, box: 16, width: 16, height: 16 },
    close: { src: closeSmallIcon, box: 14, width: 14, height: 14 },
    link: { src: linkInputIcon, box: 15, width: 15, height: 15 },
};

const labelClass = 'pl-1 text-[12px] leading-[23px] font-bold text-fg-ink';
const boxClass = 'h-[34px] w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg-ink';

function FieldError({ id, message }) {
    return message ? (
        <p id={id} role="alert" className="mt-1 pl-1 text-[12px] leading-4 text-danger-text">
            {message}
        </p>
    ) : null;
}

/** Label pilihan "Ditautkan ke": uraian · kategori, ditandai bila belum berbukti; dibuat unik (SelectField memakai label sebagai nilai). */
function entryOptions(entries) {
    const seen = new Map();

    return entries.map((entry) => {
        const text = entry.description.length > 70 ? `${entry.description.slice(0, 69)}…` : entry.description;
        const base = `${text} · ${benefitLabel(entry.type)}${evidenceCount(entry) === 0 ? ' (perlu bukti)' : ''}`;
        const count = (seen.get(base) ?? 0) + 1;
        seen.set(base, count);
        return { entry, label: count > 1 ? `${base} (${count})` : base };
    });
}

/**
 * Satu berkas terpilih (Figma 105:5211 / 105:5226): ikon, nama, ukuran atau progres unggah, tombol batal pilih.
 * Juga dipakai panel impor data AMI (AmiImportExportPanel). Props: file (File), progress (0–100 | null), onRemove.
 */
export function SelectedFile({ file, progress, onRemove }) {
    const uploading = progress !== null;

    return (
        <div className="flex items-center gap-3 rounded-control border border-border-soft bg-surface px-3 py-2.5">
            <span aria-hidden="true" className="flex size-8 shrink-0 items-center justify-center rounded-control-sm bg-surface-selected">
                <AssetIcon icon={ICONS.file} />
            </span>
            <div className="flex min-w-0 flex-1 flex-col gap-1">
                <div className="flex items-center justify-between gap-3 leading-normal font-semibold">
                    <span className="truncate text-[12px] text-fg">{file.name}</span>
                    <span className="shrink-0 text-[10.5px] text-fg-subtle">{uploading ? `Mengunggah… ${progress}%` : formatFileSize(file.size)}</span>
                </div>
                {uploading ? <ProgressBar value={progress} label="Progres unggah" fillClass="bg-fg" className="h-[5px]" /> : null}
            </div>
            <button
                type="button"
                onClick={onRemove}
                disabled={uploading}
                aria-label={`Batal pilih ${file.name}`}
                title="Batal pilih berkas"
                className="shrink-0 rounded-control-sm p-1 hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:opacity-50"
            >
                <AssetIcon icon={ICONS.close} />
            </button>
        </div>
    );
}

/**
 * Modal "Unggah Bukti Dukung" (Figma KSDAS 105:5189), bagian UI-C04 (US-2.15). BE: satu manfaat punya paling banyak
 * satu PDF laporan tindak lanjut (≤ maxReportKb, hanya naskah IA) dan satu tautan; PDF baru menggantikan PDF lama.
 * Memakai ui/Modal (kepala navy; desain: kepala putih + ikon + ×). Kolom yang tidak ada di BE disembunyikan (ASUMSI).
 *
 * Props:
 * - entries: manfaat yang bisa diberi bukti (editable) — pilihan "Ditautkan ke"
 * - initialEntryId: manfaat yang langsung terpilih (mis. dari "Lengkapi sekarang"), atau null
 * - document: { id, type, title, partner }
 * - canUploadReport: boolean = true    false = hanya tautan
 * - maxReportKb: number = 10240
 * - onSubmit({ entry, file, link }, onProgress(persen)) → Promise<{ ok, message?, errors? }>
 * - onClose, boundsRef (lihat ui/Modal)
 */
export default function EvidenceUploadModal({ entries = [], initialEntryId = null, document, canUploadReport = true, maxReportKb = DEFAULT_MAX_REPORT_KB, onSubmit, onClose, boundsRef }) {
    const formId = useId();
    const fileInputRef = useRef(null);
    const options = entryOptions(entries);
    const [entryId, setEntryId] = useState(initialEntryId);
    const entry = entries.find((item) => item.id === entryId) ?? null;
    const [file, setFile] = useState(null);
    const [link, setLink] = useState(entry?.link ?? '');
    const [errors, setErrors] = useState({});
    const [progress, setProgress] = useState(null);
    const [dragOver, setDragOver] = useState(false);
    const saving = progress !== null;
    const maxMb = Math.round(maxReportKb / 1024);

    const chooseEntry = (label) => {
        const next = options.find((option) => option.label === label)?.entry ?? null;
        setEntryId(next?.id ?? null);
        // Tautan yang tampil mengikuti manfaat terpilih (BE menyimpan satu tautan per manfaat).
        setLink(next?.link ?? '');
        setErrors({});
    };

    const chooseFile = (next) => {
        setFile(next ?? null);
        setErrors((current) => ({ ...current, report: undefined }));
    };

    const submit = async (event) => {
        event.preventDefault();
        const found = validateEvidenceUpload({ entry, file, link, maxKb: maxReportKb });
        setErrors(found);
        if (Object.keys(found).length > 0) return;

        setProgress(0);
        const result = await onSubmit({ entry, file, link: link.trim() }, (percent) => setProgress(percent));
        setProgress(null);
        if (result && !result.ok) setErrors(result.errors ?? {});
    };

    return (
        <Modal
            open
            onClose={() => !saving && onClose()}
            boundsRef={boundsRef}
            width={780}
            title="Unggah Bukti Dukung"
            footer={
                <>
                    {/* ASUMSI: info "Berkas diperiksa Admin sebelum berstatus terverifikasi" & tombol "Simpan draft" disembunyikan,
                        BE belum punya verifikasi maupun draf. Desain menaruh footer di atas form (diduga salah susun); di sini di bawah. */}
                    <Button variant="ghost" onClick={onClose} disabled={saving}>
                        Batal
                    </Button>
                    <Button type="submit" form={formId} disabled={saving} aria-busy={saving || undefined}>
                        {saving ? 'Mengunggah…' : 'Unggah bukti'}
                    </Button>
                </>
            }
        >
            <form id={formId} onSubmit={submit} noValidate aria-label="Unggah bukti dukung" className="flex flex-col gap-4 font-inter">
                {document ? (
                    <p className="text-[11.5px] leading-normal text-fg-subtle">
                        {document.type} {documentCode(document)} · {document.title} · {document.partner}
                    </p>
                ) : null}

                {canUploadReport ? (
                    <div className="flex flex-col gap-2">
                        <div
                            role="group"
                            aria-label="Pilih berkas PDF"
                            onDragOver={(event) => {
                                event.preventDefault();
                                setDragOver(true);
                            }}
                            onDragLeave={() => setDragOver(false)}
                            onDrop={(event) => {
                                event.preventDefault();
                                setDragOver(false);
                                if (!saving) chooseFile(event.dataTransfer.files?.[0]);
                            }}
                            className={`flex flex-col items-center justify-center gap-1.5 rounded-control border border-dashed px-4 py-6 text-center leading-normal ${dragOver ? 'border-link bg-surface-selected' : 'border-border-input bg-bg'}`}
                        >
                            <span aria-hidden="true" className="flex size-10 items-center justify-center rounded-[20px] bg-surface-selected">
                                <AssetIcon icon={ICONS.upload} />
                            </span>
                            <p className="text-[12px] text-fg">
                                Seret berkas ke sini atau{' '}
                                <button
                                    type="button"
                                    onClick={() => fileInputRef.current?.click()}
                                    disabled={saving}
                                    className="font-bold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link"
                                >
                                    pilih berkas
                                </button>
                            </p>
                            {/* ASUMSI: BE hanya menerima PDF laporan tindak lanjut, satu berkas per manfaat (desain: PDF/JPG/PNG/DOCX/XLSX). */}
                            <p className="text-[11px] text-fg-subtle">PDF · maks. {maxMb} MB · satu berkas per manfaat</p>
                            <input
                                ref={fileInputRef}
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
                        {file ? <SelectedFile file={file} progress={progress} onRemove={() => chooseFile(null)} /> : null}
                        {file && entry?.report ? <p className="pl-1 text-[11.5px] leading-normal text-fg-subtle">PDF lama ({entry.report.name}) akan diganti berkas ini.</p> : null}
                        <FieldError message={errors.report} />
                    </div>
                ) : null}

                <div className="grid grid-cols-2 gap-4 max-sm:grid-cols-1">
                    <div>
                        {/* ASUMSI: jenis bukti tidak bisa dipilih; BE menyimpan PDF sebagai laporan tindak lanjut dan tautan sebagai tautan eksternal. */}
                        <p className={labelClass}>Jenis bukti</p>
                        <p aria-readonly="true" className={`${boxClass} flex items-center bg-surface-muted text-fg-subtle`}>
                            Laporan tindak lanjut (PDF) / tautan eksternal
                        </p>
                    </div>
                    {/* ASUMSI: "Tanggal dokumen" disembunyikan, BE belum menyimpan tanggal per berkas. */}
                    <div className="col-span-2 max-sm:col-span-1">
                        <SelectField
                            label="Ditautkan ke *"
                            value={options.find((option) => option.entry.id === entryId)?.label ?? ''}
                            onChange={chooseEntry}
                            options={options.map((option) => option.label)}
                            placeholder="Pilih manfaat nyata"
                        />
                        {/* ASUMSI: daftar KEGIATAN disembunyikan (belum ada di BE), jadi teks wajibnya hanya menyebut manfaat nyata. */}
                        <p className="mt-1 pl-1 text-[11px] leading-normal text-fg-subtle">Wajib: bukti harus tertaut ke manfaat nyata.</p>
                        <FieldError message={errors.entry} />
                    </div>
                    {/* ASUMSI: "Nomor dokumen" disembunyikan, belum ada kolomnya di BE. */}
                    <div className="col-span-2 max-sm:col-span-1">
                        <label htmlFor={`${formId}-link`} className={labelClass}>
                            Atau tambahkan tautan eksternal <span className="font-normal text-fg-subtle">(opsional)</span>
                        </label>
                        <div className="relative">
                            <span className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2">
                                <AssetIcon icon={ICONS.link} />
                            </span>
                            <input
                                id={`${formId}-link`}
                                type="url"
                                value={link}
                                onChange={(event) => setLink(event.target.value)}
                                placeholder="https://"
                                maxLength={2048}
                                disabled={!entry || saving}
                                aria-invalid={errors.link ? true : undefined}
                                className={`${boxClass} pl-9 placeholder:text-fg-subtle focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30 disabled:cursor-not-allowed disabled:opacity-60`}
                            />
                        </div>
                        {entry?.link ? <p className="mt-1 pl-1 text-[11px] leading-normal text-fg-subtle">Satu tautan per manfaat: mengubah atau mengosongkan kolom ini mengganti tautan lama.</p> : null}
                        <FieldError message={errors.link} />
                    </div>
                    {/* ASUMSI: "Keterangan", "Tampilkan ke asesor", dan "Dokumen rahasia" disembunyikan, belum ada di BE. */}
                </div>
            </form>
        </Modal>
    );
}
