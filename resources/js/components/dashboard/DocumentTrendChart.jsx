import { useId, useMemo, useState } from 'react';
import UiIcon from '../icons/UiIcon';
import Panel from './Panel';

const SVG_WIDTH = 720;
const SVG_HEIGHT = 260;
const PAD_LEFT = 36;
const PAD_RIGHT = 18;
const PAD_TOP = 18;
const PAD_BOTTOM = 34;

const numberFormat = new Intl.NumberFormat('id-ID');

/** Grafik tren harian dokumen diunggah dengan navigasi keyboard & mode tabel aksesibel. */
export default function DocumentTrendChart({ title, subtitle, data = [] }) {
    const gradientId = useId();
    const titleId = useId();
    const [activeIndex, setActiveIndex] = useState(null);
    const [viewMode, setViewMode] = useState('chart');

    const chart = useMemo(() => {
        const items = Array.isArray(data) ? data : [];
        const totalSum = items.reduce((acc, item) => acc + (Number(item.total) || 0), 0);
        const validSum = items.reduce((acc, item) => acc + (Number(item.valid) || 0), 0);
        const maxVal = items.reduce((max, item) => Math.max(max, Number(item.total) || 0), 0);
        const yMax = maxVal === 0 ? 4 : Math.ceil(maxVal / 4) * 4;
        const innerW = SVG_WIDTH - PAD_LEFT - PAD_RIGHT;
        const innerH = SVG_HEIGHT - PAD_TOP - PAD_BOTTOM;
        const count = items.length;

        const points = items.map((item, index) => {
            const x = count <= 1 ? PAD_LEFT + innerW / 2 : PAD_LEFT + (index / (count - 1)) * innerW;
            const total = Math.max(0, Number(item.total) || 0);
            const valid = Math.max(0, Number(item.valid) || 0);
            const y = PAD_TOP + innerH - (total / yMax) * innerH;
            return { ...item, total, valid, x, y, index };
        });

        const linePath = points
            .map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x.toFixed(1)} ${point.y.toFixed(1)}`)
            .join(' ');

        const baselineY = PAD_TOP + innerH;
        const areaPath = points.length
            ? `${linePath} L ${points.at(-1).x.toFixed(1)} ${baselineY} L ${points[0].x.toFixed(1)} ${baselineY} Z`
            : '';

        const yTicks = [0, 0.25, 0.5, 0.75, 1].map((ratio) => ({
            value: Math.round(yMax * ratio),
            y: PAD_TOP + innerH - ratio * innerH,
        }));

        const colWidth = count > 0 ? innerW / count : innerW;

        return { items, points, linePath, areaPath, yTicks, baselineY, totalSum, validSum, colWidth };
    }, [data]);

    const activePoint = activeIndex !== null ? chart.points[activeIndex] ?? null : null;

    const handleKeyDown = (event) => {
        const len = chart.points.length;
        if (len === 0) return;

        if (event.key === 'ArrowRight') {
            event.preventDefault();
            setActiveIndex((prev) => (prev === null ? 0 : Math.min(len - 1, prev + 1)));
        } else if (event.key === 'ArrowLeft') {
            event.preventDefault();
            setActiveIndex((prev) => (prev === null ? len - 1 : Math.max(0, prev - 1)));
        } else if (event.key === 'Home') {
            event.preventDefault();
            setActiveIndex(0);
        } else if (event.key === 'End') {
            event.preventDefault();
            setActiveIndex(len - 1);
        } else if (event.key === 'Escape') {
            setActiveIndex(null);
        }
    };

    return (
        <Panel aria-labelledby={titleId} className="flex h-full flex-col overflow-hidden">
            <div className="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4">
                <div className="min-w-0">
                    <h2 id={titleId} className="flex items-center gap-2 text-base font-bold text-fg">
                        <span className="text-info" aria-hidden="true">
                            <UiIcon name="chartArea" size={18} />
                        </span>
                        <span>{title}</span>
                    </h2>
                    {subtitle ? <p className="mt-0.5 text-xs text-fg-muted">{subtitle}</p> : null}
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <span className="shrink-0 rounded-full bg-badge-event-bg px-3 py-1 text-xs font-semibold text-badge-event-fg tabular-nums">
                        {numberFormat.format(chart.totalSum)} dokumen (14 hari)
                    </span>
                    <div role="group" aria-label="Mode tampilan tren harian" className="inline-flex rounded-control-sm border border-border bg-bg p-0.5">
                        <button
                            type="button"
                            aria-pressed={viewMode === 'chart'}
                            onClick={() => setViewMode('chart')}
                            className={`inline-flex items-center gap-1 rounded-[6px] px-2.5 py-1 text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-link ${
                                viewMode === 'chart' ? 'bg-surface text-fg shadow-sm' : 'text-fg-subtle hover:text-fg'
                            }`}
                        >
                            <UiIcon name="chartArea" size={13} />
                            <span>Grafik</span>
                        </button>
                        <button
                            type="button"
                            aria-pressed={viewMode === 'table'}
                            onClick={() => setViewMode('table')}
                            className={`inline-flex items-center gap-1 rounded-[6px] px-2.5 py-1 text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-link ${
                                viewMode === 'table' ? 'bg-surface text-fg shadow-sm' : 'text-fg-subtle hover:text-fg'
                            }`}
                        >
                            <UiIcon name="table" size={13} />
                            <span>Tabel</span>
                        </button>
                    </div>
                </div>
            </div>

            <p className="sr-only">
                Ringkasan {title}: total {numberFormat.format(chart.totalSum)} dokumen diunggah dan {numberFormat.format(chart.validSum)} dokumen tervalidasi dalam {chart.points.length} hari terakhir.
            </p>
            <div className="sr-only" aria-live="polite" aria-atomic="true">
                {activePoint ? `${activePoint.label}: ${activePoint.total} dokumen diunggah, ${activePoint.valid} tervalidasi.` : ''}
            </div>

            <div className="relative flex-1 p-4">
                {chart.points.length === 0 ? (
                    <div className="flex h-[240px] items-center justify-center rounded-item border border-dashed border-border bg-surface-muted/40 text-sm text-fg-muted">
                        Belum ada data tren harian.
                    </div>
                ) : viewMode === 'table' ? (
                    <div className="max-h-[270px] overflow-auto rounded-control-sm border border-border">
                        <table className="w-full text-left text-xs">
                            <caption className="sr-only">Tabel data {title}</caption>
                            <thead className="sticky top-0 border-b border-border bg-surface-muted text-fg">
                                <tr>
                                    <th scope="col" className="px-3 py-2 font-semibold">Tanggal</th>
                                    <th scope="col" className="px-3 py-2 text-right font-semibold">Diunggah</th>
                                    <th scope="col" className="px-3 py-2 text-right font-semibold">Tervalidasi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-divider">
                                {chart.points.map((point) => (
                                    <tr key={point.date} className="hover:bg-surface-muted/50">
                                        <td className="px-3 py-2 font-medium text-fg">{point.label}</td>
                                        <td className="px-3 py-2 text-right font-semibold text-info tabular-nums">{numberFormat.format(point.total)}</td>
                                        <td className="px-3 py-2 text-right font-semibold text-success tabular-nums">{numberFormat.format(point.valid)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : (
                    <div
                        tabIndex={0}
                        role="group"
                        aria-roledescription="grafik interaktif"
                        aria-label={`${title}. Gunakan tombol panah kiri dan kanan untuk menelusuri data per hari, atau beralih ke mode Tabel.`}
                        onFocus={() => {
                            if (activeIndex === null && chart.points.length > 0) {
                                setActiveIndex(chart.points.length - 1);
                            }
                        }}
                        onBlur={() => setActiveIndex(null)}
                        onKeyDown={handleKeyDown}
                        onMouseLeave={() => setActiveIndex(null)}
                        className="relative rounded-control-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                    >
                        <svg
                            viewBox={`0 0 ${SVG_WIDTH} ${SVG_HEIGHT}`}
                            className="h-auto w-full select-none"
                            aria-hidden="true"
                        >
                            <defs>
                                <linearGradient id={gradientId} x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stopColor="var(--ksdas-info)" stopOpacity="0.28" />
                                    <stop offset="100%" stopColor="var(--ksdas-info)" stopOpacity="0.02" />
                                </linearGradient>
                            </defs>

                            {chart.yTicks.map((tick) => (
                                <g key={tick.value}>
                                    <line
                                        x1={PAD_LEFT}
                                        y1={tick.y}
                                        x2={SVG_WIDTH - PAD_RIGHT}
                                        y2={tick.y}
                                        stroke="var(--ksdas-divider)"
                                        strokeDasharray={tick.value === 0 ? undefined : '4 4'}
                                        strokeWidth="1"
                                    />
                                    <text
                                        x={PAD_LEFT - 8}
                                        y={tick.y + 4}
                                        textAnchor="end"
                                        fontSize="11"
                                        fill="var(--ksdas-fg-subtle)"
                                    >
                                        {tick.value}
                                    </text>
                                </g>
                            ))}

                            <path d={chart.areaPath} fill={`url(#${gradientId})`} />
                            <path
                                d={chart.linePath}
                                fill="none"
                                stroke="var(--ksdas-info)"
                                strokeWidth="2.5"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            />

                            {activePoint ? (
                                <line
                                    x1={activePoint.x}
                                    y1={PAD_TOP}
                                    x2={activePoint.x}
                                    y2={chart.baselineY}
                                    stroke="var(--ksdas-link)"
                                    strokeDasharray="3 3"
                                    strokeOpacity="0.65"
                                    strokeWidth="1.5"
                                />
                            ) : null}

                            {chart.points.map((point, index) => {
                                const showXLabel = index === 0 || index === chart.points.length - 1 || index % 2 === 0;
                                const isActive = activeIndex === index;
                                return (
                                    <g key={point.date}>
                                        {showXLabel ? (
                                            <text
                                                x={point.x}
                                                y={SVG_HEIGHT - 10}
                                                textAnchor="middle"
                                                fontSize="11"
                                                fill={isActive ? 'var(--ksdas-fg)' : 'var(--ksdas-fg-subtle)'}
                                                fontWeight={isActive ? '700' : '400'}
                                            >
                                                {point.label}
                                            </text>
                                        ) : null}

                                        {isActive ? (
                                            <circle
                                                cx={point.x}
                                                cy={point.y}
                                                r="9"
                                                fill="none"
                                                stroke="var(--ksdas-link)"
                                                strokeWidth="2.5"
                                            />
                                        ) : null}

                                        <circle
                                            cx={point.x}
                                            cy={point.y}
                                            r={isActive ? 5 : 3}
                                            fill="var(--ksdas-surface)"
                                            stroke="var(--ksdas-info)"
                                            strokeWidth={isActive ? 2.5 : 2}
                                        />

                                        <rect
                                            x={Math.max(PAD_LEFT, point.x - chart.colWidth / 2)}
                                            y={PAD_TOP}
                                            width={chart.colWidth}
                                            height={chart.baselineY - PAD_TOP}
                                            fill="transparent"
                                            className="cursor-pointer"
                                            onMouseEnter={() => setActiveIndex(index)}
                                        />
                                    </g>
                                );
                            })}
                        </svg>

                        {chart.totalSum === 0 && !activePoint ? (
                            <div className="pointer-events-none absolute inset-x-0 top-1/2 flex -translate-y-1/2 justify-center px-4">
                                <span className="rounded-full border border-border bg-surface/95 px-4 py-1.5 text-xs font-medium text-fg-muted shadow-sm">
                                    Belum ada dokumen yang diunggah dalam 14 hari terakhir
                                </span>
                            </div>
                        ) : null}

                        {activePoint ? (
                            <div
                                aria-hidden="true"
                                className="pointer-events-none absolute top-2 right-3 rounded-control border border-border-menu bg-surface px-3 py-2 text-xs shadow-popover"
                            >
                                <p className="font-bold text-fg">{activePoint.label}</p>
                                <p className="mt-0.5 text-fg-muted">
                                    Diunggah: <strong className="text-info tabular-nums">{activePoint.total}</strong> · Valid:{' '}
                                    <strong className="text-success tabular-nums">{activePoint.valid}</strong>
                                </p>
                            </div>
                        ) : null}
                    </div>
                )}
            </div>
        </Panel>
    );
}
