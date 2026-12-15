import NaskahConfirmDialog from './NaskahConfirmDialog';
import { PESAN_HAPUS_ADA_TURUNAN } from '../../../lib/modul-b-api';

/** Jumlah naskah turunan yang tercatat untuk `item` (dari props `derivatives`). */
function derivativeCount(item) {
    return (item?.derivatives?.pks ?? 0) + (item?.derivatives?.ia ?? 0);
}

/** Konfirmasi Hapus Draft. Draft yang masih punya turunan tidak bisa dihapus (BUG-026, BUG-027). */
export default function DeleteDraftDialog({ item, code, busy, error, onCancel, onConfirm }) {
    const children = derivativeCount(item);
    return (
        <NaskahConfirmDialog
            title={`Hapus Draft ${code}?`}
            danger
            confirmLabel="Hapus"
            busy={busy}
            busyLabel="Menghapus…"
            error={error}
            confirmDisabled={children > 0}
            onCancel={onCancel}
            onConfirm={onConfirm}
        >
            <p>
                <b className="font-bold text-menu-fg">{item.id}</b>
                {item.title ? ` · ${item.title}` : ''}
                {item.partner?.name ? ` · ${item.partner.name}` : ''}
            </p>
            {children > 0 ? (
                <p className="mt-2 font-semibold text-danger-text">{PESAN_HAPUS_ADA_TURUNAN}</p>
            ) : (
                <p className="mt-2">Draft dan berkasnya akan dihapus permanen dan tidak bisa dikembalikan.</p>
            )}
        </NaskahConfirmDialog>
    );
}
