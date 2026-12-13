<div wire:ignore>
    <div id="itb-map-container">
        <div class="map-title">
            <h2>ITB National Active Partnership</h2>
            <p>Data Status: <?php echo e($lastUpdated); ?></p>
        </div>
        <div id="map" style="height:600px;"></div>
    </div>
</div>

<?php $__env->startPush('styles'); ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<style>
    #itb-map-container {
        position: relative;
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        overflow: hidden;
    }
    .map-title {
        position: absolute;
        top: 10px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 500;
        background: rgba(255, 255, 255, 0.9);
        padding: 10px 20px;
        border-radius: 5px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        text-align: center;
        border: 1px solid #003366;
        pointer-events: none;
    }
    .map-title h2 {
        margin: 0;
        font-size: 18px;
        font-weight: bold;
        color: #003366;
        font-family: sans-serif;
    }
    .map-title p {
        margin: 2px 0 0;
        font-size: 12px;
        color: #666;
    }
    .popup-container {
        max-height: 250px;
        overflow-y: auto;
        min-width: 280px;
        font-family: sans-serif;
    }
    .popup-container table {
        width: 100%;
        border-collapse: collapse;
        font-size: 11px;
    }
    .popup-container th {
        background: #003366;
        color: white;
        padding: 6px;
        position: sticky;
        top: 0;
        text-align: left;
    }
    .popup-container td {
        padding: 5px;
        border-bottom: 1px solid #eee;
    }
    .year-tag {
        font-weight: bold;
        color: #d32f2f;
    }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const initialMarkers = <?php echo json_encode($markers, 15, 512) ?>;

    const indonesiaBounds = L.latLngBounds(
        L.latLng(-11.0, 94.0),
        L.latLng(6.0, 141.0)
    );

    const map = L.map('map', {
        maxBounds: indonesiaBounds,
        maxBoundsViscosity: 1.0,
        minZoom: 5,
        zoomSnap: 1
    }).setView([-2.5489, 118.0149], 5);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
        detectRetina: false
    }).addTo(map);

    const markersLayer = L.layerGroup().addTo(map);

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = String(str ?? '');
        return div.innerHTML;
    }

    function renderMarkers(markersData) {
        markersLayer.clearLayers();

        markersData.forEach(prov => {
            if (!prov.lat || !prov.lng) return;

            const marker = L.marker([prov.lat, prov.lng]).addTo(markersLayer);
            marker.bindTooltip(`${prov.province} (${prov.partnerships.length})`, {
                direction: 'top',
                offset: [0, -28]
            });

            const rows = prov.partnerships.map(p =>
                `<tr>
                    <td>${escapeHtml(p.institution)}</td>
                    <td><span class="year-tag">${escapeHtml(p.expiry_label)}</span></td>
                </tr>`
            ).join('');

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

    window.addEventListener('map-updated', function (event) {
        if (event.detail && Array.isArray(event.detail.markers)) {
            renderMarkers(event.detail.markers);
        }
    });
});
</script>
<?php $__env->stopPush(); ?>
<?php /**PATH C:\Projects\KSDAS-Kerjasama-Data-and-Analytic-System-\resources\views/livewire/partnership-map.blade.php ENDPATH**/ ?>