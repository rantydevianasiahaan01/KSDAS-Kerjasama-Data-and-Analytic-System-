/**
 * Kartu Kelengkapan (Figma 2001:1829 kanan bawah, 2001:1116 Detail).
 * `checks`: [{ ok, text }] — ✓ hijau bila terpenuhi, • oranye bila belum. `note`: teks kecil di bawah.
 */
export default function CompletenessCard({ percent, checks, note }) {
    return (
        <section aria-labelledby="judul-kelengkapan" className="rounded-control border border-border bg-surface px-[19px] pt-[17px] pb-[19px]">
            <div className="flex items-baseline justify-between">
                <h2 id="judul-kelengkapan" className="text-[14px] font-bold text-fg">
                    Kelengkapan
                </h2>
                <span className="text-[11px] text-fg-subtle">{percent}%</span>
            </div>
            <div className="mt-3 h-[7px] overflow-hidden rounded-full bg-progress-track" role="progressbar" aria-valuenow={percent} aria-valuemin={0} aria-valuemax={100} aria-label="Kelengkapan">
                <div className="h-full rounded-full bg-success transition-[width]" style={{ width: `${percent}%` }} />
            </div>
            <ul className="mt-3.5 space-y-[7px] text-[11.5px]">
                {checks.map((check) => (
                    <li key={check.text} className={`flex gap-1.5 ${check.ok ? 'text-success' : 'text-(--modul-b-warning-fg)'}`}>
                        <span aria-hidden="true">{check.ok ? '✓' : '•'}</span>
                        {check.text}
                    </li>
                ))}
            </ul>
            {note ? <p className="mt-3 text-[10.5px] leading-[13px] text-fg-subtle">{note}</p> : null}
        </section>
    );
}
