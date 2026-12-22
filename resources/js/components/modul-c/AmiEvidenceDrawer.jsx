import { documentCode } from '../../lib/modul-c/benefits';
import { GREEN_BADGE } from '../../lib/modul-c/tones';
import {
    activitySourceType,
    describeSource,
    evidenceState,
    formatDocumentPeriod,
    formatIndicatorValue,
    formatTarget,
    iaActivities,
    indicatorTraceLabel,
    partnerScopeLabel,
    validationLabel,
} from '../../lib/modul-c/ami';
import Button from '../ui/Button';
import Modal from '../ui/Modal';
import EvidenceTraceCard from './EvidenceTraceCard';
import { StatusBadge } from './SixIndicatorsScorecard';

/** Pil konteks kecil (gaya chip "Menampilkan data" Analisis): latar surface-selected, SemiBold 11,5 navy. */
const Chip = ({ children }) => <span className="rounded-[20px] bg-surface-selected px-2.5 py-1 text-[11.5px] leading-[normal] font-semibold text-fg">{children}</span>;

/** Kotak pesan keadaan (ASUMSI, gaya kartu kosong Modul C). `role="status"` agar pembaca layar mengumumkannya. */
function StateNote({ children, action = null }) {
    return (
        <div role="status" className="flex flex-col items-start gap-2.5 rounded-tile border border-border-soft bg-bg px-5 py-4 text-[12.5px] leading-normal text-fg-subtle">
            <p>{children}</p>
            {action}
        </div>
    );
}

/**
 * Kepala drawer: nomor + nama indikator, nilai & target, badge status (gaya kartu indikator 106:7227), deskripsi/rumus
 * dari BE, lalu konteks entitas · TA · sumber.
 */
function IndicatorHeader({ indicator, formula, perProdi, entityLabel, academicYearName, source, count }) {
    const number = /^IND-(\d+)$/.exec(indicator.code ?? '')?.[1] ?? indicator.code;
    const sourceInfo = source ? describeSource(source) : null;

    return (
        <section aria-label="Indikator yang ditelusuri" className="flex flex-col gap-2 rounded-tile border border-border-soft bg-surface px-5 py-4 leading-[normal]">
            <div className="flex items-center justify-between gap-3">
                <p className="text-[11px] font-semibold text-fg-subtle uppercase">Indikator {number}</p>
                <StatusBadge indicator={indicator} />
            </div>
            <h3 className="text-[16px] font-bold text-fg">{indicator.name}</h3>
            <p className="flex flex-wrap items-end gap-x-2.5">
                <span className="text-[22px] font-bold text-fg">{formatIndicatorValue(indicator)}</span>
                <span className="text-[12.5px] font-medium text-fg-subtle">{formatTarget(indicator, { perProdi })}</span>
            </p>
            {formula?.description ? <p className="text-[12.5px] text-fg-label">{formula.description}</p> : null}
            {formula?.formula ? <p className="rounded-control-sm bg-bg px-3 py-2 font-mono text-[12px] text-fg">{formula.formula}</p> : null}
            <div className="mt-1 flex flex-wrap items-center gap-1.5">
                {entityLabel ? <Chip>{entityLabel}</Chip> : null}
                {academicYearName ? <Chip>TA {academicYearName}</Chip> : null}
                {sourceInfo ? <Chip>{sourceInfo.badge}</Chip> : null}
                {count !== null ? <span className="ml-1 text-[12px] text-fg-subtle">{count} naskah dihitung pada indikator ini</span> : null}
            </div>
        </section>
    );
}

/**
 * Satu naskah yang dihitung (ASUMSI tata letak; badge jenis & chip prodi mengikuti panel Naskah Lintas Prodi 106:6869),
 * lalu bukti kegiatan dari naskah IA (kartu Jejak 154:2275). Naskah non-IA menampilkan bukti dari IA turunannya (BE).
 */
function DocumentCard({ document, indicatorLabel }) {
    const activities = iaActivities(document);
    const scope = partnerScopeLabel(document.partnerScope);
    const validation = validationLabel(document.validation);
    const meta = [documentCode(document), document.number ? `No. ${document.number}` : null].filter(Boolean).join(' · ');

    return (
        <li className="flex flex-col gap-3 rounded-tile border border-border-soft bg-surface px-5 py-4 leading-[normal]">
            <div className="flex items-start gap-3.5">
                <span className="flex h-[30px] w-11 shrink-0 items-center justify-center rounded-[7px] bg-primary text-[11px] font-bold text-on-primary">{document.type}</span>
                <div className="flex min-w-0 flex-1 flex-col gap-1">
                    <h4 className="text-[13.5px] font-semibold break-words text-fg">{document.title || '(Tanpa judul)'}</h4>
                    <p className="text-[12px] text-fg-subtle">{meta}</p>
                </div>
            </div>
            <dl className="grid grid-cols-[repeat(auto-fit,minmax(180px,1fr))] gap-x-6 gap-y-2 text-[12px]">
                <div className="min-w-0">
                    <dt className="text-fg-subtle">Mitra</dt>
                    <dd className="mt-0.5 font-semibold break-words text-fg">
                        {document.partner ?? '-'}
                        {scope ? <span className="font-normal text-fg-subtle"> · {scope}</span> : null}
                    </dd>
                </div>
                <div>
                    <dt className="text-fg-subtle">Masa berlaku</dt>
                    <dd className="mt-0.5 font-semibold text-fg">{formatDocumentPeriod(document)}</dd>
                </div>
                <div>
                    {/* ASUMSI (09/12): tabel naskah Modul B tidak punya status validasi, jadi yang tampil status naskah (Aktif/Nonaktif). */}
                    <dt className="text-fg-subtle">Status naskah</dt>
                    <dd className="mt-0.5 font-semibold text-fg">{validation ?? '-'}</dd>
                </div>
                {document.mbkm ? (
                    <div>
                        <dt className="text-fg-subtle">Pembelajaran luar kampus</dt>
                        <dd className="mt-0.5">
                            <span className={`rounded-[20px] px-2.5 py-0.5 text-[11.5px] font-semibold ${GREEN_BADGE}`}>MBKM</span>
                        </dd>
                    </div>
                ) : null}
            </dl>
            {(document.programNames ?? []).length > 0 ? (
                <div className="flex flex-wrap items-center gap-1.5">
                    <span className="text-[11.5px] font-medium text-fg-subtle">Dihitung di:</span>
                    <ul aria-label="Dihitung di prodi" className="flex flex-wrap gap-1.5">
                        {document.programNames.map((name, index) => (
                            <li key={`${index}:${name}`} className="rounded-[6px] bg-surface-selected px-[9px] py-[3px] text-[11px] font-semibold text-fg">
                                {name}
                            </li>
                        ))}
                    </ul>
                </div>
            ) : null}
            <div className="flex flex-col gap-2.5 border-t border-border-soft pt-3">
                <h5 className="text-[12.5px] font-semibold text-fg">
                    Bukti kegiatan <span className="font-normal text-fg-subtle">({activities.length})</span>
                </h5>
                {activities.length === 0 ? (
                    <p className="text-[12px] text-fg-subtle">Belum ada bukti kegiatan dari naskah IA.</p>
                ) : (
                    <ul aria-label={`Bukti kegiatan ${documentCode(document)}`} className="flex flex-col gap-3">
                        {activities.map((activity) => (
                            <EvidenceTraceCard
                                key={activity.id}
                                entry={activity}
                                documentType={activitySourceType(activity, document)}
                                partner={Number(activity.documentId) === Number(document.id) ? document.partner : null}
                                indicatorLabel={indicatorLabel}
                            />
                        ))}
                    </ul>
                )}
            </div>
        </li>
    );
}

/**
 * Drawer "Lihat dokumen bukti" satu indikator AMI (bagian UI-C08, US-3.2 drill-down; bukti kegiatan S5-04/US-2.15).
 * ASUMSI: tidak ada desain drawer di Figma KSDAS (frame 145:1979 berisi Laporan Dikti), jadi memakai ui/Modal bersama
 * (dialog Modul C: Esc menutup, fokus terkunci) dan gaya kartu Modul C. Bukti kegiatan memakai kartu Jejak 154:2275.
 * Murni baca dan murni tampilan: data lewat props, halaman yang memanggil BE (AmiAnalysisLivewire::bukti).
 * Tombol "Unduh .xlsx" (145:2243) tidak dipasang: milik Laporan Dikti (S5-05), BE tidak punya ekspor daftar bukti.
 *
 * Props:
 * - open: boolean = false
 * - indicator: indikator dari `detail.indicators` { code, name, unit, targetOperator, targetValue, value, tercapai } | null
 * - result: jawaban bukti() { indicator (kotak rumus), source: 'KALKULASI'|'IMPOR'|null, documents[] } | null
 * - loading: boolean = false
 * - error: string = ''                 pesan gagal memuat (tampil + tombol "Coba lagi")
 * - perProdi: boolean = true           entitas prodi → target jumlah ditulis "/ prodi"
 * - entityLabel, academicYearName: string = ''   konteks pilihan filter
 * - onRetry: () => void, onClose: () => void, boundsRef: ref area konten (posisi modal, lihat ui/Modal)
 *
 * Contoh: <AmiEvidenceDrawer open indicator={card} result={jawaban} entityLabel="Institusi" academicYearName="2025/2026"
 *             onRetry={muatUlang} onClose={tutup} boundsRef={contentRef} />
 */
export default function AmiEvidenceDrawer({
    open = false,
    indicator = null,
    result = null,
    loading = false,
    error = '',
    perProdi = true,
    entityLabel = '',
    academicYearName = '',
    onRetry,
    onClose,
    boundsRef,
}) {
    if (!open || !indicator) return null;
    const state = loading || error ? null : evidenceState(result);
    const documents = result?.documents ?? [];
    const indicatorLabel = indicatorTraceLabel(indicator);

    return (
        <Modal
            open
            onClose={onClose}
            boundsRef={boundsRef}
            width={960}
            title="Dokumen Bukti Indikator AMI"
            footer={
                <Button variant="ghost" onClick={onClose}>
                    Tutup
                </Button>
            }
        >
            <div aria-busy={loading || undefined} className="flex flex-col gap-4 font-inter">
                <IndicatorHeader
                    indicator={indicator}
                    formula={result?.indicator ?? null}
                    perProdi={perProdi}
                    entityLabel={entityLabel}
                    academicYearName={academicYearName}
                    source={loading || error ? null : (result?.source ?? null)}
                    count={state === 'list' || state === 'empty' ? documents.length : null}
                />

                {loading ? <StateNote>Memuat dokumen bukti…</StateNote> : null}
                {!loading && error ? (
                    <StateNote
                        action={
                            onRetry ? (
                                <Button variant="ghost" onClick={onRetry}>
                                    Coba lagi
                                </Button>
                            ) : null
                        }
                    >
                        {error}
                    </StateNote>
                ) : null}
                {state === 'none' ? <StateNote>Belum ada hasil perhitungan indikator ini pada TA {academicYearName || 'yang dipilih'}.</StateNote> : null}
                {state === 'impor' ? <StateNote>Hasil indikator ini berasal dari impor Excel, sehingga tidak ada daftar naskah yang ditautkan.</StateNote> : null}
                {state === 'empty' ? <StateNote>Tidak ada naskah yang dihitung pada indikator ini.</StateNote> : null}
                {state === 'list' ? (
                    <ul aria-label={`Naskah yang dihitung pada ${indicator.name}`} className="flex flex-col gap-3">
                        {documents.map((document) => (
                            <DocumentCard key={document.id} document={document} indicatorLabel={indicatorLabel} />
                        ))}
                    </ul>
                ) : null}
            </div>
        </Modal>
    );
}
