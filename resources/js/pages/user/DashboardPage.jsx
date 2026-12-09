import { lazy, Suspense } from 'react';
import GreetingHero from '../../components/dashboard/GreetingHero';
import QuickAccess from '../../components/dashboard/QuickAccess';
import ReminderList from '../../components/dashboard/ReminderList';
import StatCard from '../../components/dashboard/StatCard';
import AppLayout from '../../components/layout/AppLayout';

const PartnerDistribution = lazy(() => import('../../components/dashboard/PartnerDistribution'));

const quickAccess = [
    { id: 'cari', title: 'Cari Naskah', subtitle: 'MoU / PKS / MoA', href: '/mou', icon: 'qaSearch', iconSize: 39 },
    { id: 'analisis', title: 'Lihat Analisis', subtitle: 'Grafik & capaian', href: '/analisis', icon: 'qaChart', iconSize: 38 },
    { id: 'petunjuk', title: 'Petunjuk', subtitle: 'Panduan pengguna', href: '/panduan-sop', icon: 'qaHelp', iconSize: 44 },
];

/** Beranda User (frame #14). I-13: memakai AppLayout yang sama dengan admin. */
export default function DashboardPage({ layout, stats, reminders, remindersUpdatedAt, partnerMap }) {
    return (
        <AppLayout role="user" user={layout.user} notifications={layout.notifications}>
            {/* Grid Beranda dirancang untuk ≥1040px; di layar sempit digulir mendatar, di layar lebar melebar penuh. */}
            <div className="overflow-x-auto pt-20 pb-1">
                <div className="min-w-[1040px]">
                    <GreetingHero name={layout.user.name} summary={{ before: 'Ada ', highlight: `${stats.expiringAgreements} kerja sama`, after: ' yang perlu perhatianmu bulan ini.' }} />

                    {/* I-17: posisi teks stat card mengikuti layout admin. */}
                    <section aria-label="Ringkasan" className="mt-[17px] grid grid-cols-4 gap-[17.5px]">
                        <StatCard kind="active" label="Kerja Sama Aktif" value={stats.activeAgreements} caption="Naskah masih berlaku" />
                        <StatCard kind="expiring" label="Akan Berakhir" value={stats.expiringAgreements} caption="Berakhir dalam 30 hari" />
                        <StatCard kind="expired" label="Kedaluwarsa" value={stats.expiredAgreements} caption="Masa berlaku sudah lewat" />
                        <StatCard kind="ami" label="Capaian AMI" value={`${stats.amiAchievement}%`} caption="Capaian audit mutu internal" progress={stats.amiAchievement} />
                    </section>

                    <div className="mt-[21.5px] grid grid-cols-[499fr_543fr] gap-4">
                        <div className="flex flex-col gap-[17px]">
                            <ReminderList title="Perlu Perhatian" items={reminders} updatedAt={remindersUpdatedAt} action={{ label: 'Lihat semua →', href: '/mou' }} className="min-h-[335px]" />
                            <QuickAccess items={quickAccess} />
                        </div>
                        <Suspense fallback={<div className="h-[600px] rounded-tile border border-border-soft bg-surface p-6 text-[13px] text-fg-subtle">Memuat peta sebaran mitra...</div>}>
                            <PartnerDistribution mapData={partnerMap} />
                        </Suspense>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
