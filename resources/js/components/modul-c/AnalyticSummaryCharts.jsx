import Panel, { PanelHeader } from '../dashboard/Panel';
import { BarList } from '../ui/ProgressBar';
import ColumnChart from './ColumnChart';

function SummaryCard({ label, value, caption, barClass }) {
    return (
        <article className="rounded-card border border-border bg-surface px-[23px] pt-5 pb-4">
            <h2 className="text-[14px] leading-none font-bold text-fg">{label}</h2>
            <p className="mt-3 text-[36px] leading-none font-bold text-fg">{value}</p>
            <p className="mt-2 text-[12px] leading-none text-fg-muted">{caption}</p>
            <span aria-hidden="true" className={`mt-4 block h-[5px] rounded-full ${barClass}`} />
        </article>
    );
}

function ChartPanel({ id, title, subtitle, children }) {
    return (
        <Panel aria-labelledby={id} className="px-[23px] pt-5 pb-6">
            <PanelHeader id={id} title={title} subtitle={subtitle} />
            <div className="mt-7">{children}</div>
        </Panel>
    );
}

/** UI-C02 (US-1.1): kartu ringkasan & grafik. `summary` dari summarizeDocuments() atau backend. */
export default function AnalyticSummaryCharts({ summary }) {
    if (summary.total === 0) {
        return (
            <Panel className="flex min-h-[240px] flex-col items-center justify-center px-6 text-center">
                <p className="text-[17px] font-bold text-fg">Belum ada naskah</p>
                <p className="mt-2 text-[13px] leading-5 text-fg-muted">Prodi yang dipilih belum memiliki naskah kerja sama.</p>
            </Panel>
        );
    }

    return (
        <>
            <section aria-label="Ringkasan naskah" className="grid grid-cols-4 gap-[17.5px]">
                <SummaryCard label="Total naskah" value={summary.total} caption="Naskah prodi terpilih" barClass="bg-info" />
                <SummaryCard label="Aktif" value={summary.active} caption="Berlaku lebih dari 30 hari" barClass="bg-success" />
                <SummaryCard label="Akan berakhir" value={summary.expiring} caption="Berakhir dalam 30 hari" barClass="bg-warning" />
                <SummaryCard label="Kedaluwarsa" value={summary.expired} caption="Masa berlaku sudah lewat" barClass="bg-danger" />
            </section>

            <div className="mt-[17.5px] grid grid-cols-2 gap-[17.5px]">
                <ChartPanel id="grafik-jenis" title="Naskah per jenis" subtitle="Jumlah naskah">
                    <BarList label="Naskah per jenis" items={summary.byType} />
                </ChartPanel>
                <ChartPanel id="grafik-tahun" title="Naskah per tahun" subtitle="Berdasarkan tahun mulai berlaku">
                    <ColumnChart label="Naskah per tahun" items={summary.byYear} />
                </ChartPanel>
                <ChartPanel id="grafik-status" title="Status berlaku" subtitle="Jumlah naskah">
                    <BarList label="Status berlaku" items={summary.byStatus} />
                </ChartPanel>
                <ChartPanel id="grafik-mitra" title="Mitra per skop kerja sama" subtitle="Jumlah mitra, tiap mitra dihitung satu kali">
                    <BarList label="Mitra per skop kerja sama" items={summary.partnersByScope} />
                </ChartPanel>
            </div>
        </>
    );
}
