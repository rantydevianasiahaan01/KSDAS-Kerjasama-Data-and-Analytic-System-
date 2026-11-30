import { useState } from 'react';
import AppLayout from '../../components/layout/AppLayout';
import AnalyticSummaryCharts from '../../components/modul-c/AnalyticSummaryCharts';
import ProdiFilterBar from '../../components/modul-c/ProdiFilterBar';
import { ALL, summarizeDocuments, typeOptions, yearOptions } from '../../lib/modul-c/analytics';

const sameFilter = (a, b) => a.type === b.type && a.year === b.year && a.programIds.length === b.programIds.length && a.programIds.every((id) => b.programIds.includes(id));

/** Halaman Analisis Modul C (US-1.1), dipakai admin & user. */
export default function AnalysisPage({ layout, layoutByRole, role, title, programs, documents, defaultProgramIds }) {
    const frame = layout ?? layoutByRole[role];
    const initialFilter = { programIds: defaultProgramIds, type: ALL, year: ALL };
    const [draft, setDraft] = useState(initialFilter);
    const [applied, setApplied] = useState(initialFilter);

    const reset = () => {
        setDraft(initialFilter);
        setApplied(initialFilter);
    };

    const programNames = programs.filter((program) => applied.programIds.includes(program.id)).map((program) => program.name);
    const shown = [programNames.join(', ') || 'semua prodi', applied.type !== ALL && `jenis ${applied.type}`, applied.year !== ALL && `tahun ${applied.year}`].filter(Boolean).join(' · ');
    const hint = sameFilter(draft, applied) ? `Menampilkan: ${shown}` : 'Pilihan berubah. Tekan Generate untuk memperbarui.';

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            <h1 className="mt-[22px] text-[32px] leading-[40px] font-bold text-fg">{title}</h1>
            <p className="mt-1 text-[15px] leading-5 text-fg-muted">Data yang ditampilkan mengikuti otorisasi peran Anda.</p>

            <div className="mt-6">
                <ProdiFilterBar
                    programs={programs}
                    typeOptions={typeOptions(documents)}
                    yearOptions={yearOptions(documents)}
                    value={draft}
                    onChange={setDraft}
                    onGenerate={() => setApplied(draft)}
                    onReset={reset}
                    hint={hint}
                />
            </div>

            <div className="mt-[17.5px]">
                <AnalyticSummaryCharts summary={summarizeDocuments(documents, applied)} />
            </div>
        </AppLayout>
    );
}
