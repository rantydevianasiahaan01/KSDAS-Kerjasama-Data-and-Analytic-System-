<div wire:ignore>
    <div id="itb-map-container">
        <div class="map-title">
            <h1>Peta Kemitraan Aktif Nasional</h1>
            <p>Status Data: {{ $lastUpdated }}</p>
        </div>
        <div id="map" style="height:600px;"></div>
    </div>
    <script type="application/json" id="partnership-markers-data">@json($markers)</script>
</div>

@push('styles')
<style>
    #itb-map-container {
        position: relative;
        width: 100%;
        max-width: 1200px;
        margin: 0 auto;
        background: #fff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        overflow: hidden;
    }
    .map-title {
        position: absolute;
        top: 10px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 500;
        background: rgba(255, 255, 255, 0.96);
        padding: 10px 20px;
        border-radius: 5px;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        text-align: center;
        border: 1px solid #112b55;
        pointer-events: none;
    }
    .map-title h1 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        color: #112b55;
        font-family: system-ui, -apple-system, sans-serif;
    }
    .map-title p {
        margin: 2px 0 0;
        font-size: 12px;
        color: #334155;
    }
    .popup-container {
        max-height: 250px;
        overflow-y: auto;
        min-width: 280px;
        font-family: system-ui, -apple-system, sans-serif;
    }
    .popup-container table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }
    .popup-container th {
        background: #112b55;
        color: white;
        padding: 6px;
        position: sticky;
        top: 0;
        text-align: left;
    }
    .popup-container td {
        padding: 5px;
        border-bottom: 1px solid #e2e8f0;
    }
    .year-tag {
        font-weight: bold;
        color: #b91c1c;
    }
    .leaflet-control-attribution {
        background: rgb(255 255 255 / 0.96) !important;
        color: #1e293b !important;
    }
    .leaflet-control-attribution a {
        color: #1d4ed8 !important;
        text-decoration: underline !important;
    }
</style>
@endpush

@push('scripts')
@vite(['resources/js/partnership-map-public.js'])
@endpush
