import { useState } from 'react';
import AppLayout from '../../components/layout/AppLayout';
import AnalyticSummaryCharts from '../../components/modul-c/AnalyticSummaryCharts';
import ExportExcelButton from '../../components/modul-c/ExportExcelButton';
import ExportSuccessToast from '../../components/modul-c/ExportSuccessToast';
import lockIcon from '../../components/modul-c/icons/lock.svg';
import MultiProdiContributionTab from '../../components/modul-c/MultiProdiContributionTab';
import ProdiFilterBar, { WaitingForGenerate } from '../../components/modul-c/ProdiFilterBar';
import TopPartnersPanel from '../../components/modul-c/TopPartnersPanel';
import { useToast } from '../../components/ui/Toast';
import {
    ALL,
    crossProgramDocuments,
    describeProgramSelection,
    emptyFilter,
    formatUpdatedAt,
    summarizeDocuments,
    topPartners,
    typeOptions,
} from '../../lib/modul-c/analytics';
import { buildExportUrl, downloadExcel } from '../../lib/modul-c/exportExcel';

function PageHeader({ title }) {
    return (
        <header>
            <h1 className="text-[24px] leading-normal font-bold text-fg">{title}</h1>
            <p className="mt-1 text-[14px] leading-normal text-fg-muted">Data yang ditampilkan mengikuti otorisasi peran Anda.</p>
        </header>
    );
}

/**
 * Pemberitahuan akses, mengikuti komponen "Banner" di Figma KSDAS (frame 125:1485, node 125:1529):
 * ikon gembok 17px, padding 12/16, jarak 10px, sudut 10px, Inter Medium 12,5px.
 * Warna memakai token terdekat (latar #ecebe8 → progress-track, teks #5f6672 → fg-subtle) agar mode gelap ikut.
 */
function AccessNotice({ message }) {
    return (
        <p role="status" className="flex items-start gap-2.5 rounded-control bg-progress-track px-4 py-3 font-inter text-[12.5px] leading-normal font-medium text-fg-subtle">
            <img src={lockIcon} alt="" width={17} height={17} className="shrink-0" />
            <span className="min-w-0 flex-1">{message}</span>
        </p>
    );
}

/**
 * Bar hasil (Figma KSDAS 106:6686): chip "Menampilkan data", waktu Generate ("Diperbarui …"), tombol Ekspor.
 * Chip #e7ecf5 → surface-selected; teks waktu #8a8f99 → fg-subtle. Tombol "Buat Laporan Dikti" menyusul di US-2.14.
 */
function ResultBar({ selection, generatedAt, action }) {
    const shortened = selection.full !== selection.label;

    return (
        <div className="flex items-center gap-2 font-inter">
            <p
                aria-live="polite"
                title={shortened ? selection.full : undefined}
                className="flex min-w-0 items-center gap-[7px] rounded-[20px] bg-surface-selected py-1.5 pr-[13px] pl-3 text-[12px] leading-normal font-semibold text-fg"
            >
                <span aria-hidden="true" className="size-[7px] shrink-0 rounded-full bg-fg" />
                <span className="truncate">Menampilkan data: {selection.label}</span>
                {shortened ? <span className="sr-only">({selection.full})</span> : null}
            </p>
            <p className="ml-auto shrink-0 text-[11.5px] leading-normal text-fg-subtle">Diperbarui {formatUpdatedAt(generatedAt)}</p>
            {action}
        </div>
    );
}

/**
 * Halaman dibuka dari "Lihat Detail" di Beranda (S5-01): alamatnya membawa ?prodi[]=… .
 * Prodi di alamat itu sudah disaring BE (ProdiScope); di sini hanya dicek apakah halaman datang dari tautan tersebut.
 */
const openedFromDetailLink = () => typeof window !== 'undefined' && new URLSearchParams(window.location.search).has('prodi[]');

function AnalysisContent({ title, programs, documents, defaultProgramIds, lockedProgramIds, exportUrl }) {
    const toast = useToast();
    // Hasil Generate terakhir ({ filter, generatedAt }); null = belum pernah Generate (tampil keadaan kosong).
    // Dari "Lihat Detail" hasil langsung tampil tanpa menekan Generate (keputusan Panji 06/12), memakai prodi yang
    // sama dengan yang tercentang di panel filter (prodi terkunci + prodi dari tautan).
    const [applied, setApplied] = useState(() => {
        const startIds = [...new Set([...lockedProgramIds, ...defaultProgramIds])];

        return openedFromDetailLink() && startIds.length > 0 ? { filter: emptyFilter(startIds), generatedAt: new Date() } : null;
    });
    const [exporting, setExporting] = useState(false);
    // Hasil ekspor terakhir untuk notifikasi "Berkas berhasil diunduh" ({ fileName, rowCount }); null = tidak tampil.
    const [exported, setExported] = useState(null);
    const summary = applied ? summarizeDocuments(documents, applied.filter) : null;
    const partners = applied ? topPartners(documents, applied.filter) : [];
    const crossProgram = applied ? crossProgramDocuments(documents, applied.filter, programs) : null;

    // Cara A (sekarang): hitung dari `documents` yang sudah dikirim AnalysisLivewire.
    // Cara B (nanti): ganti isi fungsi ini dengan wire.call('muat', …) di AnalyticsDashboardLivewire
    // + state loading untuk prop `loading`; ProdiFilterBar tidak perlu diubah.
    const runGenerate = (filter) => setApplied({ filter, generatedAt: new Date() });

    // Tombol Ekspor baru tampil setelah Generate. Tanpa exportUrl = data mock (tidak ada di database),
    // jadi isi file tidak akan sama dengan layar.
    const exportBlocked = !exportUrl ? 'Ekspor Excel butuh data dari database.' : summary?.total === 0 ? 'Tidak ada naskah sesuai filter untuk diekspor.' : '';

    // S4-04: unduh .xlsx sesuai filter yang sedang tampil (BE: GET /modul-c/ekspor/naskah, mencatat export_logs).
    const exportExcel = async () => {
        setExporting(true);
        setExported(null);
        try {
            const fileName = await downloadExcel(buildExportUrl(exportUrl, applied.filter));
            // Jumlah baris file = kartu Total (filter sama dengan BE; dicek sama di 5 skenario S4-04).
            setExported({ fileName, rowCount: summary.total });
        } catch (error) {
            // ASUMSI: notifikasi ekspor gagal tidak ada di desain → tetap memakai notifikasi bersama (ui/Toast).
            toast.show(`Ekspor gagal: ${error.message}`);
        } finally {
            setExporting(false);
        }
    };

    return (
        <div className="mt-[22px] flex flex-col gap-5">
            <PageHeader title={title} />

            <ProdiFilterBar
                programs={programs}
                typeOptions={typeOptions(documents)}
                initialValue={emptyFilter(defaultProgramIds)}
                lockedProgramIds={lockedProgramIds}
                onGenerate={runGenerate}
            />

            {summary ? (
                <>
                    <ResultBar
                        selection={describeProgramSelection(programs, applied.filter.programIds)}
                        generatedAt={applied.generatedAt}
                        action={
                            <ExportExcelButton
                                appearance="outline"
                                label="Ekspor Excel"
                                onExport={exportExcel}
                                loading={exporting}
                                disabled={exportBlocked !== ''}
                                disabledReason={exportBlocked}
                            />
                        }
                    />
                    <AnalyticSummaryCharts summary={summary} totalCaption={applied.filter.type === ALL ? 'Semua jenis' : `Jenis ${applied.filter.type}`} showPartnerCharts />
                    {/* Baris desain 106:6785: "Kontribusi per Program Studi" (kiri, menunggu arti dari SA) + Mitra Teratas
                        (kanan). Selama Kontribusi belum ada, Mitra Teratas menempati kolom kiri. */}
                    <div className="grid grid-cols-2 items-start gap-4">
                        <TopPartnersPanel partners={partners} />
                    </div>
                    {/* `key` = waktu Generate, agar "Tampilkan semua" kembali ringkas setiap hasil baru. */}
                    <MultiProdiContributionTab key={applied.generatedAt.getTime()} items={crossProgram.items} total={crossProgram.total} />
                </>
            ) : (
                <WaitingForGenerate />
            )}

            <ExportSuccessToast result={exported} onClose={() => setExported(null)} />
        </div>
    );
}

/**
 * Halaman Analisis Modul C (US-1.1, US-2.13), dipakai admin & user (Figma KSDAS: filter 106:3319, hasil 106:6577).
 * Hasil (bar hasil, kartu, grafik, Mitra Teratas, Naskah Lintas Prodi) tampil setelah Generate, atau langsung bila
 * halaman dibuka dari "Lihat Detail" Beranda (?prodi[]=, S5-01).
 * "Kontribusi per Program Studi" menyusul setelah artinya dikonfirmasi SA. Tab "SPMI / AMI" tidak ada di desain baru (halaman SPMI dibuka
 * dari Beranda admin); hak aksesnya menyusul di US-3.5 bersama AmiRoleGuard (UI-C07).
 * Props dari AnalysisLivewire:
 * - `programs`, `documents`: prodi & naskah dari database (dari mock bila database belum siap).
 * - `defaultProgramIds`: prodi yang langsung tercentang (drill-down dari Beranda, atau prodi sendiri untuk kaprodi/dosen).
 * - `lockedProgramIds`: prodi yang tidak boleh dilepas (kaprodi/dosen: prodinya sendiri); kosong untuk peran lain.
 * - `exportUrl`: alamat ekspor Excel; null saat memakai data mock.
 * - `message`: pesan BE bila pengguna tidak boleh melihat data (mis. akun kaprodi belum terhubung ke prodi);
 *   filter, grafik, dan tombol Export disembunyikan.
 */
export default function AnalysisPage({
    layout,
    layoutByRole,
    role,
    title,
    programs = [],
    documents = [],
    defaultProgramIds = [],
    lockedProgramIds = [],
    exportUrl = null,
    message = null,
}) {
    const frame = layout ?? layoutByRole[role];

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            {message ? (
                <div className="mt-[22px] flex flex-col gap-5">
                    <PageHeader title={title} />
                    <AccessNotice message={message} />
                </div>
            ) : (
                <AnalysisContent
                    title={title}
                    programs={programs}
                    documents={documents}
                    defaultProgramIds={defaultProgramIds}
                    lockedProgramIds={lockedProgramIds}
                    exportUrl={exportUrl}
                />
            )}
        </AppLayout>
    );
}
