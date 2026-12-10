import UiIcon from '../../components/icons/UiIcon';
import AppLayout from '../../components/layout/AppLayout';

/** Halaman menu yang belum dibangun (MoU, PKS, IA, Analisis, SPMI & AMI), dipakai admin & user. */
export default function PlaceholderPage({ layout, layoutByRole, role, title }) {
    const frame = layout ?? layoutByRole[role];

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications} title={title}>
            <h1 className="mt-2 text-[24px] leading-8 font-extrabold text-fg">{title}</h1>
            <section className="mt-5 flex min-h-[360px] flex-col items-center justify-center rounded-card border-[1.5px] border-dashed border-border-input bg-surface px-6 py-12 text-center">
                <span aria-hidden="true" className="flex size-14 items-center justify-center rounded-full bg-warning-soft text-warning-icon">
                    <UiIcon name="alertTriangle" size={26} />
                </span>
                <p className="mt-4 text-[18px] font-bold text-fg">Masih dalam tahap pengembangan</p>
                <p className="mt-2 max-w-[440px] text-[13px] leading-5 text-fg-muted">
                    Fitur {title} sedang dikembangkan dan akan segera tersedia. Sementara itu, silakan gunakan menu lain yang sudah aktif.
                </p>
                <a
                    href={role === 'admin' ? '/admin/dashboard' : '/dashboard'}
                    className="mt-6 inline-flex h-10 items-center rounded-control-sm bg-primary px-4 text-[12.5px] font-semibold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                >
                    Kembali ke Beranda
                </a>
            </section>
        </AppLayout>
    );
}
