import { useState } from 'react';
import AppLayout from '../../components/layout/AppLayout';
import AnalyticSummaryCharts from '../../components/modul-c/AnalyticSummaryCharts';
import ExportExcelButton from '../../components/modul-c/ExportExcelButton';
import ProdiFilterBar from '../../components/modul-c/ProdiFilterBar';
import { useToast } from '../../components/ui/Toast';
import { emptyFilter, summarizeDocuments, typeOptions, yearOptions } from '../../lib/modul-c/analytics';
import { buildExportUrl, downloadExcel } from '../../lib/modul-c/exportExcel';

/**
 * Tab halaman Analisis (Figma 785:2032). Tab "SPMI / AMI" belum dipasang: menyusul di US-3.2/3.5 (Sprint 5)
 * bersama AmiRoleGuard (UI-C07), karena capaian AMI hanya untuk Admin Penuh.
 */
const TABS = [{ id: 'data-kerja-sama', label: 'Data Kerja Sama' }];

function AnalysisContent({ title, programs, documents, defaultProgramIds, exportUrl }) {
    const toast = useToast();
    const [filter, setFilter] = useState(() => emptyFilter(defaultProgramIds));
    const [activeTab, setActiveTab] = useState(TABS[0].id);
    const [exporting, setExporting] = useState(false);
    const summary = summarizeDocuments(documents, filter);

    // Tanpa exportUrl = data mock (tidak ada di database), jadi isi file tidak akan sama dengan layar.
    const exportBlocked = !exportUrl ? 'Ekspor Excel butuh data dari database.' : summary.total === 0 ? 'Tidak ada naskah sesuai filter untuk diekspor.' : '';

    // S4-04: unduh .xlsx sesuai filter aktif (BE: GET /modul-c/ekspor/naskah, mencatat export_logs).
    const exportExcel = async () => {
        setExporting(true);
        try {
            const name = await downloadExcel(buildExportUrl(exportUrl, filter));
            toast.show(`File ${name} diunduh.`);
        } catch (error) {
            toast.show(`Ekspor gagal: ${error.message}`);
        } finally {
            setExporting(false);
        }
    };

    return (
        <div className="mt-[22px] flex flex-col gap-6">
            <header className="flex items-center justify-between gap-6">
                <div>
                    <h1 className="text-[24px] leading-normal font-bold text-fg">{title}</h1>
                    <p className="mt-1 text-[14px] leading-normal text-fg-muted">Data yang ditampilkan mengikuti otorisasi peran Anda.</p>
                </div>
                <ExportExcelButton onExport={exportExcel} loading={exporting} disabled={exportBlocked !== ''} disabledReason={exportBlocked} />
            </header>

            <ProdiFilterBar programs={programs} typeOptions={typeOptions(documents)} yearOptions={yearOptions(documents)} value={filter} onChange={setFilter} />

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
                            onClick={() => setActiveTab(tab.id)}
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
        </div>
    );
}

/**
 * Halaman Analisis Modul C (US-1.1, US-2.13), dipakai admin & user.
 * `defaultProgramIds`: prodi Kaprodi dari sesi login (menyusul dari BE).
 * `exportUrl`: alamat ekspor Excel dari AnalysisLivewire; null saat memakai data mock.
 */
export default function AnalysisPage({ layout, layoutByRole, role, title, programs = [], documents = [], defaultProgramIds = [], exportUrl = null }) {
    const frame = layout ?? layoutByRole[role];

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            <AnalysisContent title={title} programs={programs} documents={documents} defaultProgramIds={defaultProgramIds} exportUrl={exportUrl} />
        </AppLayout>
    );
}
