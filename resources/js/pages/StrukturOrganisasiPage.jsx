import AppLayout from '../components/layout/AppLayout';
import OrgChart, { OrgLegend } from '../components/org/OrgChart';

/** Struktur Organisasi & Dokumen (frame #13), dipakai admin & user. */
export default function StrukturOrganisasiPage({ layout, layoutByRole, role, title, subtitle, period, levels, legend }) {
    const frame = layout ?? layoutByRole[role];

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            <h1 className="mt-[22px] text-[32px] leading-[40px] font-bold text-fg">{title}</h1>
            {/* I-9: subjudul hanya ada di frame dark; ditampilkan di kedua tema. */}
            <p className="mt-1 text-[15px] leading-5 text-fg-muted">{subtitle}</p>

            <p className="mt-[51px] text-center text-[24px] leading-none font-extrabold text-org-1 dark:text-fg">
                Periode {period.start}–{period.end}
            </p>

            <div className="mt-[45px]">
                <OrgChart levels={levels} />
            </div>

            <div className="mt-[50px] pl-1.5">
                <OrgLegend items={legend} />
            </div>
        </AppLayout>
    );
}
