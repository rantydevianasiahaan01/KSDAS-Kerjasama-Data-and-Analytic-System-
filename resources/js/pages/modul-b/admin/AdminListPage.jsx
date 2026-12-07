import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import { adminProfile } from '../../../mocks/modul-b/peran';
import NaskahListPage from '../../../components/naskah/NaskahListPage';

/**
 * Modul B — Daftar naskah Admin (/admin/{mou,pks}). `type` dari mock (Fase 1) atau Livewire (Fase 2).
 * Figma MoU 2001:6/2001:44 dst.; PKS 2001:4576 dst.
 */
export default function AdminListPage({ type, layout, items, asOf, options, useApi = false }) {
    return (
        <AppLayout sidebar="modul-b" role="admin" user={{ ...layout.user, ...adminProfile }} notifications={layout.notifications}>
            <NaskahListPage type={type} items={items} asOf={asOf} options={options} detailBase={`/admin/${type}`} useApi={useApi} />
        </AppLayout>
    );
}