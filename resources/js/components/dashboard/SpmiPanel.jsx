import { formatDate } from '../../lib/format';
import ProgressBar from '../ui/ProgressBar';

const percent = (value) => `${Number((Number(value) || 0).toFixed(1))}%`;

const EMPTY_SPMI = {
    amiAchievement: 0,
    standardsMet: 0,
    standardsTotal: 0,
    openFindings: 0,
    findingSeverity: 'Belum ada data',
    nextEvaluationDate: null,
    detailHref: '/admin/analisis',
};

/** Panel "Persentase Capaian SPMI / AMI & Status Ketercapaian" (Beranda Admin). */
export default function SpmiPanel({ data }) {
    const safe = { ...EMPTY_SPMI, ...(data ?? {}) };
    const metPercent = safe.standardsTotal > 0 ? (safe.standardsMet / safe.standardsTotal) * 100 : 0;

    return (
        <section aria-labelledby="spmi-title" className="rounded-card border border-border bg-surface px-6 pt-6 pb-7 sm:px-7">
            <div className="flex items-start justify-between gap-4">
                <h2 id="spmi-title" className="text-[16px] leading-[22px] font-semibold text-fg">
                    Persentase Capaian SPMI / AMI &amp; Status Ketercapaian
                </h2>
                <a href={safe.detailHref} className="shrink-0 pt-0.5 text-[12.5px] leading-none font-bold text-link hover:underline">
                    Lihat detail →
                </a>
            </div>

            <div className="mt-6 grid grid-cols-[90px_1fr_auto] items-center gap-x-3">
                <span className="text-[12px] leading-none font-semibold text-fg">Capaian AMI</span>
                <ProgressBar value={safe.amiAchievement} label="Capaian AMI" />
                <span className="w-[46px] text-right font-inter text-[13.5px] leading-none font-bold text-success-strong tabular-nums">
                    {percent(safe.amiAchievement)}
                </span>
            </div>

            <dl className="mt-6 grid grid-cols-1 gap-4 border-t border-divider pt-5 sm:grid-cols-3">
                <div>
                    <dt className="text-[11px] leading-none text-fg-subtle">Standar terpenuhi</dt>
                    <dd className="mt-1.5 text-[16px] leading-[20px] font-bold text-fg tabular-nums">
                        {safe.standardsMet} / {safe.standardsTotal} <span className="text-success-strong">({percent(metPercent)})</span>
                    </dd>
                </div>
                <div>
                    <dt className="text-[11px] leading-none text-fg-subtle">Temuan terbuka</dt>
                    <dd className="mt-1.5 text-[16px] leading-[20px] font-bold text-attention tabular-nums">
                        {String(safe.openFindings).padStart(2, '0')}{' '}
                        <span className="text-[12px] font-medium text-fg-subtle">({safe.findingSeverity})</span>
                    </dd>
                </div>
                <div>
                    <dt className="text-[11px] leading-none text-fg-subtle">Siklus evaluasi berikutnya</dt>
                    <dd className="mt-1.5 text-[15px] leading-[20px] font-bold text-fg">
                        {safe.nextEvaluationDate ? formatDate(safe.nextEvaluationDate) : 'Belum dijadwalkan'}
                    </dd>
                </div>
            </dl>
        </section>
    );
}
