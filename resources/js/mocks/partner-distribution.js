/**
 * Sebaran mitra kerja sama aktif per wilayah.
 * `marker`: posisi pusat penanda dalam % terhadap kotak peta (TASK § 6.4).
 * @typedef {{ id: number, name: string, activeCount: number, marker: { x: number, y: number } }} Region
 */

/** @type {Region[]} */
export const partnerRegions = [
    { id: 1, name: 'Jawa', activeCount: 52, marker: { x: 31.1, y: 66.2 } },
    { id: 2, name: 'Sumatra', activeCount: 41, marker: { x: 18.6, y: 25.9 } },
    { id: 3, name: 'Kalimantan', activeCount: 14, marker: { x: 39.0, y: 40.6 } },
    { id: 4, name: 'Sulawesi', activeCount: 13, marker: { x: 51.5, y: 46.9 } },
    { id: 5, name: 'Papua', activeCount: 8, marker: { x: 83.9, y: 57.3 } },
];
