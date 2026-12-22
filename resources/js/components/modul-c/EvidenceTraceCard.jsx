import { useId, useState } from 'react';
import { benefitLabel, documentCode, evidenceCount, evidenceFiles, evidenceKindLabel, formatFileSize, formatShortDate } from '../../lib/modul-c/benefits';
import AssetIcon from './AssetIcon';
import actionDownloadIcon from './icons/action-download.svg';
import actionEyeIcon from './icons/action-eye.svg';
import chevronDownLinkIcon from './icons/chevron-down-link.svg';
import chevronUpLinkIcon from './icons/chevron-up-link.svg';
import traceArrowIcon from './icons/trace-arrow.svg';

/** Ikon Figma KSDAS 154:2275 / 154:2424, dipakai apa adanya (ukuran root SVG = bingkai). */
const ICONS = {
    arrow: { src: traceArrowIcon, box: 16, width: 16, height: 16 },
    chevronUp: { src: chevronUpLinkIcon, box: 14, width: 14, height: 14 },
    chevronDown: { src: chevronDownLinkIcon, box: 14, width: 14, height: 14 },
    view: { src: actionEyeIcon, box: 14, width: 14, height: 14 },
    download: { src: actionDownloadIcon, box: 14, width: 14, height: 14 },
};

/**
 * Satu kotak jejak (Figma 154:2277): lebar 176, latar #f6f5f1 → bg, border #e6e5e2 → border-soft, sudut 10,
 * padding 10/12, jarak 3. Label SemiBold 10,5 (#8a8f99 → fg-subtle), isi SemiBold 12,5 navy, keterangan Regular 11,5.
 */
function TraceStep({ label, value, note, title }) {
    return (
        <div className="flex w-[176px] shrink-0 flex-col gap-[3px] rounded-control border border-border-soft bg-bg px-3 py-2.5 leading-[normal] break-words">
            <p className="text-[10.5px] font-semibold text-fg-subtle uppercase">{label}</p>
            <p title={title} className="line-clamp-2 text-[12.5px] font-semibold text-fg">
                {value}
            </p>
            {note ? <p className="line-clamp-2 text-[11.5px] text-fg-subtle">{note}</p> : null}
        </div>
    );
}

/** Panah antar kotak (Figma icon/arrowR 16, #9ea3ad bawaan aset). */
const Arrow = () => <AssetIcon icon={ICONS.arrow} />;

/** Keterangan kotak BUKTI dari jenis berkas yang ada di BE (desain: "Terverifikasi" — BE belum punya verifikasi). */
function evidenceNote(entry, files) {
    if (files === 0) return 'Perlu bukti';
    const kinds = [...new Set(evidenceFiles([entry]).map((file) => file.kind))];

    return kinds.length > 1 ? 'Laporan & tautan' : evidenceKindLabel(kinds[0]);
}

/**
 * Tabel berkas satu manfaat (Figma 154:2314): Berkas 300 (nama SemiBold 12,5 + ukuran 11,5), Jenis bukti 150, Tanggal 110,
 * Aksi; kepala Regular 12 (#5f6672 → fg-subtle), isi 12,5 (#222c42 → fg-label), garis #e6e5e2 → border-soft.
 * ASUMSI (sama dengan tab Bukti Dukung S4-02): kolom Verifikasi disembunyikan (BE belum punya status verifikasi);
 * Tanggal = tanggal manfaat; tautan → "Lihat" (tab baru), PDF laporan → "Unduh" (BE mengirim PDF sebagai unduhan).
 */
function EvidenceFileTable({ entry, canDownload = true }) {
    const files = evidenceFiles([entry]);
    const headClass = 'px-3 py-2.5 text-left text-[12px] font-normal text-fg-subtle';
    const actionClass = 'inline-flex items-center gap-[5px] text-[12.5px] font-semibold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link';

    if (files.length === 0) {
        return <p className="border-t border-border-soft px-3 py-3 text-[12px] leading-[normal] text-fg-subtle">Belum ada berkas bukti untuk manfaat ini.</p>;
    }

    return (
        // relative: teks sr-only (absolute) ikut terpotong di wadah ini, jadi halaman tidak melebar di HP.
        <div className="relative overflow-x-auto">
            <table className="w-full min-w-[640px] table-fixed border-collapse leading-[normal]">
                <caption className="sr-only">Berkas bukti manfaat {entry.description}</caption>
                <colgroup>
                    <col className="w-[324px]" />
                    <col className="w-[174px]" />
                    <col className="w-[134px]" />
                    <col />
                </colgroup>
                <thead>
                    <tr className="border-b border-border-soft">
                        {['Berkas', 'Jenis bukti', 'Tanggal', 'Aksi'].map((header) => (
                            <th key={header} scope="col" className={headClass}>
                                {header}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {files.map((file) => (
                        <tr key={file.key} className="border-b border-border-soft align-middle">
                            <td className="px-3 py-3.5">
                                <p className="truncate text-[12.5px] font-semibold text-fg" title={file.name}>
                                    {file.name}
                                </p>
                                <p className="mt-0.5 text-[11.5px] text-fg-subtle">{file.kind === 'LAPORAN' ? formatFileSize(file.size) || 'PDF' : 'tautan eksternal'}</p>
                            </td>
                            <td className="px-3 py-3.5 text-[12.5px] text-fg-label">{evidenceKindLabel(file.kind)}</td>
                            <td className="px-3 py-3.5 text-[12.5px] text-fg-label">{entry.date ? formatShortDate(entry.date) : '-'}</td>
                            <td className="px-3 py-3.5">
                                {file.kind === 'TAUTAN' ? (
                                    <a href={file.url} target="_blank" rel="noopener noreferrer" className={actionClass}>
                                        <AssetIcon icon={ICONS.view} />
                                        Lihat
                                        <span className="sr-only">{file.name} (tab baru)</span>
                                    </a>
                                ) : canDownload ? (
                                    <a href={file.url} download={file.name} className={actionClass}>
                                        <AssetIcon icon={ICONS.download} />
                                        Unduh
                                        <span className="sr-only">{file.name}</span>
                                    </a>
                                ) : (
                                    // BUG-C-004 (ASUMSI tampilan): tanpa izin unduh, tombol diganti tanda "-" (unduhan pasti ditolak 403).
                                    <span className="text-[12.5px] text-fg-subtle">
                                        -<span className="sr-only">Anda tidak memiliki akses mengunduh {file.name}</span>
                                    </span>
                                )}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

/**
 * Kartu "Jejak" bukti kegiatan (Figma KSDAS 154:2275 terbuka / 154:2395 tertutup), bagian UI-C04 (US-2.15, S5-04).
 * Murni baca: rantai NASKAH → MANFAAT NYATA → BUKTI → INDIKATOR AMI, tombol "Lihat bukti / Sembunyikan bukti",
 * dan tabel berkas. Kartu terbuka berbingkai navy 1,5 (#122b54 → border-strong), tertutup #e6e5e2 → border-soft.
 * ASUMSI (BE belum punya datanya): kotak KEGIATAN (kode KGT & judul kegiatan) dan status "Terverifikasi" disembunyikan;
 * tanggal kegiatan ditulis di kotak MANFAAT NYATA. Badge "Perlu bukti" (#fde8e8/#c23434 → danger-soft/danger-text)
 * tampil bila manfaat belum punya berkas. Bisa dipakai ulang untuk tab "Telusur Asesor" di halaman bukti manfaat.
 *
 * Props:
 * - entry: entri bukti manfaat dari BE { id, documentId, date, type, description, link, report, naskahTitle? } (wajib)
 * - documentType: string = 'IA'        jenis naskah sumber entri (bukti kegiatan hanya di IA)
 * - partner: string|null = null        nama mitra naskah sumber; null → kotak NASKAH menampilkan judul naskah
 * - indicatorLabel: string = ''        isi kotak INDIKATOR AMI ("1 · Kerja sama internasional"); kosong → kotak tidak tampil
 * - defaultOpen: boolean = false       tabel berkas terbuka saat pertama tampil
 * - canDownload: boolean = true        false = tombol "Unduh" PDF laporan diganti "-" (BUG-C-004, pengguna tanpa izin unduh)
 *
 * Contoh: <EvidenceTraceCard entry={activity} partner={document.partner} indicatorLabel="1 · Kerja sama internasional" />
 */
export default function EvidenceTraceCard({ entry, documentType = 'IA', partner = null, indicatorLabel = '', defaultOpen = false, canDownload = true }) {
    const [open, setOpen] = useState(defaultOpen);
    const tableId = useId();
    const files = evidenceCount(entry);
    const category = benefitLabel(entry.type);
    const date = entry.date ? formatShortDate(entry.date) : null;
    const source = `${documentType} ${documentCode({ id: entry.documentId })}`;

    return (
        <li className={`flex flex-col gap-3 rounded-tile p-[14px] ${open ? 'border-[1.5px] border-border-strong' : 'border border-border-soft'}`}>
            <div role="group" aria-label="Jejak bukti" className="flex flex-wrap items-center gap-1.5">
                <TraceStep label="Naskah" value={source} note={partner ?? entry.naskahTitle} title={entry.naskahTitle ?? undefined} />
                <Arrow />
                <TraceStep label="Manfaat nyata" value={entry.description} note={[category, date].filter(Boolean).join(' · ')} title={entry.description} />
                <Arrow />
                <TraceStep label="Bukti" value={files > 0 ? `${files} berkas` : 'Belum ada bukti'} note={evidenceNote(entry, files)} />
                {indicatorLabel ? (
                    <>
                        <Arrow />
                        <TraceStep label="Indikator AMI" value={indicatorLabel} />
                    </>
                ) : null}
            </div>
            <div className="flex items-center gap-1.5">
                <button
                    type="button"
                    aria-expanded={open}
                    aria-controls={tableId}
                    onClick={() => setOpen((value) => !value)}
                    className="flex items-center gap-1 rounded-control-sm text-[12.5px] leading-[normal] font-semibold text-link hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                >
                    {open ? 'Sembunyikan bukti' : 'Lihat bukti'}
                    <AssetIcon icon={open ? ICONS.chevronUp : ICONS.chevronDown} />
                </button>
                <span className="flex-1" />
                {files === 0 ? <span className="rounded-[20px] bg-danger-soft px-2.5 py-1 text-[11.5px] leading-[normal] font-semibold text-danger-text">Perlu bukti</span> : null}
            </div>
            <div id={tableId} hidden={!open}>
                {open ? <EvidenceFileTable entry={entry} canDownload={canDownload} /> : null}
            </div>
        </li>
    );
}
