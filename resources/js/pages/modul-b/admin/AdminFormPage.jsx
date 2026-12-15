import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import { TYPE_META } from '../../../components/naskah/lib/naskah-utils';
import { adminProfile } from '../../../mocks/modul-b/peran';
import NaskahForm from '../../../components/naskah/pages/NaskahForm';
import { loadDetails, loadItems } from '../../../components/naskah/lib/naskah-store';

/**
 * Modul B — Catat dan Lanjutkan Draf naskah (/admin/{mou,pks,ia}/catat & /lanjutkan-draf).
 * Ketika `useApi` aktif (Fase 2), data dan simpan/hapus terhubung ke REST API Modul B.
 */
export default function AdminFormPage({ type, layout, id, items, details, options, relationCandidates, draftInfo, useApi = false }) {
    const allItems = useApi ? items : loadItems(type, items);
    const allDetails = useApi ? details : loadDetails(type, details);
    const item = id ? (allItems.find((row) => row.id === id) ?? null) : null;
    const listHref = `/admin/${type}`;

    let content;
    if (id && (!item || !item.isDraft)) {
        content = (
            <div className="py-16 text-center font-inter">
                <p className="text-[14px] font-bold text-fg">{item ? `${id} bukan draf, jadi tidak bisa dilanjutkan dari sini.` : 'Draf tidak ditemukan.'}</p>
                <a href={listHref} className="mt-2 inline-block text-[12.5px] font-bold text-link hover:underline">
                    Kembali ke Daftar
                </a>
            </div>
        );
    } else {
        content = (
            <NaskahForm
                key={id ?? 'baru'}
                type={type}
                item={item}
                detail={item ? (allDetails[item.id] ?? null) : null}
                draftInfo={item ? (draftInfo?.[item.id] ?? null) : null}
                allItems={allItems}
                options={options}
                relationCandidates={relationCandidates}
                listHref={listHref}
                useApi={useApi}
            />
        );
    }

    return (
        <AppLayout role="admin" title={TYPE_META[type]?.code} user={{ ...layout.user, ...adminProfile }} notifications={layout.notifications}>
            {content}
        </AppLayout>
    );
}
