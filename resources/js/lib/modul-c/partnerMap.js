/**
 * Logika peta pin mitra (MapPinMitra, revisi klien S3, US-1.1). Hitungan sama dengan DashboardAnalyticsService::map (BE):
 * mitra dalam negeri per provinsi (`partnerProvince` = kode tabel provinsi), luar negeri per negara (`partnerCountry`),
 * sisanya "belum berlokasi". Mitra & naskah dihitung unik per pin.
 */

/** Nama negara yang dianggap dalam negeri (sama dengan DashboardAnalyticsService::DOMESTIC). */
const DOMESTIC = ['indonesia', 'id', 'idn', 'ri'];

/** Urutan BE: mitra terbanyak, lalu nama (perbandingan biasa seperti operator <=> PHP). */
const byPartnersThenName = (a, b) => b.partners - a.partners || (a.name < b.name ? -1 : a.name > b.name ? 1 : 0);

/**
 * `documents`: naskah yang SUDAH difilter (filterDocuments). `provinces`: tabel provinsi [{ kode, nama, latitude, longitude }].
 * Hasil (bentuk sama dengan `map` BE, jadi Modul A bisa langsung memakai data BE):
 * { provinces: [{ code, name, latitude, longitude, partners, documents }], countries: [{ name, partners, documents }],
 *   unmapped: { partners, documents } }
 */
export function partnerMap(documents, provinces = []) {
    const reference = new Map(provinces.map((province) => [String(province.kode), province]));
    const byProvince = new Map();
    const byCountry = new Map();
    const unmapped = { partners: new Set(), documents: 0 };

    for (const document of documents) {
        const partner = document.partnerId ?? `tanpa-mitra-${document.id}`;
        const country = document.partnerCountry ?? null;

        if (document.partnerProvince !== null && document.partnerProvince !== undefined) {
            const entry = byProvince.get(document.partnerProvince) ?? { partners: new Set(), documents: 0 };
            entry.partners.add(partner);
            entry.documents += 1;
            byProvince.set(document.partnerProvince, entry);
        } else if (country !== null && !DOMESTIC.includes(country.toLowerCase())) {
            const key = country.toLowerCase();
            const entry = byCountry.get(key) ?? { name: country, partners: new Set(), documents: 0 };
            entry.partners.add(partner);
            entry.documents += 1;
            byCountry.set(key, entry);
        } else {
            unmapped.partners.add(partner);
            unmapped.documents += 1;
        }
    }

    return {
        provinces: [...byProvince.entries()]
            .map(([code, data]) => {
                const province = reference.get(String(code));
                return {
                    code: String(code),
                    name: province ? province.nama : String(code),
                    latitude: province ? Number(province.latitude) : null,
                    longitude: province ? Number(province.longitude) : null,
                    partners: data.partners.size,
                    documents: data.documents,
                };
            })
            .sort(byPartnersThenName),
        countries: [...byCountry.values()].map((data) => ({ name: data.name, partners: data.partners.size, documents: data.documents })).sort(byPartnersThenName),
        unmapped: { partners: unmapped.partners.size, documents: unmapped.documents },
    };
}

/**
 * Gambar peta statis yang sama dengan Beranda (Modul A): /images/ksdas/peta-indonesia.png, 612×408 px.
 * Kalibrasi (dicek dengan ke-38 ibu kota provinsi, semua jatuh di pulaunya): proyeksi lurus 11,93 px per derajat,
 * titik (95,1° BT; 5,7° LU) = piksel (35, 98). Peta dipotong ke daerah daratan (x 20–596, y 84–312).
 */
export const MAP_IMAGE = '/images/ksdas/peta-indonesia.png';
const IMAGE = { width: 612, height: 408 };
const PX_PER_DEGREE = 11.93;
const ORIGIN = { longitude: 95.1, latitude: 5.7, x: 35, y: 98 };
export const MAP_CROP = { x: 20, y: 84, width: 576, height: 228 };

/** Ukuran & posisi gambar di dalam bingkai potongan (persen), untuk style `<img>`. */
export const MAP_IMAGE_STYLE = {
    width: `${(IMAGE.width / MAP_CROP.width) * 100}%`,
    height: `${(IMAGE.height / MAP_CROP.height) * 100}%`,
    left: `${(-MAP_CROP.x / MAP_CROP.width) * 100}%`,
    top: `${(-MAP_CROP.y / MAP_CROP.height) * 100}%`,
};

/** Posisi pin (persen dari bingkai peta) untuk lintang/bujur; null bila koordinat tidak ada. */
export function mapPosition(latitude, longitude) {
    if (latitude === null || longitude === null || Number.isNaN(latitude) || Number.isNaN(longitude)) return null;
    const x = ORIGIN.x + (longitude - ORIGIN.longitude) * PX_PER_DEGREE;
    const y = ORIGIN.y + (ORIGIN.latitude - latitude) * PX_PER_DEGREE;

    return { x: ((x - MAP_CROP.x) / MAP_CROP.width) * 100, y: ((y - MAP_CROP.y) / MAP_CROP.height) * 100 };
}
