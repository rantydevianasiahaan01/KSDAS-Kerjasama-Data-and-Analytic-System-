import { useEffect, useMemo, useRef, useState } from 'react';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { BarList } from '../ui/ProgressBar';
import Panel, { PanelHeader } from './Panel';

const DEFAULT_TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const DEFAULT_ATTRIBUTION = '&copy; OpenStreetMap contributors';
const CAMPUS_CENTER = [2.385, 99.148];

/** Panel peta OSM; lokasi dan jumlah kerja sama aktif berasal dari backend/database. */
export default function PartnerDistribution({ mapData, className = '' }) {
    const mapElement = useRef(null);
    const [tileError, setTileError] = useState(false);
    const markers = useMemo(
        () =>
            (Array.isArray(mapData?.markers) ? mapData.markers : []).filter((marker) => {
                const latitude = Number(marker.latitude);
                const longitude = Number(marker.longitude);
                return Number.isFinite(latitude) && latitude >= -90 && latitude <= 90 && Number.isFinite(longitude) && longitude >= -180 && longitude <= 180;
            }),
        [mapData],
    );

    useEffect(() => {
        if (!mapElement.current) return undefined;

        const map = L.map(mapElement.current, {
            scrollWheelZoom: false,
            zoomControl: true,
        });
        const tiles = L.tileLayer(mapData?.tileUrl || DEFAULT_TILE_URL, {
            attribution: mapData?.attribution || DEFAULT_ATTRIBUTION,
            maxZoom: 19,
        }).addTo(map);
        tiles.on('tileerror', () => setTileError(true));
        tiles.on('tileload', () => setTileError(false));

        const bounds = [];
        markers.forEach((partner) => {
            const latitude = Number(partner.latitude);
            const longitude = Number(partner.longitude);
            const activeAgreements = Math.max(0, Math.trunc(Number(partner.activeAgreements) || 0));
            const marker = L.marker([latitude, longitude], {
                icon: L.divIcon({
                    className: 'partner-map-marker',
                    html: `<span class="partner-map-marker__count">${activeAgreements}</span>`,
                    iconSize: [32, 32],
                    iconAnchor: [16, 16],
                }),
                title: partner.name || 'Mitra',
            }).addTo(map);
            const popup = document.createElement('div');
            const name = document.createElement('strong');
            name.textContent = partner.name || 'Mitra';
            const details = document.createElement('p');
            details.textContent = [partner.address, partner.country].filter(Boolean).join(' · ');
            const total = document.createElement('p');
            total.textContent = `${activeAgreements} kerja sama aktif`;
            popup.append(name, details, total);
            marker.bindPopup(popup);
            bounds.push([latitude, longitude]);
        });

        if (bounds.length) {
            map.fitBounds(bounds, { padding: [24, 24], maxZoom: 15 });
        } else {
            map.setView(CAMPUS_CENTER, 6);
        }

        return () => map.remove();
    }, [mapData?.attribution, mapData?.tileUrl, markers]);

    const regionItems = useMemo(() => {
        const totals = new Map();
        markers.forEach((marker) => {
            const name = marker.country || 'Wilayah tidak ditentukan';
            totals.set(name, (totals.get(name) || 0) + Math.max(0, Number(marker.activeAgreements) || 0));
        });

        return Array.from(totals, ([name, value]) => ({ id: name, label: name, value })).sort((a, b) => b.value - a.value);
    }, [markers]);

    const totalMappedAgreements = useMemo(
        () => markers.reduce((sum, marker) => sum + Math.max(0, Number(marker.activeAgreements) || 0), 0),
        [markers],
    );

    return (
        <Panel aria-labelledby="sebaran-mitra" className={`flex flex-col px-[23px] pt-5 pb-10 ${className}`}>
            <PanelHeader id="sebaran-mitra" title="Sebaran Mitra Kerja Sama" subtitle="Lokasi mitra dari database · OpenStreetMap" />

            <p id="sebaran-mitra-summary" className="sr-only">
                {markers.length === 0
                    ? 'Belum ada titik koordinat mitra yang tersimpan di database.'
                    : `Terdapat ${markers.length} lokasi mitra dengan total ${totalMappedAgreements} kerja sama aktif di peta.`}
            </p>

            <figure className="relative mt-[21px] mb-[30px] aspect-[496/191] w-full overflow-hidden rounded-map border border-map-border bg-map-surface">
                <div
                    ref={mapElement}
                    className="absolute inset-0 z-0 h-full w-full"
                    role="region"
                    aria-label="Peta interaktif lokasi mitra kerja sama"
                    aria-describedby="sebaran-mitra-summary"
                />
                {markers.length === 0 ? (
                    <p className="absolute right-3 bottom-3 z-[1000] rounded-control-sm bg-surface px-3 py-2 text-[11px] text-fg-muted shadow-menu">
                        Belum ada koordinat mitra di database.
                    </p>
                ) : null}
                {tileError ? (
                    <p role="status" className="absolute top-3 left-1/2 z-[1000] -translate-x-1/2 rounded-control-sm bg-surface px-3 py-2 text-[11px] text-danger shadow-menu">
                        Tile peta OSM gagal dimuat.
                    </p>
                ) : null}
            </figure>

            <div className="mt-auto border-t border-divider pt-[22px]">
                {regionItems.length === 0 ? (
                    <p className="text-center text-[12.5px] text-fg-muted">Belum ada data sebaran wilayah mitra.</p>
                ) : (
                    <BarList label="Kerja sama aktif per wilayah" items={regionItems} />
                )}
            </div>
        </Panel>
    );
}
