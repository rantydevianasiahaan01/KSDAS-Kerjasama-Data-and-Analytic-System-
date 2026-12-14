import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import { TYPE_META } from '../../../components/naskah/lib/naskah-utils';
import { adminProfile } from '../../../mocks/modul-b/peran';
import NaskahDetailPage from '../../../components/naskah/pages/NaskahDetailPage';
import { loadDetails, loadItems, loadParents } from '../../../components/naskah/lib/naskah-store';

/**
 * Modul B — Detail naskah Admin (/admin/{mou,pks,ia}/{id}).
 * Ketika `useApi` aktif (Fase 2), data diambil langsung dari PostgreSQL via Livewire.
 */
export default function AdminDetailPage({ type, layout, id, items, details, asOf, options, parents = [], relationNodes = null, useApi = false }) {
    const resolvedItems = useApi ? items : loadItems(type, items);
    const resolvedDetails = useApi ? details : loadDetails(type, details);
    const resolvedParents = useApi ? parents : loadParents(parents);
    const item = resolvedItems.find((row) => row.id === id) ?? null;

    return (
        <AppLayout role="admin" title={TYPE_META[type]?.code} user={{ ...layout.user, ...adminProfile }} notifications={layout.notifications}>
            <NaskahDetailPage type={type} item={item} detail={resolvedDetails[id] ?? null} items={resolvedItems} asOf={asOf} options={options} listHref={`/admin/${type}`} parents={resolvedParents} relationNodes={useApi ? relationNodes : null} />
        </AppLayout>
    );
}