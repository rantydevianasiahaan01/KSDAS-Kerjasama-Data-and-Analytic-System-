import AppLayout from '../../components/layout/AppLayout';
import StrukturOrganisasiView from '../../features/struktur-organisasi/StrukturOrganisasiView';

/** Struktur Organisasi — User (/struktur-organisasi): tampilan sama dengan admin, hanya baca. */
export default function StrukturOrganisasiPage({ layout, layoutByRole, title = 'Struktur Organisasi', periods, signatories = [] }) {
    const frame = layout ?? layoutByRole.user;

    return (
        <AppLayout role="user" user={frame.user} notifications={frame.notifications} title={title}>
            <StrukturOrganisasiView periods={periods} signatories={signatories} canManage={false} />
        </AppLayout>
    );
}
