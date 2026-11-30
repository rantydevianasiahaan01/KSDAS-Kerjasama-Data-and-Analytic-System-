const PLOT_HEIGHT = 140;

/** Bar chart vertikal satu seri. Nilai ditulis di atas tiap batang. `items`: [{ id, label, value }]. */
export default function ColumnChart({ items, label }) {
    const max = Math.max(...items.map((item) => item.value), 1);

    return (
        <ol aria-label={label} className="flex items-end">
            {items.map((item) => (
                <li key={item.id} title={`${item.label}: ${item.value}`} className="group flex min-w-0 flex-1 flex-col-reverse items-center">
                    <span className="w-full border-t border-divider pt-2 text-center text-[12.5px] leading-none text-fg-muted">{item.label}</span>
                    <span aria-hidden="true" className="w-11 max-w-[60%] rounded-t-[4px] bg-bar group-hover:opacity-80" style={{ height: `${(item.value / max) * PLOT_HEIGHT}px` }} />
                    <span className="mb-2 text-[14px] leading-none font-bold text-fg">{item.value}</span>
                </li>
            ))}
        </ol>
    );
}
