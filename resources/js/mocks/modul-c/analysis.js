import { layoutByRole } from '../layout';

/**
 * Data contoh (fiktif) halaman Analisis Modul C, cadangan bila database belum siap.
 * Bentuk sama dengan props AnalysisLivewire (prodi dari tabel `prodi`, naskah dari
 * NaskahAnalyticsService::documents()). Nama & jumlah prodi mengikuti panel filter Figma.
 * @typedef {{ id: string, name: string }} Program  id = UUID prodi
 * @typedef {{ id: number, type: 'LoI'|'MoU'|'MoA'|'PKS'|'CA'|'IA', title: string, partnerId: number, partner: string,
 *   partnerScope: 'nasional'|'lokal'|'internasional', partnerCategory: string|null, startDate: string, endDate: string|null,
 *   programIds: string[] }} AnalysisDocument
 */

/**
 * Bidang mitra fiktif per `partnerId` (kode = kategori_mitra di BE). Mitra 9 sengaja kosong agar baris
 * "Tanpa kategori" di grafik Bidang Mitra ikut teruji.
 */
const PARTNER_CATEGORIES = {
    1: 'PENDIDIKAN',
    2: 'PENDIDIKAN',
    3: 'PEMERINTAH',
    4: 'INDUSTRI',
    5: 'INDUSTRI',
    6: 'LEMBAGA',
    7: 'UMKM',
    8: 'YAYASAN',
    9: null,
};

/**
 * Lokasi mitra fiktif per `partnerId` untuk peta sebaran mitra: `province` = kode tabel provinsi, `country` = negara mitra
 * luar negeri. Mitra 9 sengaja tanpa lokasi: tidak punya pin (sama dengan Beranda).
 */
const PARTNER_LOCATIONS = {
    1: { province: '31', country: null },
    2: { province: null, country: 'Jepang' },
    3: { province: '12', country: null },
    4: { province: '32', country: null },
    5: { province: '35', country: null },
    6: { province: null, country: 'Belanda' },
    7: { province: '12', country: null },
    8: { province: '34', country: null },
    9: { province: null, country: null },
};

/** Provinsi yang dipakai mock (nama & koordinat ibu kota, sama dengan tabel `provinsi`); dipakai untuk pin mitra dalam negeri. */
const provinces = [
    { kode: '12', nama: 'Sumatera Utara', latitude: 3.595196, longitude: 98.672226 },
    { kode: '31', nama: 'DKI Jakarta', latitude: -6.208763, longitude: 106.845599 },
    { kode: '32', nama: 'Jawa Barat', latitude: -6.917464, longitude: 107.619123 },
    { kode: '34', nama: 'DI Yogyakarta', latitude: -7.79558, longitude: 110.369492 },
    { kode: '35', nama: 'Jawa Timur', latitude: -7.250445, longitude: 112.768845 },
];

/** Nama mitra fiktif per `partnerId` (untuk "Mitra Kerja Sama Teratas" & "Naskah Lintas Prodi"). */
const PARTNER_NAMES = {
    1: 'Mitra Contoh Satu',
    2: 'Mitra Contoh Dua',
    3: 'Mitra Contoh Tiga',
    4: 'Mitra Contoh Empat',
    5: 'Mitra Contoh Lima',
    6: 'Mitra Contoh Enam',
    7: 'Mitra Contoh Tujuh',
    8: 'Mitra Contoh Delapan',
    9: 'Mitra Contoh Sembilan',
};

/** UUID fiktif per prodi (di database UUID dibuat acak). */
const P = {
    informatika: '00000000-0000-4000-8000-000000000001',
    sistemInformasi: '00000000-0000-4000-8000-000000000002',
    teknikElektro: '00000000-0000-4000-8000-000000000003',
    teknikMetalurgi: '00000000-0000-4000-8000-000000000004',
    manajemenRekayasa: '00000000-0000-4000-8000-000000000005',
    teknikBioproses: '00000000-0000-4000-8000-000000000006',
    bioteknologi: '00000000-0000-4000-8000-000000000007',
    trpl: '00000000-0000-4000-8000-000000000008',
    teknologiInformasi: '00000000-0000-4000-8000-000000000009',
    teknologiKomputer: '00000000-0000-4000-8000-000000000010',
};

/** @type {Program[]} */
const programs = [
    { id: P.informatika, name: 'S1 Informatika' },
    { id: P.sistemInformasi, name: 'S1 Sistem Informasi' },
    { id: P.teknikElektro, name: 'S1 Teknik Elektro' },
    { id: P.teknikMetalurgi, name: 'S1 Teknik Metalurgi' },
    { id: P.manajemenRekayasa, name: 'S1 Manajemen Rekayasa' },
    { id: P.teknikBioproses, name: 'S1 Teknik Bioproses' },
    { id: P.bioteknologi, name: 'S1 Bioteknologi' },
    { id: P.trpl, name: 'D4 Teknologi Rekayasa Perangkat Lunak' },
    { id: P.teknologiInformasi, name: 'D3 Teknologi Informasi' },
    { id: P.teknologiKomputer, name: 'D3 Teknologi Komputer' },
];

/** Tahun akademik fiktif (bentuk props AnalysisLivewire `academicYears`); TA berjalan = 2025/2026. */
const academicYears = [
    { id: 1, name: '2023/2024', startDate: '2023-08-01', endDate: '2024-07-31' },
    { id: 2, name: '2024/2025', startDate: '2024-08-01', endDate: '2025-07-31' },
    { id: 3, name: '2025/2026', startDate: '2025-08-01', endDate: '2026-07-31' },
];

/** @type {AnalysisDocument[]} */
const documents = [
    { id: 1, type: 'MoU', title: 'Naskah contoh 1', partnerId: 1, partnerScope: 'nasional', startDate: '2024-01-12', endDate: '2028-01-12', programIds: [P.informatika, P.sistemInformasi, P.teknikElektro] },
    { id: 2, type: 'PKS', title: 'Naskah contoh 2', partnerId: 1, partnerScope: 'nasional', startDate: '2024-03-01', endDate: '2027-03-01', programIds: [P.informatika] },
    { id: 3, type: 'IA', title: 'Naskah contoh 3', partnerId: 1, partnerScope: 'nasional', startDate: '2025-02-10', endDate: '2027-02-10', programIds: [P.informatika, P.trpl, P.teknologiInformasi] },
    { id: 4, type: 'MoU', title: 'Naskah contoh 4', partnerId: 2, partnerScope: 'internasional', startDate: '2023-06-01', endDate: '2028-06-01', programIds: [P.informatika, P.teknikElektro] },
    { id: 5, type: 'MoU', title: 'Naskah contoh 5', partnerId: 3, partnerScope: 'lokal', startDate: '2022-08-15', endDate: '2026-12-20', programIds: [P.manajemenRekayasa, P.sistemInformasi] },
    { id: 6, type: 'PKS', title: 'Naskah contoh 6', partnerId: 3, partnerScope: 'lokal', startDate: '2023-01-20', endDate: '2026-12-11', programIds: [P.manajemenRekayasa] },
    { id: 7, type: 'PKS', title: 'Naskah contoh 7', partnerId: 4, partnerScope: 'nasional', startDate: '2022-11-01', endDate: '2026-11-01', programIds: [P.bioteknologi, P.teknikBioproses] },
    { id: 8, type: 'IA', title: 'Naskah contoh 8', partnerId: 4, partnerScope: 'nasional', startDate: '2025-05-05', endDate: '2027-05-05', programIds: [P.teknikBioproses] },
    { id: 9, type: 'MoU', title: 'Naskah contoh 9', partnerId: 5, partnerScope: 'nasional', startDate: '2025-07-01', endDate: '2029-07-01', programIds: [P.teknikMetalurgi, P.teknikElektro] },
    { id: 10, type: 'PKS', title: 'Naskah contoh 10', partnerId: 5, partnerScope: 'nasional', startDate: '2025-09-12', endDate: '2028-09-12', programIds: [P.teknikMetalurgi] },
    { id: 11, type: 'PKS', title: 'Naskah contoh 11', partnerId: 6, partnerScope: 'internasional', startDate: '2026-02-02', endDate: '2029-02-02', programIds: [P.bioteknologi] },
    { id: 12, type: 'IA', title: 'Naskah contoh 12', partnerId: 7, partnerScope: 'lokal', startDate: '2026-04-18', endDate: '2027-04-18', programIds: [P.trpl, P.teknologiInformasi] },
    { id: 13, type: 'MoU', title: 'Naskah contoh 13', partnerId: 8, partnerScope: 'nasional', startDate: '2026-05-30', endDate: null, programIds: [P.teknologiKomputer, P.teknologiInformasi] },
    { id: 14, type: 'IA', title: 'Naskah contoh 14', partnerId: 2, partnerScope: 'internasional', startDate: '2026-08-21', endDate: '2027-08-21', programIds: [P.teknikElektro] },
    { id: 15, type: 'PKS', title: 'Naskah contoh 15', partnerId: 9, partnerScope: 'lokal', startDate: '2022-03-10', endDate: '2025-03-10', programIds: [P.sistemInformasi] },
    { id: 16, type: 'IA', title: 'Naskah contoh 16', partnerId: 8, partnerScope: 'nasional', startDate: '2024-10-07', endDate: '2026-10-07', programIds: [P.teknologiKomputer] },
];

/** Koordinat ibu kota negara (data publik) untuk pin mitra luar negeri fiktif. */
const COUNTRY_COORDINATES = { Jepang: [35.6762, 139.6503], Belanda: [52.3676, 4.9041] };

/**
 * Pin peta sebaran mitra, bentuk sama dengan `partnerMap` dari AnalysisLivewire (= ModuleADashboardService::partnerMap,
 * peta Beranda). `activeAgreements` dihitung ulang di halaman sesuai hasil Generate.
 */
const partnerMap = {
    tileUrl: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
    attribution: '&copy; OpenStreetMap contributors',
    markers: Object.entries(PARTNER_LOCATIONS).flatMap(([id, location]) => {
        const province = provinces.find((item) => item.kode === location.province);
        const coordinates = province ? [province.latitude, province.longitude] : COUNTRY_COORDINATES[location.country];
        if (!coordinates) return [];

        return [
            {
                id: Number(id),
                name: PARTNER_NAMES[id],
                address: province ? `Provinsi ${province.nama}` : null,
                country: location.country ?? 'Indonesia',
                scope: province ? 'indonesia' : 'international',
                latitude: coordinates[0],
                longitude: coordinates[1],
                activeAgreements: 0,
            },
        ];
    }),
};

/**
 * `defaultProgramIds`: prodi yang otomatis tercentang (prodi sendiri saat Kaprodi login, dari sesi login/BE).
 * `lockedProgramIds`: prodi yang tidak boleh dilepas (Kaprodi/dosen). Kosong = semua prodi sesuai otorisasi.
 * Uji manual Kaprodi: isi sementara keduanya `[P.informatika]`, jangan di-commit.
 */
export default {
    layoutByRole,
    programs,
    documents: documents.map((document) => ({
        ...document,
        partner: PARTNER_NAMES[document.partnerId],
        partnerCategory: PARTNER_CATEGORIES[document.partnerId],
        partnerProvince: PARTNER_LOCATIONS[document.partnerId].province,
        partnerCountry: PARTNER_LOCATIONS[document.partnerId].country,
    })),
    defaultProgramIds: [],
    lockedProgramIds: [],
    academicYears,
    defaultAcademicYearId: 3,
    partnerMap,
    // Data mock tidak ada di database, jadi tombol Export dimatikan (Livewire mengirim alamatnya bila DB siap).
    exportUrl: null,
};
