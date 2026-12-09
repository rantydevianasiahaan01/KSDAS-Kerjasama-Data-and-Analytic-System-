import AppLayout from '../../components/layout/AppLayout';
import PanduanSopView from '../../features/panduan-sop/PanduanSopView';

/** Panduan & SOP — User (/panduan-sop). Pintasan diarahkan ke menu milik user. */
export default function PanduanSopPage({ layout, layoutByRole, title = 'Panduan & SOP', tabs, guides = [] }) {
    const frame = layout ?? layoutByRole.user;

    return (
        <AppLayout role="user" user={frame.user} notifications={frame.notifications} title={title}>
            <PanduanSopView tabs={tabs} guides={guides} role="user" />
        </AppLayout>
    );
}
