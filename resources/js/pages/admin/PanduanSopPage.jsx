import AppLayout from '../../components/layout/AppLayout';
import PanduanSopView from '../../features/panduan-sop/PanduanSopView';

/** Panduan & SOP — Admin (/admin/panduan-sop). */
export default function PanduanSopPage({ layout, layoutByRole, title = 'Panduan & SOP', guides = [], maxUploadBytes }) {
    const frame = layout ?? layoutByRole.admin;

    return (
        <AppLayout role="admin" user={frame.user} notifications={frame.notifications} title={title}>
            <PanduanSopView guides={guides} maxUploadBytes={maxUploadBytes} role="admin" />
        </AppLayout>
    );
}
