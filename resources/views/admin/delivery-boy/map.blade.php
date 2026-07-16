@extends('admin.app')

@section('title', 'Delivery Boys Map')

@push('css')
    <style>
        #driverMap {
            height: 600px;
            width: 100%;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .driver-info-card {
            position: absolute;
            top: 10px;
            right: 10px;
            background: white;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
            min-width: 200px;
        }
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 5px;
        }
        .status-online { background: #22c55e; }
        .status-offline { background: #9ca3af; }
        .status-on_delivery { background: #f59e0b; }
        .status-break { background: #eab308; }
        .status-stale { background: #ef4444; animation: pulse 2s infinite; }
        
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
        .driver-popup .driver-name {
            font-weight: 600;
            color: #1f2937;
        }
        .driver-popup .driver-detail {
            font-size: 12px;
            color: #6b7280;
            margin: 2px 0;
        }
        .driver-popup .driver-status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 500;
        }
        .badge-online { background: #dcfce7; color: #166534; }
        .badge-offline { background: #f3f4f6; color: #4b5563; }
        .badge-on_delivery { background: #fef3c7; color: #92400e; }
        .badge-break { background: #fef9c3; color: #854d0e; }
        
        #legend {
            position: absolute;
            bottom: 30px;
            left: 10px;
            background: white;
            padding: 12px 16px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        #legend .legend-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #374151;
            margin: 4px 0;
        }
        #stats-bar {
            display: flex;
            gap: 20px;
            padding: 15px 20px;
            background: white;
            border-radius: 8px;
            margin-bottom: 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            border: 1px solid #e5e7eb;
        }
        #stats-bar .stat-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        #stats-bar .stat-number {
            font-weight: 700;
            font-size: 18px;
            color: #111827;
        }
        #stats-bar .stat-label {
            font-size: 13px;
            color: #6b7280;
        }
        .auto-refresh-toggle {
            margin-left: auto;
        }
        .driver-history-sidebar {
            position: fixed;
            right: -400px;
            top: 0;
            width: 380px;
            height: 100%;
            background: white;
            box-shadow: -2px 0 10px rgba(0,0,0,0.1);
            z-index: 9999;
            transition: right 0.3s ease;
            padding: 20px;
            overflow-y: auto;
        }
        .driver-history-sidebar.open {
            right: 0;
        }
        .sidebar-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.3);
            z-index: 9998;
            display: none;
        }
        .sidebar-overlay.open {
            display: block;
        }
        .close-sidebar {
            float: right;
            cursor: pointer;
            font-size: 20px;
            color: #6b7280;
        }
        .close-sidebar:hover {
            color: #111827;
        }
        .path-info {
            margin-top: 15px;
            padding: 10px;
            background: #f9fafb;
            border-radius: 6px;
            font-size: 13px;
        }
        .path-info .info-row {
            display: flex;
            justify-content: space-between;
            padding: 4px 0;
        }
        .path-info .info-row .label {
            color: #6b7280;
        }
        .path-info .info-row .value {
            font-weight: 500;
            color: #1f2937;
        }
        #mapControls {
            position: absolute;
            top: 80px;
            right: 10px;
            z-index: 1000;
        }
        #mapControls button {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 8px 12px;
            margin-bottom: 5px;
            cursor: pointer;
            font-size: 13px;
            display: block;
            width: 100%;
            text-align: center;
            transition: background 0.2s;
        }
        #mapControls button:hover {
            background: #f3f4f6;
        }
    </style>
@endpush

@section('content')
<div class="row">
    <div class="col-12">
        <div class="custome-breadcrumb">
            {{ Breadcrumbs::render('delivery-boys-map') }}
        </div>
    </div>

    <div class="col-12">
        <!-- Stats Bar -->
        <div id="stats-bar">
            <div class="stat-item">
                <span class="status-indicator status-online"></span>
                <span class="stat-label">Online:</span>
                <span class="stat-number" id="onlineCount">0</span>
            </div>
            <div class="stat-item">
                <span class="status-indicator status-on_delivery"></span>
                <span class="stat-label">On Delivery:</span>
                <span class="stat-number" id="onDeliveryCount">0</span>
            </div>
            <div class="stat-item">
                <span class="status-indicator status-offline"></span>
                <span class="stat-label">Offline:</span>
                <span class="stat-number" id="offlineCount">0</span>
            </div>
            <div class="stat-item">
                <span class="status-indicator" style="background: #ef4444;"></span>
                <span class="stat-label">Stale Location:</span>
                <span class="stat-number" id="staleCount">0</span>
            </div>
            <div class="stat-item">
                <span class="stat-label">Total:</span>
                <span class="stat-number" id="totalCount">0</span>
            </div>
            <div class="stat-item auto-refresh-toggle">
                <label class="flex items-center gap-2 text-sm text-gray-600">
                    <input type="checkbox" id="autoRefresh" checked>
                    Auto-refresh (30s)
                </label>
            </div>
        </div>

        <!-- Map -->
        <div class="db-card">
            <div class="db-card-body" style="position: relative;">
                <div id="driverMap"></div>

                <!-- Legend -->
                <div id="legend">
                    <div class="legend-item"><span class="status-indicator status-online"></span> Online</div>
                    <div class="legend-item"><span class="status-indicator status-on_delivery"></span> On Delivery</div>
                    <div class="legend-item"><span class="status-indicator status-offline"></span> Offline</div>
                    <div class="legend-item"><span class="status-indicator status-break"></span> On Break</div>
                    <div class="legend-item"><span class="status-indicator status-stale"></span> Stale Location</div>
                </div>

                <!-- Map Controls -->
                <div id="mapControls">
                    <button onclick="zoomToAll()" title="Zoom to all drivers">
                        <i class="fas fa-expand"></i> All
                    </button>
                    <button onclick="toggleHeatmap()" title="Show heatmap">
                        <i class="fas fa-fire"></i> Heat
                    </button>
                    <button onclick="refreshDrivers()" title="Refresh">
                        <i class="fas fa-sync"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Sidebar for driver history -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeHistorySidebar()"></div>
<div class="driver-history-sidebar" id="historySidebar">
    <span class="close-sidebar" onclick="closeHistorySidebar()">&times;</span>
    <h4 id="historyDriverName" class="mb-2">Driver History</h4>
    <div class="mb-3">
        <input type="date" id="historyDate" class="db-field-control" value="{{ now()->toDateString() }}">
        <button onclick="loadDriverHistory()" class="db-btn bg-primary text-white px-4 py-2 rounded mt-2">Load</button>
    </div>
    <div id="historyInfo" class="path-info"></div>
    <div id="historyList" style="max-height: 400px; overflow-y: auto;"></div>
</div>
@endsection

@push('js')
<script src="https://maps.googleapis.com/maps/api/js?key={{ setting('google_map_api_key') }}&callback=initMap&v=3.64" async defer></script>
<script>
    let map, markers = [], paths = [], heatmapLayer = null;
    let currentDriverId = null;
    let autoRefreshInterval = null;
    const statusColors = {
        'online': '#22c55e',
        'offline': '#9ca3af',
        'on_delivery': '#f59e0b',
        'break': '#eab308'
    };

    function initMap() {
        map = new google.maps.Map(document.getElementById('driverMap'), {
            center: { lat: 26.89316364547102, lng: 80.97256407698649 },
            zoom: 12,
            mapTypeControl: false,
            streetViewControl: false,
            fullscreenControl: true,
            styles: [{ featureType: 'poi', elementType: 'labels', stylers: [{ visibility: 'off' }] }]
        });

        // Start auto-refresh
        startAutoRefresh();
    }

    function startAutoRefresh() {
        if (autoRefreshInterval) clearInterval(autoRefreshInterval);
        
        document.getElementById('autoRefresh').addEventListener('change', function() {
            if (this.checked) {
                startAutoRefresh();
            } else {
                clearInterval(autoRefreshInterval);
                autoRefreshInterval = null;
            }
        });

        // Initial load
        refreshDrivers();

        // Auto-refresh every 30 seconds
        autoRefreshInterval = setInterval(() => {
            if (document.getElementById('autoRefresh').checked) {
                refreshDrivers();
            }
        }, 30000);
    }

    function refreshDrivers() {
        fetch('{{ route("admin.delivery-boys.get-drivers") }}')
            .then(response => response.json())
            .then(data => {
                console.log('Fetched drivers:', data);
                if (data.success) {
                    updateMap(data.data);
                    updateStats(data);
                }
            })
            .catch(error => console.error('Error fetching drivers:', error));
    }

    function updateMap(drivers) {
        // Clear existing markers and paths
        markers.forEach(m => m.setMap(null));
        markers = [];
        paths.forEach(p => p.setMap(null));
        paths = [];

        if (drivers.length === 0) {
            return;
        }

        // Create markers
        drivers.forEach(driver => {
            const status = driver.is_location_stale ? 'stale' : driver.driver_status;
            const color = driver.is_location_stale ? '#ef4444' : statusColors[driver.driver_status] || '#9ca3af';
            
            // Create custom marker
            const marker = new google.maps.Marker({
                position: { lat: driver.lat, lng: driver.lng },
                map: map,
                title: driver.name,
                icon: {
                    path: google.maps.SymbolPath.CIRCLE,
                    scale: 12,
                    fillColor: color,
                    fillOpacity: 0.9,
                    strokeColor: '#ffffff',
                    strokeWeight: 2,
                },
                animation: driver.is_location_stale ? null : google.maps.Animation.DROP,
                driverData: driver,
            });

            // Add click listener to show info
            marker.addListener('click', function() {
                showDriverInfo(this.driverData);
            });

            markers.push(marker);
        });

        // Draw movement paths if a driver is selected
        if (currentDriverId) {
            drawDriverPath(currentDriverId);
        }

        // Fit bounds to show all markers
        zoomToAll();
    }

    function showDriverInfo(driver) {
        // Create info window content
        const content = `
            <div class="driver-popup" style="padding: 10px; min-width: 220px;">
                <div class="driver-name">${driver.name}</div>
                <div class="driver-detail">📞 ${driver.phone || 'N/A'}</div>
                <div class="driver-detail">📧 ${driver.email || 'N/A'}</div>
                <div class="driver-detail" style="margin-top: 5px;">
                    Status: <span class="driver-status-badge badge-${driver.driver_status}">${driver.driver_status_label}</span>
                </div>
                {{-- <div class="driver-detail">
                    Account: ${driver.is_active ? '✅ Active' : '❌ Inactive'}
                </div> --}}
                <div class="driver-detail">
                    Orders: ${driver.orders_count || 0}
                </div>
                ${driver.current_order ? `<div class="driver-detail">📦 Order: ${driver.current_order.code}</div>` : ''}
                <div class="driver-detail" style="font-size: 11px; color: #9ca3af; margin-top: 8px;">
                    Last update: ${driver.last_location_update || 'Never'}
                </div>
                <div style="margin-top: 10px; display: flex; gap: 8px; flex-wrap: wrap;">
                    <button onclick="showDriverHistory(${driver.id}, '${driver.name}')" class="db-btn bg-indigo-600 text-white px-3 py-1 text-xs rounded">
                        📍 View Path
                    </button>
                    <button onclick="zoomToDriver(${driver.lat}, ${driver.lng})" class="db-btn bg-gray-600 text-white px-3 py-1 text-xs rounded">
                        🔍 Zoom
                    </button>
                </div>
            </div>
        `;

        const infoWindow = new google.maps.InfoWindow({
            content: content,
            maxWidth: 300,
        });

        // Find the marker for this driver
        const marker = markers.find(m => m.driverData.id === driver.id);
        if (marker) {
            infoWindow.open(map, marker);
        }
    }

    function zoomToAll() {
        if (markers.length === 0) return;
        const bounds = new google.maps.LatLngBounds();
        markers.forEach(m => bounds.extend(m.getPosition()));
        map.fitBounds(bounds);
        if (markers.length === 1) {
            map.setZoom(14);
        }
    }

    function zoomToDriver(lat, lng) {
        map.setCenter({ lat, lng });
        map.setZoom(16);
    }

    function updateStats(data) {
        document.getElementById('onlineCount').textContent = data.online || 0;
        document.getElementById('onDeliveryCount').textContent = data.on_delivery || 0;
        document.getElementById('offlineCount').textContent = data.offline || 0;
        document.getElementById('totalCount').textContent = data.total || 0;
        
        // Count stale locations
        const stale = data.data ? data.data.filter(d => d.is_location_stale).length : 0;
        document.getElementById('staleCount').textContent = stale;
    }

    // ----------------
    // Driver History / Path
    // ----------------
    function showDriverHistory(driverId, driverName) {
        currentDriverId = driverId;
        document.getElementById('historyDriverName').textContent = `📍 ${driverName}'s Movement`;
        document.getElementById('historySidebar').classList.add('open');
        document.getElementById('sidebarOverlay').classList.add('open');
        loadDriverHistory();
    }

    function closeHistorySidebar() {
        document.getElementById('historySidebar').classList.remove('open');
        document.getElementById('sidebarOverlay').classList.remove('open');
        // Clear path
        paths.forEach(p => p.setMap(null));
        paths = [];
        currentDriverId = null;
    }

    function loadDriverHistory() {
        const date = document.getElementById('historyDate').value;
        const driverId = currentDriverId;
        if (!driverId) return;

        fetch(`{{ url('admin/driver-history') }}/${driverId}?date=${date}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    drawDriverPath(data.data, data.user);
                    displayHistoryList(data.data, data.user, date);
                }
            })
            .catch(error => console.error('Error loading history:', error));
    }

    function drawDriverPath(historyData, user = null) {
        // Clear existing paths
        paths.forEach(p => p.setMap(null));
        paths = [];

        if (!historyData || historyData.length < 2) {
            // Show single point if available
            if (historyData && historyData.length === 1) {
                const point = historyData[0];
                const marker = new google.maps.Marker({
                    position: { lat: point.lat, lng: point.lng },
                    map: map,
                    icon: {
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: 6,
                        fillColor: '#6366f1',
                        fillOpacity: 1,
                        strokeColor: '#ffffff',
                        strokeWeight: 2,
                    }
                });
                paths.push(marker);
            }
            return;
        }

        // Convert to LatLng objects
        const pathPoints = historyData.map(p => new google.maps.LatLng(p.lat, p.lng));

        // Draw the polyline
        const path = new google.maps.Polyline({
            path: pathPoints,
            geodesic: true,
            strokeColor: '#6366f1',
            strokeOpacity: 0.8,
            strokeWeight: 4,
            map: map,
        });
        paths.push(path);

        // Add start/end markers
        const start = historyData[0];
        const end = historyData[historyData.length - 1];

        const startMarker = new google.maps.Marker({
            position: { lat: start.lat, lng: start.lng },
            map: map,
            icon: {
                path: google.maps.SymbolPath.CIRCLE,
                scale: 8,
                fillColor: '#22c55e',
                fillOpacity: 1,
                strokeColor: '#ffffff',
                strokeWeight: 2,
            },
            title: 'Start',
        });
        paths.push(startMarker);

        const endMarker = new google.maps.Marker({
            position: { lat: end.lat, lng: end.lng },
            map: map,
            icon: {
                path: google.maps.SymbolPath.CIRCLE,
                scale: 8,
                fillColor: '#ef4444',
                fillOpacity: 1,
                strokeColor: '#ffffff',
                strokeWeight: 2,
            },
            title: 'End',
        });
        paths.push(endMarker);

        // Add direction arrows (simplified - just show path direction with small arrows every few points)
        const arrowSymbol = {
            path: google.maps.SymbolPath.FORWARD_CLOSED_ARROW,
            scale: 3,
            strokeColor: '#6366f1',
        };
        const arrowPath = new google.maps.Polyline({
            path: pathPoints,
            geodesic: true,
            strokeColor: '#6366f1',
            strokeOpacity: 0.6,
            strokeWeight: 2,
            icons: [{
                icon: arrowSymbol,
                offset: '50%',
            }],
            map: map,
        });
        paths.push(arrowPath);

        // Zoom to show the path
        const bounds = new google.maps.LatLngBounds();
        pathPoints.forEach(p => bounds.extend(p));
        map.fitBounds(bounds);
    }

    function displayHistoryList(history, user, date) {
        const listContainer = document.getElementById('historyList');
        const infoContainer = document.getElementById('historyInfo');

        if (!history || history.length === 0) {
            listContainer.innerHTML = '<p class="text-gray-400 text-center py-4">No location data for this date</p>';
            infoContainer.innerHTML = '';
            return;
        }

        // Calculate distance and duration
        let totalDistance = 0;
        let totalTime = 0;
        for (let i = 1; i < history.length; i++) {
            const p1 = history[i-1];
            const p2 = history[i];
            const dist = calculateDistance(p1.lat, p1.lng, p2.lat, p2.lng);
            totalDistance += dist;
            
            const timeDiff = new Date(p2.time) - new Date(p1.time);
            totalTime += timeDiff;
        }

        const avgSpeed = totalTime > 0 ? (totalDistance / (totalTime / 3600000)) : 0; // km/h

        infoContainer.innerHTML = `
            <div class="info-row"><span class="label">📅 Date</span><span class="value">${date}</span></div>
            <div class="info-row"><span class="label">📍 Total Points</span><span class="value">${history.length}</span></div>
            <div class="info-row"><span class="label">📏 Distance</span><span class="value">${totalDistance.toFixed(2)} km</span></div>
            <div class="info-row"><span class="label">⏱️ Duration</span><span class="value">${formatDuration(totalTime)}</span></div>
            <div class="info-row"><span class="label">🚀 Avg Speed</span><span class="value">${avgSpeed.toFixed(1)} km/h</span></div>
        `;

        // Show list of points (truncated for readability)
        let html = '<div style="font-size: 13px;">';
        history.forEach((point, index) => {
            const time = new Date(point.time).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const speed = point.speed ? `${point.speed.toFixed(1)} km/h` : 'N/A';
            html += `
                <div style="display: flex; justify-content: space-between; padding: 6px 8px; border-bottom: 1px solid #f3f4f6;">
                    <span style="color: #6b7280;">#${index + 1}</span>
                    <span style="font-weight: 500;">${time}</span>
                    <span style="font-size: 12px; color: #6b7280;">${point.lat.toFixed(5)}, ${point.lng.toFixed(5)}</span>
                    <span style="font-size: 12px; color: #6b7280;">${speed}</span>
                </div>
            `;
        });
        html += '</div>';
        listContainer.innerHTML = html;
    }

    // ----------------
    // Utility functions
    // ----------------
    function calculateDistance(lat1, lng1, lat2, lng2) {
        const R = 6371; // Earth's radius in km
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLng = (lng2 - lng1) * Math.PI / 180;
        const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                  Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                  Math.sin(dLng/2) * Math.sin(dLng/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return R * c;
    }

    function formatDuration(ms) {
        const seconds = Math.floor(ms / 1000);
        const minutes = Math.floor(seconds / 60);
        const hours = Math.floor(minutes / 60);
        if (hours > 0) return `${hours}h ${minutes % 60}m`;
        if (minutes > 0) return `${minutes}m ${seconds % 60}s`;
        return `${seconds}s`;
    }

    function toggleHeatmap() {
        // Heatmap implementation - simplified version
        if (heatmapLayer) {
            heatmapLayer.setMap(null);
            heatmapLayer = null;
            return;
        }

        const points = markers.map(m => ({
            location: m.getPosition(),
            weight: 1,
        }));

        heatmapLayer = new google.maps.visualization.HeatmapLayer({
            data: points,
            radius: 20,
            opacity: 0.6,
            map: map,
        });
    }

    // Expose functions globally
    window.refreshDrivers = refreshDrivers;
    window.zoomToAll = zoomToAll;
    window.zoomToDriver = zoomToDriver;
    window.showDriverHistory = showDriverHistory;
    window.closeHistorySidebar = closeHistorySidebar;
    window.loadDriverHistory = loadDriverHistory;
    window.toggleHeatmap = toggleHeatmap;
</script>
@endpush