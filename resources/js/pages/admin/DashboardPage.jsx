import DocumentFlow from '../../components/dashboard/DocumentFlow';
import GreetingHero from '../../components/dashboard/GreetingHero';
import PartnerDistribution from '../../components/dashboard/PartnerDistribution';
import ReminderList from '../../components/dashboard/ReminderList';
import SpmiPanel from '../../components/dashboard/SpmiPanel';
import StatCard from '../../components/dashboard/StatCard';
import AppLayout from '../../components/layout/AppLayout';

/** Beranda Admin (frame #2 & #3). */
export default function DashboardPage({ layout, stats, reminders, remindersUpdatedAt, documentFlow, partnerMap, spmi }) {
    return (
        <AppLayout role="admin" user={layout.user} notifications={layout.notifications}>
            {/* Grid Beranda dirancang untuk ≥1040px; di layar sempit digulir mendatar, di layar lebar melebar penuh. */}
            <div className="overflow-x-auto pt-20 pb-1">
                <div className="min-w-[1040px]">
                    <GreetingHero
                        name={layout.user.name}
                        summary={{ before: 'Ada ', highlight: `${stats.expiringAgreements} kerja sama yang akan berakhir`, after: ' yang perlu ditindaklanjuti hari ini.' }}
                    />

                    <section aria-label="Ringkasan" className="mt-[17px] grid grid-cols-4 gap-[17.5px]">
                        <StatCard kind="active" label="Kerja Sama Aktif" value={stats.activeAgreements} caption="Naskah masih berlaku" />
                        <StatCard kind="expired" label="Kedaluwarsa" value={stats.expiredAgreements} caption="Sudah lewat masa berlaku" />
                        <StatCard kind="pic" label="PIC Aktif" value={stats.activePics} caption="Penanggung jawab kerja sama" />
                        <StatCard kind="expiring" label="Akan Berakhir" value={stats.expiringAgreements} caption="Perlu ditindaklanjuti" />
                    </section>

                    <div className="mt-[21.5px] grid grid-cols-[499fr_543fr] gap-[18px]">
                        <div className="flex flex-col gap-[22px]">
                            <ReminderList title="Informasi Pengingat" items={reminders} updatedAt={remindersUpdatedAt} className="min-h-[342px]" />
                            <DocumentFlow steps={documentFlow} />
                        </div>
                        <PartnerDistribution mapData={partnerMap} />
                    </div>

                    <div className="mt-[17px]">
                        <SpmiPanel data={spmi} />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
