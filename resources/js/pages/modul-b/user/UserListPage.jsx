import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import NaskahUserListPage from '../../../components/naskah/NaskahUserListPage';
import { loadDetails, loadItems, loadParents } from '../../../components/naskah/naskah-store';

/**
 * Modul B — Daftar naskah User (/{mou,pks,ia}?peran=…).
 */
export default function UserListPage({ type, roles, role, items, details, notifications, asOf, options, pdfPages, parents = [], discrepancyKinds = [], useApi = false }) {
    const current = roles[role] ?? roles.dekan;

    return (
        <AppLayout sidebar="modul-b" role="user" user={{ ...current.user, subtitle: current.subtitle }} notifications={notifications}>
            <NaskahUserListPage
                key={role}
                type={type}
                items={useApi ? items : loadItems(type, items)}
                details={useApi ? details : loadDetails(type, details)}
                role={current}
                asOf={asOf}
                options={options}
                pdfPages={pdfPages}
                parents={useApi ? parents : loadParents(parents)}
                discrepancyKinds={discrepancyKinds}
            />
        </AppLayout>
    );
}