import { documentCode } from '../../lib/modul-c/benefits';

/**
 * Baris "Dari IA DOC-05 · judul" untuk bukti milik IA turunan yang ikut tampil di halaman MoU/PKS (US-2.15, temuan H8).
 * ASUMSI: belum ada di desain; gaya mengikuti teks kecil tabel Manfaat Nyata.
 *
 * Props:
 * - source: { id, type, title, href? } | null = null   naskah asal bukti; null → tidak menampilkan apa pun
 *
 * Contoh: <EvidenceSource source={entry.source} />
 */
export default function EvidenceSource({ source = null }) {
    if (!source) return null;
    const label = [`Dari ${source.type} ${documentCode(source)}`, source.title].filter(Boolean).join(' · ');

    return (
        <p className="mt-0.5 truncate text-[11.5px] leading-normal font-normal text-fg-subtle" title={label}>
            {source.href ? (
                <a href={source.href} className="text-link underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-link">
                    {label}
                </a>
            ) : (
                label
            )}
        </p>
    );
}
