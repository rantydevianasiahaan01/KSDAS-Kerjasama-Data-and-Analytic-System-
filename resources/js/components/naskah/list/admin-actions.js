/** Aksi Admin per status naskah (Draft, Aktif/Akan berakhir, Nonaktif). Dipakai menu ⋮ daftar dan halaman Detail. */
export function adminActionsFor(status, { onDetail, onDelete, onContinueDraft, onAddendum, onEdit, onRenew, renewal, onOpenRenewal }) {
    if (status === 'draft') {
        return [
            { key: 'draft', label: 'Lanjutkan Draft', icon: 'm:pencilLine', onSelect: onContinueDraft },
            { key: 'delete', label: 'Hapus', icon: 'm:trashLine', tone: 'danger', dividerBefore: true, onSelect: onDelete },
        ];
    }
    const detail = { key: 'detail', label: 'Lihat Detail', icon: '/images/ksdas/menu-eye.png', iconSize: 17, minor: true, onSelect: onDetail };
    if (status === 'nonaktif') {
        if (renewal) {
            const label = renewal === 'Proses perpanjangan' ? 'Lanjutkan perpanjangan' : 'Lihat perpanjangan';
            return [detail, { key: 'renewal', label, icon: '/images/ksdas/menu-perpanjang.png', dividerBefore: true, onSelect: onOpenRenewal }];
        }
        return [detail, { key: 'renew', label: 'Perpanjang', icon: '/images/ksdas/menu-perpanjang.png', dividerBefore: true, onSelect: onRenew }];
    }
    return [
        { key: 'addendum', label: 'Adendum', icon: '/images/ksdas/menu-adendum.png', onSelect: onAddendum },
        { key: 'edit', label: 'Edit', icon: '/images/ksdas/menu-edit.png', iconSize: 20, minor: true, dividerBefore: true, onSelect: onEdit },
        { ...detail, dividerBefore: true },
    ];
}
