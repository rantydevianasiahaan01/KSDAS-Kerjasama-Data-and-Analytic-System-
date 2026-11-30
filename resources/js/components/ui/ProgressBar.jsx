/** Bar progres horizontal. `value` 0–100. Warna lewat kelas token. */
export default function ProgressBar({ value, label, trackClass = 'bg-progress-track', fillClass = 'bg-success-strong', className = 'h-[17px]' }) {
    const clamped = Math.max(0, Math.min(100, value));

    return (
        <div role="progressbar" aria-label={label} aria-valuemin={0} aria-valuemax={100} aria-valuenow={clamped} className={`w-full overflow-hidden rounded-full ${trackClass} ${className}`}>
            <div className={`h-full rounded-full ${fillClass}`} style={{ width: `${clamped}%` }} />
        </div>
    );
}

/** Daftar bar berlabel; panjang bar = nilai / nilai terbesar. */
export function BarList({ items, label }) {
    const max = Math.max(...items.map((item) => item.value), 1);

    return (
        <ul aria-label={label} className="flex flex-col gap-[26px]">
            {items.map((item) => (
                <li key={item.id} className="grid grid-cols-[104px_1fr_48px] items-center">
                    <span className="text-[13.5px] leading-none text-fg">{item.label}</span>
                    <ProgressBar value={(item.value / max) * 100} label={item.label} trackClass="bg-track" fillClass="bg-bar" className="h-2.5" />
                    <span className="text-right text-[14px] leading-none font-bold text-fg">{item.value}</span>
                </li>
            ))}
        </ul>
    );
}
