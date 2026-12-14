import { STATUS_META } from '../lib/naskah-utils';

/**
 * Chip status di atas tabel (Figma: "Semua 8 · Aktif 5 · Akan berakhir 1 · Nonaktif 1 · Draft 1").
 * Jumlah dihitung dari data (I-10). Chip terpilih ditandai border tegas.
 */
export default function StatusChipTabs({ statuses, counts, total, value, onChange, labelFor }) {
    const tabs = [{ key: 'semua', label: 'Semua', count: total, tone: 'bg-(--modul-b-chip-bg) text-(--modul-b-chip-fg)' }, ...statuses.map((key) => ({ key, label: labelFor?.(key) ?? STATUS_META[key].label, count: counts[key] ?? 0, tone: STATUS_META[key].tone }))];

    return (
        <div role="tablist" aria-label="Saring menurut status" className="flex flex-wrap gap-1.5">
            {tabs.map((tab) => {
                const selected = value === tab.key;
                return (
                    <button
                        key={tab.key}
                        type="button"
                        role="tab"
                        aria-selected={selected}
                        onClick={() => onChange(tab.key)}
                        className={`inline-flex h-[23px] items-center rounded-full border px-[11px] font-inter text-[11px] leading-none whitespace-nowrap focus-visible:outline-2 focus-visible:outline-link ${tab.tone} ${
                            selected ? 'border-(--modul-b-chip-fg)' : 'border-transparent hover:border-(--modul-b-chip-border)'
                        }`}
                    >
                        {tab.label} {tab.count}
                    </button>
                );
            })}
        </div>
    );
}
