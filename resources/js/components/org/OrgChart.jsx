/** Warna & tipografi per level bagan (Figma frame #13). */
const levelStyles = {
    1: { card: 'bg-org-1 text-org-on', swatch: 'bg-org-1' },
    2: { card: 'bg-org-2 text-org-on', swatch: 'bg-org-2' },
    3: { card: 'bg-org-3 text-org-on', swatch: 'bg-org-3' },
    4: { card: 'bg-org-4 text-org-4-fg', swatch: 'bg-org-4 ring-1 ring-border' },
};

/** Jarak antar-level & posisi garis bus (px dari Figma). */
const connectorSizes = { 2: { height: 81, bus: 42 }, 3: { height: 128, bus: 64 }, 4: { height: 114, bus: 57 } };
const GAPS = { 2: 39, 3: 39, 4: 23 };

function RichText({ parts }) {
    return parts.map((part, index) => (part.strong ? <strong key={index}>{part.text}</strong> : <span key={index}>{part.text}</span>));
}

export function OrgNode({ node, level }) {
    const style = levelStyles[level].card;

    if (level === 1) {
        return (
            <article className={`mx-auto flex min-h-[135px] w-[36.5%] flex-col items-center justify-center rounded-dialog px-[30px] py-6 text-center ${style}`}>
                <p className="font-inter text-[12px] leading-[14px] font-semibold tracking-[0.5px] text-org-eyebrow">{node.title}</p>
                <h3 className="mt-4 font-inter text-[18px] leading-[22px] font-bold">{node.name}</h3>
            </article>
        );
    }

    if (level === 4) {
        return (
            <article className={`flex flex-col rounded-dialog px-2.5 pt-[22px] pb-3.5 text-center ${style}`}>
                <p className="font-inter text-[14px] leading-5 font-semibold tracking-[0.5px] opacity-80">{node.title}</p>
                <h3 className="mt-2.5 font-inter text-[15px] leading-[18px] font-bold">{node.name}</h3>
                <p className="mt-3 font-inter text-[11px] leading-4">
                    <strong>Dekan:</strong> {node.dean}
                </p>
                <ul className="mt-3.5 flex flex-col gap-[5px]" aria-label={`Program studi ${node.name}`}>
                    {node.programs.map((program) => (
                        <li key={program.id} className="flex min-h-8 items-center justify-center rounded-control-sm bg-org-chip px-2 font-inter text-[11px] leading-[14px]">
                            {program.name}
                        </li>
                    ))}
                </ul>
            </article>
        );
    }

    const titleSize = level === 3 ? 'text-[14px] leading-5' : 'text-[12px] leading-[19px] tracking-[0.5px]';
    return (
        <article className={`flex flex-col rounded-dialog px-[18px] pt-[22px] pb-6 ${style}`}>
            <p className={`text-center font-inter ${titleSize} opacity-90`}>
                <span className="font-semibold">{node.title}</span>
                <br />
                {node.subtitle}
            </p>
            <h3 className="mt-3.5 text-center font-inter text-[15px] leading-[18px] font-bold">{node.name}</h3>
            <p className="mt-3 text-justify font-inter text-[12px] leading-4">
                <RichText parts={node.description} />
            </p>
        </article>
    );
}

/** Garis penghubung: dari tengah baris induk turun ke bus, lalu turun ke tiap anak. */
function Connector({ count, level }) {
    const { height, bus } = connectorSizes[level];
    const gap = GAPS[level];
    const firstCenter = `calc((100% - ${(count - 1) * gap}px) / ${count} / 2)`;

    return (
        <div aria-hidden="true" className="relative" style={{ height }}>
            <span className="absolute top-0 left-1/2 w-0.5 -translate-x-1/2 bg-org-line" style={{ height: bus }} />
            <span className="absolute h-0.5 bg-org-line" style={{ top: bus - 1, left: firstCenter, right: firstCenter }} />
            <div className="absolute inset-x-0 bottom-0 grid" style={{ top: bus, gridTemplateColumns: `repeat(${count}, minmax(0, 1fr))`, columnGap: gap }}>
                {Array.from({ length: count }, (_, index) => (
                    <span key={index} className="mx-auto h-full w-0.5 bg-org-line" />
                ))}
            </div>
        </div>
    );
}

/** Bagan berjenjang dari data level (Rektor → Wakil Rektor → Unit → Fakultas/Prodi). */
export default function OrgChart({ levels }) {
    return (
        <div className="overflow-x-auto">
            <div className="min-w-[920px]">
                {levels.map((row, index) => (
                    <section key={row.level} aria-label={`Level ${row.level}`}>
                        {index > 0 ? <Connector count={row.nodes.length} level={row.level} /> : null}
                        {row.level === 1 ? (
                            row.nodes.map((node) => <OrgNode key={node.id} node={node} level={1} />)
                        ) : (
                            <div className="grid items-stretch" style={{ gridTemplateColumns: `repeat(${row.nodes.length}, minmax(0, 1fr))`, columnGap: GAPS[row.level] }}>
                                {row.nodes.map((node) => (
                                    <OrgNode key={node.id} node={node} level={row.level} />
                                ))}
                            </div>
                        )}
                    </section>
                ))}
            </div>
        </div>
    );
}

export function OrgLegend({ items }) {
    return (
        <ul aria-label="Legenda level" className="flex flex-col gap-[22px]">
            {items.map((item) => (
                <li key={item.level} className="flex items-center gap-3">
                    <span aria-hidden="true" className={`size-[26px] rounded-[6px] ${levelStyles[item.level].swatch}`} />
                    <span className="text-[11px] leading-none font-medium text-org-4-fg">{item.label}</span>
                </li>
            ))}
        </ul>
    );
}
