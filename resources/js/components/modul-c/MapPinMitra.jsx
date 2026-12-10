import { lazy, Suspense, useMemo } from 'react';
import { partnerMarkers } from '../../lib/modul-c/partnerMap';

// Peta Beranda (Modul A) dipakai apa adanya, TIDAK diubah. Dimuat terpisah (lazy) seperti di Beranda karena Leaflet besar.
const PartnerDistribution = lazy(() => import('../dashboard/PartnerDistribution'));

/**
 * MapPinMitra (revisi klien S3, US-1.1): peta sebaran mitra di halaman Analisis, sesuai hasil Generate.
 * Keputusan Panji 10/12: tampilan SAMA dengan peta "Sebaran Mitra Kerja Sama" di Beranda, yaitu komponen
 * PartnerDistribution milik Modul A (OpenStreetMap, pin per mitra, tombol Global/Nasional, Top Wilayah Kerja Sama).
 * Komponen ini hanya menyaring pin ke mitra dari naskah terpilih dan menghitung ulang "kerja sama aktif"
 * (lib/modul-c/partnerMap.js). Peta butuh internet (tile OpenStreetMap), sama dengan Beranda.
 *
 * Props:
 * - mapData: { tileUrl, attribution, markers[] } | null = null   pin Beranda dari BE (AnalysisLivewire `partnerMap`)
 * - documents: naskah[] = []   naskah yang SUDAH difilter (filterDocuments); sebaiknya di-useMemo agar peta tidak
 *   melompat kembali ke tampilan awal setiap kali halaman dirender ulang
 *
 * Contoh: <MapPinMitra mapData={partnerMap} documents={filteredDocuments} />
 */
export default function MapPinMitra({ mapData = null, documents = [] }) {
    const data = useMemo(() => ({ ...mapData, markers: partnerMarkers(mapData?.markers ?? [], documents) }), [mapData, documents]);

    return (
        <Suspense fallback={<div className="h-[600px] rounded-tile border border-border-soft bg-surface p-6 text-[13px] text-fg-subtle">Memuat peta sebaran mitra...</div>}>
            <PartnerDistribution mapData={data} />
        </Suspense>
    );
}
