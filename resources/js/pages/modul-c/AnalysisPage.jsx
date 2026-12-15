import { useEffect, useEffectEvent, useId, useRef, useState } from 'react';
import { useWire } from '../../bridge/wire';
import AppLayout from '../../components/layout/AppLayout';
import { AccessNotice } from '../../components/modul-c/AmiRoleGuard';
import AnalysisResultsTable from '../../components/modul-c/AnalysisResultsTable';
import AnalyticSummaryCharts from '../../components/modul-c/AnalyticSummaryCharts';
import AssetIcon from '../../components/modul-c/AssetIcon';
import DiktiReportModal from '../../components/modul-c/DiktiReportModal';
import ExportExcelButton from '../../components/modul-c/ExportExcelButton';
import ExportSuccessToast from '../../components/modul-c/ExportSuccessToast';
import MapPinMitra from '../../components/modul-c/MapPinMitra';
import MultiProdiContributionTab, { ProgramContributionPanel } from '../../components/modul-c/MultiProdiContributionTab';
import ProdiFilterBar, { WaitingForGenerate } from '../../components/modul-c/ProdiFilterBar';
import reportWhiteIcon from '../../components/modul-c/icons/report-white.svg';
import TopPartnersPanel from '../../components/modul-c/TopPartnersPanel';
import Button from '../../components/ui/Button';
import { useToast } from '../../components/ui/Toast';
import {
    ALL,
    buildAnalysisResult,
    describeProgramSelection,
    documentDetailHref,
    emptyFilter,
    formatUpdatedAt,
    fromServerFilter,
    partnerInitials,
    resultsPage,
    toServerFilter,
    typeOptions,
} from '../../lib/modul-c/analytics';
import { spmiPageUrl } from '../../lib/modul-c/ami';
import { reportPageUrl } from '../../lib/modul-c/dikti';
import { buildExportUrl, downloadExcel } from '../../lib/modul-c/exportExcel';

const OFFLINE = 'Koneksi ke server belum siap. Muat ulang halaman.';
const LOAD_FAILED = 'Data analisis gagal dimuat.';
/** ASUMSI: teks gagal memuat halaman tabel rincian (tidak ada di desain). */
const RESULTS_FAILED = 'Halaman rincian naskah gagal dimuat.';

/**
 * Judul & subjudul (Figma KSDAS 363:7906). Judul dari PreviewController ("Analisis & Pelaporan").
 * `withGenerateHint` = false saat filter disembunyikan (pesan akses dari BE), karena kalimat "Pilih prodi lalu tekan
 * Generate." tidak berlaku (ASUMSI: keadaan ini tidak ada di desain).
 */
function PageHeader({ title, withGenerateHint = true }) {
    return (
        <header>
            <h1 className="text-[24px] leading-normal font-bold text-fg">{title}</h1>
            <p className="mt-1 text-[14px] leading-normal text-fg-muted">
                Ringkasan dan analitik kerja sama per program studi.{withGenerateHint ? ' Pilih prodi lalu tekan Generate.' : ''}
            </p>
        </header>
    );
}

/**
 * Bar hasil (Figma KSDAS 363:8174): chip "Menampilkan data", waktu Generate ("Diperbarui …"), tombol Ekspor,
 * "Buat Laporan Dikti" (US-2.14), dan "Lihat SPMI & AMI →". Chip #e7ecf5 → surface-selected; teks waktu #8a8f99 → fg-subtle.
 */
function ResultBar({ selection, generatedAt, action }) {
    const shortened = selection.full !== selection.label;

    return (
        <div className="flex items-center gap-2 font-inter max-lg:flex-wrap">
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

/** Alasan tombol Laporan Dikti mati untuk peran selain Admin & Kaprodi (sama dengan ModulCAccess::DIKTI_MESSAGE di BE). */
const DIKTI_FORBIDDEN = 'Laporan Dikti hanya dapat dibuat oleh Admin atau Kaprodi.';

/**
 * Tombol "Buat Laporan Dikti" (Figma KSDAS 126:2130): navy + ikon report 15 putih, Inter SemiBold 13, padding 10/18.
 * Memakai ui/Button primary md bersama (41 px, sudut 8; desain 36 px, sudut 9 → beda dicatat untuk UI/UX).
 */
function DiktiReportButton({ onClick, disabledReason }) {
    const reasonId = useId();

    return (
        <>
            <Button
                className="px-[18px] font-inter text-[13px]"
                onClick={onClick}
                disabled={disabledReason !== ''}
                aria-haspopup="dialog"
                aria-describedby={disabledReason ? reasonId : undefined}
                title={disabledReason || undefined}
            >
                <AssetIcon icon={{ src: reportWhiteIcon, box: 15, width: 15, height: 15 }} />
                Buat Laporan Dikti
            </Button>
            {disabledReason ? (
                <span id={reasonId} className="sr-only">
                    {disabledReason}
                </span>
            ) : null}
        </>
    );
}

/**
 * Tautan "Lihat SPMI & AMI →" (Figma KSDAS 363:8189): navy #112b55 (= primary), tinggi 36, sudut 10, padding 16,
 * Plus Jakarta Sans Medium 14 (`font-sans` ditulis karena bar hasil memakai font-inter). Berupa tautan <a> karena
 * berpindah halaman (ui/Button hanya <button>); warnanya sama dengan ui/Button primary agar mode gelap ikut.
 * ASUMSI: desain hanya menampilkan tampilan admin; tautan juga tampil untuk peran lain karena halaman SPMI & AMI
 * terbuka untuk semua peran dan membatasi isinya sendiri (capaian untuk admin, wr, dekan, kaprodi sesuai keputusan PM 14/12; carry-over untuk semua, US-3.1).
 */
function SpmiPageLink() {
    const href = typeof window !== 'undefined' ? spmiPageUrl(window.location) : undefined;

    return (
        <a
            href={href}
            className="inline-flex h-9 shrink-0 items-center justify-center rounded-control border border-primary-border bg-primary px-4 font-sans text-[14px] leading-5 font-medium whitespace-nowrap text-on-primary transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
        >
            {/* Satu span agar teks & panah satu baris teks (bukan dua item flex); panah tidak dibacakan pembaca layar. */}
            <span>
                Lihat SPMI & AMI <span aria-hidden="true">→</span>
            </span>
        </a>
    );
}

/**
 * Halaman dibuka dari "Lihat Detail" di Beranda (S5-01): alamatnya membawa ?prodi[]=… .
 * Prodi di alamat itu sudah disaring BE (ProdiScope); di sini hanya dicek apakah halaman datang dari tautan tersebut.
 */
const openedFromDetailLink = () => typeof window !== 'undefined' && new URLSearchParams(window.location.search).has('prodi[]');

function AnalysisContent({
    role,
    title,
    programs,
    documents,
    serverTypeOptions,
    academicYears,
    defaultAcademicYear,
    partnerMap,
    defaultProgramIds,
    lockedProgramIds,
    exportUrl,
    canGenerateDikti,
}) {
    const toast = useToast();
    const getWire = useWire();
    // Mode database (`exportUrl` dikirim AnalysisLivewire); tanpa itu = data contoh (mock) tanpa server.
    const live = Boolean(exportUrl);
    // Dibuka dari "Lihat Detail" Beranda: hasil langsung dimuat tanpa menekan Generate (keputusan Panji 06/12), memakai
    // prodi yang sama dengan yang tercentang di panel filter (prodi terkunci + prodi dari tautan). null = tidak.
    const [startFilter] = useState(() => {
        const startIds = [...new Set([...lockedProgramIds, ...defaultProgramIds])];

        return openedFromDetailLink() && startIds.length > 0 ? emptyFilter(startIds, defaultAcademicYear) : null;
    });
    // Hasil Generate terakhir ({ filter, serverFilter, generatedAt, result }); `result` berbentuk kontrak H3 (muat /
    // buildAnalysisResult), `filter` = filter yang benar-benar dipakai server (untuk chip & ekspor), `serverFilter` = filter
    // itu persis seperti jawaban muat() (dikirim lagi ke muatRincian; null untuk data contoh). null = belum pernah Generate.
    // Hasil disimpan sekali per Generate, tidak dihitung ulang setiap render.
    const [applied, setApplied] = useState(null);
    const [loading, setLoading] = useState(startFilter !== null);
    // Nomor permintaan terakhir: jawaban yang lebih lama diabaikan bila Generate ditekan lagi sebelum selesai.
    const requestRef = useRef(0);
    // Tabel rincian (H10): true = halaman lain sedang dimuat; nomor permintaan halaman terakhir (jawaban lama diabaikan).
    const [pageLoading, setPageLoading] = useState(false);
    const pageRequestRef = useRef(0);
    const [exporting, setExporting] = useState(false);
    // Hasil ekspor terakhir untuk notifikasi "Berkas berhasil diunduh" ({ fileName, rowCount }); null = tidak tampil.
    const [exported, setExported] = useState(null);
    // Modal Laporan Dikti (UI-C06): isian prodi & periode, lalu keadaan proses selama pindah ke halaman laporan.
    const contentRef = useRef(null);
    const [dikti, setDikti] = useState({ open: false, phase: 'form', value: { prodiId: '', academicYearId: '' } });
    const result = applied?.result ?? null;
    const summary = result?.summary ?? null;

    /**
     * Sumber hasil Generate (H3 tahap 2) → { filter, result }.
     * - Mode database: AnalysisLivewire::muat(toServerFilter(filter)). Server menyaring prodi (ProdiScope) dan menghitung
     *   semua angka; `filter` jawaban dipakai untuk chip & ekspor. Gagal = { ok: false, message, errors } → `message`
     *   (bila akun tidak punya akses, `errors` kosong; penolakan 403 juga berupa pesan, H5 menunggu PM).
     * - Data contoh (mock): dihitung di browser dari `documents` mock, karena tidak ada server.
     */
    const loadResult = async (filter) => {
        if (!live) return { filter, serverFilter: null, result: buildAnalysisResult(documents, filter, programs) };
        const wire = getWire();
        if (!wire) throw new Error(OFFLINE);
        const response = await wire.call('muat', toServerFilter(filter));
        if (!response?.ok) throw new Error(response?.message || LOAD_FAILED);
        const { summary, topPartners, crossProgram, contribution, mapCounts, results = null } = response;

        return {
            filter: fromServerFilter(response.filter, academicYears),
            serverFilter: response.filter,
            result: { summary, topPartners, crossProgram, contribution, mapCounts, results },
        };
    };

    // Minta hasil lalu simpan hasil terakhir; `loading` = "Memuat…" di tombol Generate (prop ProdiFilterBar).
    // ASUMSI: keadaan gagal tidak ada di desain → pesan memakai notifikasi bersama (ui/Toast), hasil sebelumnya tetap.
    const fetchResult = async (filter) => {
        const request = ++requestRef.current;
        try {
            const next = await loadResult(filter);
            if (request !== requestRef.current) return;
            setApplied({ filter: next.filter, serverFilter: next.serverFilter, generatedAt: new Date(), result: next.result });
        } catch (error) {
            if (request !== requestRef.current) return;
            toast.show(error?.message || LOAD_FAILED);
        } finally {
            if (request === requestRef.current) setLoading(false);
        }
    };

    const runGenerate = (filter) => {
        setLoading(true);
        return fetchResult(filter);
    };

    /**
     * Pindah halaman tabel rincian (H10). Mode database: AnalysisLivewire::muatRincian(filter jawaban muat() terakhir,
     * halaman) → { ok, results }; data contoh: dihitung di browser. Hasil hanya dipasang bila Generate belum diganti
     * (`current === snapshot`) dan ini permintaan halaman terakhir. ASUMSI: gagal → ui/Toast, halaman lama tetap.
     */
    const changeResultsPage = async (page) => {
        const snapshot = applied;
        if (!snapshot) return;
        const request = ++pageRequestRef.current;
        setPageLoading(true);
        try {
            let results;
            if (!live) {
                results = resultsPage(documents, snapshot.filter, programs, page);
            } else {
                const wire = getWire();
                if (!wire) throw new Error(OFFLINE);
                const response = await wire.call('muatRincian', snapshot.serverFilter, page);
                if (!response?.ok) throw new Error(response?.message || RESULTS_FAILED);
                results = response.results;
            }
            if (request !== pageRequestRef.current) return;
            setApplied((current) => (current === snapshot ? { ...current, result: { ...current.result, results } } : current));
        } catch (error) {
            if (request === pageRequestRef.current) toast.show(error?.message || RESULTS_FAILED);
        } finally {
            if (request === pageRequestRef.current) setPageLoading(false);
        }
    };

    // Dari "Lihat Detail": muat hasil sekali saat halaman dibuka (kontrak H3 poin 5). `loading` sudah true sejak awal.
    // Lewat timer agar permintaan dibatalkan bila komponen dilepas sebelum berjalan (StrictMode dev tidak memanggil dua kali).
    const loadStartResult = useEffectEvent(() => fetchResult(startFilter));
    useEffect(() => {
        if (!startFilter) return undefined;
        const timer = setTimeout(() => loadStartResult(), 0);

        return () => clearTimeout(timer);
    }, [startFilter]);

    // Tombol Ekspor baru tampil setelah Generate. Tanpa exportUrl = data mock (tidak ada di database),
    // jadi isi file tidak akan sama dengan layar.
    const exportBlocked = !exportUrl ? 'Ekspor Excel butuh data dari database.' : summary?.total === 0 ? 'Tidak ada naskah sesuai filter untuk diekspor.' : '';

    // Kembali ke halaman ini lewat tombol Back browser (cache halaman): modal proses ditutup lagi.
    useEffect(() => {
        const reset = (event) => {
            if (event.persisted) setDikti((current) => ({ ...current, open: false, phase: 'form' }));
        };
        window.addEventListener('pageshow', reset);
        return () => window.removeEventListener('pageshow', reset);
    }, []);

    // US-2.14: hanya Admin & Kaprodi yang boleh membuat laporan (`canGenerateDikti` dari BE, ModulCAccess; BE juga
    // menolak pratinjau & unduhan dengan 403). Prodi tetap dibatasi ProdiScope. Tanpa exportUrl = data mock, sehingga
    // laporan dari database tidak bisa disusun.
    const diktiBlocked = !exportUrl
        ? 'Laporan Dikti butuh data dari database.'
        : !canGenerateDikti
          ? DIKTI_FORBIDDEN
          : programs.length === 0
            ? 'Tidak ada program studi yang bisa dilaporkan.'
            : '';

    // Laporan disusun di halaman laporan (DiktiReportLivewire::pratinjau); modal menampilkan keadaan proses
    // selama browser berpindah halaman.
    const buildDiktiReport = (value) => {
        setDikti({ open: true, phase: 'processing', value });
        window.location.assign(reportPageUrl(window.location, value));
    };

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
        <div ref={contentRef} className="mt-[22px] flex flex-col gap-5">
            <PageHeader title={title} />

            <ProdiFilterBar
                programs={programs}
                // BE mengirim jenis tanpa "Semua" (kontrak H3); mock: dihitung dari `documents`.
                typeOptions={serverTypeOptions ? [ALL, ...serverTypeOptions] : typeOptions(documents)}
                academicYears={academicYears}
                initialValue={emptyFilter(defaultProgramIds, defaultAcademicYear)}
                lockedProgramIds={lockedProgramIds}
                onGenerate={runGenerate}
                loading={loading}
            />

            {summary ? (
                <>
                    <ResultBar
                        selection={describeProgramSelection(programs, applied.filter.programIds)}
                        generatedAt={applied.generatedAt}
                        action={
                            <>
                                <ExportExcelButton
                                    appearance="outline"
                                    label="Ekspor Excel"
                                    onExport={exportExcel}
                                    loading={exporting}
                                    disabled={exportBlocked !== ''}
                                    disabledReason={exportBlocked}
                                />
                                <DiktiReportButton onClick={() => setDikti((current) => ({ ...current, open: true, phase: 'form' }))} disabledReason={diktiBlocked} />
                                <SpmiPageLink />
                            </>
                        }
                    />
                    {/* `key` = waktu Generate, agar "Tampilkan semua" di grafik kembali ringkas setiap hasil baru. */}
                    <AnalyticSummaryCharts
                        key={`grafik-${applied.generatedAt.getTime()}`}
                        summary={summary}
                        totalCaption={applied.filter.type === ALL ? 'Semua jenis' : `Jenis ${applied.filter.type}`}
                        showPartnerCharts
                    />
                    {/* Baris desain 106:6785: "Kontribusi per Program Studi" (kiri) + "Mitra Kerja Sama Teratas" (kanan).
                        ASUMSI: perapian tata letak (untuk Cahaya): kedua kartu dibuat sama tinggi (desain: rata atas). */}
                    <div className="grid grid-cols-2 gap-4 max-md:grid-cols-1">
                        <ProgramContributionPanel key={`kontribusi-${applied.generatedAt.getTime()}`} items={result.contribution} />
                        <TopPartnersPanel partners={result.topPartners.map((partner) => ({ ...partner, initials: partnerInitials(partner.name) }))} />
                    </div>
                    {/* `key` = waktu Generate, agar "Tampilkan semua" kembali ringkas setiap hasil baru. */}
                    <MultiProdiContributionTab key={applied.generatedAt.getTime()} items={result.crossProgram.items} total={result.crossProgram.total} />
                    {/* Peta sebaran mitra = peta Beranda (keputusan Panji 10/12). ASUMSI: posisinya tidak ada di desain Analisis
                        KSDAS; diletakkan paling bawah agar urutan bagian yang didesain tidak berubah. `mapCounts` tersimpan di
                        state, sehingga peta tidak melompat ke tampilan awal saat halaman dirender ulang (mis. toast). */}
                    <MapPinMitra mapData={partnerMap} counts={result.mapCounts} />
                    {/* Tabel rincian (H10). ASUMSI: tidak ada di desain; diletakkan paling bawah seperti peta. Tidak tampil bila
                        server belum mengirim `results` (BE sebelum 945c990). */}
                    {result.results ? (
                        <AnalysisResultsTable
                            results={result.results}
                            loading={pageLoading}
                            onPageChange={changeResultsPage}
                            detailHref={(item) => documentDetailHref(item, role)}
                            adminLinks={role === 'admin'}
                        />
                    ) : null}
                </>
            ) : (
                <WaitingForGenerate loading={loading} />
            )}

            <ExportSuccessToast result={exported} onClose={() => setExported(null)} />

            <DiktiReportModal
                open={dikti.open}
                programs={programs}
                academicYears={academicYears}
                value={dikti.value}
                onChange={(value) => setDikti((current) => ({ ...current, value }))}
                phase={dikti.phase}
                onSubmit={buildDiktiReport}
                onCancel={() => setDikti((current) => ({ ...current, open: false, phase: 'form' }))}
                boundsRef={contentRef}
            />
        </div>
    );
}

/**
 * Halaman "Analisis & Pelaporan" Modul C (US-1.1, US-2.13), dipakai admin & user (Figma KSDAS: filter 363:1461,
 * hasil 363:7643). Hasil (bar hasil, kartu, grafik, Kontribusi per Prodi, Mitra Teratas, Naskah Lintas Prodi, peta, dan
 * tabel Rincian Naskah per 10 baris [H10, ASUMSI]) tampil setelah Generate, atau langsung bila halaman dibuka dari
 * "Lihat Detail" Beranda (?prodi[]=, S5-01). Filter TA bawaan = TA berjalan (desain). Halaman SPMI & AMI dibuka lewat
 * tautan "Lihat SPMI & AMI →" di bar hasil (bukan tab).
 * Props dari AnalysisLivewire:
 * - `role`: 'admin' → "Lihat detail" di tabel rincian ke halaman detail Modul B; peran lain ke daftar naskah.
 * - `programs`: prodi yang boleh dilihat. Hasil Generate di mode database diambil dari AnalysisLivewire::muat (H3 tahap 2),
 *   halaman lain tabel rincian dari muatRincian (H10).
 * - `documents`: hanya dipakai mode data contoh (mock); BE tidak mengirimnya lagi sejak H3 tahap 3 (94409bc).
 * - `typeOptions`: pilihan Jenis dari BE tanpa "Semua" (kontrak H3); null = dihitung dari `documents` (mock).
 * - `defaultProgramIds`: prodi yang langsung tercentang (drill-down dari Beranda, atau prodi sendiri untuk kaprodi).
 * - `lockedProgramIds`: prodi yang tidak boleh dilepas (kaprodi: prodinya sendiri); kosong untuk peran lain.
 * - `exportUrl`: alamat ekspor Excel; null saat memakai data mock.
 * - `academicYears`: [{ id, name, startDate, endDate }] pilihan filter TA; `defaultAcademicYearId`: TA berjalan (null = Semua periode).
 * - `partnerMap`: { tileUrl, attribution, markers[] } pin peta sebaran mitra, sama dengan Beranda (MapPinMitra).
 * - `canGenerateDikti`: boolean dari BE (Admin & Kaprodi, US-2.14); false = tombol "Buat Laporan Dikti" nonaktif dengan
 *   alasan. Bawaan true agar mode data contoh tetap memakai alasan "butuh data dari database".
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
    typeOptions = null,
    defaultProgramIds = [],
    lockedProgramIds = [],
    exportUrl = null,
    academicYears = [],
    defaultAcademicYearId = null,
    partnerMap = null,
    canGenerateDikti = true,
    message = null,
}) {
    const frame = layout ?? layoutByRole[role];
    const defaultAcademicYear = academicYears.find((year) => year.id === defaultAcademicYearId) ?? null;

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            {message ? (
                <div className="mt-[22px] flex flex-col gap-5">
                    <PageHeader title={title} withGenerateHint={false} />
                    <AccessNotice message={message} />
                </div>
            ) : (
                <AnalysisContent
                    role={role}
                    title={title}
                    programs={programs}
                    documents={documents}
                    serverTypeOptions={typeOptions}
                    academicYears={academicYears}
                    defaultAcademicYear={defaultAcademicYear}
                    partnerMap={partnerMap}
                    defaultProgramIds={defaultProgramIds}
                    lockedProgramIds={lockedProgramIds}
                    exportUrl={exportUrl}
                    canGenerateDikti={canGenerateDikti}
                />
            )}
        </AppLayout>
    );
}
