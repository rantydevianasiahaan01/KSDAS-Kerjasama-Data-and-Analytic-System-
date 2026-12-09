import { useId } from 'react';
import { MAP_IMAGE, MAP_IMAGE_STYLE, mapPosition } from '../../lib/modul-c/partnerMap';
import AssetIcon from './AssetIcon';
import infoIcon from './icons/info.svg';

/** Info 14 px, sama dengan panel Kontribusi (106:6789). */
const INFO_ICON = { src: infoIcon, box: 14, width: 11.6667, height: 11.6667, left: 1.1667, top: 1.1667 };

const describe = (item) => `${item.name}: ${item.partners} mitra, ${item.documents} naskah`;

/** Satu baris daftar lokasi: nama + "n naskah" (kecil) + pil "n mitra" (gaya pil Mitra Teratas 106:6815). */
function LocationRow({ item }) {
    return (
        <li className="flex items-center gap-3 border-t border-border-soft py-2 first:border-t-0">
            <div className="flex min-w-0 flex-1 flex-col gap-0.5">
                <p title={item.name} className="truncate text-[12.5px] leading-normal font-semibold text-fg">
                    {item.name}
                </p>
                <p className="text-[11.5px] leading-normal text-fg-subtle">{item.documents} naskah</p>
            </div>
            <span className="shrink-0 rounded-control-sm bg-surface-selected px-2.5 py-1 text-[11.5px] leading-normal font-semibold text-fg">{item.partners} mitra</span>
        </li>
    );
}

function LocationList({ title, items, empty }) {
    const titleId = useId();

    return (
        <section aria-labelledby={titleId} className="flex flex-col gap-1">
            <h3 id={titleId} className="text-[12px] leading-normal font-semibold text-fg-subtle">
                {title}
            </h3>
            {items.length === 0 ? (
                <p className="text-[12px] leading-normal text-fg-subtle">{empty}</p>
            ) : (
                <ul aria-labelledby={titleId} className="flex flex-col">
                    {items.map((item) => (
                        <LocationRow key={item.code ?? item.name} item={item} />
                    ))}
                </ul>
            )}
        </section>
    );
}

/**
 * MapPinMitra (revisi klien S3, US-1.1): peta pin lokasi mitra sesuai filter.
 * ASUMSI (TIDAK ADA di desain Figma KSDAS; desain Beranda hanya "Sebaran Mitra Kerja Sama" per pulau milik Modul A):
 * - Kartu bergaya Modul C (border-soft, radius 12, padding 18/20, judul Bold 15, info 14 px + Regular 12).
 * - Peta = gambar statis yang sama dengan Beranda (latar map-surface, garis putus-putus map-border), tanpa library peta,
 *   tanpa internet. Pin per PROVINSI (lokasi mitra di data hanya sampai provinsi) di koordinat ibu kota (tabel provinsi);
 *   angka di pin = jumlah mitra. Gaya pin sama dengan penanda Beranda (lingkaran putih, garis hijau).
 * - Daftar di kanan: dalam negeri per provinsi, luar negeri per negara, dan catatan "x mitra belum berlokasi".
 * Murni tampilan; data dari lib/modul-c/partnerMap.js `partnerMap` atau langsung dari `map` DashboardAnalyticsService (BE),
 * jadi bisa di-import Modul A (Beranda).
 *
 * Props (bentuk sama dengan `map` BE):
 * - provinces: { code, name, latitude: number|null, longitude: number|null, partners, documents }[] = []
 * - countries: { name, partners, documents }[] = []
 * - unmapped: { partners, documents } = { partners: 0, documents: 0 }
 *
 * Contoh: <MapPinMitra {...partnerMap(filterDocuments(documents, filter), provinces)} />
 */
export default function MapPinMitra({ provinces = [], countries = [], unmapped = { partners: 0, documents: 0 } }) {
    const titleId = useId();
    // Pin kecil digambar terakhir agar tidak tertutup pin besar di provinsi yang berdekatan (mis. Jakarta–Banten–Jabar).
    const pins = provinces
        .map((province) => ({ ...province, position: mapPosition(province.latitude, province.longitude) }))
        .filter((province) => province.position !== null)
        .sort((a, b) => b.partners - a.partners);
    const nothing = provinces.length === 0 && countries.length === 0 && unmapped.partners === 0;

    return (
        <section aria-labelledby={titleId} className="flex flex-col gap-4 rounded-tile border border-border-soft bg-surface px-5 py-[18px] font-inter">
            <h2 id={titleId} className="text-[15px] leading-normal font-bold text-fg">
                Peta Sebaran Mitra
            </h2>
            <p className="flex items-center gap-1.5 text-[12px] leading-normal text-fg-subtle">
                <AssetIcon icon={INFO_ICON} />
                Pin = provinsi lokasi mitra, angka = jumlah mitra. Arahkan kursor ke pin untuk melihat detail.
            </p>
            {nothing ? (
                <p className="text-[12.5px] leading-normal text-fg-subtle">Belum ada mitra pada hasil ini.</p>
            ) : (
                <div className="flex items-start gap-5">
                    <figure className="relative aspect-[576/228] min-w-0 flex-1 overflow-hidden rounded-map border border-dashed border-map-border bg-map-surface">
                        <img src={MAP_IMAGE} alt="Peta Indonesia" className="absolute max-w-none" style={MAP_IMAGE_STYLE} />
                        <ul aria-label="Pin lokasi mitra di peta">
                            {pins.map((province) => (
                                <li
                                    key={province.code}
                                    title={describe(province)}
                                    className="absolute flex size-6 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full border-[3px] border-success bg-surface text-[11px] leading-none font-bold text-fg"
                                    style={{ left: `${province.position.x}%`, top: `${province.position.y}%` }}
                                >
                                    <span aria-hidden="true">{province.partners}</span>
                                    <span className="sr-only">{describe(province)}</span>
                                </li>
                            ))}
                        </ul>
                    </figure>
                    <div className="flex max-h-[340px] w-[250px] shrink-0 flex-col gap-3 overflow-y-auto">
                        <LocationList title="Dalam negeri (per provinsi)" items={provinces} empty="Belum ada mitra dalam negeri." />
                        <LocationList title="Luar negeri (per negara)" items={countries} empty="Belum ada mitra luar negeri." />
                        {unmapped.partners > 0 ? (
                            <p role="note" className="rounded-control-sm bg-warning-soft px-3 py-2 text-[12px] leading-normal font-medium text-warning-icon">
                                {unmapped.partners} mitra belum berlokasi ({unmapped.documents} naskah): provinsi/negara mitra belum diisi.
                            </p>
                        ) : null}
                    </div>
                </div>
            )}
        </section>
    );
}
