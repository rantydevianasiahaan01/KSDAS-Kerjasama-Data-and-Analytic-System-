/**
 * Lencana perpanjangan naskah (audit siklus hidup #8), dari `item.renewalStatus` (v_naskah.status_perpanjangan):
 * - 'Proses perpanjangan': perpanjangan sudah dicatat tetapi masih Draft (hanya untuk Admin).
 * - 'Diperpanjang': perpanjangan sudah Aktif / berjalan.
 * Ukuran & bentuk sama dengan badge status (h-17, rounded-full, 10.5px bold) agar sejajar di kolom Status.
 * `adminView = false` (User): perpanjangan Draft tidak ditampilkan karena Draft hanya terlihat Admin.
 */
export const RENEWAL_META = {
    'Proses perpanjangan': { label: 'Proses perpanjangan', tone: 'bg-(--modul-b-draft-bg) text-(--modul-b-draft-fg)' },
    Diperpanjang: { label: 'Diperpanjang', tone: 'bg-flow-pill-bg text-flow-pill-fg' },
};

/** Status perpanjangan yang boleh tampil untuk peran ini, atau null. */
export function visibleRenewal(item, adminView = true) {
    const meta = RENEWAL_META[item?.renewalStatus];
    if (!meta) return null;
    if (!adminView && item.renewalStatus !== 'Diperpanjang') return null;
    return item.renewalStatus;
}

/** Kode naskah perpanjangan (DOC-n) dari daftar naskah jenis yang sama, atau id database bila tidak ditemukan. */
export function renewalId(item, items = []) {
    if (!item?.renewalDbId) return null;
    return items.find((row) => row.dbId === item.renewalDbId)?.id ?? String(item.renewalDbId);
}

export default function RenewalBadge({ item, adminView = true, className = '' }) {
    const status = visibleRenewal(item, adminView);
    if (!status) return null;
    const meta = RENEWAL_META[status];
    return <span className={`inline-flex h-[17px] items-center rounded-full px-2 text-[10.5px] font-bold whitespace-nowrap ${meta.tone} ${className}`}>{meta.label}</span>;
}
