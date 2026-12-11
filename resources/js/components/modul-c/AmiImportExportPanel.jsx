import { useId, useRef, useState } from 'react';
import { ALL_YEARS, AMI_FILE_ACCEPT, DEFAULT_MAX_AMI_KB, RESULT_KINDS, canSavePreview, inspectionSummary, rowResult, savedMessage, validateAmiFile } from '../../lib/modul-c/amiImport';
import Button from '../ui/Button';
import SelectField from '../ui/SelectField';
import { useToast } from '../ui/Toast';
import AssetIcon from './AssetIcon';
import { SelectedFile } from './EvidenceUploadModal';
import ExportExcelButton from './ExportExcelButton';
import ExportSuccessToast from './ExportSuccessToast';
import alertIcon from './icons/alert.svg';
import lockIcon from './icons/lock.svg';
import uploadIcon from './icons/upload.svg';

/*
 * ASUMSI: seluruh panel ini TIDAK ADA di desain Figma KSDAS (halaman MODUL C belum punya frame impor data AMI).
 * Tampilan mengikuti gaya Modul C yang sudah didesain (keputusan Panji 07/12), untuk dicek UI/UX:
 * - kartu putih + judul Bold 15 = panel grafik Analisis (106:6577);
 * - kotak unggah bergaris putus-putus + baris berkas terpilih = modal Unggah Bukti Dukung (105:5189);
 * - tabel hasil = tabel Bukti Dukung (154:2016); pil Baru/Menimpa/Error = pil status Modul C;
 * - pemberitahuan = "Banner" (125:1529) dan peringatan "Bukti belum lengkap" (105:3734);
 * - tombol Unduh/Ekspor outline + notifikasi "Berkas berhasil diunduh" = Analisis (106:6692, 106:6940).
 */

const ICONS = {
    alert: { src: alertIcon, box: 18, width: 18, height: 18 },
    upload: { src: uploadIcon, box: 20, width: 20, height: 20 },
};

const unavailable = async () => ({ ok: false, message: 'Aksi belum tersedia.' });
const dash = (value) => value || '–';

/** Kartu putih gaya Modul C: judul Bold 15 + subjudul 12. */
function Card({ title, subtitle, children }) {
    const headingId = useId();

    return (
        <section aria-labelledby={headingId} className="flex flex-col gap-4 rounded-tile border border-border-soft bg-surface px-5 py-[18px]">
            <header className="flex flex-col gap-1 leading-normal">
                <h2 id={headingId} className="text-[15px] font-bold text-fg">
                    {title}
                </h2>
                {subtitle ? <p className="text-[12px] text-fg-subtle">{subtitle}</p> : null}
            </header>
            {children}
        </section>
    );
}

/** Pemberitahuan abu-abu dengan ikon gembok (gaya "Banner" 125:1529, sama dengan pemberitahuan akses di Analisis). */
function Notice({ children }) {
    return (
        <p role="status" className="flex items-start gap-2.5 rounded-control bg-progress-track px-4 py-3 text-[12.5px] leading-normal font-medium text-fg-subtle">
            <img src={lockIcon} alt="" width={17} height={17} className="shrink-0" />
            <span className="min-w-0 flex-1">{children}</span>
        </p>
    );
}

/** Pil hasil (Baru / Menimpa data lama / Error). */
function ResultPill({ result, children }) {
    return <span className={`inline-flex shrink-0 items-center rounded-full px-2.5 py-[3px] text-[11.5px] leading-normal font-semibold whitespace-nowrap ${result.className}`}>{children ?? result.label}</span>;
}

/** Unduh template impor dan ekspor data AMI (per tahun akademik atau semua). */
function TemplateExportSection({ academicYears, unavailableReason, onDownloadTemplate, onExport }) {
    const toast = useToast();
    const [year, setYear] = useState(ALL_YEARS);
    const [busy, setBusy] = useState(null);
    const [downloaded, setDownloaded] = useState(null);
    const disabled = unavailableReason !== '';

    const run = async (kind, action, description, failure) => {
        setBusy(kind);
        setDownloaded(null);
        const result = await action();
        setBusy(null);
        if (result.ok) {
            setDownloaded({ fileName: result.name, description });
            return;
        }
        // Gagal: tidak ada desain notifikasi gagal → notifikasi bersama (ui/Toast), sama dengan Analisis.
        toast.show(`${failure}: ${result.message}`);
    };

    const exportData = () => {
        const selected = academicYears.find((item) => item.name === year);
        // Jumlah baris ekspor AMI tidak dikirim BE, jadi keterangan menyebut tahun akademik saja (ekspor AMI tercatat di export_logs).
        const scope = selected ? `tahun akademik ${selected.name}` : 'semua tahun akademik';
        return run('export', () => onExport(selected ? selected.id : null), `Data AMI ${scope}. Jejak ekspor tercatat di log sistem.`, 'Ekspor gagal');
    };

    return (
        <Card title="Template & ekspor data" subtitle="Template berisi kolom yang dibutuhkan untuk impor. Ekspor mengunduh data AMI yang sudah tersimpan.">
            <div className="flex flex-wrap items-end justify-between gap-4">
                <ExportExcelButton
                    appearance="outline"
                    label="Unduh template impor"
                    onExport={() => run('template', onDownloadTemplate, 'Template impor data AMI. Isi sesuai kolom, lalu unggah di bagian Impor data AMI.', 'Unduh template gagal')}
                    loading={busy === 'template'}
                    disabled={disabled || busy !== null}
                    disabledReason={unavailableReason}
                />
                <div className="flex flex-wrap items-end gap-3">
                    <div className="w-[240px]">
                        <SelectField label="Tahun akademik" value={year} onChange={setYear} options={[ALL_YEARS, ...academicYears.map((item) => item.name)]} />
                    </div>
                    <ExportExcelButton appearance="outline" label="Ekspor Excel" onExport={exportData} loading={busy === 'export'} disabled={disabled || busy !== null} disabledReason={unavailableReason} />
                </div>
            </div>
            <ExportSuccessToast result={downloaded} onClose={() => setDownloaded(null)} />
        </Card>
    );
}

/** Kotak unggah .xlsx: seret-lepas atau "pilih berkas" (gaya modal Unggah Bukti Dukung 105:5189). */
function DropZone({ maxFileKb, disabled, describedBy, onChoose }) {
    const inputRef = useRef(null);
    const [dragOver, setDragOver] = useState(false);

    return (
        <div
            onDragOver={(event) => {
                event.preventDefault();
                if (!disabled) setDragOver(true);
            }}
            onDragLeave={() => setDragOver(false)}
            onDrop={(event) => {
                event.preventDefault();
                setDragOver(false);
                if (!disabled) onChoose(event.dataTransfer.files?.[0] ?? null);
            }}
            className={`flex flex-col items-center justify-center gap-1.5 rounded-control border border-dashed px-4 py-6 text-center leading-normal ${dragOver ? 'border-link bg-surface-selected' : 'border-border-input bg-bg'} ${disabled ? 'opacity-60' : ''}`}
        >
            <span aria-hidden="true" className="flex size-10 items-center justify-center rounded-[20px] bg-surface-selected">
                <AssetIcon icon={ICONS.upload} />
            </span>
            <p className="text-[12px] text-fg">
                Seret file Excel ke sini atau{' '}
                <button
                    type="button"
                    onClick={() => inputRef.current?.click()}
                    disabled={disabled}
                    aria-describedby={describedBy}
                    className="font-bold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:no-underline"
                >
                    pilih berkas
                </button>
            </p>
            <p id={describedBy} className="text-[11px] text-fg-subtle">
                .xlsx · maks. {Math.round(maxFileKb / 1024)} MB · gunakan template impor
            </p>
            <input
                ref={inputRef}
                type="file"
                accept={AMI_FILE_ACCEPT}
                tabIndex={-1}
                aria-hidden="true"
                className="hidden"
                onChange={(event) => {
                    onChoose(event.target.files?.[0] ?? null);
                    event.target.value = '';
                }}
            />
        </div>
    );
}

/** Tabel hasil pemeriksaan per baris (gaya tabel Bukti Dukung). Angka mentah & capaian (`raw`, `values`) tidak ditampilkan. */
function InspectionTable({ rows }) {
    const headClass = 'sticky top-0 bg-surface px-3 py-2.5 text-left text-[12px] leading-normal font-normal text-fg-subtle';
    const cellClass = 'px-3 py-3 text-[12.5px] text-fg-label';

    return (
        <div className="max-h-[420px] overflow-auto rounded-control border border-border-soft">
            <table className="w-full table-fixed border-collapse leading-normal">
                <caption className="sr-only">Hasil pemeriksaan per baris</caption>
                <colgroup>
                    <col className="w-[96px]" />
                    <col className="w-[120px]" />
                    <col className="w-[22%]" />
                    <col className="w-[130px]" />
                    <col className="w-[170px]" />
                    <col />
                </colgroup>
                <thead>
                    <tr className="border-b border-border-soft">
                        {['Baris Excel', 'Kode prodi', 'Nama prodi', 'Tahun akademik', 'Hasil', 'Keterangan'].map((header) => (
                            <th key={header} scope="col" className={headClass}>
                                {header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {rows.map((row) => (
                        <tr key={row.row} className="border-b border-border-soft align-top last:border-b-0">
                            <td className={`${cellClass} font-semibold text-fg`}>{row.row}</td>
                            <td className={cellClass}>{dash(row.kodeProdi)}</td>
                            <td className={cellClass}>
                                <p className="truncate" title={row.namaProdi || undefined}>
                                    {dash(row.namaProdi)}
                                </p>
                            </td>
                            <td className={cellClass}>{dash(row.tahunAkademik)}</td>
                            <td className="px-3 py-2.5">
                                <ResultPill result={rowResult(row)} />
                            </td>
                            <td className={cellClass}>
                                {row.errors.length ? (
                                    <ul className="list-disc pl-4 text-danger-text">
                                        {row.errors.map((error) => (
                                            <li key={error}>{error}</li>
                                        ))}
                                    </ul>
                                ) : (
                                    '–'
                                )}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

/** Hasil `periksa`: ringkasan (pil), tabel per baris, lalu Batal / Simpan. */
function InspectionResult({ preview, status, onSave, onCancel }) {
    const busy = status !== 'idle';
    const savable = canSavePreview(preview);
    const { counts, fileErrors } = preview;

    return (
        <section aria-label="Hasil pemeriksaan file" className="flex flex-col gap-3 border-t border-border-soft pt-4">
            {fileErrors.length ? (
                <div role="alert" className="flex items-start gap-2.5 rounded-control border border-warning-icon-bg bg-warning-soft px-3.5 py-3 text-warning-icon">
                    <AssetIcon icon={ICONS.alert} />
                    <div className="flex min-w-0 flex-1 flex-col gap-0.5 leading-normal">
                        <p className="text-[12px] font-bold">File tidak dapat diimpor</p>
                        <ul className="list-disc pl-4 text-[11.5px]">
                            {fileErrors.map((error) => (
                                <li key={error}>{error}</li>
                            ))}
                        </ul>
                    </div>
                </div>
            ) : (
                <>
                    <div className="flex flex-wrap items-center gap-2 leading-normal">
                        <h3 className="mr-1 text-[13px] font-bold text-fg">{counts.total} baris diperiksa</h3>
                        <span className="sr-only">{inspectionSummary(counts)}</span>
                        {RESULT_KINDS.map((kind) => (
                            <ResultPill key={kind.key} result={kind}>
                                <span aria-hidden="true">
                                    {kind.label} {counts[kind.key]}
                                </span>
                            </ResultPill>
                        ))}
                    </div>
                    {counts.error > 0 ? (
                        <p className="text-[12px] leading-normal text-danger-text">Perbaiki baris yang error di file Excel, lalu pilih dan periksa ulang. Belum ada data yang disimpan.</p>
                    ) : counts.timpa > 0 ? (
                        <p className="text-[12px] leading-normal text-fg-muted">Data lama untuk prodi dan tahun akademik yang sama akan diganti saat disimpan.</p>
                    ) : null}
                    <InspectionTable rows={preview.rows} />
                </>
            )}

            <div className="flex justify-end gap-3">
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
    const hintId = useId();
    const errorId = useId();
    const [file, setFile] = useState(null);
    const [progress, setProgress] = useState(null);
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
        setProgress(null);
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
        setProgress(0);
        const result = await onInspect(file, { onProgress: setProgress });
        setProgress(null);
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
        <Card title="Impor data AMI" subtitle="File diperiksa lebih dulu. Data baru disimpan setelah Anda menekan Simpan.">
            {!canImport && !disabled ? (
                <Notice>Impor data AMI hanya untuk admin.</Notice>
            ) : (
                <>
                    <DropZone maxFileKb={maxFileKb} disabled={disabled || busy} describedBy={hintId} onChoose={choose} />
                    {file ? <SelectedFile file={file} progress={progress} onRemove={() => (busy ? null : choose(null))} /> : null}
                    {shownError ? (
                        <p id={errorId} role="alert" className="pl-1 text-[12px] leading-normal text-danger-text">
                            {shownError}
                        </p>
                    ) : null}
                    <div className="flex justify-end">
                        <Button
                            onClick={inspect}
                            disabled={disabled || busy || !file || Boolean(fileError)}
                            aria-busy={status === 'checking' || undefined}
                            aria-describedby={shownError ? errorId : undefined}
                            title={unavailableReason || (file ? undefined : 'Pilih file Excel terlebih dahulu.')}
                        >
                            {status === 'checking' ? 'Mengunggah & memeriksa…' : 'Periksa file'}
                        </Button>
                    </div>

                    {preview ? <InspectionResult preview={preview} status={status} onSave={save} onCancel={cancel} /> : null}
                </>
            )}
        </Card>
    );
}

/**
 * Panel impor/ekspor data perhitungan SPMI/AMI (S4-04, persiapan US-3.2). Khusus admin (US-3.5).
 * Tidak ada di desain Figma: memakai gaya Modul C (lihat catatan ASUMSI di atas berkas).
 * Panel tidak menampilkan capaian maupun rumus AMI; hanya template, ekspor, dan hasil pemeriksaan impor.
 *
 * Props:
 * - academicYears: { id: number, name: string }[] = []   pilihan tahun akademik untuk ekspor
 * - canImport: boolean = false        false → bagian impor diganti keterangan "hanya untuk admin"
 * - maxFileKb: number = 5120          batas ukuran file impor (dari BE)
 * - unavailableReason: string = ''    terisi → semua aksi mati dan alasannya ditampilkan (mis. database belum siap)
 * - onDownloadTemplate: () => Promise<{ ok, name?, message? }>
 * - onExport: (academicYearId: number|null) => Promise<{ ok, name?, message? }>   null = semua tahun
 * - onInspect: (file: File, { onProgress }) => Promise<{ ok, preview?, message? }>   preview = { fileErrors, rows, counts };
 *     onProgress(0–100) opsional, untuk progres unggah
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
        <div className="flex flex-col gap-5 font-inter">
            {unavailableReason ? <Notice>{unavailableReason}</Notice> : null}
            <TemplateExportSection academicYears={academicYears} unavailableReason={unavailableReason} onDownloadTemplate={onDownloadTemplate} onExport={onExport} />
            <ImportSection canImport={canImport} unavailableReason={unavailableReason} maxFileKb={maxFileKb} onInspect={onInspect} onSave={onSave} onCancel={onCancel} />
        </div>
    );
}
