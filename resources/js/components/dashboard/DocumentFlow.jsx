import Panel from './Panel';

/*
 * Posisi dari Figma (panel 499×247), dinyatakan dalam % lebar panel
 * agar diagram ikut menyempit di layar 1280px.
 */
const pct = (px) => `${(px / 499) * 100}%`;
const nodes = [
    { left: pct(18), top: 19, width: pct(134), className: 'rounded-control bg-flow-node', pill: 'bg-flow-pill-bg text-flow-pill-fg', text: 'text-flow-node-fg' },
    { left: pct(176), top: 87, width: pct(143), className: 'rounded-tile border-[3px] border-flow-soft bg-flow-card', pill: 'bg-flow-pill-bg text-flow-pill-fg', text: 'text-flow-pill-fg' },
    { left: pct(343), top: 158, width: pct(143), className: 'rounded-tile bg-flow-soft', pill: 'bg-flow-ia-pill-bg text-flow-ia-pill-fg', text: 'text-flow-soft-fg' },
];
const connectors = [
    { left: pct(84), top: 85, width: 2, height: 34 },
    { left: pct(84), top: 118, width: pct(92), height: 2 },
    { left: pct(247), top: 152, width: 2, height: 39 },
    { left: pct(247), top: 190, width: pct(96), height: 2 },
];

/** Diagram alur dokumen MoU → PKS → IA (Beranda Admin). */
export default function DocumentFlow({ steps }) {
    return (
        <Panel aria-label="Alur dokumen kerja sama" className="relative h-[247px] overflow-hidden">
            {connectors.map((line, index) => (
                <span key={index} aria-hidden="true" className="absolute rounded-full bg-connector" style={line} />
            ))}
            <ol className="contents">
                {steps.slice(0, nodes.length).map((step, index) => {
                    const node = nodes[index];
                    return (
                        <li key={step.code} className={`absolute flex h-[66px] flex-col items-center justify-center gap-1.5 px-1.5 ${node.className}`} style={{ left: node.left, top: node.top, width: node.width }}>
                            <span className={`rounded-full px-2.5 py-0.5 font-inter text-[11px] leading-[14px] font-semibold ${node.pill}`}>{step.code}</span>
                            <span className={`text-center font-inter text-[8px] leading-4 ${node.text}`}>{step.name}</span>
                        </li>
                    );
                })}
            </ol>
        </Panel>
    );
}
