import { useState } from 'react';
import AppLayout from '../../components/layout/AppLayout';
import AnalyticSummaryCharts from '../../components/modul-c/AnalyticSummaryCharts';
import ExportExcelButton from '../../components/modul-c/ExportExcelButton';
import lockIcon from '../../components/modul-c/icons/lock.svg';
import ProdiFilterBar, { WaitingForGenerate } from '../../components/modul-c/ProdiFilterBar';
import { useToast } from '../../components/ui/Toast';
import { emptyFilter, summarizeDocuments, typeOptions } from '../../lib/modul-c/analytics';
import { buildExportUrl, downloadExcel } from '../../lib/modul-c/exportExcel';

/**
 * Tab halaman Analisis. Panel filter sudah desain baru (file KSDAS 106:3319, S4-05 tahap 1); bagian hasil
 * (tab, kartu, grafik) masih desain lama (file "Proyek Besar" 785:2032) dan diganti di S4-05 tahap 2
 * sesuai 121:1456. Tab "SPMI / AMI" belum dipasang: menyusul di US-3.2/3.5 (Sprint 5) bersama
 * AmiRoleGuard (UI-C07), karena capaian AMI hanya untuk Admin Penuh.
 */
const TABS = [{ id: 'data-kerja-sama', label: 'Data Kerja Sama' }];

function PageHeader({ title, action = null }) {
    return (
        <header className="flex items-center justify-between gap-6">
            <div>
                <h1 className="text-[24px] leading-normal font-bold text-fg">{title}</h1>
                <p className="mt-1 text-[14px] leading-normal text-fg-muted">Data yang ditampilkan mengikuti otorisasi peran Anda.</p>
            </div>
            {action}
        </header>
    );
}

/**
 * Pemberitahuan akses, mengikuti komponen "Banner" di Figma KSDAS (frame 125:1485, node 125:1529):
 * ikon gembok 17px, padding 12/16, jarak 10px, sudut 10px, Inter Medium 12,5px.
 * Warna memakai token terdekat (latar #ecebe8 → progress-track, teks #5f6672 → fg-subtle) agar mode gelap ikut.
 */
function AccessNotice({ message }) {
    return (
        <p role="status" className="flex items-start gap-2.5 rounded-control bg-progress-track px-4 py-3 font-inter text-[12.5px] leading-normal font-medium text-fg-subtle">
            <img src={lockIcon} alt="" width={17} height={17} className="shrink-0" />
            <span className="min-w-0 flex-1">{message}</span>
        </p>
    );
}

function AnalysisContent({ title, programs, documents, defaultProgramIds, exportUrl }) {
    const toast = useToast();
    // Filter yang sudah di-Generate; null = belum pernah Generate (tampil keadaan kosong).
    const [applied, setApplied] = useState(null);
    const [activeTab, setActiveTab] = useState(TABS[0].id);
    const [exporting, setExporting] = useState(false);
    const summary = applied ? summarizeDocuments(documents, applied) : null;

    // Cara A (sekarang): hitung dari `documents` yang sudah dikirim AnalysisLivewire.
    // Cara B (nanti): ganti isi fungsi ini dengan wire.call('muat', …) di AnalyticsDashboardLivewire
    // + state loading untuk prop `loading`; ProdiFilterBar tidak perlu diubah.
    const runGenerate = (filter) => setApplied(filter);

    // Tanpa exportUrl = data mock (tidak ada di database), jadi isi file tidak akan sama dengan layar.
    const exportBlocked = !exportUrl
        ? 'Ekspor Excel butuh data dari database.'
        : !summary
          ? 'Tekan Generate terlebih dahulu.'
          : summary.total === 0
            ? 'Tidak ada naskah sesuai filter untuk diekspor.'
            : '';

    // S4-04: unduh .xlsx sesuai filter yang sedang tampil (BE: GET /modul-c/ekspor/naskah, mencatat export_logs).
    const exportExcel = async () => {
        setExporting(true);
        try {
            const name = await downloadExcel(buildExportUrl(exportUrl, applied));
            toast.show(`File ${name} diunduh.`);
        } catch (error) {
            toast.show(`Ekspor gagal: ${error.message}`);
        } finally {
            setExporting(false);
        }
    };

    return (
        <div className="mt-[22px] flex flex-col gap-6">
            <PageHeader
                title={title}
                action={<ExportExcelButton onExport={exportExcel} loading={exporting} disabled={exportBlocked !== ''} disabledReason={exportBlocked} />}
            />

            <ProdiFilterBar
                programs={programs}
                typeOptions={typeOptions(documents)}
                initialValue={emptyFilter(defaultProgramIds)}
                lockedProgramIds={defaultProgramIds}
                onGenerate={runGenerate}
            />

            {summary ? <AnalysisResults summary={summary} activeTab={activeTab} onTabChange={setActiveTab} /> : <WaitingForGenerate />}
        </div>
    );
}

/** Bagian hasil setelah Generate (masih desain lama; diganti di S4-05 tahap 2). */
function AnalysisResults({ summary, activeTab, onTabChange }) {
    return (
        <>
            <div role="tablist" aria-label="Kategori analisis" className="flex gap-3.5">
                {TABS.map((tab) => {
                    const selected = tab.id === activeTab;

                    return (
                        <button
                            key={tab.id}
                            id={`tab-${tab.id}`}
                            type="button"
                            role="tab"
                            aria-selected={selected}
                            aria-controls={`panel-${tab.id}`}
                            onClick={() => onTabChange(tab.id)}
                            className={`rounded-full px-5 py-2 text-[16px] leading-normal font-bold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link ${selected ? 'bg-primary text-on-primary' : 'bg-progress-track text-fg-body hover:bg-surface-muted'}`}
                        >
                            {tab.label}
                        </button>
                    );
                })}
            </div>

            <div role="tabpanel" id={`panel-${activeTab}`} aria-labelledby={`tab-${activeTab}`}>
                <AnalyticSummaryCharts summary={summary} />
            </div>
        </>
    );
}

/**
 * Halaman Analisis Modul C (US-1.1, US-2.13), dipakai admin & user. Hasil baru tampil setelah Generate.
 * Props dari AnalysisLivewire:
 * - `programs`, `documents`: prodi & naskah dari database (dari mock bila database belum siap).
 * - `defaultProgramIds`: prodi yang otomatis tercentang & terkunci; Kaprodi = prodinya sendiri (ProdiScope di BE).
 * - `exportUrl`: alamat ekspor Excel; null saat memakai data mock.
 * - `message`: pesan BE bila pengguna tidak boleh melihat data (mis. akun kaprodi belum terhubung ke prodi);
 *   filter, grafik, dan tombol Export disembunyikan.
 */
export default function AnalysisPage({ layout, layoutByRole, role, title, programs = [], documents = [], defaultProgramIds = [], exportUrl = null, message = null }) {
    const frame = layout ?? layoutByRole[role];

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            {message ? (
                <div className="mt-[22px] flex flex-col gap-6">
                    <PageHeader title={title} />
                    <AccessNotice message={message} />
                </div>
            ) : (
                <AnalysisContent title={title} programs={programs} documents={documents} defaultProgramIds={defaultProgramIds} exportUrl={exportUrl} />
            )}
        </AppLayout>
    );
}
