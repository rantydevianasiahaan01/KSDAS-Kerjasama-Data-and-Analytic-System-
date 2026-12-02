import { useId, useState } from 'react';
import { formatDate } from '../../lib/format';
import { BENEFIT_TYPES, DEFAULT_MAX_REPORT_KB, benefitLabel, formatFileSize, isHttpLink, sortByNewest, validateBenefit, validateReportFile } from '../../lib/modul-c/benefits';
import Panel from '../dashboard/Panel';
import Icon from '../icons/Icon';
import Badge from '../ui/Badge';
import Button from '../ui/Button';
import SelectField from '../ui/SelectField';
import { useToast } from '../ui/Toast';

const EMPTY_FORM = { date: '', type: '', description: '', link: '', withReport: false };
const TYPE_LABELS = BENEFIT_TYPES.map((type) => type.label);
const inputClass = 'w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg-ink focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30';
const unavailable = async () => ({ ok: false, message: 'Aksi belum tersedia.' });

function FieldError({ id, message }) {
    return message ? (
        <p id={id} role="alert" className="mt-1 pl-1 text-[12px] leading-4 text-danger-text">
            {message}
        </p>
    ) : null;
}

/** Field teks bergaya sama dengan SelectField. `as`: 'input' | 'textarea'. */
function Field({ as: Tag = 'input', label, error, className = 'h-[34px]', ...props }) {
    const id = useId();

    return (
        <div className="flex flex-col">
            <label htmlFor={id} className="pl-1 text-[12px] leading-[23px] font-bold text-fg-ink">
                {label}
            </label>
            <Tag id={id} aria-invalid={error ? true : undefined} aria-describedby={error ? `${id}-error` : undefined} className={`${inputClass} ${className}`} {...props} />
            <FieldError id={`${id}-error`} message={error} />
        </div>
    );
}

/** Tautan unduh PDF laporan tindak lanjut (file privat, lewat route BE). */
function ReportLink({ report }) {
    return (
        <a href={report.url} download={report.name} className="font-bold break-all text-link hover:underline">
            Unduh {report.name}
            {report.size ? ` (${formatFileSize(report.size)})` : ''}
        </a>
    );
}

const toForm = (entry) => ({
    date: entry.date ?? '',
    type: benefitLabel(entry.type),
    description: entry.description,
    link: entry.link ?? '',
    withReport: Boolean(entry.report),
});

/** Checkbox + pilihan file laporan PDF (khusus naskah PKS/IA). */
function ReportField({ checked, onCheck, currentReport, file, onFile, maxReportKb, error }) {
    const id = useId();

    return (
        <div className="rounded-control-sm border border-border-soft bg-surface px-3 py-2.5">
            <label className="flex cursor-pointer items-center gap-2 text-[13px] font-bold text-fg-ink">
                <input type="checkbox" checked={checked} onChange={(event) => onCheck(event.target.checked)} className="size-4 accent-primary" />
                Lampirkan laporan tindak lanjut (PDF)
            </label>
            <p className="mt-1 pl-6 text-[12px] leading-4 text-fg-subtle">Khusus naskah PKS/IA. PDF, maksimal {Math.round(maxReportKb / 1024)} MB.</p>
            {checked ? (
                <div className="mt-2 pl-6">
                    {currentReport ? (
                        <p className="mb-2 text-[12.5px] leading-5 text-fg">
                            Laporan saat ini: <ReportLink report={currentReport} />. Pilih file baru untuk mengganti.
                        </p>
                    ) : null}
                    <label htmlFor={id} className="sr-only">
                        File PDF laporan tindak lanjut
                    </label>
                    <input
                        id={id}
                        type="file"
                        accept="application/pdf,.pdf"
                        onChange={(event) => onFile(event.target.files?.[0] ?? null)}
                        aria-invalid={error ? true : undefined}
                        aria-describedby={error ? `${id}-error` : undefined}
                        className="block text-[12.5px] text-fg-ink file:mr-3 file:rounded-control-sm file:border file:border-border-input file:bg-surface-muted file:px-3 file:py-1.5 file:text-[12px] file:font-semibold file:text-fg"
                    />
                    {file ? <p className="mt-1 text-[12px] text-fg-muted">Dipilih: {file.name} ({formatFileSize(file.size)})</p> : null}
                </div>
            ) : currentReport ? (
                <p className="mt-1 pl-6 text-[12px] leading-4 text-danger-text">Laporan {currentReport.name} akan dihapus saat disimpan.</p>
            ) : null}
            <FieldError id={`${id}-error`} message={error} />
        </div>
    );
}

/** Form tambah/ubah. `onSubmit(data, file, removeReport)` mengembalikan hasil BE; error per kolom ditampilkan di sini. */
function BenefitForm({ entry = null, canUploadReport, maxReportKb, onSubmit, onCancel }) {
    const [form, setForm] = useState(entry ? toForm(entry) : EMPTY_FORM);
    const [file, setFile] = useState(null);
    const [errors, setErrors] = useState({});
    const [saving, setSaving] = useState(false);
    const setField = (name) => (value) => setForm((current) => ({ ...current, [name]: value }));
    const setInput = (name) => (event) => setField(name)(event.target.value);
    const currentReport = entry?.report ?? null;
    // Error laporan lama tidak relevan lagi begitu file atau centangnya diganti.
    const clearReportError = () => setErrors((current) => ({ ...current, report: undefined }));
    const checkReport = (checked) => {
        setField('withReport')(checked);
        clearReportError();
    };
    const chooseFile = (next) => {
        setFile(next);
        clearReportError();
    };

    const submit = async (event) => {
        event.preventDefault();
        const found = validateBenefit(form);
        // File wajib dipilih bila checkbox dicentang, kecuali entri sudah punya laporan (tetap dipakai).
        if (canUploadReport && form.withReport && (file || !currentReport)) {
            const fileError = validateReportFile(file, maxReportKb);
            if (fileError) found.report = fileError;
        }
        setErrors(found);
        if (Object.keys(found).length > 0) return;

        setSaving(true);
        const result = await onSubmit(
            {
                date: form.date,
                type: BENEFIT_TYPES.find((type) => type.label === form.type).id,
                description: form.description.trim(),
                link: form.link.trim() || null,
            },
            canUploadReport && form.withReport ? file : null,
            Boolean(currentReport) && !form.withReport,
        );
        setSaving(false);
        if (result && !result.ok) setErrors(result.errors ?? {});
    };

    return (
        <form onSubmit={submit} noValidate aria-label={entry ? 'Ubah bukti manfaat' : 'Tambah bukti manfaat'} className="mt-5 mb-3 rounded-item border border-border-soft bg-surface-muted p-4">
            <div className="grid grid-cols-2 gap-4">
                <Field type="date" label="Tanggal kegiatan *" value={form.date} onChange={setInput('date')} error={errors.date} />
                <div>
                    <SelectField label="Jenis manfaat *" value={form.type} onChange={setField('type')} options={TYPE_LABELS} placeholder="Pilih jenis manfaat" />
                    <FieldError message={errors.type} />
                </div>
                <div className="col-span-2">
                    <Field as="textarea" rows={3} label="Deskripsi *" value={form.description} onChange={setInput('description')} error={errors.description} className="py-2" />
                </div>
                <div className="col-span-2">
                    <Field type="url" label="Link bukti pendukung" placeholder="https://" value={form.link} onChange={setInput('link')} error={errors.link} />
                </div>
                {canUploadReport ? (
                    <div className="col-span-2">
                        <ReportField
                            checked={form.withReport}
                            onCheck={checkReport}
                            currentReport={currentReport}
                            file={file}
                            onFile={chooseFile}
                            maxReportKb={maxReportKb}
                            error={errors.report}
                        />
                    </div>
                ) : null}
            </div>
            <div className="mt-4 flex justify-end gap-3">
                <Button variant="ghost" onClick={onCancel} disabled={saving}>
                    Batal
                </Button>
                <Button type="submit" disabled={saving} aria-busy={saving || undefined}>
                    {saving ? 'Menyimpan…' : 'Simpan'}
                </Button>
            </div>
        </form>
    );
}

function DetailRow({ label, children }) {
    return (
        <div>
            <dt className="text-[12px] leading-4 text-fg-subtle">{label}</dt>
            <dd className="mt-0.5 text-[13px] leading-5 text-fg">{children}</dd>
        </div>
    );
}

/** Konfirmasi hapus di dalam baris entri. */
function DeleteConfirm({ entry, onConfirm, onCancel }) {
    const [deleting, setDeleting] = useState(false);
    const confirm = async () => {
        setDeleting(true);
        const ok = await onConfirm();
        if (!ok) setDeleting(false);
    };

    return (
        <div role="group" aria-label="Konfirmasi hapus entri" className="col-span-2 flex items-center justify-between gap-3 rounded-control-sm border border-danger bg-danger-soft px-3 py-2.5">
            <p className="text-[13px] leading-5 text-fg">Hapus entri ini?{entry.report ? ' Laporan PDF ikut terhapus.' : ''}</p>
            <div className="flex shrink-0 gap-2">
                <Button variant="ghost" onClick={onCancel} disabled={deleting}>
                    Batal
                </Button>
                <Button variant="danger" onClick={confirm} disabled={deleting}>
                    {deleting ? 'Menghapus…' : 'Ya, hapus'}
                </Button>
            </div>
        </div>
    );
}

/** Satu entri; dibuka untuk melihat rincian dan bukti (drill-down). Admin dapat mengubah/menghapus. */
function BenefitItem({ entry, canEdit, showReport, onEdit, onDelete }) {
    const [confirming, setConfirming] = useState(false);
    const hasLink = isHttpLink(entry.link);
    const hasEvidence = hasLink || Boolean(entry.report);

    return (
        <li className="border-t border-divider first:border-t-0">
            <details className="group">
                <summary className="flex cursor-pointer list-none items-center gap-3 rounded-control-sm py-3 focus-visible:outline-2 focus-visible:outline-link [&::-webkit-details-marker]:hidden">
                    <Badge tone="event" className="h-[26px] w-[96px] shrink-0 px-2 text-[12px]">
                        {benefitLabel(entry.type)}
                    </Badge>
                    <span className="w-[130px] shrink-0 text-[13px] leading-5 text-fg-muted">{entry.date ? formatDate(entry.date) : '-'}</span>
                    <span className="min-w-0 flex-1 truncate text-[13px] leading-5 text-fg">{entry.description}</span>
                    <Badge tone={hasEvidence ? 'valid' : 'inactive'} className="h-[26px] shrink-0 px-2.5 text-[12px]">
                        {hasEvidence ? 'Ada bukti' : 'Belum ada bukti'}
                    </Badge>
                    <Icon name="dropArrow" size={22} className="shrink-0 text-icon transition group-open:rotate-180" />
                </summary>
                <dl className="mb-3 grid grid-cols-2 gap-x-6 gap-y-3 rounded-item bg-surface-muted p-4">
                    <DetailRow label="Tanggal kegiatan">{entry.date ? formatDate(entry.date) : '-'}</DetailRow>
                    <DetailRow label="Jenis manfaat">{benefitLabel(entry.type)}</DetailRow>
                    <div className="col-span-2">
                        <DetailRow label="Deskripsi">
                            <span className="break-words whitespace-pre-line">{entry.description}</span>
                        </DetailRow>
                    </div>
                    <div className="col-span-2">
                        <DetailRow label="Bukti pendukung">
                            {hasLink ? (
                                <a href={entry.link} target="_blank" rel="noopener noreferrer" className="font-bold break-all text-link hover:underline">
                                    Buka bukti ({entry.link})
                                </a>
                            ) : (
                                'Belum ada bukti yang ditautkan.'
                            )}
                        </DetailRow>
                    </div>
                    {showReport || entry.report ? (
                        <div className="col-span-2">
                            <DetailRow label="Laporan tindak lanjut (PDF)">{entry.report ? <ReportLink report={entry.report} /> : 'Belum ada laporan.'}</DetailRow>
                        </div>
                    ) : null}
                    {canEdit && !confirming ? (
                        <div className="col-span-2 flex justify-end gap-2">
                            <Button variant="ghost" onClick={onEdit}>
                                <Icon name="edit" size={14} />
                                Ubah
                            </Button>
                            <Button variant="ghost" onClick={() => setConfirming(true)}>
                                <Icon name="trash" size={14} />
                                Hapus
                            </Button>
                        </div>
                    ) : null}
                    {canEdit && confirming ? <DeleteConfirm entry={entry} onConfirm={onDelete} onCancel={() => setConfirming(false)} /> : null}
                </dl>
            </details>
        </li>
    );
}

/**
 * UI-C04 RealBenefitEvidencePanel (US-2.15): kegiatan, manfaat nyata, bukti pendukung, dan PDF laporan
 * tindak lanjut satu naskah. Data masuk lewat props; simpan/ubah/hapus lewat callback (halaman yang memanggil BE).
 *
 * Props:
 * - entries: { id: string(uuid), documentId, date: 'YYYY-MM-DD'|null, type, description, link: string|null,
 *     report: { id, name, size, url }|null }[] = []
 * - canEdit: boolean = false            false = baca saja (asesor/auditor/non-admin)
 * - canUploadReport: boolean = false    naskah PKS/IA → checkbox laporan PDF tampil
 * - maxReportKb: number = 10240
 * - onAdd(data, file) / onUpdate(id, data, file, removeReport) / onDelete(id)
 *     → Promise<{ ok: boolean, entry?, message?, errors?: { field: pesan } }>
 *
 * Contoh: <RealBenefitEvidencePanel entries={entries} canEdit canUploadReport onAdd={add} onUpdate={update} onDelete={remove} />
 */
export default function RealBenefitEvidencePanel({
    entries = [],
    canEdit = false,
    canUploadReport = false,
    maxReportKb = DEFAULT_MAX_REPORT_KB,
    onAdd = unavailable,
    onUpdate = unavailable,
    onDelete = unavailable,
}) {
    const [formOpen, setFormOpen] = useState(false);
    const [editingId, setEditingId] = useState(null);
    const toast = useToast();

    const notify = (result, success) => {
        toast.show(result?.ok ? success : (result?.message ?? 'Gagal menyimpan. Coba lagi.'));
        return Boolean(result?.ok);
    };

    const add = async (data, file) => {
        const result = await onAdd(data, file);
        if (notify(result, 'Entri bukti manfaat ditambahkan.')) setFormOpen(false);
        return result;
    };

    const update = (id) => async (data, file, removeReport) => {
        const result = await onUpdate(id, data, file, removeReport);
        if (notify(result, 'Entri bukti manfaat diperbarui.')) setEditingId(null);
        return result;
    };

    const remove = (id) => async () => notify(await onDelete(id), 'Entri bukti manfaat dihapus.');

    const openAdd = () => {
        setEditingId(null);
        setFormOpen(true);
    };

    const openEdit = (id) => {
        setFormOpen(false);
        setEditingId(id);
    };

    return (
        <Panel aria-labelledby="bukti-manfaat" className="px-[23px] py-5">
            <div className="flex items-center justify-between gap-4">
                <div>
                    <h2 id="bukti-manfaat" className="text-[17px] leading-[21px] font-bold text-fg">
                        Manfaat &amp; bukti pendukung
                    </h2>
                    <p className="mt-[5px] text-[12.5px] leading-none text-fg-muted">{entries.length} entri kegiatan</p>
                </div>
                {canEdit && !formOpen ? <Button onClick={openAdd}>+ Tambah bukti</Button> : null}
            </div>

            {canEdit && formOpen ? <BenefitForm canUploadReport={canUploadReport} maxReportKb={maxReportKb} onSubmit={add} onCancel={() => setFormOpen(false)} /> : null}

            {entries.length === 0 ? (
                <div className="mt-5 flex min-h-[160px] flex-col items-center justify-center rounded-item border-[1.5px] border-dashed border-border-input px-6 text-center">
                    <p className="text-[15px] font-bold text-fg">Belum ada bukti</p>
                    <p className="mt-1.5 text-[13px] leading-5 text-fg-muted">Naskah ini belum memiliki catatan kegiatan, manfaat, atau bukti pendukung.</p>
                </div>
            ) : (
                <ul aria-label="Daftar bukti pendukung" className="mt-4">
                    {sortByNewest(entries).map((entry) =>
                        canEdit && editingId === entry.id ? (
                            <li key={entry.id} className="border-t border-divider first:border-t-0">
                                <BenefitForm entry={entry} canUploadReport={canUploadReport} maxReportKb={maxReportKb} onSubmit={update(entry.id)} onCancel={() => setEditingId(null)} />
                            </li>
                        ) : (
                            <BenefitItem
                                key={entry.id}
                                entry={entry}
                                canEdit={canEdit}
                                showReport={canUploadReport}
                                onEdit={() => openEdit(entry.id)}
                                onDelete={remove(entry.id)}
                            />
                        ),
                    )}
                </ul>
            )}
        </Panel>
    );
}
