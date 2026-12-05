import AppLayout from '../../components/layout/AppLayout';
import StrukturOrganisasiView from '../../features/struktur-organisasi/StrukturOrganisasiView';

/** Struktur Organisasi — Admin (/admin/struktur-organisasi): bisa mengelola bagan. */
export default function StrukturOrganisasiPage({ layout, layoutByRole, title = 'Struktur Organisasi', periods }) {
    const frame = layout ?? layoutByRole.admin;

    return (
        <AppLayout role="admin" user={frame.user} notifications={frame.notifications} title={title}>
            <StrukturOrganisasiView periods={periods} canManage actor={frame.user} />
        </AppLayout>
    );
}
