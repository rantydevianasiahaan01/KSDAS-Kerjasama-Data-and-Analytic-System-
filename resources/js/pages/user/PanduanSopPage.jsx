import AppLayout from '../../components/layout/AppLayout';
import PanduanSopView from '../../features/panduan-sop/PanduanSopView';

/** Panduan & SOP — User (/panduan-sop). Hanya baca & unduh. */
export default function PanduanSopPage({ layout, layoutByRole, title = 'Panduan & SOP', guides = [] }) {
    const frame = layout ?? layoutByRole.user;

    return (
        <AppLayout role="user" user={frame.user} notifications={frame.notifications} title={title}>
            <PanduanSopView guides={guides} role="user" />
        </AppLayout>
    );
}
