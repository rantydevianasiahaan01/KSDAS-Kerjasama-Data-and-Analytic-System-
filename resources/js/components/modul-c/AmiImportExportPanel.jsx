import { useId, useState } from 'react';
import { ALL_YEARS, AMI_FILE_ACCEPT, DEFAULT_MAX_AMI_KB, canSavePreview, inspectionSummary, rowResult, savedMessage, validateAmiFile } from '../../lib/modul-c/amiImport';
import { formatFileSize } from '../../lib/modul-c/benefits';
import Panel, { PanelHeader } from '../dashboard/Panel';
import Badge from '../ui/Badge';
import Button from '../ui/Button';
import DataTable from '../ui/DataTable';
import SelectField from '../ui/SelectField';
import { useToast } from '../ui/Toast';
import ExportExcelButton from './ExportExcelButton';

const unavailable = async () => ({ ok: false, message: 'Aksi belum tersedia.' });
const dash = (value) => value || '–';

/** Kolom hasil pemeriksaan. Angka mentah & capaian (`raw`, `values`) sengaja tidak ditampilkan. */
const COLUMNS = [
    { key: 'row', header: 'Baris Excel', width: '104px', align: 'center' },
    { key: 'kodeProdi', header: 'Kode prodi', width: '120px', render: (row) => dash(row.kodeProdi) },
    { key: 'namaProdi', header: 'Nama prodi', width: '22%', truncate: true, render: (row) => dash(row.namaProdi) },
    { key: 'tahunAkademik', header: 'Tahun akademik', width: '136px', render: (row) => dash(row.tahunAkademik) },
    {
        key: 'result',
        header: 'Hasil',
        width: '172px',
        render: (row) => {
            const result = rowResult(row);
            return <Badge tone={result.tone}>{result.label}</Badge>;
        },
    },
    {
        key: 'errors',
        header: 'Keterangan',
        width: 'auto',
        render: (row) =>
            row.errors.length ? (
                <ul className="list-disc py-2 pl-4 leading-5 text-danger-text">
                    {row.errors.map((error) => (
                        <li key={error}>{error}</li>
                    ))}
                </ul>
            ) : (
                '–'
            ),
    },
];

/** Unduh template impor dan ekspor data AMI (per tahun akademik atau semua). */
function TemplateExportSection({ academicYears, unavailableReason, onDownloadTemplate, onExport }) {
    const toast = useToast();
    const headingId = useId();
    const [year, setYear] = useState(ALL_YEARS);
    const [busy, setBusy] = useState(null);
    const disabled = unavailableReason !== '';

    const run = async (kind, action, failure) => {
        setBusy(kind);
        const result = await action();
        setBusy(null);
        toast.show(result.ok ? `File ${result.name} diunduh.` : `${failure}: ${result.message}`);
    };

    const exportData = () => {
        const selected = academicYears.find((item) => item.name === year);
        return run('export', () => onExport(selected ? selected.id : null), 'Ekspor gagal');
    };

    return (
        <Panel aria-labelledby={headingId} className="p-6">
            <PanelHeader id={headingId} title="Template & ekspor data" subtitle="Template berisi kolom yang dibutuhkan untuk impor. Ekspor mengunduh data AMI yang sudah tersimpan." />
            <div className="mt-6 flex flex-wrap items-end justify-between gap-6">
                <Button
                    variant="ghost"
                    size="lg"
                    onClick={() => run('template', onDownloadTemplate, 'Unduh template gagal')}
                    disabled={disabled || busy !== null}
                    aria-busy={busy === 'template' || undefined}
                    title={unavailableReason || undefined}
                >
                    {busy === 'template' ? 'Menyiapkan…' : 'Unduh template impor'}
                </Button>
                <div className="flex flex-wrap items-end gap-3">
                    <div className="w-[240px]">
                        <SelectField label="Tahun akademik" value={year} onChange={setYear} options={[ALL_YEARS, ...academicYears.map((item) => item.name)]} />
                    </div>
                    <ExportExcelButton label="Export data AMI" onExport={exportData} loading={busy === 'export'} disabled={disabled || busy !== null} disabledReason={unavailableReason} />
                </div>
            </div>
        </Panel>
    );
}

/** Hasil `periksa`: ringkasan, tabel per baris, lalu Simpan/Batal. */
function InspectionResult({ preview, status, onSave, onCancel }) {
    const busy = status !== 'idle';
    const savable = canSavePreview(preview);
    const fileErrors = preview.fileErrors;
    const { counts } = preview;

    return (
        <section aria-label="Hasil pemeriksaan file" className="mt-6 border-t border-border-soft pt-5">
            {fileErrors.length ? (
                <div role="alert" className="rounded-control-sm border border-danger bg-danger-soft px-4 py-3 text-[13px] leading-5 text-fg">
                    <p className="font-bold">File tidak dapat diimpor:</p>
                    <ul className="mt-1 list-disc pl-5">
                        {fileErrors.map((error) => (
                            <li key={error}>{error}</li>
                        ))}
                    </ul>
                </div>
            ) : (
                <>
                    <p className="text-[14px] leading-5 font-bold text-fg">{inspectionSummary(counts)}</p>
                    {counts.error > 0 ? (
                        <p className="mt-1 text-[13px] leading-5 text-danger-text">Perbaiki baris yang error di file Excel, lalu pilih dan periksa ulang. Belum ada data yang disimpan.</p>
                    ) : counts.timpa > 0 ? (
                        <p className="mt-1 text-[13px] leading-5 text-fg-muted">Data lama untuk prodi dan tahun akademik yang sama akan diganti saat disimpan.</p>
                    ) : null}
                    <div className="mt-3 max-h-[420px] overflow-auto rounded-table border border-border-soft">
                        <DataTable
                            caption="Hasil pemeriksaan per baris"
                            columns={COLUMNS}
                            rows={preview.rows}
                            rowKey="row"
                            headerClassName="h-[44px] px-3 text-[13px] leading-none font-bold text-fg-ink"
                            cellClassName="px-3 text-[13px] leading-5 text-fg-ink"
                        />
                    </div>
                </>
            )}

            <div className="mt-4 flex justify-end gap-3">
                <Button variant="ghost" onClick={onCancel} disabled={busy}>
                    {status === 'cancelling' ? 'Membatalkan…' : 'Batal'}
                </Button>
                {fileErrors.length ? null : (
                    <Button onClick={onSave} disabled={busy || !savable} aria-busy={status === 'saving' || undefined} title={savable ? undefined : 'Perbaiki baris yang error terlebih dahulu.'}>
                        {status === 'saving' ? 'Menyimpan…' : `Simpan ${counts.total} baris`}
                    </Button>
                )}
            </div>
        </section>
    );
}

/** Pilih file → Periksa → (hasil) → Simpan / Batal. */
function ImportSection({ canImport, unavailableReason, maxFileKb, onInspect, onSave, onCancel }) {
    const toast = useToast();
    const headingId = useId();
    const fileId = useId();
    const [file, setFile] = useState(null);
    const [inputKey, setInputKey] = useState(0);
    const [message, setMessage] = useState('');
    const [preview, setPreview] = useState(null);
    const [status, setStatus] = useState('idle');
    const disabled = unavailableReason !== '';
    const busy = status !== 'idle';
    const fileError = file ? validateAmiFile(file, maxFileKb) : null;
    const shownError = fileError ?? message;

    const reset = () => {
        setFile(null);
        setPreview(null);
        setMessage('');
        setInputKey((key) => key + 1);
    };

    // Hasil periksa milik file lama, jadi dibuang begitu file diganti.
    const choose = (next) => {
        setFile(next);
        setPreview(null);
        setMessage('');
    };

    const inspect = async () => {
        const problem = validateAmiFile(file, maxFileKb);
        if (problem) {
            setMessage(problem);
            return;
        }
        setStatus('checking');
        setMessage('');
        const result = await onInspect(file);
        setStatus('idle');
        if (result.ok) {
            setPreview(result.preview);
            return;
        }
        setMessage(result.message);
        toast.show(`Pemeriksaan gagal: ${result.message}`);
    };

    const save = async () => {
        setStatus('saving');
        const result = await onSave();
        setStatus('idle');
        if (result.ok) {
            toast.show(savedMessage(result.counts));
            reset();
            return;
        }
        if (result.preview) setPreview(result.preview);
        setMessage(result.message);
        toast.show(`Simpan gagal: ${result.message}`);
    };

    const cancel = async () => {
        setStatus('cancelling');
        await onCancel();
        setStatus('idle');
        reset();
        toast.show('Impor dibatalkan. Tidak ada data yang disimpan.');
    };

    return (
        <Panel aria-labelledby={headingId} className="p-6">
            <PanelHeader id={headingId} title="Impor data AMI" subtitle="File diperiksa lebih dulu. Data baru disimpan setelah Anda menekan Simpan." />

            {!canImport && !disabled ? (
                <p className="mt-5 text-[13px] leading-5 text-fg-muted">Impor data AMI hanya untuk admin.</p>
            ) : (
                <>
                    <div className="mt-6 flex flex-wrap items-end gap-4">
                        <div className="flex flex-col">
                            <label htmlFor={fileId} className="pl-1 text-[12px] leading-[23px] font-bold text-fg-ink">
                                File Excel (.xlsx)
                            </label>
                            <input
                                key={inputKey}
                                id={fileId}
                                type="file"
                                accept={AMI_FILE_ACCEPT}
                                disabled={disabled || busy}
                                onChange={(event) => choose(event.target.files?.[0] ?? null)}
                                aria-invalid={shownError ? true : undefined}
                                aria-describedby={`${fileId}-hint${shownError ? ` ${fileId}-error` : ''}`}
                                className="block text-[12.5px] text-fg-ink file:mr-3 file:rounded-control-sm file:border file:border-border-input file:bg-surface-muted file:px-3 file:py-1.5 file:text-[12px] file:font-semibold file:text-fg disabled:cursor-not-allowed disabled:opacity-60"
                            />
                            <p id={`${fileId}-hint`} className="mt-1 pl-1 text-[12px] leading-4 text-fg-subtle">
                                Gunakan template impor. Format .xlsx, maksimal {Math.round(maxFileKb / 1024)} MB.
                                {file ? ` Dipilih: ${file.name} (${formatFileSize(file.size)}).` : ''}
                            </p>
                        </div>
                        <Button size="lg" onClick={inspect} disabled={disabled || busy || !file || Boolean(fileError)} aria-busy={status === 'checking' || undefined} title={unavailableReason || undefined}>
                            {status === 'checking' ? 'Mengunggah & memeriksa…' : 'Periksa file'}
                        </Button>
                    </div>

                    {shownError ? (
                        <p id={`${fileId}-error`} role="alert" className="mt-2 pl-1 text-[12.5px] leading-5 text-danger-text">
                            {shownError}
                        </p>
                    ) : null}

                    {preview ? <InspectionResult preview={preview} status={status} onSave={save} onCancel={cancel} /> : null}
                </>
            )}
        </Panel>
    );
}

/**
 * Panel impor/ekspor data perhitungan SPMI/AMI (S4-04, persiapan US-3.2). Khusus admin (US-3.5).
 * Belum ada desain Figma: memakai komponen ui/ (divalidasi UI/UX di S4-06).
 * Panel tidak menampilkan capaian maupun rumus AMI; hanya template, ekspor, dan hasil pemeriksaan impor.
 *
 * Props:
 * - academicYears: { id: number, name: string }[] = []   pilihan tahun akademik untuk ekspor
 * - canImport: boolean = false        false → bagian impor diganti keterangan "hanya untuk admin"
 * - maxFileKb: number = 5120          batas ukuran file impor (dari BE)
 * - unavailableReason: string = ''    terisi → semua aksi mati dan alasannya ditampilkan (mis. database belum siap)
 * - onDownloadTemplate: () => Promise<{ ok, name?, message? }>
 * - onExport: (academicYearId: number|null) => Promise<{ ok, name?, message? }>   null = semua tahun
 * - onInspect: (file: File) => Promise<{ ok, preview?, message? }>   preview = { fileErrors, rows, counts }
 * - onSave: () => Promise<{ ok, counts?, message?, preview? }>
 * - onCancel: () => Promise<{ ok }>
 *
 * Contoh: <AmiImportExportPanel academicYears={years} canImport onInspect={periksa} onSave={simpan} onCancel={batal}
 *           onDownloadTemplate={unduhTemplate} onExport={eksporAmi} />
 */
export default function AmiImportExportPanel({
    academicYears = [],
    canImport = false,
    maxFileKb = DEFAULT_MAX_AMI_KB,
    unavailableReason = '',
    onDownloadTemplate = unavailable,
    onExport = unavailable,
    onInspect = unavailable,
    onSave = unavailable,
    onCancel = async () => ({ ok: true }),
}) {
    return (
        <div className="flex flex-col gap-6">
            {unavailableReason ? <p className="rounded-control-sm border border-border-soft bg-surface-muted px-4 py-3 text-[13px] leading-5 text-fg-muted">{unavailableReason}</p> : null}
            <TemplateExportSection academicYears={academicYears} unavailableReason={unavailableReason} onDownloadTemplate={onDownloadTemplate} onExport={onExport} />
            <ImportSection canImport={canImport} unavailableReason={unavailableReason} maxFileKb={maxFileKb} onInspect={onInspect} onSave={onSave} onCancel={onCancel} />
        </div>
    );
}
