import { useEffect, useMemo, useRef, useState } from 'react';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import Panel, { PanelHeader } from './Panel';

const defaultMarkerIcon = L.icon({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    popupAnchor: [1, -34],
    tooltipAnchor: [16, -28],
    shadowSize: [41, 41],
});

const DEFAULT_TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const DEFAULT_ATTRIBUTION = '&copy; OpenStreetMap contributors';
const WORLD_CENTER = [20, 15];
const WORLD_ZOOM = 2;
const WORLD_BOUNDS = [
    [-85, -180],
    [85, 180],
];
const INDONESIA_BOUNDS = [
    [-11.0, 94.0],
    [6.0, 141.0],
];

const REGION_FILTERS = [
    { key: 'all', label: 'Global' },
    { key: 'indonesia', label: 'Nasional' },
];

function resolveScope(marker) {
    if (marker.scope === 'indonesia' || marker.scope === 'international') {
        return marker.scope;
    }
    const country = String(marker.country ?? '').trim().toLowerCase();
    return country === '' || country === 'indonesia' ? 'indonesia' : 'international';
}

/** Panel peta OSM global + nasional dengan Top 5 wilayah, fokus klik, dan aksesibilitas penuh. */
export default function PartnerDistribution({ mapData, className = '' }) {
    const mapElement = useRef(null);
    const mapInstance = useRef(null);
    const markersLayer = useRef(null);
    const [tileError, setTileError] = useState(false);
    const [regionFilter, setRegionFilter] = useState('all');
    const [showAllRegions, setShowAllRegions] = useState(false);

    const allMarkers = useMemo(
        () =>
            (Array.isArray(mapData?.markers) ? mapData.markers : [])
                .filter((marker) => {
                    const latitude = Number(marker.latitude);
                    const longitude = Number(marker.longitude);
                    return Number.isFinite(latitude) && latitude >= -90 && latitude <= 90 && Number.isFinite(longitude) && longitude >= -180 && longitude <= 180;
                })
                .map((marker) => ({
                    ...marker,
                    scope: resolveScope(marker),
                })),
        [mapData],
    );

    const visibleMarkers = useMemo(
        () => (regionFilter === 'all' ? allMarkers : allMarkers.filter((m) => m.scope === regionFilter)),
        [allMarkers, regionFilter],
    );

    useEffect(() => {
        if (!mapElement.current) return undefined;

        const worldBounds = L.latLngBounds(
            L.latLng(WORLD_BOUNDS[0][0], WORLD_BOUNDS[0][1]),
            L.latLng(WORLD_BOUNDS[1][0], WORLD_BOUNDS[1][1]),
        );

        const map = L.map(mapElement.current, {
            scrollWheelZoom: true,
            zoomControl: true,
            keyboard: true,
            worldCopyJump: true,
            maxBounds: worldBounds,
            maxBoundsViscosity: 0.8,
            minZoom: 2,
            zoomSnap: 1,
        }).setView(WORLD_CENTER, WORLD_ZOOM);

        const tiles = L.tileLayer(DEFAULT_TILE_URL, {
            attribution: DEFAULT_ATTRIBUTION,
            maxZoom: 19,
            detectRetina: false,
        }).addTo(map);
        tiles.on('tileerror', () => setTileError(true));
        tiles.on('tileload', () => setTileError(false));

        const layer = L.layerGroup().addTo(map);
        mapInstance.current = map;
        markersLayer.current = layer;

        return () => {
            map.remove();
            mapInstance.current = null;
            markersLayer.current = null;
        };
    }, [mapData?.attribution, mapData?.tileUrl]);

    useEffect(() => {
        const map = mapInstance.current;
        const layer = markersLayer.current;
        if (!map || !layer) return;

        layer.clearLayers();

        const escapeHtml = (value) => {
            const div = document.createElement('div');
            div.textContent = String(value ?? '');
            return div.innerHTML;
        };

        visibleMarkers.forEach((partner) => {
            const latitude = Number(partner.latitude);
            const longitude = Number(partner.longitude);
            const activeAgreements = Math.max(0, Math.trunc(Number(partner.activeAgreements) || 0));
            const label = `${partner.name || 'Mitra'} — ${activeAgreements} kerja sama aktif`;

            const marker = L.marker([latitude, longitude], {
                icon: defaultMarkerIcon,
                title: label,
                alt: label,
                keyboard: true,
            }).addTo(layer);

            marker.bindTooltip(`${partner.name || 'Mitra'} (${activeAgreements})`, {
                direction: 'top',
                offset: [0, -28],
            });

            if (Array.isArray(partner.partnerships) && partner.partnerships.length > 0) {
                const rows = partner.partnerships
                    .map(
                        (p) =>
                            `<tr><td style="padding:5px; border-bottom:1px solid #e5e7eb; color:#111827;">${escapeHtml(p.institution)}</td><td style="padding:5px; border-bottom:1px solid #e5e7eb;"><span style="font-weight:bold; color:#b71c1c;">${escapeHtml(p.expiry_label)}</span></td></tr>`,
                    )
                    .join('');
                const content = `
                    <div style="max-height:250px; overflow-y:auto; min-width:280px; font-family:sans-serif;" tabindex="0" aria-label="${escapeHtml(partner.name)} Partnership List">
                        <div style="font-weight:bold; color:#003366; margin-bottom:5px; border-bottom:1px solid #003366; padding-bottom:3px;">
                            ${escapeHtml(partner.name)} Partnership List
                        </div>
                        <table style="width:100%; border-collapse:collapse; font-size:11px;">
                            <caption style="position:absolute; width:1px; height:1px; overflow:hidden; clip:rect(0,0,0,0);">Daftar mitra di ${escapeHtml(partner.name)}</caption>
                            <thead>
                                <tr>
                                    <th scope="col" style="background:#003366; color:#ffffff; padding:6px; position:sticky; top:0; text-align:left;">Institution</th>
                                    <th scope="col" style="background:#003366; color:#ffffff; padding:6px; position:sticky; top:0; text-align:left;">Expiry</th>
                                </tr>
                            </thead>
                            <tbody>${rows}</tbody>
                        </table>
                    </div>`;
                marker.bindPopup(content);
            } else {
                const popup = document.createElement('div');
                const name = document.createElement('strong');
                name.textContent = partner.name || 'Mitra';
                const details = document.createElement('p');
                details.textContent = [partner.address, partner.country].filter(Boolean).join(' · ');
                const total = document.createElement('p');
                total.textContent = `${activeAgreements} kerja sama aktif`;
                popup.append(name, details, total);
                marker.bindPopup(popup);
            }
        });

        if (regionFilter === 'indonesia') {
            map.flyToBounds(INDONESIA_BOUNDS, { padding: [16, 16], maxZoom: 5, duration: 0.5 });
        } else {
            map.flyTo(WORLD_CENTER, WORLD_ZOOM, { duration: 0.5 });
        }
    }, [visibleMarkers, regionFilter]);

    const regionItems = useMemo(() => {
        const grouped = new Map();

        visibleMarkers.forEach((marker) => {
            const label =
                regionFilter === 'all'
                    ? marker.scope === 'indonesia'
                        ? 'Indonesia'
                        : marker.country || 'Luar Negeri'
                    : marker.name || marker.country || 'Wilayah';

            const current = grouped.get(label) ?? {
                id: label,
                label,
                value: 0,
                isIndonesiaCountry: regionFilter === 'all' && marker.scope === 'indonesia',
                lat: Number(marker.latitude),
                lng: Number(marker.longitude),
            };
            current.value += Math.max(0, Number(marker.activeAgreements) || 0);
            grouped.set(label, current);
        });

        return Array.from(grouped.values()).sort((a, b) => b.value - a.value);
    }, [visibleMarkers, regionFilter]);

    const totalMappedAgreements = useMemo(
        () => visibleMarkers.reduce((sum, marker) => sum + Math.max(0, Number(marker.activeAgreements) || 0), 0),
        [visibleMarkers],
    );

    const maxRegionValue = useMemo(() => Math.max(1, ...regionItems.map((i) => i.value)), [regionItems]);
    const displayedRegions = showAllRegions ? regionItems : regionItems.slice(0, 5);
    const activeRegionLabel = REGION_FILTERS.find((r) => r.key === regionFilter)?.label ?? 'Global';

    const focusRegionOnMap = (item) => {
        const map = mapInstance.current;
        if (!map) return;

        if (item.isIndonesiaCountry) {
            map.flyToBounds(INDONESIA_BOUNDS, { padding: [16, 16], maxZoom: 5, duration: 0.5 });
        } else if (Number.isFinite(item.lat) && Number.isFinite(item.lng)) {
            map.flyTo([item.lat, item.lng], 6, { duration: 0.5 });
        }
    };

    return (
        <Panel aria-labelledby="sebaran-mitra" className={`flex flex-col px-[23px] pt-5 pb-8 ${className}`}>
            <div className="flex flex-wrap items-start justify-between gap-3">
                <PanelHeader id="sebaran-mitra" title="Sebaran Mitra Kerja Sama" subtitle="Peta global & nasional dari database · OpenStreetMap" />

                <div role="group" aria-label="Filter fokus wilayah peta" className="inline-flex flex-wrap gap-1.5">
                    {REGION_FILTERS.map((filter) => {
                        const active = regionFilter === filter.key;
                        return (
                            <button
                                key={filter.key}
                                type="button"
                                aria-pressed={active}
                                onClick={() => {
                                    setRegionFilter(filter.key);
                                    setShowAllRegions(false);
                                }}
                                className={`min-h-[36px] rounded-control-sm border px-3 text-[12px] font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link ${
                                    active
                                        ? 'border-primary bg-primary text-on-primary'
                                        : 'border-border-input bg-surface text-fg hover:bg-surface-muted'
                                }`}
                            >
                                {filter.label}
                            </button>
                        );
                    })}
                </div>
            </div>

            <p id="sebaran-mitra-summary" aria-live="polite" className="sr-only">
                {visibleMarkers.length === 0
                    ? `Belum ada titik koordinat mitra untuk tampilan ${activeRegionLabel}.`
                    : `Menampilkan ${visibleMarkers.length} lokasi mitra dengan total ${totalMappedAgreements} kerja sama aktif pada tampilan ${activeRegionLabel}.`}
            </p>

            <figure className="relative mt-[18px] mb-[22px] h-[440px] w-full overflow-hidden rounded-[8px] border border-[#ddd] bg-white lg:h-[500px]">
                <div
                    ref={mapElement}
                    className="absolute inset-0 z-0 h-full w-full"
                    role="region"
                    tabIndex={0}
                    aria-label={`Peta interaktif sebaran mitra kerja sama (${activeRegionLabel}). Gunakan tombol panah untuk menggeser dan + atau - untuk memperbesar atau memperkecil.`}
                    aria-describedby="sebaran-mitra-summary"
                />
                {visibleMarkers.length === 0 ? (
                    <p role="status" className="absolute right-3 bottom-3 z-[1000] rounded-control-sm border border-border-soft bg-surface px-3 py-2 text-[11.5px] font-medium text-fg shadow-menu">
                        Belum ada koordinat mitra untuk tampilan {activeRegionLabel}.
                    </p>
                ) : null}
                {tileError ? (
                    <p role="alert" className="absolute top-3 left-1/2 z-[1000] -translate-x-1/2 rounded-control-sm border border-danger/30 bg-surface px-3 py-2 text-[11.5px] font-medium text-danger-text shadow-menu">
                        Tile peta OSM gagal dimuat.
                    </p>
                ) : null}
            </figure>

            <div className="mt-auto border-t border-divider pt-4">
                <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h3 className="text-[13px] font-bold text-fg">Top Wilayah Kerja Sama</h3>
                    <span className="text-[12px] text-fg-subtle">
                        {totalMappedAgreements} kerja sama · {regionItems.length} wilayah
                    </span>
                </div>

                {regionItems.length === 0 ? (
                    <p className="py-3 text-center text-[13px] text-fg-muted">Belum ada data sebaran wilayah mitra pada tampilan ini.</p>
                ) : regionItems.length === 1 ? (
                    <button
                        type="button"
                        onClick={() => focusRegionOnMap(regionItems[0])}
                        aria-label={`Fokus peta ke ${regionItems[0].label}, ${regionItems[0].value} kerja sama aktif`}
                        className="flex w-full items-center justify-between gap-3 rounded-control-sm border border-border-soft bg-surface-muted/60 px-4 py-2.5 text-left transition hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                    >
                        <span className="flex items-center gap-2.5">
                            <span className="inline-block size-2.5 rounded-full bg-primary" aria-hidden="true" />
                            <span className="text-[13px] font-semibold text-fg">{regionItems[0].label}</span>
                            <span className="rounded-full bg-badge-active-bg px-2.5 py-0.5 text-[11px] font-bold text-badge-active-fg">
                                {regionItems[0].value} kerja sama aktif
                            </span>
                        </span>
                        <span className="text-[12px] font-semibold text-link">Fokus ke peta →</span>
                    </button>
                ) : (
                    <>
                        <ul className="flex flex-col gap-2" aria-label={`Daftar top wilayah (${activeRegionLabel})`}>
                            {displayedRegions.map((item) => {
                                const widthPct = Math.max(8, Math.round((item.value / maxRegionValue) * 100));
                                return (
                                    <li key={item.id}>
                                        <button
                                            type="button"
                                            onClick={() => focusRegionOnMap(item)}
                                            aria-label={`Fokus peta ke ${item.label}, ${item.value} kerja sama aktif`}
                                            className="grid w-full grid-cols-[minmax(110px,160px)_1fr_auto] items-center gap-3 rounded-control-sm px-2 py-1.5 text-left transition hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                                        >
                                            <span className="truncate text-[12.5px] font-medium text-fg">{item.label}</span>
                                            <span className="h-2.5 w-full overflow-hidden rounded-full bg-surface-muted" aria-hidden="true">
                                                <span className="block h-full rounded-full bg-primary" style={{ width: `${widthPct}%` }} />
                                            </span>
                                            <span className="min-w-[24px] text-right text-[12.5px] font-bold tabular-nums text-fg">{item.value}</span>
                                        </button>
                                    </li>
                                );
                            })}
                        </ul>

                        {regionItems.length > 5 ? (
                            <div className="mt-3 flex justify-end">
                                <button
                                    type="button"
                                    onClick={() => setShowAllRegions((prev) => !prev)}
                                    className="text-[12px] font-semibold text-link hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                                >
                                    {showAllRegions ? 'Tampilkan ringkas' : `Lihat semua (${regionItems.length})`}
                                </button>
                            </div>
                        ) : null}
                    </>
                )}
            </div>
        </Panel>
    );
}
