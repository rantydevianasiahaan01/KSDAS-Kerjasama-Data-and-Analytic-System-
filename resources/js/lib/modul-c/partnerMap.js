import { documentStatus } from './analytics';

/**
 * Logika peta sebaran mitra di halaman Analisis (MapPinMitra, revisi klien S3, US-1.1).
 * Peta & posisi pin SAMA dengan Beranda (keputusan Panji 10/12): pin dari BE `partnerMap.markers`
 * (ModuleADashboardService::partnerMap milik Modul A: mitra aktif, koordinat mitra atau titik tengah provinsinya).
 * Bedanya hanya isi: di Analisis yang tampil mitra dari naskah hasil Generate, dengan angka dihitung ulang dari naskah itu.
 */

/** Status naskah yang dihitung "kerja sama aktif" (label peta Beranda): Aktif & Akan berakhir (belum kedaluwarsa). */
const ACTIVE_STATUSES = ['active', 'expiring'];

/**
 * `markers`: pin Beranda [{ id, name, address, country, scope, latitude, longitude, activeAgreements }] dari BE.
 * `documents`: naskah yang SUDAH difilter (filterDocuments).
 * Hasil: pin mitra yang punya naskah di `documents`, dengan `activeAgreements` = jumlah naskah mitra itu yang
 * berstatus Aktif/Akan berakhir.
 * ASUMSI: mitra yang semua naskahnya kedaluwarsa tetap tampil dengan angka 0 (Beranda juga menampilkan mitra berangka 0).
 * Mitra tanpa koordinat & tanpa provinsi tidak punya pin (sama dengan Beranda).
 */
export function partnerMarkers(markers, documents, now = new Date()) {
    const activeByPartner = new Map();
    for (const document of documents) {
        if (document.partnerId === null || document.partnerId === undefined) continue;
        const key = Number(document.partnerId);
        const active = ACTIVE_STATUSES.includes(documentStatus(document, now)) ? 1 : 0;
        activeByPartner.set(key, (activeByPartner.get(key) ?? 0) + active);
    }

    return markers
        .filter((marker) => activeByPartner.has(Number(marker.id)))
        .map((marker) => ({ ...marker, activeAgreements: activeByPartner.get(Number(marker.id)) }));
}
