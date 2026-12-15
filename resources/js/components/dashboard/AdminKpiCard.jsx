import { useId } from 'react';
import UiIcon from '../icons/UiIcon';

const TONES = {
    info: {
        badge: 'bg-badge-event-bg text-badge-event-fg',
        iconBox: 'bg-badge-event-bg text-badge-event-fg',
    },
    success: {
        badge: 'bg-badge-active-bg text-success',
        iconBox: 'bg-badge-active-bg text-success',
    },
    warning: {
        badge: 'bg-warning-soft text-warning-icon',
        iconBox: 'bg-warning-soft text-warning-icon',
    },
    danger: {
        badge: 'bg-danger-soft text-danger',
        iconBox: 'bg-danger-soft text-danger',
    },
};

const numberFormat = new Intl.NumberFormat('id-ID');

/** Kartu KPI ringkasan dokumen dengan sub-badge, landmark semantik, dan dukungan reduce-motion. */
export default function AdminKpiCard({ label, value = 0, badgeText, badgeIcon, icon, tone = 'info' }) {
    const titleId = useId();
    const palette = TONES[tone] ?? TONES.info;
    const formattedValue = numberFormat.format(Number(value) || 0);

    return (
        <article
            aria-labelledby={titleId}
            className="rounded-card border border-border bg-surface p-5 transition-transform duration-200 hover:-translate-y-0.5 hover:shadow-popover motion-reduce:transition-none motion-reduce:hover:translate-y-0"
        >
            <div className="flex items-center justify-between gap-3">
                <div className="min-w-0">
                    <h2 id={titleId} className="truncate text-sm font-medium text-fg-muted" title={label}>
                        {label}
                    </h2>
                    <p className="mt-1 text-3xl leading-tight font-bold text-fg tabular-nums">
                        {formattedValue}
                        <span className="sr-only"> ({badgeText})</span>
                    </p>
                    <span className={`mt-2 inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ${palette.badge}`}>
                        {badgeIcon ? <UiIcon name={badgeIcon} size={12} /> : null}
                        <span className="truncate">{badgeText}</span>
                    </span>
                </div>

                <div
                    aria-hidden="true"
                    className={`flex size-[52px] shrink-0 items-center justify-center rounded-xl ${palette.iconBox}`}
                >
                    <UiIcon name={icon} size={24} />
                </div>
            </div>
        </article>
    );
}
