import { useId, useRef, useState } from 'react';
import { useWire } from '../../bridge/wire';
import AppLayout from '../../components/layout/AppLayout';
import AmiRoleGuard, { AccessNotice } from '../../components/modul-c/AmiRoleGuard';
import AssetIcon from '../../components/modul-c/AssetIcon';
import ExportExcelButton from '../../components/modul-c/ExportExcelButton';
import ExportSuccessToast from '../../components/modul-c/ExportSuccessToast';
import bannerInfoIcon from '../../components/modul-c/icons/banner-info.svg';
import calendarIcon from '../../components/modul-c/icons/calendar.svg';
import schoolIcon from '../../components/modul-c/icons/school.svg';
import { FilterDropdown } from '../../components/modul-c/ProdiFilterBar';
import SixIndicatorsScorecard, { AmiSummaryCard } from '../../components/modul-c/SixIndicatorsScorecard';
import { useToast } from '../../components/ui/Toast';
import { academicYearOptionLabel, buildAmiAnalysisExportUrl, canViewAchievement, INSTITUSI } from '../../lib/modul-c/ami';
import { downloadExcel } from '../../lib/modul-c/exportExcel';

/** Ikon filter Figma 106:7159 (kalender, sama dengan filter Analisis) & 106:7166 (topi wisuda). */
const ICONS = {
    calendar: { src: calendarIcon, box: 15, width: 12.5, height: 13.75, left: 1.25, top: 0.625 },
    school: { src: schoolIcon, box: 15, width: 15, height: 15 },
    info: { src: bannerInfoIcon, box: 17, width: 17, height: 17 },
};

const OFFLINE = 'Koneksi ke server belum siap. Muat ulang halaman.';

/** Tab desain 106:7149. Peran selain Admin Penuh hanya melihat "Naskah Carry-over" (desain 125:1485). */
const TABS = [
    { id: 'capaian', label: 'Capaian Indikator', restricted: true },
    { id: 'tren', label: 'Tren Antar Tahun', restricted: true },
    { id: 'carryover', label: 'Naskah Carry-over', restricted: false },
];

/** Judul halaman (Figma 106:7146): Bold 22 + Regular 13 (#8a8f99 → fg-subtle). */
function PageHeader({ title, subtitle }) {
    return (
        <header className="leading-[normal]">
            <h1 className="text-[22px] font-bold text-fg">{title}</h1>
            {subtitle ? <p className="mt-[3px] text-[13px] text-fg-subtle">{subtitle}</p> : null}
        </header>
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

/** Isi tab yang belum dikerjakan (S5-03 sesi 3). ASUMSI: kartu kosong bergaya Modul C. */
function PendingPanel({ text }) {
    return <p className="rounded-tile border border-border-soft bg-surface px-5 py-[18px] text-[12.5px] leading-normal text-fg-subtle">{text}</p>;
}

function AmiAnalysisContent({ title, formulas, entities, academicYears, selected: initialSelected, detail: initialDetail, exportUrl }) {
    const toast = useToast();
    const getWire = useWire();
    const idPrefix = useId();
    const allowed = canViewAchievement({ entities });
    const tabs = TABS.filter((tab) => allowed || !tab.restricted);
    const [tab, setTab] = useState(tabs[0].id);
    const [selected, setSelected] = useState(initialSelected ?? { entity: null, academicYearId: null });
    const [detail, setDetail] = useState(initialDetail);
    const [loading, setLoading] = useState(false);
    const [exporting, setExporting] = useState(false);
    // Hasil ekspor terakhir untuk notifikasi "Berkas berhasil diunduh"; null = tidak tampil.
    const [exported, setExported] = useState(null);
    // Nomor permintaan terakhir: jawaban yang lebih lama diabaikan bila filter diganti cepat.
    const requestRef = useRef(0);

    // Tanpa exportUrl = data contoh (mock): tidak ada data di database untuk dimuat/diekspor.
    const live = Boolean(exportUrl);
    // TS = tahun yang dipilih BE saat halaman dibuka (AmiCalculationService::currentAcademicYearId).
    const currentAcademicYearId = initialSelected?.academicYearId ?? null;
    const year = academicYears.find((item) => item.id === selected.academicYearId) ?? null;
    const entity = entities.find((item) => item.id === selected.entity) ?? null;
    const indicators = detail?.indicators ?? formulas.map((formula) => ({ ...formula, value: null, numerator: null, denominator: null, tercapai: false }));

    /** Ganti pilihan TA/entitas lalu minta data ke BE (AmiAnalysisLivewire::muat). Gagal = pilihan kembali seperti semula. */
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
            const result = await wire.call('muat', next.entity, next.academicYearId);
            if (request !== requestRef.current) return;
            if (result?.ok) {
                setSelected(result.selected);
                setDetail(result.detail);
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

    // ASUMSI (Dimas): rute GET /modul-c/ekspor/ami belum menolak (403) peran selain Admin Penuh; di sini tombol hanya
    // tampil untuk peran yang boleh melihat capaian (di dalam AmiRoleGuard).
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

    return (
        <div className="mt-[22px] flex flex-col gap-4 font-inter">
            <div className="flex flex-col">
                <PageHeader
                    title={title}
                    subtitle={
                        allowed
                            ? 'Capaian indikator AMI kerja sama per program studi pada Tahun Sekarang (TS), dihitung otomatis dari data naskah.'
                            : 'Data naskah kerja sama yang dihitung untuk prodi Anda.'
                    }
                />
                <AmiTabs tabs={tabs} active={tab} onChange={setTab} idPrefix={idPrefix} />
            </div>

            <div id={`${idPrefix}-panel`} role="tabpanel" aria-labelledby={`${idPrefix}-tab-${tab}`} className="flex flex-col gap-4">
                <AmiRoleGuard allowed={allowed} fallback={<PendingPanel text="Daftar naskah carry-over sedang disiapkan." />}>
                    {/* Filter (Figma 106:7156): jarak 24 dari tab; entitas 210 px, Ekspor di kanan. TA 198 px (desain 190 px untuk
                        "AMI 2026 (TS)"; nama TA di database "2025/2026" lebih panjang sehingga terpotong di 190 px). */}
                    <div className="mt-2 flex flex-wrap items-center gap-2.5">
                        <span className="text-[12.5px] leading-[normal] font-semibold text-fg-label">Filter:</span>
                        <FilterDropdown
                            label="Tahun AMI"
                            icon={ICONS.calendar}
                            widthClass="w-[198px]"
                            options={academicYears.map((item) => ({ value: item.id, label: academicYearOptionLabel(item, currentAcademicYearId) }))}
                            value={selected.academicYearId}
                            onChange={(academicYearId) => load({ ...selected, academicYearId })}
                        />
                        <FilterDropdown
                            label="Program studi"
                            icon={ICONS.school}
                            widthClass="w-[210px]"
                            options={entities.map((item) => ({ value: item.id, label: item.label }))}
                            value={selected.entity}
                            onChange={(entityId) => load({ ...selected, entity: entityId })}
                        />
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

                    {tab === 'capaian' ? (
                        <div aria-busy={loading || undefined} className={`flex flex-col gap-4 transition-opacity ${loading ? 'opacity-60' : ''}`}>
                            <AmiSummaryCard detail={detail} academicYearName={year?.name ?? ''} />
                            <SixIndicatorsScorecard
                                indicators={indicators}
                                perProdi={selected.entity !== INSTITUSI}
                                academicYears={academicYears}
                                academicYearId={selected.academicYearId}
                            />
                            {/* Kalimat kedua desain ("Klik kartu indikator …") ditambahkan bersama drawer bukti (S5-03 sesi 2). */}
                            <InfoBanner>Naskah lintas prodi dihitung penuh (×1) di setiap prodi terkait.</InfoBanner>
                        </div>
                    ) : tab === 'tren' ? (
                        <PendingPanel text="Tabel dan grafik tren antar tahun sedang disiapkan." />
                    ) : (
                        <PendingPanel text="Daftar naskah carry-over sedang disiapkan." />
                    )}
                </AmiRoleGuard>
            </div>

            <ExportSuccessToast result={exported} onClose={() => setExported(null)} />
        </div>
    );
}

/**
 * Halaman SPMI & AMI (S5-03, US-3.1/3.2/3.3/3.5/3.6), Figma KSDAS 106:7142 (Admin Penuh) & 125:1485 (peran lain).
 * Sesi 1: tab Capaian Indikator (Ringkasan + 6 kartu UI-C08) dan penjaga akses UI-C07. Tab Tren & Carry-over serta
 * drawer "Lihat dokumen bukti" menyusul (sesi 2–3).
 * Props dari AmiAnalysisLivewire (data contoh dari mocks/modul-c/ami-analysis.js bila tabel AMI belum ada):
 * - formulas, entities [{ id: 'INSTITUSI'|uuid, label }], academicYears [{ id, name }], selected { entity, academicYearId },
 *   detail (6 indikator), trend, message (pesan bila pengguna tidak boleh melihat data), exportUrl (null = data contoh).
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
    message = null,
    exportUrl = null,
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
                    title={title}
                    formulas={formulas}
                    entities={entities}
                    academicYears={academicYears}
                    selected={selected}
                    detail={detail}
                    exportUrl={exportUrl}
                />
            )}
        </AppLayout>
    );
}
