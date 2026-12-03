import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import NaskahUserListPage from '../../../components/naskah/NaskahUserListPage';
import { loadDetails, loadItems, loadParents } from '../../../components/naskah/naskah-store';

/**
 * Modul B — Daftar naskah User (/{mou,pks}?peran=…). Figma MoU 2001:12615–14781, PKS 2001:15058–17947.
 * `role` dari Livewire (`?peran=`, preview Fase 1). Fase 2: peran dari login (UserApi::getMe).
 */
export default function UserListPage({ type, roles, role, items, details, notifications, asOf, options, pdfPages, parents = [], discrepancyKinds = [] }) {
    const current = roles[role] ?? roles.dekan;

    return (
        <AppLayout role="user" user={current.user} notifications={notifications}>
            <NaskahUserListPage
                key={role}
                type={type}
                items={loadItems(type, items)}
                details={loadDetails(type, details)}
                role={current}
                asOf={asOf}
                options={options}
                pdfPages={pdfPages}
                parents={loadParents(parents)}
                discrepancyKinds={discrepancyKinds}
            />
        </AppLayout>
    );
}
