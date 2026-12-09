import { useId, useMemo, useState } from 'react';
import UiIcon from '../icons/UiIcon';
import Panel from './Panel';

const SVG_WIDTH = 560;
const SVG_HEIGHT = 230;
const PAD_LEFT = 34;
const PAD_RIGHT = 16;
const PAD_TOP = 16;
const PAD_BOTTOM = 32;

const numberFormat = new Intl.NumberFormat('id-ID');

/** Grafik batang penambahan dokumen per bulan dengan navigasi keyboard & mode tabel aksesibel. */
export default function MonthlyDocumentsChart({ data = [] }) {
    const titleId = useId();
    const [activeIndex, setActiveIndex] = useState(null);
    const [viewMode, setViewMode] = useState('chart');

    const chart = useMemo(() => {
        const items = Array.isArray(data) ? data : [];
        const totalSum = items.reduce((acc, item) => acc + (Number(item.total) || 0), 0);
        const validSum = items.reduce((acc, item) => acc + (Number(item.valid) || 0), 0);
        const maxVal = items.reduce((max, item) => Math.max(max, Number(item.total) || 0, Number(item.valid) || 0), 0);
        const yMax = maxVal === 0 ? 4 : Math.ceil(maxVal / 4) * 4;
        const innerW = SVG_WIDTH - PAD_LEFT - PAD_RIGHT;
        const innerH = SVG_HEIGHT - PAD_TOP - PAD_BOTTOM;
        const baselineY = PAD_TOP + innerH;
        const slotW = items.length > 0 ? innerW / items.length : innerW;
        const barW = Math.min(18, Math.max(8, slotW * 0.22));

        const groups = items.map((item, index) => {
            const total = Math.max(0, Number(item.total) || 0);
            const valid = Math.max(0, Number(item.valid) || 0);
            const centerX = PAD_LEFT + slotW * index + slotW / 2;
            const totalH = (total / yMax) * innerH;
            const validH = (valid / yMax) * innerH;

            return {
                ...item,
                total,
                valid,
                centerX,
                slotX: PAD_LEFT + slotW * index,
                totalBar: { x: centerX - barW - 2, y: baselineY - totalH, h: totalH },
                validBar: { x: centerX + 2, y: baselineY - validH, h: validH },
            };
        });

        const yTicks = [0, 0.25, 0.5, 0.75, 1].map((ratio) => ({
            value: Math.round(yMax * ratio),
            y: baselineY - ratio * innerH,
        }));

        return { groups, yTicks, baselineY, slotW, barW, totalSum, validSum };
    }, [data]);

    const activeGroup = activeIndex !== null ? chart.groups[activeIndex] ?? null : null;

    const handleKeyDown = (event) => {
        const len = chart.groups.length;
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
                        <span className="text-success" aria-hidden="true">
                            <UiIcon name="chartBar" size={18} />
                        </span>
                        <span>Penambahan Dokumen / Bulan</span>
                    </h2>
                    <p className="mt-0.5 text-xs text-fg-muted">Perbandingan naskah diunggah vs tervalidasi (6 bulan terakhir)</p>
                </div>

                <div className="flex flex-wrap items-center gap-3">
                    {viewMode === 'chart' ? (
                        <div className="flex shrink-0 items-center gap-3 text-xs font-medium text-fg-muted">
                            <span className="inline-flex items-center gap-1.5">
                                <span aria-hidden="true" className="size-2.5 rounded-sm bg-info" />
                                Diunggah
                            </span>
                            <span className="inline-flex items-center gap-1.5">
                                <span aria-hidden="true" className="size-2.5 rounded-sm bg-success" />
                                Tervalidasi
                            </span>
                        </div>
                    ) : null}

                    <div role="group" aria-label="Mode tampilan bulanan" className="inline-flex rounded-control-sm border border-border bg-bg p-0.5">
                        <button
                            type="button"
                            aria-pressed={viewMode === 'chart'}
                            onClick={() => setViewMode('chart')}
                            className={`inline-flex items-center gap-1 rounded-[6px] px-2.5 py-1 text-xs font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-link ${
                                viewMode === 'chart' ? 'bg-surface text-fg shadow-sm' : 'text-fg-subtle hover:text-fg'
                            }`}
                        >
                            <UiIcon name="chartBar" size={13} />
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
                Ringkasan penambahan dokumen bulanan: {numberFormat.format(chart.totalSum)} diunggah dan {numberFormat.format(chart.validSum)} tervalidasi dalam {chart.groups.length} bulan terakhir.
            </p>
            <div className="sr-only" aria-live="polite" aria-atomic="true">
                {activeGroup ? `${activeGroup.label}: ${activeGroup.total} dokumen diunggah, ${activeGroup.valid} tervalidasi.` : ''}
            </div>

            <div className="relative flex-1 p-4">
                {chart.groups.length === 0 ? (
                    <div className="flex h-[220px] items-center justify-center rounded-item border border-dashed border-border bg-surface-muted/40 text-sm text-fg-muted">
                        Belum ada data bulanan.
                    </div>
                ) : viewMode === 'table' ? (
                    <div className="max-h-[250px] overflow-auto rounded-control-sm border border-border">
                        <table className="w-full text-left text-xs">
                            <caption className="sr-only">Tabel data penambahan dokumen per bulan</caption>
                            <thead className="sticky top-0 border-b border-border bg-surface-muted text-fg">
                                <tr>
                                    <th scope="col" className="px-3 py-2 font-semibold">Bulan</th>
                                    <th scope="col" className="px-3 py-2 text-right font-semibold">Diunggah</th>
                                    <th scope="col" className="px-3 py-2 text-right font-semibold">Tervalidasi</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-divider">
                                {chart.groups.map((group) => (
                                    <tr key={group.month} className="hover:bg-surface-muted/50">
                                        <td className="px-3 py-2 font-medium text-fg">{group.label}</td>
                                        <td className="px-3 py-2 text-right font-semibold text-info tabular-nums">{numberFormat.format(group.total)}</td>
                                        <td className="px-3 py-2 text-right font-semibold text-success tabular-nums">{numberFormat.format(group.valid)}</td>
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
                        aria-label="Grafik penambahan dokumen per bulan. Gunakan tombol panah kiri dan kanan untuk menelusuri data per bulan, atau beralih ke mode Tabel."
                        onFocus={() => {
                            if (activeIndex === null && chart.groups.length > 0) {
                                setActiveIndex(chart.groups.length - 1);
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

                            {chart.groups.map((group, index) => {
                                const isActive = activeIndex === index;
                                return (
                                    <g key={group.month}>
                                        {isActive ? (
                                            <rect
                                                x={group.slotX + 4}
                                                y={PAD_TOP}
                                                width={Math.max(0, chart.slotW - 8)}
                                                height={chart.baselineY - PAD_TOP}
                                                rx="6"
                                                fill="var(--ksdas-surface-muted)"
                                                fillOpacity="0.65"
                                                stroke="var(--ksdas-link)"
                                                strokeWidth="2.5"
                                            />
                                        ) : null}

                                        <rect
                                            x={group.totalBar.x}
                                            y={group.totalBar.h > 0 ? group.totalBar.y : chart.baselineY - 2}
                                            width={chart.barW}
                                            height={group.totalBar.h > 0 ? group.totalBar.h : 2}
                                            rx="3"
                                            fill="var(--ksdas-info)"
                                            opacity={group.total > 0 ? 1 : 0.25}
                                        />
                                        <rect
                                            x={group.validBar.x}
                                            y={group.validBar.h > 0 ? group.validBar.y : chart.baselineY - 2}
                                            width={chart.barW}
                                            height={group.validBar.h > 0 ? group.validBar.h : 2}
                                            rx="3"
                                            fill="var(--ksdas-success)"
                                            opacity={group.valid > 0 ? 1 : 0.25}
                                        />

                                        <text
                                            x={group.centerX}
                                            y={SVG_HEIGHT - 10}
                                            textAnchor="middle"
                                            fontSize="11"
                                            fill={isActive ? 'var(--ksdas-fg)' : 'var(--ksdas-fg-subtle)'}
                                            fontWeight={isActive ? '700' : '400'}
                                        >
                                            {group.label}
                                        </text>

                                        <rect
                                            x={group.slotX}
                                            y={PAD_TOP}
                                            width={chart.slotW}
                                            height={chart.baselineY - PAD_TOP}
                                            fill="transparent"
                                            className="cursor-pointer"
                                            onMouseEnter={() => setActiveIndex(index)}
                                        />
                                    </g>
                                );
                            })}
                        </svg>

                        {chart.totalSum === 0 && !activeGroup ? (
                            <div className="pointer-events-none absolute inset-x-0 top-1/2 flex -translate-y-1/2 justify-center px-4">
                                <span className="rounded-full border border-border bg-surface/95 px-4 py-1.5 text-xs font-medium text-fg-muted shadow-sm">
                                    Belum ada penambahan dokumen
                                </span>
                            </div>
                        ) : null}

                        {activeGroup ? (
                            <div
                                aria-hidden="true"
                                className="pointer-events-none absolute top-2 right-3 rounded-control border border-border-menu bg-surface px-3 py-2 text-xs shadow-popover"
                            >
                                <p className="font-bold text-fg">{activeGroup.label}</p>
                                <p className="mt-0.5 text-fg-muted">
                                    Diunggah: <strong className="text-info tabular-nums">{activeGroup.total}</strong> · Tervalidasi:{' '}
                                    <strong className="text-success tabular-nums">{activeGroup.valid}</strong>
                                </p>
                            </div>
                        ) : null}
                    </div>
                )}
            </div>
        </Panel>
    );
}
