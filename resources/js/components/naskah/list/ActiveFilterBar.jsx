import NaskahIcon from '../shared/NaskahIcon';
import { relationFilterFor, STATUS_META } from '../lib/naskah-utils';

/** Ringkasan filter per kelompok, mis. "Status: Aktif, Akan berakhir" dan "Fakultas: FITE". */
export function describeFilters(filters, options, type = 'mou') {
    const relation = relationFilterFor(type);
    const label = (list, ids, key = 'label') => list.filter((item) => ids.includes(item.id)).map((item) => item[key]).join(', ');
    const groups = [];
    if (filters.statuses.length) groups.push({ key: 'statuses', text: `Status: ${filters.statuses.map((key) => STATUS_META[key].label).join(', ')}`, clear: { statuses: [] } });
    if (filters.startYear || filters.endYear) groups.push({ key: 'years', text: `Masa berlaku: ${filters.startYear || '…'}–${filters.endYear || '…'}`, clear: { startYear: '', endYear: '' } });
    if (filters.derivatives.length) groups.push({ key: 'derivatives', text: `${relation.label}: ${label(relation.options, filters.derivatives)}`, clear: { derivatives: [] } });
    if (filters.fakultasIds.length) {
        const names = [filters.fakultasIds.includes('institusi') ? 'Institusi' : null, label(options.fakultas, filters.fakultasIds, 'code') || null].filter(Boolean).join(', ');
        groups.push({ key: 'fakultas', text: `Fakultas: ${names}`, clear: { fakultasIds: [], prodiId: '' } });
    }
    if (filters.prodiId) {
        const prodi = options.fakultas.flatMap((item) => item.prodi).find((item) => item.id === filters.prodiId);
        groups.push({ key: 'prodi', text: `Prodi: ${prodi?.label ?? filters.prodiId}`, clear: { prodiId: '' } });
    }
    if (filters.fields.length) groups.push({ key: 'fields', text: `Bidang mitra: ${label(options.bidangMitra, filters.fields)}`, clear: { fields: [] } });
    if (filters.origins.length) groups.push({ key: 'origins', text: `Asal mitra: ${label(options.asalMitra, filters.origins)}`, clear: { origins: [] } });
    return groups;
}

/** Baris "Filter aktif:" + chip per kelompok (✕) + "Hapus semua filter" (Figma 2001:1653). */
export default function ActiveFilterBar({ groups, onRemove, onClearAll }) {
    return (
        <div className="flex flex-wrap items-center gap-1.5 font-inter">
            <span className="text-[11.5px] text-fg-subtle">Filter aktif:</span>
            {groups.map((group) => (
                <span key={group.key} className="inline-flex h-[23px] items-center gap-1.5 rounded-full border border-(--modul-b-chip-border) bg-surface pr-1.5 pl-2.5 text-[11.5px] font-bold text-menu-fg">
                    {group.text}
                    <button type="button" aria-label={`Hapus filter ${group.text}`} onClick={() => onRemove(group.clear)} className="inline-flex size-4 items-center justify-center rounded-full hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                        <NaskahIcon name="x" size={11} strokeWidth={2.2} />
                    </button>
                </span>
            ))}
            <button type="button" onClick={onClearAll} className="ml-1 text-[12px] font-bold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link">
                Hapus semua filter
            </button>
        </div>
    );
}
