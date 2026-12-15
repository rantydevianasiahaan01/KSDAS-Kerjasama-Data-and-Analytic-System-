/**
 * Bagian "Manfaat nyata & bukti asesor" menu ⋮ Admin, khusus IA (keputusan PM). Dipakai menu daftar dan halaman Detail.
 * `onBenefit(action)`: 'manfaat' | 'bukti' | 'telusur' (nilai ?buka= halaman Bukti Manfaat Modul C).
 * `dividerBefore`: garis pemisah di atas bagian ini; matikan bila tidak ada item lain di atasnya.
 */
export function benefitActions(onBenefit, { dividerBefore = true } = {}) {
    const open = (action) => () => onBenefit(action);
    return [
        { key: 'benefit', label: 'Catat manfaat nyata', icon: 'm:graduationCap', feature: true, dividerBefore, sectionBefore: 'Manfaat nyata & bukti asesor', onSelect: open('manfaat') },
        { key: 'evidence', label: 'Unggah bukti dukung', icon: 'm:upload', feature: true, onSelect: open('bukti') },
        { key: 'trace', label: 'Telusur bukti asesor', icon: 'm:route', feature: true, onSelect: open('telusur') },
    ];
}
