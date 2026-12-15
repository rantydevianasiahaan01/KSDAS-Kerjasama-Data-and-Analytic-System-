import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

L.Icon.Default.mergeOptions({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIcon2x,
    shadowUrl: markerShadow,
});

function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = String(str ?? '');
    return div.innerHTML;
}

function initPartnershipMap() {
    const container = document.getElementById('map');
    const dataEl = document.getElementById('partnership-markers-data');
    if (!container || container.dataset.initialized === 'true') return;
    container.dataset.initialized = 'true';

    let initialMarkers = [];
    try {
        initialMarkers = JSON.parse(dataEl?.textContent || '[]');
    } catch {
        initialMarkers = [];
    }

    const indonesiaBounds = L.latLngBounds(
        L.latLng(-11.0, 94.0),
        L.latLng(6.0, 141.0),
    );

    const map = L.map('map', {
        maxBounds: indonesiaBounds,
        maxBoundsViscosity: 1.0,
        minZoom: 5,
        zoomSnap: 1,
    }).setView([-2.5489, 118.0149], 5);

    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
        detectRetina: true,
    }).addTo(map);

    const markersLayer = L.layerGroup().addTo(map);

    function renderMarkers(markersData) {
        markersLayer.clearLayers();

        markersData.forEach((prov) => {
            if (!prov.lat || !prov.lng) return;

            const marker = L.marker([prov.lat, prov.lng]).addTo(markersLayer);
            marker.bindTooltip(`${prov.province} (${prov.partnerships.length})`, {
                direction: 'top',
                offset: [0, -28],
            });

            const rows = prov.partnerships
                .map(
                    (p) =>
                        `<tr>
                            <td>${escapeHtml(p.institution)}</td>
                            <td><span class="year-tag">${escapeHtml(p.expiry_label)}</span></td>
                        </tr>`,
                )
                .join('');

            const content = `
                <div class="popup-container">
                    <div style="font-weight:bold; color:#003366; margin-bottom:5px; border-bottom:1px solid #003366; padding-bottom:3px;">
                        ${escapeHtml(prov.province)} Partnership List
                    </div>
                    <table>
                        <thead>
                            <tr><th>Institution</th><th>Expiry</th></tr>
                        </thead>
                        <tbody>${rows}</tbody>
                    </table>
                </div>`;

            marker.bindPopup(content);
        });
    }

    renderMarkers(initialMarkers);

    window.addEventListener('map-updated', (event) => {
        if (event.detail && Array.isArray(event.detail.markers)) {
            renderMarkers(event.detail.markers);
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPartnershipMap);
} else {
    initPartnershipMap();
}
