import { partnerActiveCounts } from './analytics';

/**
 * Logika peta sebaran mitra di halaman Analisis (MapPinMitra, revisi klien S3, US-1.1).
 * Peta & posisi pin SAMA dengan Beranda (keputusan Panji 10/12): pin dari BE `partnerMap.markers`
 * (ModuleADashboardService::partnerMap milik Modul A: mitra aktif, koordinat mitra atau titik tengah provinsinya).
 * Bedanya hanya isi: di Analisis yang tampil mitra dari naskah hasil Generate, dengan angka dihitung ulang dari naskah itu.
 */

/**
 * `markers`: pin Beranda [{ id, name, address, country, scope, latitude, longitude, activeAgreements }] dari BE.
 * `counts`: [{ partnerId, activeAgreements }] hasil Generate (`mapCounts` di kontrak H3, lihat partnerActiveCounts).
 * Hasil: pin mitra yang ada di `counts`, dengan `activeAgreements` diganti angka dari `counts`.
 * Mitra tanpa koordinat & tanpa provinsi tidak punya pin (sama dengan Beranda).
 */
export function markersWithCounts(markers, counts) {
    const byPartner = new Map(counts.map((item) => [Number(item.partnerId), item.activeAgreements]));

    return markers.filter((marker) => byPartner.has(Number(marker.id))).map((marker) => ({ ...marker, activeAgreements: byPartner.get(Number(marker.id)) }));
}

/**
 * Sama dengan markersWithCounts, tetapi angka dihitung dari `documents` (naskah yang SUDAH difilter, filterDocuments).
 * Dipertahankan untuk pemakai lama MapPinMitra yang mengirim `documents`.
 */
export function partnerMarkers(markers, documents, now = new Date()) {
    return markersWithCounts(markers, partnerActiveCounts(documents, now));
}
