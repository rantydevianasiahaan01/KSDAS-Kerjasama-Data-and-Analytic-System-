import { benefitLabel, documentCode, evidenceCount, formatShortDate, sortByNewest, summarizeBenefits } from '../../lib/modul-c/benefits';
import EvidenceSource from './EvidenceSource';
import MaskIcon from './MaskIcon';
import traceArrowIcon from './icons/trace-arrow-bold.svg';
import traceCapIcon from './icons/trace-cap.svg';
import traceClipIcon from './icons/trace-clip.svg';

/** Satu kotak rantai (Figma 363:14740): ikon 28 + label 12, isi SemiBold 16, keterangan 12 dengan titik status 7. */
function ChainNode({ icon, label, value, note, dotClass = '' }) {
    return (
        <li className="flex min-w-0 flex-1 flex-col gap-2 rounded-tile border border-border bg-surface p-3.5">
            <p className="flex items-center gap-2 text-[12px] leading-4 font-medium text-fg-subtle">
                <span className="flex size-7 shrink-0 items-center justify-center rounded-control-sm bg-surface-selected text-fg">
                    <MaskIcon src={icon} width={14} height={14} />
                </span>
                {label}
            </p>
            <p className="text-[16px] leading-6 font-semibold text-fg">{value}</p>
            <p className="flex items-center gap-1.5 text-[12px] leading-4 font-medium text-fg-subtle">
                {dotClass ? <span aria-hidden="true" className={`size-[7px] shrink-0 rounded-full ${dotClass}`} /> : null}
                <span className="min-w-0 truncate">{note}</span>
            </p>
        </li>
    );
}

/** Panah antar kotak; di HP kotak bertumpuk, jadi panah menghadap ke bawah. */
const ChainArrow = () => (
    <li aria-hidden="true" className="flex shrink-0 items-center justify-center text-fg-subtle max-sm:rotate-90">
        <MaskIcon src={traceArrowIcon} width={16} height={16} />
    </li>
);

/**
 * Isi tab "Telusur Asesor" untuk admin (Figma KSDAS 747:2761: rantai 363:14739 + matriks 363:14791), bagian UI-C04
 * (US-2.15). Murni baca. Untuk mode lihat (user/asesor) desainnya kartu jejak: EvidenceTraceCard (747:2766).
 * ASUMSI (BE belum punya datanya), jadi disembunyikan: kotak & kolom "Kegiatan", kolom "Rantai bukti", status
 * "Terverifikasi"/"Menunggu", dan panel "Paket Bukti Asesor" (unduh paket PDF, tautan asesor 14 hari).
 * Status di sini hanya "Ada bukti" / "Perlu bukti"; jumlah bukti membuka tab Bukti Dukung tersaring (drill-down).
 *
 * Props:
 * - document: { id, type, partner } (wajib)
 * - entries: entri manfaat naskah ini (bentuk sama dengan RealBenefitEvidencePanel) = []
 * - onShowEvidence(entry): buka berkas bukti satu manfaat
 *
 * Contoh: <EvidenceTraceMatrix document={document} entries={entries} onShowEvidence={showEvidenceOf} />
 */
export default function EvidenceTraceMatrix({ document, entries = [], onShowEvidence }) {
    const stats = summarizeBenefits(entries);
    const reports = entries.filter((entry) => entry.report).length;
    const headClass = 'py-[9px] pr-3 text-left text-[12px] leading-4 font-medium text-fg';

    return (
        <div className="flex flex-col gap-4">
            <ol aria-label="Rantai penelusuran" className="flex items-stretch gap-2.5 max-sm:flex-col">
                <ChainNode icon={traceClipIcon} label={`Naskah ${document.type}`} value={documentCode(document)} note={document.partner} />
                <ChainArrow />
                <ChainNode
                    icon={traceCapIcon}
                    label="Manfaat nyata"
                    value={stats.total}
                    note={`${stats.withEvidence} dari ${stats.total} berbukti`}
                    dotClass={stats.withEvidence === stats.total ? 'bg-success' : 'bg-warning'}
                />
                <ChainArrow />
                <ChainNode icon={traceClipIcon} label="Bukti dukung" value={stats.files} note={`${reports} laporan PDF · ${stats.files - reports} tautan`} />
            </ol>
            <div>
                <h3 className="text-[14px] leading-5 font-medium text-fg">Matriks penelusuran</h3>
                <p className="mt-2.5 text-[12px] leading-4 font-medium text-fg-subtle">Setiap manfaat nyata harus tertaut ke bukti dukung agar bisa ditelusuri asesor.</p>
                <div className="relative mt-2.5 overflow-x-auto">
                    <table className="w-full min-w-[420px] table-fixed border-collapse">
                        <caption className="sr-only">Matriks penelusuran manfaat nyata ke bukti dukung</caption>
                        <colgroup>
                            <col />
                            <col className="w-[90px]" />
                            <col className="w-[120px]" />
                        </colgroup>
                        <thead>
                            <tr className="border-b border-border-soft">
                                {['Manfaat nyata', 'Bukti', 'Status'].map((header) => (
                                    <th key={header} scope="col" className={headClass}>
                                        {header}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {sortByNewest(entries).map((entry) => {
                                const files = evidenceCount(entry);

                                return (
                                    <tr key={entry.id} className="border-b border-border-soft align-middle last:border-b-0">
                                        <td className="py-[9px] pr-3">
                                            <p className="line-clamp-2 text-[14px] leading-5 font-medium break-words text-fg">{entry.description}</p>
                                            <p className="mt-0.5 text-[12px] leading-4 font-medium text-fg-subtle">
                                                {[benefitLabel(entry.type), entry.date ? formatShortDate(entry.date) : null].filter(Boolean).join(' · ')}
                                            </p>
                                            <EvidenceSource source={entry.source} />
                                        </td>
                                        <td className="py-[9px] pr-3 text-[12px] leading-4 font-medium">
                                            {files > 0 ? (
                                                <button
                                                    type="button"
                                                    onClick={() => onShowEvidence(entry)}
                                                    aria-label={`Lihat ${files} bukti untuk ${entry.description}`}
                                                    className="text-link underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-link"
                                                >
                                                    {files} berkas
                                                </button>
                                            ) : (
                                                <span className="text-danger-text">0</span>
                                            )}
                                        </td>
                                        <td className="py-[9px]">
                                            <span className={`inline-block rounded-full px-2.5 py-[3px] text-[12px] leading-4 font-medium whitespace-nowrap ${files > 0 ? 'bg-badge-active-bg text-badge-active-fg' : 'bg-danger-soft text-danger-text'}`}>
                                                {files > 0 ? 'Ada bukti' : 'Perlu bukti'}
                                            </span>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    );
}
