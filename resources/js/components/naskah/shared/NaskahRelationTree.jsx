import { formatShortDate, STATUS_META, statusOf, TYPE_META } from '../lib/naskah-utils';

/**
 * Pohon relasi naskah MoU → PKS → IA, gaya bagan Struktur Organisasi (components/org/OrgChart) versi ringkas:
 * kartu kecil per naskah, garis siku dari induk ke turunannya. Warna kartu memakai token org-* per jenis.
 *
 * Props:
 * - `tree`: hasil buildRelationTree (lib/naskah-relation).
 * - `currentId`: naskah yang sedang dilihat (diberi cincin + label "Naskah ini").
 * - `hrefFor(node)`: alamat detail; null = kartu tidak bisa diklik.
 * - `asOf`: tanggal acuan status.
 */

const TYPE_TONE = {
    mou: { card: 'bg-org-1 text-org-on', chip: 'bg-white/15', swatch: 'bg-org-1' },
    pks: { card: 'bg-org-3 text-org-on', chip: 'bg-white/20 dark:bg-white/10', swatch: 'bg-org-3' },
    ia: { card: 'bg-org-4 text-org-4-fg dark:border dark:border-border-strong', chip: 'bg-org-chip', swatch: 'bg-org-4 ring-1 ring-border' },
};

const LINE = 'bg-org-line/35';

function period(node) {
    if (node.startDate || node.endDate) return `${formatShortDate(node.startDate)} – ${formatShortDate(node.endDate)}`;
    return node.period ?? null;
}

function NodeCard({ node, current, href, asOf }) {
    const tone = TYPE_TONE[node.type] ?? TYPE_TONE.mou;
    const code = TYPE_META[node.type]?.code ?? node.type?.toUpperCase();
    const known = node.title != null;
    const status = known && (node.endDate || node.isDraft || node.startDate) ? statusOf(node, asOf) : null;
    const when = period(node);

    const body = (
        <>
            <span className="flex items-center gap-1.5">
                <span className={`inline-flex h-[16px] items-center rounded-full px-1.5 text-[9.5px] font-bold ${tone.chip}`}>{code}</span>
                <span className="truncate text-[11.5px] font-bold">{node.id}</span>
                {current ? <span className="ml-auto shrink-0 text-[9.5px] font-semibold opacity-85">Naskah ini</span> : null}
            </span>
            <span className="mt-1.5 line-clamp-2 text-[11px] leading-[14px]" title={known ? node.title : undefined}>
                {known ? node.title : 'Belum ada di data'}
            </span>
            {when || status ? (
                <span className="mt-2 flex items-center justify-between gap-1.5">
                    <span className="truncate text-[9.5px] opacity-80">{when}</span>
                    {status ? <span className={`inline-flex h-[15px] shrink-0 items-center rounded-full px-1.5 text-[9px] font-bold ${STATUS_META[status].tone}`}>{STATUS_META[status].label}</span> : null}
                </span>
            ) : null}
        </>
    );

    const className = `flex w-[176px] flex-col rounded-[10px] px-3 py-2.5 text-left shadow-sm ${tone.card} ${current ? 'ring-2 ring-link ring-offset-2 ring-offset-surface' : ''}`;

    if (href && !current) {
        return (
            <a href={href} className={`${className} transition hover:-translate-y-px hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link`}>
                {body}
            </a>
        );
    }
    return (
        <div className={className} aria-current={current ? 'page' : undefined}>
            {body}
        </div>
    );
}

function Branch({ tree, root, first, last, currentId, hrefFor, asOf }) {
    return (
        <li className="relative flex flex-col items-center px-2">
            {root ? null : (
                <>
                    <span aria-hidden="true" className={`absolute top-0 left-1/2 h-4 w-px -translate-x-1/2 ${LINE}`} />
                    {first ? null : <span aria-hidden="true" className={`absolute top-0 right-1/2 left-0 h-px ${LINE}`} />}
                    {last ? null : <span aria-hidden="true" className={`absolute top-0 right-0 left-1/2 h-px ${LINE}`} />}
                </>
            )}
            <div className={root ? '' : 'pt-4'}>
                <NodeCard node={tree.node} current={tree.id === currentId} href={hrefFor?.(tree.node) ?? null} asOf={asOf} />
            </div>
            {tree.children.length ? (
                <>
                    <span aria-hidden="true" className={`h-4 w-px ${LINE}`} />
                    <ul className="flex" aria-label={`Turunan ${tree.id}`}>
                        {tree.children.map((child, index) => (
                            <Branch key={child.id} tree={child} first={index === 0} last={index === tree.children.length - 1} currentId={currentId} hrefFor={hrefFor} asOf={asOf} />
                        ))}
                    </ul>
                </>
            ) : null}
        </li>
    );
}

export function RelationLegend() {
    return (
        <ul aria-label="Legenda jenis naskah" className="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[10.5px] text-fg-subtle">
            {['mou', 'pks', 'ia'].map((type) => (
                <li key={type} className="flex items-center gap-1.5">
                    <span aria-hidden="true" className={`size-3 rounded-[3px] ${TYPE_TONE[type].swatch}`} />
                    {TYPE_META[type].code}
                </li>
            ))}
            <li className="flex items-center gap-1.5">
                <span aria-hidden="true" className="size-3 rounded-[3px] ring-2 ring-link" />
                Naskah ini
            </li>
        </ul>
    );
}

export default function NaskahRelationTree({ tree, currentId, hrefFor, asOf }) {
    if (!tree) return null;

    return (
        <div className="overflow-x-auto pb-1">
            <ul className="mx-auto flex w-max min-w-full justify-center py-2" aria-label="Pohon relasi naskah">
                <Branch tree={tree} root first last currentId={currentId} hrefFor={hrefFor} asOf={asOf} />
            </ul>
        </div>
    );
}
