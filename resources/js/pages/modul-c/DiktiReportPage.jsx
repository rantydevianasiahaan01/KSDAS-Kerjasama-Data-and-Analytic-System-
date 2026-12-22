import { useCallback, useEffect, useId, useRef, useState } from 'react';
import { useWire } from '../../bridge/wire';
import MaskIcon from '../../components/modul-c/MaskIcon';
import AppLayout from '../../components/layout/AppLayout';
import AssetIcon from '../../components/modul-c/AssetIcon';
import { AccessNotice } from '../../components/modul-c/AmiRoleGuard';
import DiktiReportModal from '../../components/modul-c/DiktiReportModal';
import DiktiReportTable from '../../components/modul-c/DiktiReportTable';
import ExportSuccessToast from '../../components/modul-c/ExportSuccessToast';
import alertWarningIcon from '../../components/modul-c/icons/alert-warning.svg';
import downloadWhiteIcon from '../../components/modul-c/icons/download-white.svg';
import downloadIcon from '../../components/modul-c/icons/download.svg';
import Button from '../../components/ui/Button';
import { useToast } from '../../components/ui/Toast';
import {
    analysisPageUrl,
    completenessSentence,
    missingCellCount,
    readReportParams,
    reportRowCount,
    sectionLabel,
    uncategorizedCount,
    withReportParams,
} from '../../lib/modul-c/dikti';
import { downloadExcel } from '../../lib/modul-c/exportExcel';

/** Tombol unduh (Figma 145:2238 / 145:2243): Inter SemiBold 13, padding 10/18; ui/Button md bersama (41 px, sudut 8). */
const BUTTON_CLASS = 'px-[18px] font-inter text-[13px]';

const MOCK_DOWNLOAD = 'Unduhan laporan butuh data dari database.';

/**
 * Kepala halaman (Figma KSDAS 145:2232): breadcrumb Medium 12,5 abu, judul Bold 22 navy, keterangan Regular 13 abu.
 * Breadcrumb "Analisis" = tautan kembali ke halaman Analisis.
 */
function PageHeader({ report, backUrl, actions }) {
    const title = report ? `Laporan Kerja Sama Tridharma — ${report.prodi.name}` : 'Laporan Kerja Sama Tridharma';

    return (
        <header className="flex items-end gap-2.5 font-inter leading-[normal]">
            <div className="flex min-w-0 flex-1 flex-col gap-[3px]">
                <nav aria-label="Breadcrumb" className="text-[12.5px] font-medium text-fg-subtle">
                    <a href={backUrl} className="rounded-control-sm hover:underline focus-visible:outline-2 focus-visible:outline-link">
                        Analisis
                    </a>
                    <span aria-hidden="true"> › </span>
                    <span aria-current="page">Laporan Dikti</span>
                </nav>
                <h1 className="text-[22px] font-bold text-fg">{title}</h1>
                <p className="text-[13px] text-fg-subtle">
                    Mengikuti struktur Tabel 1 Kerja Sama Tridharma pada borang akreditasi Dikti (LKPS)
                    {report ? ` · TA ${report.academicYear.name} · ${report.period.label}` : ''}.
                </p>
            </div>
            {actions}
        </header>
    );
}

/**
 * Banner sel belum lengkap (Figma 145:2248): latar #fbf1da → warning-soft, teks Medium 12,5 & ikon alert 17
 * #c78c29 → warning-icon, sudut 10, padding 12/16. Jumlah sel = isian kosong dari BE (`rows[].missing`).
 * ASUMSI: kalimat naskah tanpa kategori Tridharma, laporan tanpa naskah, dan kelengkapan data (`report.progress` BE,
 * keputusan Panji 08/12) tidak ada di desain.
 */
function MissingBanner({ report }) {
    const cells = missingCellCount(report);
    const uncategorized = uncategorizedCount(report);
    const completeness = completenessSentence(report);
    const sentences = [];
    if (report.documentCount === 0) sentences.push('Belum ada naskah kerja sama untuk prodi dan periode ini.');
    if (completeness) sentences.push(completeness);
    if (cells > 0) sentences.push(`${cells} sel berisi data lama yang belum lengkap. Sel tersebut ditampilkan dengan label “Data belum lengkap” — tidak dikosongkan diam-diam.`);
    if (uncategorized > 0) sentences.push(`${uncategorized} naskah belum punya kategori Tridharma (tab Belum dikategorikan).`);
    if (report.documentCount > 0) sentences.push('Lengkapi data naskah terkait agar laporan siap diserahkan.');

    return (
        <div role="note" className="flex items-start gap-2.5 rounded-control bg-warning-soft px-4 py-3 font-inter text-[12.5px] leading-[normal] font-medium text-warning-icon">
            <AssetIcon icon={{ src: alertWarningIcon, box: 17, width: 17, height: 17 }} />
            <p>{sentences.join(' ')}</p>
        </div>
    );
}

/**
 * Tab tabel borang (Figma 145:2253): kapsul SemiBold 11,5, sudut 20, padding 4/10. Aktif #e7ecf5 + navy
 * (surface-selected + fg), lainnya #ecebe8 + #5f6672 (progress-track + fg-subtle). Desain hanya menggambar kartu
 * Tabel 1.a dengan kapsul 1.a aktif, jadi kapsul dipakai sebagai tab pemilih kartu.
 */
function SectionTabs({ sections, active, onSelect, panelId }) {
    return (
        <div role="tablist" aria-label="Tabel borang" className="flex flex-wrap items-center gap-1.5 font-inter">
            {sections.map((section) => {
                const selected = section.key === active;

                return (
                    <button
                        key={section.key}
                        type="button"
                        role="tab"
                        id={`${panelId}-${section.key}`}
                        aria-selected={selected}
                        aria-controls={panelId}
                        onClick={() => onSelect(section.key)}
                        className={`rounded-[20px] px-2.5 py-1 text-[11.5px] leading-[normal] font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link ${selected ? 'bg-surface-selected text-fg' : 'bg-progress-track text-fg-subtle hover:text-fg'}`}
                    >
                        {sectionLabel(section).tab}
                        <span className="sr-only"> ({section.rows.length} kerja sama)</span>
                    </button>
                );
            })}
        </div>
    );
}

/**
 * Tombol Unduh PDF (ghost) & Unduh .xlsx (navy). `downloading` = format yang sedang disiapkan ('pdf' | 'xlsx' | null):
 * hanya tombol itu yang bertuliskan "Menyiapkan…", keduanya nonaktif sampai selesai. `blocked` = alasan kedua tombol
 * mati (mode data contoh), tampil sebagai tooltip & dibacakan pembaca layar.
 */
function DownloadActions({ onDownloadPdf, onDownloadXlsx, downloading, blocked }) {
    const reasonId = useId();
    const disabled = downloading !== null || blocked !== '';
    const describedBy = blocked ? reasonId : undefined;

    return (
        <div className="flex shrink-0 items-center gap-2.5">
            <Button
                variant="ghost"
                className={BUTTON_CLASS}
                onClick={onDownloadPdf}
                disabled={disabled}
                aria-busy={downloading === 'pdf' || undefined}
                aria-describedby={describedBy}
                title={blocked || undefined}
            >
                <MaskIcon src={downloadIcon} width={15} height={15} className="block text-fg" />
                {downloading === 'pdf' ? 'Menyiapkan…' : 'Unduh PDF'}
            </Button>
            <Button
                className={BUTTON_CLASS}
                onClick={onDownloadXlsx}
                disabled={disabled}
                aria-busy={downloading === 'xlsx' || undefined}
                aria-describedby={describedBy}
                title={blocked || undefined}
            >
                <AssetIcon icon={{ src: downloadWhiteIcon, box: 15, width: 15, height: 15 }} />
                {downloading === 'xlsx' ? 'Menyiapkan…' : 'Unduh .xlsx'}
            </Button>
            {blocked ? (
                <span id={reasonId} className="sr-only">
                    {blocked}
                </span>
            ) : null}
        </div>
    );
}

const emptyValue = { prodiId: '', academicYearId: '' };
const FORM_STATE = { status: 'form', report: null, downloadUrl: null, pdfUrl: null, error: '' };
const LOADING_STATE = { status: 'loading', report: null, downloadUrl: null, pdfUrl: null, error: '' };
/** Laporan contoh (mode tanpa database): unduhan dimatikan. */
const sampleState = (report) => ({ status: 'ready', report, downloadUrl: null, pdfUrl: null, error: '' });

/** Berkas unduhan per format: alamat di state pratinjau & nama cadangan bila server tidak mengirim nama berkas. */
const DOWNLOAD_FORMATS = {
    pdf: { urlKey: 'pdfUrl', fallbackName: 'laporan-dikti.pdf' },
    xlsx: { urlKey: 'downloadUrl', fallbackName: 'laporan-dikti.xlsx' },
};

function ReportContent({ programs, academicYears, downloadUrl, sampleReport }) {
    const wire = useWire();
    const toast = useToast();
    const contentRef = useRef(null);
    const panelId = useId();
    // Penjaga balapan: hanya jawaban pratinjau terakhir yang dipakai (StrictMode menjalankan efek dua kali).
    const requestRef = useRef(0);
    const backUrl = analysisPageUrl(window.location);
    const mockMode = !downloadUrl;

    const [value, setValue] = useState(() => {
        const params = readReportParams(window.location.search);

        return params.prodiId && params.academicYearId ? { prodiId: params.prodiId, academicYearId: params.academicYearId } : emptyValue;
    });
    // status: 'form' (modal isian) | 'loading' (modal proses, menunggu pratinjau) | 'ready' (laporan tampil).
    // Data contoh (tanpa database) langsung memakai laporan contoh.
    const [state, setState] = useState(() => {
        if (!value.prodiId) return FORM_STATE;
        return mockMode ? sampleState(sampleReport) : LOADING_STATE;
    });
    // Tab aktif (kunci bagian); null = bagian pertama laporan.
    const [activeSection, setActiveSection] = useState(null);
    // Format yang sedang diunduh ('pdf' | 'xlsx'); null = tidak ada.
    const [downloading, setDownloading] = useState(null);
    const [downloaded, setDownloaded] = useState(null);

    // Minta pratinjau ke BE (DiktiReportLivewire::pratinjau); state baru diubah setelah jawaban datang.
    const fetchPreview = useCallback(
        async ({ prodiId, academicYearId }) => {
            const request = ++requestRef.current;
            let next;
            try {
                    const result = await wire()?.call('pratinjau', prodiId, Number(academicYearId));
                    next = result?.ok
                        ? { status: 'ready', report: result.report, downloadUrl: result.downloadUrl ?? null, pdfUrl: result.pdfUrl ?? null, error: '' }
                        : { ...FORM_STATE, error: result?.message ?? 'Laporan gagal disusun. Coba lagi.' };
                } catch {
                    next = { ...FORM_STATE, error: 'Laporan gagal disusun karena koneksi terputus. Coba lagi.' };
                }
                if (request !== requestRef.current) return;
                setState(next);
                setActiveSection(null);
            },
            [wire],
        );

        // Halaman dibuka dari modal Analisis (?prodi=&tahun_akademik=): langsung susun laporan.
        useEffect(() => {
            if (mockMode) return;
            const params = readReportParams(window.location.search);
            if (params.prodiId && params.academicYearId) fetchPreview(params);
        }, [fetchPreview, mockMode]);

    // Memilih ulang di modal halaman ini: alamat ikut diperbarui agar muat ulang menampilkan laporan yang sama.
    const submit = (next) => {
        window.history.replaceState(window.history.state, '', withReportParams(window.location, next));
        setValue(next);
        setActiveSection(null);
        if (mockMode) {
            setState(sampleState(sampleReport));
            return;
        }
        setState(LOADING_STATE);
        fetchPreview(next);
    };

    /**
     * Unduh laporan dari BE: .xlsx (`downloadUrl`) atau PDF (`pdfUrl`, GET /modul-c/laporan-dikti/pdf). Keduanya
     * diarsipkan & dicatat di export_logs oleh BE. `downloadExcel` mengunduh berkas apa pun (blob + nama dari server).
     */
    const download = async (format) => {
        const { urlKey, fallbackName } = DOWNLOAD_FORMATS[format];
        setDownloading(format);
        setDownloaded(null);
        try {
            const fileName = await downloadExcel(state[urlKey], fallbackName);
            const rows = reportRowCount(state.report);
            setDownloaded({ fileName, description: `${rows.toLocaleString('id-ID')} baris kerja sama · laporan diarsipkan dan tercatat di log sistem.` });
        } catch (error) {
            // ASUMSI: notifikasi unduhan gagal tidak ada di desain → notifikasi bersama (ui/Toast).
            toast.show(`Unduhan gagal: ${error.message}`);
        } finally {
            setDownloading(null);
        }
    };
    const downloadBlocked = state.downloadUrl && state.pdfUrl ? '' : MOCK_DOWNLOAD;

    const { report } = state;
    const section = report?.sections.find((item) => item.key === activeSection) ?? report?.sections[0] ?? null;

    return (
        <div ref={contentRef} className="mt-[22px] flex flex-col gap-5">
            <PageHeader
                report={report}
                backUrl={backUrl}
                actions={
                    report ? (
                        <DownloadActions onDownloadPdf={() => download('pdf')} onDownloadXlsx={() => download('xlsx')} downloading={downloading} blocked={downloadBlocked} />
                    ) : null
                }
            />

            {report ? (
                <>
                    {report.isComplete ? null : <MissingBanner report={report} />}
                    <SectionTabs sections={report.sections} active={section?.key} onSelect={setActiveSection} panelId={panelId} />
                    {section ? (
                        <div role="tabpanel" id={panelId} aria-labelledby={`${panelId}-${section.key}`}>
                            <DiktiReportTable section={section} prodiName={report.prodi.name} academicYearName={report.academicYear.name} />
                        </div>
                    ) : null}
                </>
            ) : null}

            <DiktiReportModal
                open={state.status !== 'ready'}
                programs={programs}
                academicYears={academicYears}
                value={value}
                onChange={setValue}
                phase={state.status === 'loading' ? 'processing' : 'form'}
                error={state.error}
                onSubmit={submit}
                onCancel={() => window.location.assign(backUrl)}
                boundsRef={contentRef}
            />

            <ExportSuccessToast result={downloaded} onClose={() => setDownloaded(null)} />
        </div>
    );
}

/**
 * Halaman Laporan Dikti Modul C (US-2.14, S5-05, UI-C06), Figma KSDAS 145:2217 (frame 145:1979/145:2423 bernama
 * "Drill-down Indikator", isinya Laporan Dikti). Dibuka dari tombol "Buat Laporan Dikti" di bar hasil Analisis:
 * alamat <Analisis>/laporan-dikti?prodi=&tahun_akademik=.
 * Alur: modal proses selama DiktiReportLivewire::pratinjau berjalan → laporan (tab tabel 1.a–1.c, banner sel kosong +
 * kelengkapan data, Unduh PDF dari `pdfUrl` & Unduh .xlsx dari `downloadUrl` hasil pratinjau). Pratinjau gagal / alamat
 * tanpa parameter → modal isian (pilih ulang).
 * ASUMSI: riwayat laporan (`history` BE) tidak ditampilkan karena tidak ada di desain.
 * Props dari DiktiReportLivewire:
 * - `programs` [{ id, kode, name }]: prodi yang boleh dipilih (ProdiScope); `academicYears` [{ id, name }] terbaru dulu.
 * - `downloadUrl`: alamat dasar unduhan .xlsx; null = data contoh (`sampleReport` dari mock), unduhan dimatikan.
 *   Alamat lengkap (.xlsx & PDF, dengan prodi & TA) datang dari hasil pratinjau (`downloadUrl`, `pdfUrl`).
 * - `message`: pesan BE bila akun tidak boleh melihat data, termasuk peran selain Admin/Kaprodi
 *   (ModulCAccess::DIKTI_MESSAGE; BE juga menolak pratinjau & unduhan dengan 403).
 * - `defaultAcademicYearId`, `history`, `pdfUrl` dasar, `canGenerate`: dikirim BE, tidak dipakai di sini (`message`
 *   sudah mewakili `canGenerate` false).
 */
export default function DiktiReportPage({ layout, layoutByRole, role, programs = [], academicYears = [], downloadUrl = null, message = null, sampleReport = null }) {
    const frame = layout ?? layoutByRole[role];

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            {message ? (
                <div className="mt-[22px] flex flex-col gap-5">
                    <PageHeader report={null} backUrl={analysisPageUrl(window.location)} actions={null} />
                    <AccessNotice message={message} />
                </div>
            ) : (
                <ReportContent programs={programs} academicYears={academicYears} downloadUrl={downloadUrl} sampleReport={sampleReport} />
            )}
        </AppLayout>
    );
}
