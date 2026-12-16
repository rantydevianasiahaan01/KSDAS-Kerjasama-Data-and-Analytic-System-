import '../../../../css/modul-b.css';
import AppLayout from '../../../components/layout/AppLayout';
import { TYPE_META } from '../../../components/naskah/lib/naskah-utils';
import NaskahUserListPage from '../../../components/naskah/pages/NaskahUserListPage';
import { loadDetails, loadItems, loadParents } from '../../../components/naskah/lib/naskah-store';
import NaskahCommentSection from '../../modul-c/NaskahCommentSection';

/**
 * Modul B — Daftar naskah User (/{mou,pks,ia}).
 * Di bawah daftar: panel komentar ketidaksesuaian Modul C (UI-C10, US-5.4); props `naskahComments` dari trait
 * WithNaskahComments di NaskahUserLivewire.
 */
export default function UserListPage({ type, roles, role, viewer = null, items, details, layout = null, notifications, asOf, options, pdfPages, parents = [], relationNodes = null, discrepancyKinds = [], useApi = false, naskahComments = {} }) {
    // `layout` = kerangka dari server (notifikasi asli); `notifications` hanya contoh untuk data mock.
    // `viewer` = akun yang login (Livewire); `roles` hanya contoh untuk data mock.
    const current = viewer ?? roles[role] ?? roles.dekan;

    return (
        <AppLayout role="user" title={TYPE_META[type]?.code} user={{ ...current.user, subtitle: current.subtitle }} notifications={layout?.notifications ?? notifications}>
            <NaskahUserListPage
                key={viewer?.user.id ?? role}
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
            <div id="komentar-naskah" className="mt-5 scroll-mt-20">
                <NaskahCommentSection type={type} {...naskahComments} />
            </div>
        </AppLayout>
    );
}