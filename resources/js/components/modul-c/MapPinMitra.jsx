import { lazy, Suspense, useMemo } from 'react';
import { markersWithCounts, partnerMarkers } from '../../lib/modul-c/partnerMap';

// Peta Beranda (Modul A) dipakai apa adanya, TIDAK diubah. Dimuat terpisah (lazy) seperti di Beranda karena Leaflet besar.
const PartnerDistribution = lazy(() => import('../dashboard/PartnerDistribution'));

/** Bawaan `documents` yang tetap sama di setiap render, agar peta tidak dihitung & digambar ulang tanpa perlu. */
const NO_DOCUMENTS = [];

/**
 * MapPinMitra (revisi klien S3, US-1.1): peta sebaran mitra di halaman Analisis, sesuai hasil Generate.
 * Keputusan Panji 10/12: tampilan SAMA dengan peta "Sebaran Mitra Kerja Sama" di Beranda, yaitu komponen
 * PartnerDistribution milik Modul A (OpenStreetMap, pin per mitra, tombol Global/Nasional, Top Wilayah Kerja Sama).
 * Komponen ini hanya menyaring pin ke mitra dari naskah terpilih dan mengganti angka "kerja sama aktif"
 * (lib/modul-c/partnerMap.js). Peta butuh internet (tile OpenStreetMap), sama dengan Beranda.
 *
 * Props:
 * - mapData: { tileUrl, attribution, markers[] } | null = null   pin Beranda dari BE (AnalysisLivewire `partnerMap`)
 * - counts: [{ partnerId, activeAgreements }] | null = null   angka per mitra hasil Generate (`mapCounts`, kontrak H3).
 *   Bila diisi, `documents` diabaikan.
 * - documents: naskah[] = []   cara lama: naskah yang SUDAH difilter (filterDocuments), angka dihitung di sini
 * `counts`/`documents` sebaiknya tetap sama antar-render (state atau useMemo) agar peta tidak melompat kembali ke
 * tampilan awal setiap kali halaman dirender ulang.
 *
 * Contoh: <MapPinMitra mapData={partnerMap} counts={result.mapCounts} />
 */
export default function MapPinMitra({ mapData = null, counts = null, documents = NO_DOCUMENTS }) {
    const data = useMemo(() => {
        const markers = mapData?.markers ?? [];

        return { ...mapData, markers: counts ? markersWithCounts(markers, counts) : partnerMarkers(markers, documents) };
    }, [mapData, counts, documents]);

    return (
        <Suspense fallback={<div className="h-[600px] rounded-tile border border-border-soft bg-surface p-6 text-[13px] text-fg-subtle">Memuat peta sebaran mitra...</div>}>
            <PartnerDistribution mapData={data} />
        </Suspense>
    );
}
