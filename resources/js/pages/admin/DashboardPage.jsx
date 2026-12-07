import AdminKpiCard from '../../components/dashboard/AdminKpiCard';
import AdminWelcomeBanner from '../../components/dashboard/AdminWelcomeBanner';
import DocumentFlow from '../../components/dashboard/DocumentFlow';
import DocumentTrendChart from '../../components/dashboard/DocumentTrendChart';
import DocumentTypeBreakdown from '../../components/dashboard/DocumentTypeBreakdown';
import MonthlyDocumentsChart from '../../components/dashboard/MonthlyDocumentsChart';
import PartnerDistribution from '../../components/dashboard/PartnerDistribution';
import ReminderList from '../../components/dashboard/ReminderList';
import SpmiPanel from '../../components/dashboard/SpmiPanel';
import AppLayout from '../../components/layout/AppLayout';

const EMPTY_STATS = {
    totalDocuments: 0,
    uploadedToday: 0,
    uploadedThisMonth: 0,
    activeAgreements: 0,
    pendingValidation: 0,
    totalFiles: 0,
    expiringAgreements: 0,
    expiredAgreements: 0,
    activePics: 0,
};

/** Beranda Admin KSDAS — ringkasan dokumen kerja sama dari database. */
export default function DashboardPage({ layout, stats, charts, reminders, remindersUpdatedAt, documentFlow, partnerMap, spmi }) {
    const safeStats = { ...EMPTY_STATS, ...(stats ?? {}) };
    const numberFormat = new Intl.NumberFormat('id-ID');

    return (
        <AppLayout role="admin" user={layout.user} notifications={layout.notifications}>
            <div className="space-y-5 pt-6 pb-2">
                <AdminWelcomeBanner
                    name={layout.user.name}
                    expiringCount={safeStats.expiringAgreements}
                    totalDocuments={safeStats.totalDocuments}
                />

                <section aria-label="Ringkasan dokumen kerja sama" className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <AdminKpiCard
                        label="Dokumen Diunggah Hari Ini"
                        value={safeStats.uploadedToday}
                        badgeText={`${numberFormat.format(safeStats.uploadedThisMonth)} bln ini`}
                        badgeIcon="trendingUp"
                        icon="upload"
                        tone="info"
                    />
                    <AdminKpiCard
                        label="Total Dokumen Naskah"
                        value={safeStats.totalDocuments}
                        badgeText={`${numberFormat.format(safeStats.activeAgreements)} Kerja sama aktif`}
                        badgeIcon="check"
                        icon="fileText"
                        tone="success"
                    />
                    <AdminKpiCard
                        label="Menunggu Validasi"
                        value={safeStats.pendingValidation}
                        badgeText={`${numberFormat.format(safeStats.totalFiles)} Berkas terunggah`}
                        badgeIcon="shieldCheck"
                        icon="clock"
                        tone="warning"
                    />
                    <AdminKpiCard
                        label="Akan Berakhir (30 Hari)"
                        value={safeStats.expiringAgreements}
                        badgeText={`${numberFormat.format(safeStats.expiredAgreements)} Kedaluwarsa`}
                        badgeIcon="alertTriangle"
                        icon="alertTriangle"
                        tone="danger"
                    />
                </section>

                <div className="grid grid-cols-1 gap-5 xl:grid-cols-12">
                    <div className="xl:col-span-8">
                        <DocumentTrendChart
                            title="Tren Dokumen Diunggah / Hari"
                            subtitle="Total naskah kerja sama yang diunggah ke sistem dalam 14 hari terakhir"
                            data={charts?.dailyUploads ?? []}
                        />
                    </div>
                    <div className="xl:col-span-4">
                        <DocumentTypeBreakdown
                            types={charts?.documentsByType ?? []}
                            validation={charts?.validationSummary ?? { valid: 0, pending: 0, rejected: 0 }}
                        />
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div className="lg:col-span-6">
                        <MonthlyDocumentsChart data={charts?.monthlyDocuments ?? []} />
                    </div>
                    <div className="lg:col-span-6">
                        <ReminderList
                            title="Informasi Pengingat"
                            items={reminders ?? []}
                            updatedAt={remindersUpdatedAt}
                            className="h-full min-h-[300px]"
                        />
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-5 lg:grid-cols-12">
                    <div className="lg:col-span-7">
                        <PartnerDistribution mapData={partnerMap} className="h-full" />
                    </div>
                    <div className="flex flex-col gap-5 lg:col-span-5">
                        <DocumentFlow steps={documentFlow ?? []} />
                        <SpmiPanel data={spmi} />
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
