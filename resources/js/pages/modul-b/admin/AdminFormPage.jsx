import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import { adminProfile } from '../../../mocks/modul-b/peran';
import NaskahForm from '../../../components/naskah/NaskahForm';
import { loadDetails, loadItems } from '../../../components/naskah/naskah-store';

/**
 * Modul B — Catat dan Lanjutkan Draf naskah (/admin/{mou,pks}/catat, /admin/{mou,pks}/{id}/lanjutkan-draf).
 * Figma: 2001:1829, 2001:2002 (Catat); 2001:2229, 2001:2419 (Lanjutkan Draf).
 * `id` dari Livewire: kosong = Catat baru. Props lain dari resources/js/mocks/modul-b/{mou,pks}-form.js (Fase 1).
 */
export default function AdminFormPage({ type, layout, id, items, details, options, relationCandidates, draftInfo }) {
    const allItems = loadItems(type, items);
    const allDetails = loadDetails(type, details);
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
                draftInfo={item ? (draftInfo[item.id] ?? null) : null}
                allItems={allItems}
                options={options}
                relationCandidates={relationCandidates}
                listHref={listHref}
            />
        );
    }

    return (
        <AppLayout sidebar="modul-b" role="admin" user={{ ...layout.user, ...adminProfile }} notifications={layout.notifications}>
            {content}
        </AppLayout>
    );
}
