import { lazy, Suspense } from 'react';
import GreetingHero from '../../components/dashboard/GreetingHero';
import StatCard from '../../components/dashboard/StatCard';
import AppLayout from '../../components/layout/AppLayout';

const PartnerDistribution = lazy(() => import('../../components/dashboard/PartnerDistribution'));

/** Beranda User (frame #14). I-13: memakai AppLayout yang sama dengan admin. */
export default function DashboardPage({ layout, stats, partnerMap }) {
    return (
        <AppLayout role="user" user={layout.user} notifications={layout.notifications}>
            {/* Responsif: kartu 1 kolom (HP) → 2 (sm) → 3 (xl); peta tampil lebar penuh di bawah ringkasan. */}
            <div className="pt-20 pb-1">
                <GreetingHero name={layout.user.name} summary={{ before: 'Saat ini terdapat ', highlight: `${stats.activeAgreements} kerja sama aktif`, after: ' yang sedang berjalan.' }} />

                {/* I-17: posisi teks stat card mengikuti layout admin. */}
                <section aria-label="Ringkasan" className="mt-[17px] grid grid-cols-1 gap-[17.5px] sm:grid-cols-2 xl:grid-cols-3">
                    <StatCard kind="active" label="Kerja Sama Aktif" value={stats.activeAgreements} caption="Naskah masih berlaku" />
                    <StatCard kind="expired" label="Kedaluwarsa" value={stats.expiredAgreements} caption="Masa berlaku sudah lewat" />
                    <StatCard kind="ami" label="Capaian AMI" value={`${stats.amiAchievement}%`} caption="Capaian audit mutu internal" progress={stats.amiAchievement} />
                </section>

                <div className="mt-[21.5px]">
                    <Suspense fallback={<div className="h-[680px] rounded-tile border border-border-soft bg-surface p-6 text-[13px] text-fg-subtle">Memuat peta sebaran mitra...</div>}>
                        <PartnerDistribution mapData={partnerMap} className="w-full" mapClassName="h-[520px] lg:h-[600px]" />
                    </Suspense>
                </div>
            </div>
        </AppLayout>
    );
}
