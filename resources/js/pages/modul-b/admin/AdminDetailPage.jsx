import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import { adminProfile } from '../../../mocks/modul-b/peran';
import NaskahDetailPage from '../../../components/naskah/NaskahDetailPage';
import { loadDetails, loadItems, loadParents } from '../../../components/naskah/naskah-store';

/**
 * Modul B — Detail naskah Admin (/admin/{mou,pks,ia}/{id}). Figma MoU 2001:1116, PKS 2001:5681, IA 2001:9647.
 * `id` dari Livewire; data mock + perubahan sesi (simulasi naskah-store).
 */
export default function AdminDetailPage({ type, layout, id, items, details, asOf, options, parents = [] }) {
    const item = loadItems(type, items).find((row) => row.id === id) ?? null;
    const allDetails = loadDetails(type, details);

    return (
        <AppLayout sidebar="modul-b" role="admin" user={{ ...layout.user, ...adminProfile }} notifications={layout.notifications}>
            <NaskahDetailPage type={type} item={item} detail={allDetails[id] ?? null} asOf={asOf} options={options} listHref={`/admin/${type}`} parents={loadParents(parents)} />
        </AppLayout>
    );
}
