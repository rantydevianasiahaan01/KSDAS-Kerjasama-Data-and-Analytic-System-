import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import { TYPE_META } from '../../../components/naskah/lib/naskah-utils';
import NaskahUserListPage from '../../../components/naskah/pages/NaskahUserListPage';
import { loadDetails, loadItems, loadParents } from '../../../components/naskah/lib/naskah-store';
import NaskahCommentSection from '../../modul-c/NaskahCommentSection';

/**
 * Modul B — Daftar naskah User (/{mou,pks,ia}?peran=…).
 * Di bawah daftar: panel komentar ketidaksesuaian Modul C (UI-C10, US-5.4); props `naskahComments` dari trait
 * WithNaskahComments di NaskahUserLivewire.
 */
export default function UserListPage({ type, roles, role, items, details, notifications, asOf, options, pdfPages, parents = [], relationNodes = null, discrepancyKinds = [], useApi = false, naskahComments = {} }) {
    const current = roles[role] ?? roles.dekan;

    return (
        <AppLayout role="user" title={TYPE_META[type]?.code} user={{ ...current.user, subtitle: current.subtitle }} notifications={notifications}>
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
                relationNodes={useApi ? relationNodes : null}
                discrepancyKinds={discrepancyKinds}
            />
            <div className="mt-5">
                <NaskahCommentSection type={type} {...naskahComments} />
            </div>
        </AppLayout>
    );
}