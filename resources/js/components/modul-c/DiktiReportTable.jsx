import { MaskIcon } from '../icons/Icon';
import { isMissing, sectionLabel, splitBukti, splitWaktu, tingkatColumn, TINGKAT_COLUMNS } from '../../lib/modul-c/dikti';
import AssetIcon from './AssetIcon';
import alertWarningSmallIcon from './icons/alert-warning-small.svg';
import checkNavyIcon from './icons/check-navy.svg';
import reportIcon from './icons/report.svg';

/**
 * Lebar kolom Figma KSDAS 145:2266 (isi + jarak 10): NO 24, Lembaga Mitra 138, INT/NAS/LOK 30, Judul 150,
 * Manfaat 160, Waktu & Durasi 148, Bukti 148, Tahun Berakhir 70. Area konten aplikasi lebih sempit dari frame Figma
 * (1026 vs 1086 px pada layar 1440), jadi Mitra, Judul, dan Tahun Berakhir sedikit dipersempit dan Manfaat (null)
 * mengambil sisa lebar agar badge "Data belum lengkap" muat satu baris di Manfaat, Waktu, dan Bukti; di layar sempit
 * tabel bisa digeser (min 960 px).
 */
const COLUMN_WIDTHS = [41, 140, 40, 40, 40, 150, null, 158, 158, 90];

/**
 * Badge "Data belum lengkap" (Figma 145:2351): latar #fbf1da → warning-soft, teks & ikon #c78c29 → warning-icon,
 * SemiBold 11,5, sudut 20, padding 4/10, jarak 5. Ikon alert 12 dari Figma (warna bawaan aset).
 */
export function MissingBadge() {
    return (
        <span className="inline-flex max-w-full items-center gap-[5px] rounded-[20px] bg-warning-soft px-2.5 py-1 text-[11.5px] leading-[normal] font-semibold text-warning-icon">
            <AssetIcon icon={{ src: alertWarningSmallIcon, box: 12, width: 12, height: 12 }} />
            Data belum lengkap
        </span>
    );
}

/** Isi sel teks biasa (Regular 12,5, #222c42 → fg-label) atau badge bila BE menandai isian ini kosong. */
function TextCell({ row, field }) {
    return isMissing(row, field) ? <MissingBadge /> : <span className="break-words">{row[field]}</span>;
}

/** Sel dua baris (Figma 145:2304 / 145:2307): baris utama SemiBold 13 navy, keterangan Regular 11,5 abu. */
function TwoLineCell({ main, details }) {
    return (
        <span className="flex flex-col gap-[3px] leading-[normal] break-words">
            <span className="text-[13px] font-semibold text-fg">{main}</span>
            {details.map((detail) => (
                <span key={detail} title={detail} className="line-clamp-2 text-[11.5px] text-fg-subtle">
                    {detail}
                </span>
            ))}
        </span>
    );
}

/** Kolom INT/NAS/LOK: centang di kolom tingkat mitra; tingkat kosong → satu badge selebar tiga kolom (ASUMSI). */
function TingkatCells({ row, cellClass }) {
    const column = tingkatColumn(row);
    if (isMissing(row, 'tingkat')) {
        return (
            <td colSpan={TINGKAT_COLUMNS.length} className={cellClass}>
                <MissingBadge />
            </td>
        );
    }

    return TINGKAT_COLUMNS.map(({ key, label }) => (
        <td key={key} className={cellClass}>
            {/* Ikon centang Figma 145:2294 dipakai sebagai mask agar warnanya ikut token fg (navy / terang di mode gelap). */}
            {column === key ? (
                <>
                    <MaskIcon src={checkNavyIcon} width={15} height={15} className="block text-fg" />
                    <span className="sr-only">{label}</span>
                </>
            ) : null}
        </td>
    ));
}

/**
 * Kartu satu tabel borang Dikti (Figma KSDAS 145:2260 "Card / Tabel 1.a — Kerja Sama Pendidikan"), bagian UI-C06
 * (US-2.14). Murni tampilan: data dari `DiktiReportGenerator` (BE) lewat props.
 * Kartu putih → surface, garis #e6e5e2 → border-soft, sudut 12, padding 18/20, jarak 14. Judul Bold 15 navy +
 * ikon report 17. Kepala tabel #f7f6f2 → bg, SemiBold 11,5 (#5f6672 → fg-subtle); isi Regular 12,5 (#222c42 → fg-label).
 * Sel yang kosong menurut BE (`rows[].missing`) menampilkan badge "Data belum lengkap" (AC US-2.14).
 * Teks waktu & bukti dari BE tidak diubah formatnya, hanya dipecah menjadi dua baris seperti desain.
 *
 * Props:
 * - section: { key, title, rows[] } bagian laporan dari BE (wajib)
 *     rows[]: { no, mitra, tingkat, judul, manfaat, waktu, bukti, tahunBerakhir, missing: string[] }
 * - prodiName: string = ''          nama prodi untuk kaki kartu
 * - academicYearName: string = ''   nama TA untuk kaki kartu
 *
 * Contoh: <DiktiReportTable section={report.sections[0]} prodiName={report.prodi.name} academicYearName={report.academicYear.name} />
 */
export default function DiktiReportTable({ section, prodiName = '', academicYearName = '' }) {
    const { title } = sectionLabel(section);
    const headClass = 'px-[5px] py-[11px] text-left align-middle text-[11.5px] leading-[normal] font-semibold text-fg-subtle first:pl-3 last:pr-3';
    const cellClass = 'px-[5px] py-[13px] align-middle text-[12.5px] leading-[normal] text-fg-label first:pl-3 last:pr-3';
    const headers = ['No', 'Lembaga mitra', ...TINGKAT_COLUMNS.map((column) => column.key), 'Judul kegiatan kerja sama', 'Manfaat bagi PS', 'Waktu & durasi', 'Bukti kerja sama', 'Tahun berakhir'];
    const footer = [`Menampilkan ${section.rows.length} kerja sama`, prodiName, academicYearName ? `TA ${academicYearName}` : ''].filter(Boolean).join(' · ');

    return (
        <section aria-label={title} className="flex flex-col gap-[14px] rounded-tile border border-border-soft bg-surface px-5 py-[18px]">
            <h2 className="flex items-center gap-2 text-[15px] leading-[normal] font-bold text-fg">
                <MaskIcon src={reportIcon} width={17} height={17} className="block text-fg" />
                {title}
            </h2>

            <div className="overflow-x-auto rounded-control border border-border-soft">
                <table className="w-full min-w-[960px] table-fixed border-collapse">
                    <caption className="sr-only">
                        {title} · {prodiName} · TA {academicYearName}
                    </caption>
                    <colgroup>
                        {COLUMN_WIDTHS.map((width, index) => (
                            <col key={headers[index]} style={width ? { width } : undefined} />
                        ))}
                    </colgroup>
                    <thead>
                        <tr className="border-b border-border-soft bg-bg">
                            {headers.map((header) => (
                                <th key={header} scope="col" className={`${headClass} uppercase`}>
                                    {header}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {section.rows.length === 0 ? (
                            <tr>
                                {/* ASUMSI: keadaan bagian kosong tidak ada di desain. */}
                                <td colSpan={headers.length} className={`${cellClass} text-center text-fg-subtle`}>
                                    Belum ada kerja sama pada tabel ini.
                                </td>
                            </tr>
                        ) : (
                            section.rows.map((row) => {
                                const waktu = splitWaktu(row.waktu);
                                const bukti = splitBukti(row.bukti);

                                return (
                                    <tr key={`${row.naskahId}-${row.no}`} className="border-b border-border-soft bg-surface last:border-b-0">
                                        <td className={cellClass}>{row.no}</td>
                                        <td className={cellClass}>
                                            <TextCell row={row} field="mitra" />
                                        </td>
                                        <TingkatCells row={row} cellClass={cellClass} />
                                        <td className={cellClass}>
                                            <TextCell row={row} field="judul" />
                                        </td>
                                        <td className={cellClass}>
                                            <TextCell row={row} field="manfaat" />
                                        </td>
                                        <td className={cellClass}>{isMissing(row, 'waktu') ? <MissingBadge /> : <TwoLineCell main={waktu.range} details={waktu.duration ? [waktu.duration] : []} />}</td>
                                        <td className={cellClass}>{isMissing(row, 'bukti') ? <MissingBadge /> : <TwoLineCell main={bukti.main} details={bukti.details} />}</td>
                                        <td className={cellClass}>
                                            <TextCell row={row} field="tahunBerakhir" />
                                        </td>
                                    </tr>
                                );
                            })
                        )}
                    </tbody>
                </table>
            </div>

            <div className="flex flex-wrap items-center gap-2.5 text-[12px] leading-[normal] text-fg-subtle">
                <p>{footer}</p>
                <span className="flex-1" />
                <p className="font-medium">INT = Internasional · NAS = Nasional · LOK = Wilayah/Lokal</p>
            </div>
        </section>
    );
}
