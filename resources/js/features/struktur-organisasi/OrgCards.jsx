import UiIcon from '../../components/icons/UiIcon';

/**
 * Kartu bagan per tingkat (admin.pdf hlm. 2 & 4).
 * Props bersama: `compact` (mode ringkas: tanpa uraian tugas), `onEdit` (admin; null = tanpa tombol),
 * `search` ({ active, match }) untuk meredupkan kartu yang tidak cocok.
 */

function searchClass(search) {
    if (!search?.active) return '';
    return search.match ? 'ring-2 ring-highlight ring-offset-2 ring-offset-surface' : 'opacity-30 saturate-50';
}

function EditButton({ onEdit, label, light = false }) {
    if (!onEdit) return null;
    return (
        <button
            type="button"
            onClick={onEdit}
            aria-label={`Edit ${label}`}
            className={`shrink-0 rounded-[5px] px-2 py-0.5 text-[10.5px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-highlight ${
                light ? 'text-org-4-fg hover:bg-org-chip' : 'bg-white/15 text-org-on hover:bg-white/25'
            }`}
        >
            Edit
        </button>
    );
}

export function RektorCard({ node, period, onEdit, search, compact }) {
    return (
        <article className={`relative mx-auto w-full max-w-[560px] rounded-tile bg-org-1 px-6 pt-4 pb-4 text-center text-org-on transition ${searchClass(search)}`}>
            <div className="absolute top-3 right-3">
                <EditButton onEdit={onEdit} label="Rektor" />
            </div>
            <p className="px-10 text-[10px] font-semibold tracking-[0.6px] text-org-eyebrow">{node.title}</p>
            <h3 className="mt-2 text-[15.5px] leading-5 font-bold">{node.name}</h3>
            {compact ? null : (
                <p className="mx-auto mt-3 inline-flex rounded-full bg-white/10 px-3 py-1 text-[10px] text-org-eyebrow">
                    {node.field} · Periode {period}
                </p>
            )}
        </article>
    );
}

export function WakilCard({ node, onEdit, search, compact }) {
    return (
        <article className={`flex h-full flex-col rounded-tile bg-org-2 px-4 pt-3.5 pb-4 text-org-on transition ${node.pembina ? 'ring-2 ring-highlight' : ''} ${searchClass(search)}`}>
            <div className="flex items-start justify-between gap-2">
                <div className="min-w-0">
                    {node.pembina ? (
                        <>
                            <span className="mb-1.5 inline-flex rounded-full bg-warning-icon-bg px-2 py-0.5 text-[9.5px] font-bold text-warning-icon">Pembina Biro Kerja Sama</span>
                            <p className="text-[9.5px] font-semibold tracking-[0.4px] text-org-eyebrow">
                                {node.title} · <span className="tracking-normal">{node.field}</span>
                            </p>
                        </>
                    ) : (
                        <>
                            <p className="text-[9.5px] font-semibold tracking-[0.4px] text-org-eyebrow">{node.title}</p>
                            <p className="mt-0.5 text-[11.5px] font-bold">{node.field}</p>
                        </>
                    )}
                </div>
                <EditButton onEdit={onEdit} label={node.title} />
            </div>
            <h3 className="mt-2 text-[13.5px] leading-[18px] font-bold">{node.name}</h3>
            {compact || !node.duties ? null : <p className="mt-2.5 border-t border-white/15 pt-2.5 text-[11px] leading-4 text-org-eyebrow">{node.duties}</p>}
        </article>
    );
}

export function UnitCard({ node, onEdit, search, compact }) {
    return (
        <article className={`flex h-full flex-col rounded-tile bg-org-3 px-4 pt-3.5 pb-4 text-org-on transition ${node.emphasis ? 'ring-2 ring-org-1' : ''} ${searchClass(search)}`}>
            <div className="flex items-start justify-between gap-2">
                <p className="min-w-0 text-[9.5px] font-semibold tracking-[0.4px] text-org-on/85">{node.title}</p>
                <EditButton onEdit={onEdit} label={node.name} />
            </div>
            <h3 className="mt-1 text-[13.5px] leading-[18px] font-bold">{node.name}</h3>
            {node.subtitle ? <p className="mt-0.5 text-[11px] text-org-on/85">{node.subtitle}</p> : null}
            {compact || !node.duties ? null : <p className="mt-2.5 border-t border-white/20 pt-2.5 text-[11px] leading-4 text-org-on/85">{node.duties}</p>}
        </article>
    );
}

/**
 * Kartu fakultas + daftar prodi yang bisa dibuka/tutup.
 * Mode penuh: judul "Program Studi (N) ⌄" + chip prodi. Mode ringkas: tombol "Program Studi (N) ›".
 */
export function FakultasCard({ node, onEdit, search, compact, programsOpen, onTogglePrograms, matchedPrograms }) {
    const listId = `prodi-${node.id}`;
    const count = node.programs.length;
    let chevron = programsOpen ? 'chevronUp' : 'chevronDown';
    if (compact) chevron = programsOpen ? 'chevronDown' : 'chevronRight';

    return (
        <article className={`flex h-full flex-col rounded-tile border border-transparent bg-org-4 px-3.5 pt-3 pb-3.5 text-org-4-fg transition dark:border-border-input ${searchClass(search)}`}>
            <div className="flex items-center justify-between gap-2">
                <span className="rounded-full bg-org-chip px-2 py-0.5 text-[9px] font-bold tracking-[0.4px]">FAKULTAS</span>
                <EditButton onEdit={onEdit} label={node.name} light />
            </div>
            <h3 className="mt-2 min-h-8 text-[12.5px] leading-4 font-bold">{node.name}</h3>
            <p className="mt-1.5 text-[10.5px] leading-[14px]">
                <strong className="block">Dekan:</strong>
                {node.dean}
            </p>

            <div className={compact ? 'mt-auto pt-3' : 'mt-3 border-t border-org-4-fg/15 pt-2.5'}>
                <button
                    type="button"
                    onClick={onTogglePrograms}
                    aria-expanded={programsOpen}
                    aria-controls={listId}
                    className={`flex w-full items-center justify-between gap-2 text-left text-[11px] font-bold focus-visible:outline-2 focus-visible:outline-link ${
                        compact ? 'rounded-[7px] bg-org-chip px-2.5 py-2 hover:brightness-95' : 'rounded-[5px] py-0.5 hover:underline'
                    }`}
                >
                    Program Studi ({count})
                    <UiIcon name={chevron} size={14} />
                </button>
                {programsOpen ? (
                    <ul id={listId} className="mt-2 flex flex-col gap-1.5" aria-label={`Program studi ${node.name}`}>
                        {node.programs.map((program) => (
                            <li
                                key={program.id}
                                className={`flex min-h-8 items-center justify-center rounded-[7px] bg-org-chip px-2 py-1 text-center text-[11px] leading-[14px] font-semibold ${
                                    matchedPrograms?.has(program.id) ? 'ring-2 ring-highlight' : ''
                                }`}
                            >
                                {program.name}
                            </li>
                        ))}
                        {count === 0 ? <li className="text-center text-[10.5px] italic opacity-75">Belum ada program studi.</li> : null}
                    </ul>
                ) : null}
            </div>
        </article>
    );
}

/** Garis penghubung antar-tingkat: turun dari induk ke bus, lalu turun ke tiap kolom anak. */
export function Connector({ count, gap }) {
    const firstCenter = `calc((100% - ${(count - 1) * gap}px) / ${count} / 2)`;

    return (
        <div aria-hidden="true" className="relative h-9">
            <span className="absolute top-0 left-1/2 h-[18px] w-px -translate-x-1/2 bg-connector" />
            {count > 1 ? <span className="absolute top-[18px] h-px bg-connector" style={{ left: firstCenter, right: firstCenter }} /> : null}
            <span className="absolute top-[15px] left-1/2 size-[7px] -translate-x-1/2 rounded-full bg-org-1" />
            <div className="absolute inset-x-0 top-[18px] bottom-0 grid" style={{ gridTemplateColumns: `repeat(${count}, minmax(0, 1fr))`, columnGap: gap }}>
                {Array.from({ length: count }, (_, index) => (
                    <span key={index} className="mx-auto h-full w-px bg-connector" />
                ))}
            </div>
        </div>
    );
}
