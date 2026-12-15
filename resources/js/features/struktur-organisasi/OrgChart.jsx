import UiIcon from '../../components/icons/UiIcon';
import { levelMeta, LEVELS } from './levels';
import { Connector, FakultasCard, RektorCard, UnitCard, WakilCard } from './OrgCards';

const GAP = 16;
const columns = (count) => ({ gridTemplateColumns: `repeat(${Math.max(count, 1)}, minmax(0, 1fr))`, columnGap: GAP, rowGap: GAP });

/**
 * Isi bagan untuk satu periode.
 * - `levelFilter` = null: pohon lengkap dengan garis penghubung.
 * - `levelFilter` = 'unit' dst.: hanya kartu tingkat itu (admin.pdf hlm. 3).
 * `searchState(level, node)` → { active, match, programIds } untuk meredupkan kartu.
 */
export default function OrgChart({ levels, periodText, levelFilter, compact, searchState, isProgramsOpen, onTogglePrograms, onEdit }) {
    const renderCard = (level, node) => {
        const search = searchState(level, node);
        const common = { node, compact, search, onEdit: onEdit ? () => onEdit(level, node) : null };
        if (level === 'rektor') return <RektorCard key={node.id} {...common} period={periodText} />;
        if (level === 'wakil') return <WakilCard key={node.id} {...common} />;
        if (level === 'unit') return <UnitCard key={node.id} {...common} />;
        return <FakultasCard key={node.id} {...common} programsOpen={isProgramsOpen(node, search)} onTogglePrograms={() => onTogglePrograms(node.id)} matchedPrograms={search.programIds} />;
    };

    if (levelFilter) {
        const nodes = levels[levelFilter];
        return (
            <div className="grid items-stretch" style={columns(Math.min(nodes.length, levelFilter === 'fakultas' ? 4 : 3))}>
                {nodes.map((node) => renderCard(levelFilter, node))}
            </div>
        );
    }

    const visible = LEVELS.filter((level) => levels[level].length);
    return (
        <div>
            {visible.map((level, index) => (
                <section key={level} aria-label={levelMeta[level].label}>
                    {index > 0 ? <Connector count={level === 'rektor' ? 1 : levels[level].length} gap={GAP} /> : null}
                    {level === 'rektor' ? (
                        levels.rektor.map((node) => renderCard('rektor', node))
                    ) : (
                        <div className="grid items-stretch" style={columns(levels[level].length)}>
                            {levels[level].map((node) => renderCard(level, node))}
                        </div>
                    )}
                </section>
            ))}
        </div>
    );
}

/** Keterangan tingkat di bawah bagan; versi satu baris pada mode ringkas (admin.pdf hlm. 4). */
export function OrgLegend({ compact, onExpand }) {
    const items = [
        ...LEVELS.map((level) => ({ key: level, swatch: levelMeta[level].swatch, label: compact ? levelMeta[level].legendShort : levelMeta[level].legend })),
        { key: 'prodi', swatch: 'bg-surface ring-1 ring-border-input', label: 'Program Studi (IA)' },
    ];

    const list = (
        <ul className="flex flex-wrap items-center gap-x-6 gap-y-2.5">
            {items.map((item) => (
                <li key={item.key} className="flex items-center gap-2 text-[11.5px] text-fg-body">
                    <span aria-hidden="true" className={`size-3.5 rounded-[3px] ${item.swatch}`} />
                    {item.label}
                </li>
            ))}
        </ul>
    );

    if (compact) {
        return (
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-tile border border-border-soft bg-bg/60 px-4 py-3">
                {list}
                <button type="button" onClick={onExpand} className="text-[11.5px] font-bold text-fg hover:underline focus-visible:outline-2 focus-visible:outline-link">
                    Klik Mode Ringkas untuk detail penuh
                </button>
            </div>
        );
    }

    return (
        <div className="rounded-tile border border-border-soft bg-bg/60 px-5 py-4">
            <p className="text-[11px] font-bold tracking-[0.4px] text-fg">KETERANGAN TINGKAT STRUKTUR &amp; WEWENANG</p>
            <div className="mt-3 border-b border-divider pb-3.5">{list}</div>
            <p className="mt-3 flex items-start gap-2 text-[11px] leading-4 text-fg-subtle">
                <UiIcon name="info" size={14} className="mt-px text-fg" />
                Bagan bersifat dinamis: perubahan unit atau pejabat oleh Admin otomatis memperbarui tampilan semua pengguna dan tercatat di Audit Log.
            </p>
        </div>
    );
}
