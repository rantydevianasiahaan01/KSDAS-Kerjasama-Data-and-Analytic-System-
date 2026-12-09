import UiIcon from '../icons/UiIcon';
import ProgressBar from '../ui/ProgressBar';
import Panel from './Panel';

const numberFormat = new Intl.NumberFormat('id-ID');

/** Ringkasan distribusi dokumen berdasarkan jenis naskah & status validasi. */
export default function DocumentTypeBreakdown({ types = [], validation = { valid: 0, pending: 0, rejected: 0 } }) {
    const items = Array.isArray(types) ? types : [];
    const maxCount = Math.max(...items.map((item) => Number(item.count) || 0), 0);

    return (
        <Panel aria-labelledby="doc-type-title" className="flex h-full flex-col overflow-hidden">
            <div className="border-b border-border px-5 py-4">
                <h2 id="doc-type-title" className="flex items-center gap-2 text-base font-bold text-fg">
                    <span className="text-danger" aria-hidden="true">
                        <UiIcon name="folder" size={18} />
                    </span>
                    <span>Dokumen per Jenis Naskah</span>
                </h2>
                <p className="mt-0.5 text-xs text-fg-muted">Distribusi naskah LoI, MoU, MoA, PKS, CA, dan IA</p>
            </div>

            <div className="flex flex-1 flex-col justify-between p-5">
                {items.length === 0 ? (
                    <div className="flex flex-1 items-center justify-center rounded-item border border-dashed border-border bg-surface-muted/40 py-10 text-sm text-fg-muted">
                        Belum ada jenis naskah terdaftar.
                    </div>
                ) : (
                    <ul className="space-y-3.5" aria-label="Jumlah dokumen berdasarkan jenis naskah">
                        {items.map((item) => {
                            const count = Math.max(0, Number(item.count) || 0);
                            const percent = maxCount > 0 ? (count / maxCount) * 100 : 0;
                            return (
                                <li key={item.code} className="space-y-1.5">
                                    <div className="flex items-center justify-between gap-2 text-xs">
                                        <div className="flex min-w-0 items-center gap-2">
                                            <span className="inline-flex min-w-[44px] justify-center rounded-full bg-surface-muted px-2 py-0.5 font-inter text-xs font-bold text-fg">
                                                {item.code}
                                            </span>
                                            <span className="truncate text-fg-muted" title={item.label}>
                                                {item.label}
                                            </span>
                                        </div>
                                        <span className="shrink-0 font-bold text-fg tabular-nums">{numberFormat.format(count)}</span>
                                    </div>
                                    <ProgressBar
                                        value={percent}
                                        label={`${item.code} ${count} dokumen`}
                                        trackClass="bg-track"
                                        fillClass="bg-info"
                                        className="h-2"
                                    />
                                </li>
                            );
                        })}
                    </ul>
                )}

                <ul
                    aria-label="Ringkasan status validasi dokumen"
                    className="mt-5 grid grid-cols-3 gap-2 border-t border-divider pt-4"
                >
                    <li className="rounded-control bg-badge-active-bg px-2.5 py-2 text-center">
                        <p className="text-xs font-medium text-badge-active-fg">Valid</p>
                        <p className="mt-0.5 text-sm font-bold text-badge-active-fg tabular-nums">
                            {numberFormat.format(Number(validation?.valid) || 0)}
                        </p>
                    </li>
                    <li className="rounded-control bg-warning-soft px-2.5 py-2 text-center">
                        <p className="text-xs font-medium text-warning-icon">Menunggu</p>
                        <p className="mt-0.5 text-sm font-bold text-warning-icon tabular-nums">
                            {numberFormat.format(Number(validation?.pending) || 0)}
                        </p>
                    </li>
                    <li className="rounded-control bg-danger-soft px-2.5 py-2 text-center">
                        <p className="text-xs font-medium text-danger">Ditolak</p>
                        <p className="mt-0.5 text-sm font-bold text-danger tabular-nums">
                            {numberFormat.format(Number(validation?.rejected) || 0)}
                        </p>
                    </li>
                </ul>
            </div>
        </Panel>
    );
}
