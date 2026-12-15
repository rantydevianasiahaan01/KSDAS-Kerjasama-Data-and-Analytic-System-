import UiIcon from '../icons/UiIcon';
import Panel, { PanelHeader } from './Panel';

const STEP_STYLES = [
    {
        card: 'bg-flow-node border border-transparent',
        pill: 'bg-flow-pill-bg text-flow-pill-fg',
        text: 'text-flow-node-fg',
        count: 'bg-flow-pill-bg text-flow-pill-fg',
    },
    {
        card: 'bg-flow-card border-2 border-flow-soft',
        pill: 'bg-flow-pill-bg text-flow-pill-fg',
        text: 'text-fg',
        count: 'bg-surface-muted text-fg',
    },
    {
        card: 'bg-flow-soft border border-transparent',
        pill: 'bg-flow-ia-pill-bg text-flow-ia-pill-fg',
        text: 'text-flow-soft-fg',
        count: 'bg-surface/80 text-flow-soft-fg',
    },
];

const numberFormat = new Intl.NumberFormat('id-ID');

/** Diagram alur dokumen MoU → PKS → IA responsif dan terbaca pada skala teks besar. */
export default function DocumentFlow({ steps = [] }) {
    const items = (Array.isArray(steps) ? steps : []).slice(0, STEP_STYLES.length);

    return (
        <Panel aria-labelledby="doc-flow-title" className="p-5 sm:p-6">
            <PanelHeader
                id="doc-flow-title"
                title="Alur Dokumen Kerja Sama"
                subtitle="Tahapan MoU → PKS → IA beserta jumlah naskah"
            />

            <ol className="mt-4 flex flex-col gap-2.5">
                {items.map((step, index) => {
                    const style = STEP_STYLES[index] ?? STEP_STYLES[1];
                    const count = typeof step.count === 'number' ? step.count : 0;

                    return (
                        <li key={step.code} className="flex flex-col gap-2">
                            <div className={`flex items-center justify-between gap-3 rounded-tile px-4 py-3 ${style.card}`}>
                                <div className="flex min-w-0 items-center gap-3">
                                    <span className={`inline-flex min-w-[44px] justify-center rounded-full px-2.5 py-0.5 font-inter text-xs font-semibold ${style.pill}`}>
                                        {step.code}
                                    </span>
                                    <span className={`truncate text-xs font-medium sm:text-sm ${style.text}`} title={step.name}>
                                        {step.name}
                                    </span>
                                </div>
                                <span className={`shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold tabular-nums ${style.count}`}>
                                    {numberFormat.format(count)} naskah
                                </span>
                            </div>

                            {index < items.length - 1 ? (
                                <div aria-hidden="true" className="flex justify-center text-connector">
                                    <UiIcon name="chevronDown" size={16} />
                                </div>
                            ) : null}
                        </li>
                    );
                })}
            </ol>
        </Panel>
    );
}
