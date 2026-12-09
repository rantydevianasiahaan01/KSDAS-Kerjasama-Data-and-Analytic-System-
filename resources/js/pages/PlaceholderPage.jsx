import AppLayout from '../components/layout/AppLayout';

/** K-3: halaman di sidebar yang belum punya frame Figma. Tidak mengarang isi. */
export default function PlaceholderPage({ layout, layoutByRole, role, title }) {
    const frame = layout ?? layoutByRole[role];

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            <h1 className="mt-[22px] text-[32px] leading-[40px] font-bold text-fg">{title}</h1>
            <section className="mt-8 flex min-h-[320px] flex-col items-center justify-center rounded-table border-[1.5px] border-dashed border-border-input bg-surface px-6 text-center">
                <p className="text-[17px] font-bold text-fg">Halaman dalam pengembangan</p>
                <p className="mt-2 max-w-[420px] text-[13px] leading-5 text-fg-muted">Desain halaman ini belum tersedia di Figma. Konten akan ditambahkan setelah desainnya disetujui.</p>
            </section>
        </AppLayout>
    );
}
