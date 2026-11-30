import { useState } from 'react';
import AppLayout from '../../components/layout/AppLayout';
import AnalyticSummaryCharts from '../../components/modul-c/AnalyticSummaryCharts';
import ProdiFilterBar from '../../components/modul-c/ProdiFilterBar';
import { summarizeDocuments } from '../../lib/modul-c/analytics';

const sameIds = (a, b) => a.length === b.length && a.every((id) => b.includes(id));

/** Halaman Analisis Modul C (US-1.1), dipakai admin & user. */
export default function AnalysisPage({ layout, layoutByRole, role, title, programs, documents, defaultProgramIds }) {
    const frame = layout ?? layoutByRole[role];
    const [selectedIds, setSelectedIds] = useState(defaultProgramIds);
    const [appliedIds, setAppliedIds] = useState(defaultProgramIds);

    const isAll = appliedIds.length === 0;
    const summary = summarizeDocuments(documents, isAll ? programs.map((program) => program.id) : appliedIds);
    const appliedNames = programs.filter((program) => appliedIds.includes(program.id)).map((program) => program.name);

    const reset = () => {
        setSelectedIds(defaultProgramIds);
        setAppliedIds(defaultProgramIds);
    };

    let hint = `Menampilkan: ${isAll ? 'semua prodi' : appliedNames.join(', ')}`;
    if (!sameIds(selectedIds, appliedIds)) {
        hint = selectedIds.length === 0 ? 'Pilih minimal satu prodi, atau tekan Reset.' : 'Pilihan berubah. Tekan Generate untuk memperbarui.';
    }

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            <h1 className="mt-[22px] text-[32px] leading-[40px] font-bold text-fg">{title}</h1>
            <p className="mt-1 text-[15px] leading-5 text-fg-muted">Data yang ditampilkan mengikuti otorisasi peran Anda.</p>

            <div className="mt-6">
                <ProdiFilterBar programs={programs} selectedIds={selectedIds} onChange={setSelectedIds} onGenerate={() => setAppliedIds(selectedIds)} onReset={reset} hint={hint} />
            </div>

            <div className="mt-[17.5px]">
                <AnalyticSummaryCharts summary={summary} />
            </div>
        </AppLayout>
    );
}
