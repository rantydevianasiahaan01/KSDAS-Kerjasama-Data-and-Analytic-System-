import { formatDate } from '../../lib/format';
import ProgressBar from '../ui/ProgressBar';

const percent = (value) => `${Number(value.toFixed(1))}%`;

/** Panel "Persentase Capaian SPMI / AMI & Status Ketercapaian" (Beranda Admin). */
export default function SpmiPanel({ data }) {
    const metPercent = (data.standardsMet / data.standardsTotal) * 100;

    return (
        <section aria-labelledby="spmi-title" className="rounded-hero border border-border bg-surface px-[52px] pt-[27px] pb-[34px]">
            <div className="flex items-start justify-between gap-4">
                <h2 id="spmi-title" className="text-[18px] leading-[22px] font-semibold text-fg">
                    Persentase Capaian SPMI / AMI &amp; Status Ketercapaian
                </h2>
                <a href={data.detailHref} className="shrink-0 pt-1 text-[13px] leading-none font-bold text-link hover:underline">
                    Lihat detail →
                </a>
            </div>

            <div className="mt-[54px] grid grid-cols-[100px_1fr_auto] items-center gap-x-[15px] pl-[3px]">
                <span className="text-[12px] leading-none font-semibold text-fg">Capaian AMI</span>
                <ProgressBar value={data.amiAchievement} label="Capaian AMI" />
                <span className="w-[44px] text-right font-inter text-[14px] leading-none font-bold text-success-strong">{percent(data.amiAchievement)}</span>
            </div>

            <dl className="mt-[37px] ml-[170px] grid grid-cols-3 gap-x-6">
                <div>
                    <dt className="text-[11px] leading-none text-fg-subtle">Standar terpenuhi</dt>
                    <dd className="mt-[3px] text-[18px] leading-[21px] font-bold text-fg">
                        {data.standardsMet} / {data.standardsTotal} <span className="text-success-strong">({percent(metPercent)})</span>
                    </dd>
                </div>
                <div>
                    <dt className="text-[11px] leading-none text-fg-subtle">Temuan terbuka</dt>
                    <dd className="mt-[3px] text-[18px] leading-[21px] font-bold text-attention">
                        {String(data.openFindings).padStart(2, '0')} <span className="text-fg-subtle">({data.findingSeverity})</span>
                    </dd>
                </div>
                <div>
                    <dt className="text-[11px] leading-none text-fg-subtle">Siklus evaluasi berikutnya</dt>
                    <dd className="mt-[5px] text-[16px] leading-[18px] font-bold text-fg">{formatDate(data.nextEvaluationDate)}</dd>
                </div>
            </dl>
        </section>
    );
}
