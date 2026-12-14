import { useId, useRef, useState } from 'react';
import { useWire } from '../../bridge/wire';
import AppLayout from '../../components/layout/AppLayout';
import AmiEvidenceDrawer from '../../components/modul-c/AmiEvidenceDrawer';
import AmiRoleGuard, { AccessNotice } from '../../components/modul-c/AmiRoleGuard';
import AssetIcon from '../../components/modul-c/AssetIcon';
import CarryOverPanel from '../../components/modul-c/CarryOverPanel';
import ExportExcelButton from '../../components/modul-c/ExportExcelButton';
import ExportSuccessToast from '../../components/modul-c/ExportSuccessToast';
import bannerInfoIcon from '../../components/modul-c/icons/banner-info.svg';
import calendarIcon from '../../components/modul-c/icons/calendar.svg';
import schoolIcon from '../../components/modul-c/icons/school.svg';
import uploadIcon from '../../components/modul-c/icons/upload.svg';
import MaskIcon from '../../components/modul-c/MaskIcon';
import MultiYearTrendComparison from '../../components/modul-c/MultiYearTrendComparison';
import { FilterDropdown } from '../../components/modul-c/ProdiFilterBar';
import SixIndicatorsScorecard, { AmiSummaryCard } from '../../components/modul-c/SixIndicatorsScorecard';
import { useToast } from '../../components/ui/Toast';
import { academicYearOptionLabel, amiImportPageUrl, buildAmiAnalysisExportUrl, canViewAchievement, INSTITUSI } from '../../lib/modul-c/ami';
import { defaultRange, rangeOptions } from '../../lib/modul-c/amiTrend';
import { resolveCarryover } from '../../lib/modul-c/carryover';
import { downloadExcel } from '../../lib/modul-c/exportExcel';

/** Ikon filter Figma 106:7159 (kalender, sama dengan filter Analisis) & 106:7166 (topi wisuda). */
const ICONS = {
    calendar: { src: calendarIcon, box: 15, width: 12.5, height: 13.75, left: 1.25, top: 0.625 },
    school: { src: schoolIcon, box: 15, width: 15, height: 15 },
    info: { src: bannerInfoIcon, box: 17, width: 17, height: 17 },
};

const OFFLINE = 'Koneksi ke server belum siap. Muat ulang halaman.';

/**
 * Tab desain 106:7149 + subjudul tiap tab (106:7146, 106:1214, 106:2785). Peran selain Admin Penuh hanya melihat
 * "Naskah Carry-over" dengan subjudul desain 125:1525.
 */
const TABS = [
    { id: 'capaian', label: 'Capaian Indikator', restricted: true, subtitle: 'Capaian indikator AMI kerja sama per program studi pada Tahun Sekarang (TS), dihitung otomatis dari data naskah.' },
    { id: 'tren', label: 'Tren Antar Tahun', restricted: true, subtitle: 'Bandingkan capaian indikator AMI kerja sama antar tahun untuk memantau peningkatan.' },
    { id: 'carryover', label: 'Naskah Carry-over', restricted: false, subtitle: 'Naskah multi-tahun yang masih berlaku otomatis terbawa ke perhitungan AMI tahun berikutnya.' },
];
const LIMITED_SUBTITLE = 'Data naskah kerja sama yang dihitung untuk prodi Anda.';

/** ASUMSI (keputusan Panji 07/12): BE baru bisa mengekspor semua tahun, belum per rentang → tombol Ekspor tab Tren mati. */
const TREND_EXPORT_REASON = 'Ekspor per rentang tahun belum tersedia di BE.';

/**
 * Judul halaman (Figma 106:7146): Bold 22 + Regular 13 (#8a8f99 → fg-subtle). `action` (opsional) tampil di kanan judul;
 * tinggi tombol (41) tidak melebihi tinggi judul + subjudul, jadi jarak ke tab tidak berubah.
 */
function PageHeader({ title, subtitle, action = null }) {
    return (
        <header className="flex items-start gap-4 leading-[normal] max-sm:flex-wrap max-sm:gap-3">
            <div className="min-w-0 flex-1 max-sm:basis-full">
                <h1 className="text-[22px] font-bold text-fg">{title}</h1>
                {subtitle ? <p className="mt-[3px] text-[13px] text-fg-subtle">{subtitle}</p> : null}
            </div>
            {action}
        </header>
    );
}

/**
 * Tautan ke halaman Impor & Ekspor Data AMI, khusus admin (audit N20, keputusan PM 14/12: dibuat dulu, frame menyusul).
 * ASUMSI: belum ada di Figma (frame admin 106:7142 tanpa tombol ini). Gaya disamakan dengan tombol "Ekspor Excel" garis
 * (ExportExcelButton outline = ui/Button ghost md, Figma 106:6692) + ikon unggah; berupa <a> karena berpindah halaman
 * (ui/Button hanya <button>). Label mengikuti judul halaman tujuan; hitung AMI tidak ada di sana karena berjalan
 * otomatis lewat scheduler (ami:hitung).
 */
function ImportPageLink({ href }) {
    return (
        <a
            href={href}
            className="inline-flex h-[41px] shrink-0 items-center justify-center gap-2 rounded-control-sm border border-border-input bg-surface px-[18px] font-inter text-[12px] font-semibold whitespace-nowrap text-fg transition hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
        >
            <MaskIcon src={uploadIcon} width={15} height={15} className="block" />
            Impor &amp; Ekspor Data
        </a>
    );
}

/**
 * Tab (Figma 106:7149): garis bawah #e6e5e2 → border-soft; tab aktif garis 2,5 px navy + SemiBold 13,5,
 * tab lain Medium 13,5 (#8a8f99 → fg-subtle). Panah kiri/kanan memindah tab (pola tablist).
 */
function AmiTabs({ tabs, active, onChange, idPrefix }) {
    const onKeyDown = (event) => {
        const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
        if (!step) return;
        event.preventDefault();
        const index = tabs.findIndex((tab) => tab.id === active);
        const next = tabs[(index + step + tabs.length) % tabs.length];
        onChange(next.id);
        document.getElementById(`${idPrefix}-tab-${next.id}`)?.focus();
    };

    return (
        <div role="tablist" aria-label="Bagian SPMI & AMI" onKeyDown={onKeyDown} className="flex gap-1 border-b border-border-soft">
            {tabs.map((tab) => {
                const selected = tab.id === active;

                return (
                    <button
                        key={tab.id}
                        id={`${idPrefix}-tab-${tab.id}`}
                        type="button"
                        role="tab"
                        aria-selected={selected}
                        aria-controls={`${idPrefix}-panel`}
                        tabIndex={selected ? 0 : -1}
                        onClick={() => onChange(tab.id)}
                        className={`-mb-px border-b-[2.5px] px-4 pt-[11px] pb-[11px] text-[13.5px] leading-[normal] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-link ${
                            selected ? 'border-fg font-semibold text-fg' : 'border-transparent font-medium text-fg-subtle hover:text-fg'
                        }`}
                    >
                        {tab.label}
                    </button>
                );
            })}
        </div>
    );
}

/** Banner info (Figma 106:7343): latar #e7ecf5 → surface-selected, sudut 10, ikon info 17 navy, Medium 12,5 navy. */
function InfoBanner({ children }) {
    return (
        <p className="flex items-start gap-2.5 rounded-control bg-surface-selected px-4 py-3 text-[12.5px] leading-[normal] font-medium text-fg">
            <AssetIcon icon={ICONS.info} />
            <span className="min-w-0 flex-1">{children}</span>
        </p>
    );
}

/** ASUMSI: catatan data contoh (tidak ada di desain), gaya catatan kuning Modul C. */
function SampleDataNote() {
    return (
        <p role="note" className="rounded-control-sm bg-warning-soft px-3 py-2 text-[12px] leading-normal font-medium text-warning-icon">
            Data contoh: tabel AMI belum tersedia di database. Pilihan filter dan ekspor dinonaktifkan.
        </p>
    );
}

function AmiAnalysisContent({
    role,
    title,
    formulas,
    entities,
    academicYears,
    selected: initialSelected,
    detail: initialDetail,
    trend: initialTrend,
    carryover: initialCarryover,
    canViewCapaian,
    exportUrl,
    sampleEvidence,
    sampleCarryover,
}) {
    const toast = useToast();
    const getWire = useWire();
    const idPrefix = useId();
    // Izin dari BE (ModulCAccess::canViewCapaian: admin, wr, dekan, kaprodi); cadangan entitas Institusi hanya untuk data contoh.
    const allowed = canViewAchievement({ canViewCapaian, entities });
    const tabs = TABS.filter((tab) => allowed || !tab.restricted);
    const [tab, setTab] = useState(tabs[0].id);
    const [selected, setSelected] = useState(initialSelected ?? { entity: null, academicYearId: null });
    const [detail, setDetail] = useState(initialDetail);
    const [trend, setTrend] = useState(initialTrend);
    // Data carry-over dari BE; `undefined` = mode data contoh (kunci `carryover` tidak dikirim) → lib/modul-c/carryover.js.
    const [beCarryover, setBeCarryover] = useState(initialCarryover);
    const [loading, setLoading] = useState(false);
    const [exporting, setExporting] = useState(false);
    // Hasil ekspor terakhir untuk notifikasi "Berkas berhasil diunduh"; null = tidak tampil.
    const [exported, setExported] = useState(null);
    // Nomor permintaan terakhir: jawaban yang lebih lama diabaikan bila filter diganti cepat.
    const requestRef = useRef(0);
    // Drawer "Lihat dokumen bukti": null = tertutup; { code, loading, error, result }.
    const [evidence, setEvidence] = useState(null);
    const evidenceRequestRef = useRef(0);
    // Tombol yang membuka drawer, agar fokus kembali ke sana saat drawer ditutup.
    const evidenceTriggerRef = useRef(null);
    // Area konten: posisi drawer (ui/Modal dipusatkan pada area ini).
    const contentRef = useRef(null);

    // Tanpa exportUrl = data contoh (mock): tidak ada data di database untuk dimuat/diekspor.
    const live = Boolean(exportUrl);
    // TS = tahun yang dipilih BE saat halaman dibuka (AmiCalculationService::currentAcademicYearId).
    const currentAcademicYearId = initialSelected?.academicYearId ?? null;
    const year = academicYears.find((item) => item.id === selected.academicYearId) ?? null;
    const entity = entities.find((item) => item.id === selected.entity) ?? null;
    const indicators = detail?.indicators ?? formulas.map((formula) => ({ ...formula, value: null, numerator: null, denominator: null, tercapai: false }));
    // Rentang tab Tren (hanya di FE; data semua tahun sudah dikirim BE lewat `trend`).
    const [range, setRange] = useState(() => defaultRange(academicYears, currentAcademicYearId));
    const rangeChoices = rangeOptions(academicYears, range);
    const yearOption = (item) => ({ value: item.id, label: academicYearOptionLabel(item, currentAcademicYearId) });
    const carryover = resolveCarryover({ carryover: beCarryover, sampleCarryover });

    /**
     * Ganti pilihan TA/entitas lalu minta data ke BE. Admin: AmiAnalysisLivewire::muat → detail (Capaian), trend (Tren),
     * carryover. Peran lain: muatCarryover → carryover saja (muat menjawab 403). Gagal = pilihan kembali seperti semula,
     * pesan BE (termasuk 403) tampil di notifikasi.
     */
    const load = async (next) => {
        if (!live) return;
        const wire = getWire();
        if (!wire) {
            toast.show(OFFLINE);
            return;
        }
        const previous = selected;
        const request = ++requestRef.current;
        setSelected(next);
        setLoading(true);
        try {
            const result = await wire.call(allowed ? 'muat' : 'muatCarryover', next.entity, next.academicYearId);
            if (request !== requestRef.current) return;
            if (result?.ok) {
                setSelected(result.selected);
                if (result.detail !== undefined) setDetail(result.detail);
                if (Array.isArray(result.trend)) setTrend(result.trend);
                if (result.carryover !== undefined) setBeCarryover(result.carryover);
            } else {
                setSelected(previous);
                toast.show(result?.message ?? 'Data AMI gagal dimuat.');
            }
        } catch (error) {
            if (request !== requestRef.current) return;
            setSelected(previous);
            toast.show(error?.message || 'Gagal terhubung ke server.');
        } finally {
            if (request === requestRef.current) setLoading(false);
        }
    };

    /**
     * Buka drawer bukti satu indikator: AmiAnalysisLivewire::bukti(kode, entitas, TA) untuk pilihan filter saat ini.
     * Data contoh (tanpa database) memakai `sampleEvidence` dari mock. Jawaban lama diabaikan bila drawer sudah
     * ditutup atau indikator lain dibuka. Drawer hanya ada di tab Capaian (Admin); BE juga menolak (403) peran lain.
     */
    const showEvidence = async (code, { retry = false } = {}) => {
        if (!retry) evidenceTriggerRef.current = document.activeElement;
        const request = ++evidenceRequestRef.current;
        if (!live) {
            setEvidence({ code, loading: false, error: '', result: sampleEvidence?.[code] ?? { source: null, documents: [] } });
            return;
        }
        const wire = getWire();
        if (!wire) {
            setEvidence({ code, loading: false, error: OFFLINE, result: null });
            return;
        }
        setEvidence({ code, loading: true, error: '', result: null });
        try {
            const result = await wire.call('bukti', code, selected.entity, selected.academicYearId);
            if (request !== evidenceRequestRef.current) return;
            setEvidence(
                result?.ok
                    ? { code, loading: false, error: '', result }
                    : { code, loading: false, error: result?.message ?? 'Dokumen bukti gagal dimuat.', result: null },
            );
        } catch (error) {
            if (request !== evidenceRequestRef.current) return;
            setEvidence({ code, loading: false, error: error?.message || 'Gagal terhubung ke server.', result: null });
        }
    };

    const closeEvidence = () => {
        evidenceRequestRef.current += 1;
        setEvidence(null);
        const trigger = evidenceTriggerRef.current;
        window.requestAnimationFrame(() => trigger?.focus?.());
    };

    // Tombol Ekspor hanya tampil di dalam AmiRoleGuard (Admin); rute GET /modul-c/ekspor/ami juga menolak (403) peran lain.
    const exportBlocked = !live ? 'Ekspor Excel butuh data dari database.' : !detail?.hasData ? 'Belum ada data AMI pada pilihan ini.' : '';
    const exportExcel = async () => {
        setExporting(true);
        setExported(null);
        try {
            const fileName = await downloadExcel(buildAmiAnalysisExportUrl(exportUrl, selected), 'data-ami.xlsx');
            const scope = selected.entity === INSTITUSI ? 'institusi & semua prodi' : entity?.label;
            setExported({ fileName, description: `Data AMI TA ${year?.name ?? ''} · ${scope}. Jejak ekspor tercatat di log sistem.` });
        } catch (error) {
            toast.show(`Ekspor gagal: ${error.message}`);
        } finally {
            setExporting(false);
        }
    };

    // Dropdown filter dipakai bersama tab Capaian & Carry-over (desain 106:7156 & 106:2818). TA 198 px (desain 190 px untuk
    // "AMI 2026 (TS)"; nama TA di database "2025/2026" lebih panjang sehingga terpotong di 190 px).
    const yearFilter = (
        <FilterDropdown
            label="Tahun AMI"
            icon={ICONS.calendar}
            widthClass="w-[198px]"
            options={academicYears.map(yearOption)}
            value={selected.academicYearId}
            onChange={(academicYearId) => load({ ...selected, academicYearId })}
        />
    );
    const entityFilter = (widthClass) => (
        <FilterDropdown
            label="Program studi"
            icon={ICONS.school}
            widthClass={widthClass}
            options={entities.map((item) => ({ value: item.id, label: item.label }))}
            value={selected.entity}
            onChange={(entityId) => load({ ...selected, entity: entityId })}
        />
    );
    const filterLabel = (text) => <span className="text-[12.5px] leading-[normal] font-semibold text-fg-label">{text}</span>;
    const busyClass = `transition-opacity ${loading ? 'opacity-60' : ''}`;
    // Tampilan ringkas peran lain (desain 125:1485 tanpa filter). ASUMSI (keputusan Panji 08/12): pengguna dengan lebih
    // dari satu prodi (mis. Dekan) mendapat dropdown prodi agar bisa melihat carry-over tiap prodi (muatCarryover).
    const compactFilters = entities.length > 1 ? entityFilter('w-[210px]') : null;
    const importHref = amiImportPageUrl(role);

    return (
        <div ref={contentRef} className="mt-[22px] flex flex-col gap-4 font-inter">
            <div className="flex flex-col">
                <PageHeader
                    title={title}
                    subtitle={allowed ? TABS.find((item) => item.id === tab)?.subtitle : LIMITED_SUBTITLE}
                    action={importHref ? <ImportPageLink href={importHref} /> : null}
                />
                <AmiTabs tabs={tabs} active={tab} onChange={setTab} idPrefix={idPrefix} />
            </div>

            <div id={`${idPrefix}-panel`} role="tabpanel" aria-labelledby={`${idPrefix}-tab-${tab}`} className="flex flex-col gap-4">
                <AmiRoleGuard
                    allowed={allowed}
                    fallback={<CarryOverPanel compact data={carryover.data} sample={carryover.sample} loading={loading} filters={compactFilters} />}
                >
                    {tab === 'capaian' ? (
                        <>
                            {/* Filter (Figma 106:7156): jarak 24 dari tab; entitas 210 px, Ekspor di kanan. */}
                            <div className="mt-2 flex flex-wrap items-center gap-2.5">
                                {filterLabel('Filter:')}
                                {yearFilter}
                                {entityFilter('w-[210px]')}
                                <div className="ml-auto">
                                    <ExportExcelButton
                                        appearance="outline"
                                        label="Ekspor Excel"
                                        onExport={exportExcel}
                                        loading={exporting}
                                        disabled={exportBlocked !== '' || loading}
                                        disabledReason={exportBlocked}
                                    />
                                </div>
                            </div>
                            {!live ? <SampleDataNote /> : null}
                            <div aria-busy={loading || undefined} className={`flex flex-col gap-4 ${busyClass}`}>
                                <AmiSummaryCard detail={detail} academicYearName={year?.name ?? ''} />
                                <SixIndicatorsScorecard
                                    indicators={indicators}
                                    perProdi={selected.entity !== INSTITUSI}
                                    academicYears={academicYears}
                                    academicYearId={selected.academicYearId}
                                    onShowEvidence={showEvidence}
                                />
                                <InfoBanner>Naskah lintas prodi dihitung penuh (×1) di setiap prodi terkait. Klik kartu indikator untuk menelusuri dokumen buktinya.</InfoBanner>
                            </div>
                        </>
                    ) : tab === 'tren' ? (
                        <div className="mt-1 flex flex-col gap-5">
                            {/* Rentang (Figma 106:1222): awal 150 & akhir 170 px di desain; 170/198 px agar nama TA database tidak terpotong. */}
                            <div className="flex flex-wrap items-center gap-2.5">
                                {filterLabel('Rentang:')}
                                <FilterDropdown
                                    label="Tahun awal"
                                    icon={ICONS.calendar}
                                    widthClass="w-[170px]"
                                    options={rangeChoices.starts.map(yearOption)}
                                    value={range.startId}
                                    onChange={(startId) => setRange((current) => ({ ...current, startId }))}
                                />
                                <span aria-hidden="true" className="text-[14px] leading-[normal] font-bold text-fg-subtle">
                                    –
                                </span>
                                <FilterDropdown
                                    label="Tahun akhir"
                                    icon={ICONS.calendar}
                                    widthClass="w-[198px]"
                                    options={rangeChoices.ends.map(yearOption)}
                                    value={range.endId}
                                    onChange={(endId) => setRange((current) => ({ ...current, endId }))}
                                />
                                {entityFilter('w-[200px]')}
                                <div className="ml-auto">
                                    <ExportExcelButton appearance="outline" label="Ekspor Excel" disabled disabledReason={TREND_EXPORT_REASON} />
                                </div>
                            </div>
                            {!live ? <SampleDataNote /> : null}
                            <div aria-busy={loading || undefined} className={busyClass}>
                                <MultiYearTrendComparison
                                    formulas={formulas}
                                    trend={trend}
                                    academicYears={academicYears}
                                    currentAcademicYearId={currentAcademicYearId}
                                    range={range}
                                    perProdi={selected.entity !== INSTITUSI}
                                    onUseRange={setRange}
                                />
                            </div>
                        </div>
                    ) : (
                        <CarryOverPanel
                            data={carryover.data}
                            sample={carryover.sample}
                            loading={loading}
                            filters={
                                <>
                                    {yearFilter}
                                    {entityFilter('w-[210px]')}
                                </>
                            }
                        />
                    )}
                </AmiRoleGuard>
            </div>

            <ExportSuccessToast result={exported} onClose={() => setExported(null)} />
            {allowed ? (
                <AmiEvidenceDrawer
                    open={evidence !== null}
                    indicator={evidence ? (indicators.find((item) => item.code === evidence.code) ?? null) : null}
                    result={evidence?.result ?? null}
                    loading={evidence?.loading ?? false}
                    error={evidence?.error ?? ''}
                    perProdi={selected.entity !== INSTITUSI}
                    entityLabel={entity?.label ?? ''}
                    academicYearName={year?.name ?? ''}
                    onRetry={() => showEvidence(evidence.code, { retry: true })}
                    onClose={closeEvidence}
                    boundsRef={contentRef}
                />
            ) : null}
        </div>
    );
}

/**
 * Halaman SPMI & AMI (S5-03, US-3.1/3.2/3.3/3.5/3.6), Figma KSDAS 106:7142 (Admin Penuh) & 125:1485 (peran lain).
 * Sesi 1: tab Capaian Indikator (Ringkasan + 6 kartu UI-C08) dan penjaga akses UI-C07. Sesi 2: drawer "Lihat dokumen
 * bukti" (AmiEvidenceDrawer) + bukti kegiatan IA (S5-04). Sesi 3: tab Tren Antar Tahun (UI-C09, 106:1211) dan Naskah
 * Carry-over (106:2745; peran lain versi ringkas 125:1485).
 * Props dari AmiAnalysisLivewire (data contoh dari mocks/modul-c/ami-analysis.js bila tabel AMI belum ada):
 * - role: 'admin' (/admin/spmi-ami) menampilkan tautan "Impor & Ekspor Data" di kanan judul (audit N20); peran lain tidak.
 * - formulas, entities [{ id: 'INSTITUSI'|uuid, label }], academicYears [{ id, name }], selected { entity, academicYearId },
 *   detail (6 indikator), trend (semua tahun), message (pesan bila pengguna tidak boleh melihat data),
 *   exportUrl (null = data contoh).
 * - canViewCapaian: boolean dari BE (ModulCAccess: admin, wr, dekan, kaprodi). false → hanya tab Naskah Carry-over (ringkas);
 *   BE tidak mengirim `detail`/`trend` dan menolak muat/bukti/ekspor AMI (403).
 * - carryover: data tab Carry-over dari BE (kontrak di lib/modul-c/carryover.js); null = belum ada data. Hanya di mode
 *   data contoh (kunci tidak dikirim) tab memakai `sampleCarryover` dari mock dengan badge "Data contoh"
 *   (hanya saat `npm run dev`; mock Modul C tidak ikut build produksi).
 * - sampleEvidence: hanya dari mock, isi drawer bukti saat data contoh (tidak dipakai bila exportUrl ada).
 */
export default function AmiAnalysisPage({
    layout,
    layoutByRole,
    role,
    title = 'SPMI & AMI',
    formulas = [],
    entities = [],
    academicYears = [],
    selected = null,
    detail = null,
    trend = [],
    carryover,
    canViewCapaian,
    message = null,
    exportUrl = null,
    sampleEvidence = {},
    sampleCarryover = null,
}) {
    const frame = layout ?? layoutByRole[role];

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            {message ? (
                <div className="mt-[22px] flex flex-col gap-4 font-inter">
                    <PageHeader title={title} />
                    <AccessNotice message={message} />
                </div>
            ) : (
                <AmiAnalysisContent
                    role={role}
                    title={title}
                    formulas={formulas}
                    entities={entities}
                    academicYears={academicYears}
                    selected={selected}
                    detail={detail}
                    trend={trend}
                    carryover={carryover}
                    canViewCapaian={canViewCapaian}
                    exportUrl={exportUrl}
                    sampleEvidence={sampleEvidence}
                    sampleCarryover={sampleCarryover}
                />
            )}
        </AppLayout>
    );
}
