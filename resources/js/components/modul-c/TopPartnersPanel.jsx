import { useId } from 'react';

/**
 * "Mitra Kerja Sama Teratas" (Figma KSDAS 106:6815): bagian "mitra" dari grafik analitik US-1.1 (UI-C02).
 * Murni tampilan; data dihitung di halaman (lib/modul-c/analytics.js `topPartners`), jadi bisa di-import
 * Modul A (Beranda). Gaya kartu sama dengan grafik UI-C02: border #e6e5e2 → border-soft, radius 12, padding 18/20.
 * Baris: inisial 36 px radius 9 (#e7ecf5 → surface-selected), nama SemiBold 13, jenis Regular 11,5 (#8a8f99 →
 * fg-subtle), pil "n naskah" radius 8; pemisah garis border-soft. Keadaan kosong tidak didesain (teks singkat).
 *
 * Props:
 * - partners: { id, name, initials, count, types: string[] }[] = []   urutan sudah dari terbanyak (maks 4 di desain)
 *
 * Contoh: <TopPartnersPanel partners={topPartners(documents, filter)} />
 */
export default function TopPartnersPanel({ partners = [] }) {
    const titleId = useId();

    return (
        <section aria-labelledby={titleId} className="flex min-w-0 flex-col gap-4 rounded-tile border border-border-soft bg-surface px-5 py-[18px] font-inter">
            <h2 id={titleId} className="text-[15px] leading-normal font-bold text-fg">
                Mitra Kerja Sama Teratas
            </h2>
            {partners.length === 0 ? (
                <p className="text-[12.5px] leading-normal text-fg-subtle">Belum ada mitra pada hasil ini.</p>
            ) : (
                <ol aria-labelledby={titleId} className="flex flex-col">
                    {partners.map((partner) => (
                        <li key={partner.id} className="flex items-center gap-3 border-t border-border-soft py-2.5 first:border-t-0">
                            <span
                                aria-hidden="true"
                                className="flex size-9 shrink-0 items-center justify-center rounded-[9px] bg-surface-selected text-[12px] leading-normal font-bold text-fg"
                            >
                                {partner.initials}
                            </span>
                            <div className="flex min-w-0 flex-1 flex-col gap-0.5">
                                <p className="truncate text-[13px] leading-normal font-semibold text-fg">{partner.name}</p>
                                <p className="truncate text-[11.5px] leading-normal text-fg-subtle">{partner.types.join(' · ')}</p>
                            </div>
                            <span className="shrink-0 rounded-control-sm bg-surface-selected px-2.5 py-1 text-[11.5px] leading-normal font-semibold text-fg">
                                {partner.count} naskah
                            </span>
                        </li>
                    ))}
                </ol>
            )}
        </section>
    );
}
