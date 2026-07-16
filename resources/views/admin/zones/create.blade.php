@extends('admin.app')

@push('css')
    <link rel="stylesheet" href="{{ asset('backend/lib/select2/dist/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/lib/bootstrap-social/bootstrap-social.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/lib/summernote/summernote-bs4.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/lib/bootstrap-timepicker/css/bootstrap-timepicker.min.css') }}">
    <style>
        #googleMap {
            height: 450px;
            width: 100%;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }
        .map-hint { transition: all 0.3s ease; }
        .delivery-boy-card { transition: all 0.2s ease; cursor: pointer; }
        .delivery-boy-card:hover { border-color: #6366f1; background: #f5f3ff; }
        .delivery-boy-card.selected { border-color: #6366f1; background: #eef2ff; }
        .delivery-boy-card.selected .check-icon { display: flex; }
        .delivery-boy-card .check-icon { display: none; }
        .delivery-boy-card input[type="checkbox"] { display: none; }
        #boysList::-webkit-scrollbar { width: 6px; }
        #boysList::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 8px; }
        #boysList::-webkit-scrollbar-thumb { background: #c1c7cd; border-radius: 8px; }
        #boysList::-webkit-scrollbar-thumb:hover { background: #a0a7ae; }
        .toggle-switch {
            position: relative;
            width: 44px;
            height: 24px;
            background-color: #cbd5e1;
            border-radius: 12px;
            transition: background-color 0.2s ease;
            cursor: pointer;
        }
        .toggle-switch.active { background-color: #6366f1; }
        .toggle-switch .toggle-knob {
            position: absolute;
            top: 2px;
            left: 2px;
            width: 20px;
            height: 20px;
            background-color: white;
            border-radius: 50%;
            transition: transform 0.2s ease;
        }
        .toggle-switch.active .toggle-knob { transform: translateX(20px); }
        .db-field-control {
            width: 100%;
            padding: 0.5rem 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .db-field-control:focus {
            border-color: #6366f1;
            outline: none;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }
        .form-label.required::after {
            content: "*";
            color: #ef4444;
            margin-left: 4px;
        }
    </style>
@endpush

@section('content')
<div class="row">
    <div class="col-12">
        <div class="custome-breadcrumb">
            {{ Breadcrumbs::render('zones/create') }}
        </div>
    </div>

    <div class="col-12">
        <form action="{{ route('admin.zones.store') }}" method="POST" id="zoneForm">
            @csrf
            <div class="row">
                {{-- Left Column: Zone Name & Map --}}
                <div class="col-12 xl:col-8">
                    <div class="db-card">
                        <div class="db-card-header">
                            <h3 class="db-card-title">{{ __('Zone Details') }}</h3>
                        </div>
                        <div class="db-card-body">
                        {{-- <div class="form-group mt-4">
                            <label class="form-label">{{ __('Assign Stores (Vendors)') }}</label>
                            <div class="relative mb-2">
                                <input type="text" id="vendorSearch" placeholder="{{ __('Search store...') }}" oninput="filterVendors(this.value)" class="db-field-control">
                            </div>
                            <div id="vendorsList" class="border rounded-md p-1" style="max-height: 250px; overflow-y: auto; background: #f9fafb;">
                                @forelse($vendors as $vendor)
                                    <label class="vendor-card flex items-center gap-3 border-b border-gray-100 hover:bg-gray-50 p-2 cursor-pointer {{ $vendor->zone_id ? 'assigned' : '' }}"
                                        data-name="{{ strtolower($vendor->name) }}"
                                        onclick="toggleVendor(this)">
                                        <input type="checkbox" name="vendor_ids[]" value="{{ $vendor->type }}_{{ $vendor->id }}" {{ $vendor->zone_id ? 'checked disabled' : '' }}>
                                        <div class="flex-1">
                                            <p class="text-sm font-medium text-gray-800">{{ $vendor->name }}</p>
                                            @if($vendor->zone_id)
                                                <p class="text-xs text-red-500">Already assigned to zone #{{ $vendor->zone_id }}</p>
                                            @else
                                                <p class="text-xs text-gray-400">Available</p>
                                            @endif
                                        </div>
                                    </label>
                                @empty
                                    <p class="text-center text-gray-400 py-4">{{ __('No vendors found') }}</p>
                                @endforelse
                            </div>
                            <span id="vendorSelectedCount" class="text-xs font-semibold text-indigo-600 mt-1 block">0 selected</span>
                        </div> --}}
                            <div class="form-group">
                                <label class="form-label required">{{ __('Zone Name') }}</label>
                                <input type="text" name="name" class="db-field-control" value="{{ old('name') }}" placeholder="e.g. North Delhi, Saket Area..." required>
                                @error('name')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-group mt-4">
                                <label class="form-label">{{ __('Zone Boundary') }}</label>
                                <div id="mapHint" class="map-hint flex items-center gap-2 bg-blue-50 border border-blue-200 text-blue-700 text-sm px-4 py-2 rounded-lg mb-3">
                                    <i class="fa-solid fa-info-circle"></i>
                                    <span id="hintText">Click on the map to draw a polygon — double‑click to complete the shape.</span>
                                </div>
                                <div id="googleMap"></div>
                                <input type="hidden" name="coordinates" id="coordinates">
                                <div class="mt-2 flex gap-2">
                                    <button type="button" id="undoBtn" onclick="undoLastPoint()" class="btn btn-secondary btn-sm hidden">↩ Undo</button>
                                    <button type="button" id="clearBtn" onclick="clearDrawing()" class="btn btn-danger btn-sm hidden">✕ Clear</button>
                                </div>
                                @error('coordinates')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right Column: Status, Color & Delivery Boys --}}
                <div class="col-12 xl:col-4">
                    <div class="db-card">
                        <div class="db-card-header">
                            <h3 class="db-card-title">{{ __('Settings') }}</h3>
                        </div>
                        <div class="db-card-body">
                            <div class="form-group">
                                <label class="form-label">{{ __('Status') }}</label>
                                <div class="flex items-center gap-3">
                                    <div id="toggleStatus" class="toggle-switch active" onclick="toggleStatus()">
                                        <div class="toggle-knob"></div>
                                    </div>
                                    <input type="checkbox" name="is_active" id="is_active" checked class="hidden">
                                    <span id="statusLabel" class="text-sm font-medium text-gray-700">Active</span>
                                    <span class="text-xs text-gray-400 ml-2">{{ __('Inactive zones will not receive orders.') }}</span>
                                </div>
                            </div>

                            {{-- NEW: Color picker --}}
                            <div class="form-group mt-4">
                                <label class="form-label">{{ __('Zone Color') }}</label>
                                <div class="flex items-center gap-3">
                                    <input type="color" name="color" id="zoneColor" class="db-field-control w-12 h-10 p-1" value="{{ old('color', '#6366f1') }}">
                                    <span class="text-xs text-gray-400">{{ __('Choose a color for the zone boundary') }}</span>
                                </div>
                            </div>

                            <div class="form-group mt-4">
                                <label class="form-label">{{ __('Assign Delivery Boys') }}</label>
                                <div class="relative mb-2">
                                    <input type="text" id="boySearch" placeholder="{{ __('Search delivery boy...') }}" oninput="filterBoys(this.value)" class="db-field-control">
                                </div>
                                <div id="boysList" class="border rounded-md p-1" style="max-height: 280px; overflow-y: auto; background: #f9fafb;">
                                    @forelse($deliveryBoys as $boy)
                                        <label class="delivery-boy-card flex items-center gap-3 border-b border-gray-100 hover:bg-gray-50 p-2 cursor-pointer {{ in_array($boy->id, old('delivery_boy_ids', [])) ? 'selected' : '' }}"
                                            data-name="{{ strtolower($boy->name) }}"
                                            onclick="toggleBoy(this, {{ $boy->id }})">
                                            <input type="checkbox" name="delivery_boy_ids[]" value="{{ $boy->id }}" {{ in_array($boy->id, old('delivery_boy_ids', [])) ? 'checked' : '' }}>
                                            <div class="w-8 h-8 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-700 font-bold text-sm">
                                                {{ strtoupper(substr($boy->first_name, 0, 1)) }}
                                            </div>
                                            <div class="flex-1">
                                                <p class="text-sm font-medium text-gray-800">{{ $boy->name }}</p>
                                                <p class="text-xs text-gray-500">{{ $boy->phone ?? $boy->email }}</p>
                                            </div>
                                            <div class="check-icon w-5 h-5 bg-indigo-600 rounded-full flex items-center justify-center">
                                                <i class="fas fa-check text-white text-xs"></i>
                                            </div>
                                        </label>
                                    @empty
                                        <p class="text-center text-gray-400 py-4">{{ __('No delivery boys found') }}</p>
                                    @endforelse
                                </div>
                                <span id="selectedCount" class="text-xs font-semibold text-indigo-600 mt-1 block">0 selected</span>
                            </div>
                        </div>
                    </div>

                    <div class="db-card mt-4">
                        <div class="db-card-body flex gap-3">
                            <button type="submit" id="submitBtn" class="db-btn bg-primary text-white px-6 py-2 rounded-lg disabled:opacity-50" disabled>
                                {{ __('Save Zone') }}
                            </button>
                            <a href="{{ route('admin.zones.index') }}" class="db-btn border border-gray-300 text-gray-600 px-6 py-2 rounded-lg hover:bg-gray-50">
                                {{ __('Cancel') }}
                            </a>
                        </div>
                        <p id="submitHint" class="text-xs text-gray-400 mt-2">{{ __('Draw the zone boundary on the map first.') }}</p>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
    <script src="{{ asset('backend/lib/select2/dist/js/select2.full.min.js') }}"></script>
    <script src="https://maps.googleapis.com/maps/api/js?key={{ setting('google_map_api_key') }}&libraries=drawing&callback=initMap&v=3.64" async defer></script>

    <script>
        let map, drawingManager, currentPolygon;
        let isDrawn = false;

        window.initMap = function() {
            let center = { lat: 26.89316364547102, lng: 80.97256407698649 };
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    pos => { center = { lat: pos.coords.latitude, lng: pos.coords.longitude }; initializeMap(center); },
                    () => { initializeMap(center); }
                );
            } else {
                initializeMap(center);
            }
        };

        function initializeMap(center) {
            map = new google.maps.Map(document.getElementById('googleMap'), {
                center: center,
                zoom: 13,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: true,
                styles: [{ featureType: 'poi', elementType: 'labels', stylers: [{ visibility: 'off' }] }]
            });

            drawingManager = new google.maps.drawing.DrawingManager({
                drawingMode: google.maps.drawing.OverlayType.POLYGON,
                drawingControl: true,
                drawingControlOptions: {
                    position: google.maps.ControlPosition.TOP_CENTER,
                    drawingModes: [google.maps.drawing.OverlayType.POLYGON]
                },
                polygonOptions: {
                    fillColor: document.getElementById('zoneColor').value,
                    fillOpacity: 0.25,
                    strokeColor: document.getElementById('zoneColor').value,
                    strokeWeight: 2.5,
                    editable: true,
                    draggable: true,
                }
            });
            drawingManager.setMap(map);

            google.maps.event.addListener(drawingManager, 'polygoncomplete', function(polygon) {
                if (currentPolygon) currentPolygon.setMap(null);
                currentPolygon = polygon;
                isDrawn = true;
                // Apply current color from picker
                const color = document.getElementById('zoneColor').value;
                polygon.setOptions({ fillColor: color, strokeColor: color });
                saveCoordinates(polygon);
                attachEditListeners(polygon);
                // Also listen to dragend
                google.maps.event.addListener(polygon, 'dragend', function() {
                    saveCoordinates(polygon);
                });
                drawingManager.setDrawingMode(null);
                onZoneDrawn();
            });
        }

        function attachEditListeners(polygon) {
            google.maps.event.addListener(polygon.getPath(), 'set_at', () => saveCoordinates(polygon));
            google.maps.event.addListener(polygon.getPath(), 'insert_at', () => saveCoordinates(polygon));
            google.maps.event.addListener(polygon.getPath(), 'remove_at', () => saveCoordinates(polygon));
        }

        function saveCoordinates(polygon) {
            const coords = polygon.getPath().getArray().map(p => ({ lat: p.lat(), lng: p.lng() }));
            document.getElementById('coordinates').value = JSON.stringify(coords);
        }

        function onZoneDrawn() {
            document.getElementById('clearBtn').classList.remove('hidden');
            document.getElementById('undoBtn').classList.remove('hidden');
            document.getElementById('submitBtn').disabled = false;
            document.getElementById('submitHint').textContent = 'Zone ready to save.';
            document.getElementById('hintText').textContent = '✅ Zone drawn! Drag points to edit.';
            document.getElementById('mapHint').className = 'map-hint flex items-center gap-2 bg-green-50 border border-green-200 text-green-700 text-sm px-4 py-2 rounded-lg mb-3';
        }

        function clearDrawing() {
            if (currentPolygon) { currentPolygon.setMap(null); currentPolygon = null; }
            isDrawn = false;
            document.getElementById('coordinates').value = '';
            document.getElementById('clearBtn').classList.add('hidden');
            document.getElementById('undoBtn').classList.add('hidden');
            document.getElementById('submitBtn').disabled = true;
            document.getElementById('submitHint').textContent = 'Draw the zone boundary on the map first.';
            document.getElementById('hintText').textContent = 'Click on the map to draw a polygon — double‑click to complete the shape.';
            document.getElementById('mapHint').className = 'map-hint flex items-center gap-2 bg-blue-50 border border-blue-200 text-blue-700 text-sm px-4 py-2 rounded-lg mb-3';
            drawingManager.setDrawingMode(google.maps.drawing.OverlayType.POLYGON);
        }

        function undoLastPoint() {
            if (!currentPolygon) return;
            const path = currentPolygon.getPath();
            if (path.getLength() > 1) {
                path.removeAt(path.getLength() - 1);
                saveCoordinates(currentPolygon);
            }
        }

        // -----------------------------------------------
        // Status Toggle
        function toggleStatus() {
            const toggle = document.getElementById('toggleStatus');
            const checkbox = document.getElementById('is_active');
            const label = document.getElementById('statusLabel');
            checkbox.checked = !checkbox.checked;
            toggle.classList.toggle('active', checkbox.checked);
            label.textContent = checkbox.checked ? 'Active' : 'Inactive';
        }

        // -----------------------------------------------
        // Delivery Boys selection
        function toggleBoy(card) {
            const checkbox = card.querySelector('input[type="checkbox"]');
            checkbox.checked = !checkbox.checked;
            card.classList.toggle('selected', checkbox.checked);
            updateSelectedCount();
        }

        function updateSelectedCount() {
            const count = document.querySelectorAll('.delivery-boy-card.selected').length;
            document.getElementById('selectedCount').textContent = count + ' selected';
        }

        function filterBoys(query) {
            const cards = document.querySelectorAll('.delivery-boy-card');
            cards.forEach(card => {
                const name = card.dataset.name || '';
                card.style.display = name.includes(query.toLowerCase()) ? '' : 'none';
            });
        }

        // -----------------------------------------------
        // Form validation
        document.getElementById('zoneForm').addEventListener('submit', function(e) {
            const coords = document.getElementById('coordinates').value;
            if (!coords) {
                e.preventDefault();
                alert('Please draw a zone boundary on the map before saving.');
                return false;
            }
            const name = document.querySelector('input[name="name"]').value.trim();
            if (!name) {
                e.preventDefault();
                alert('Please enter a zone name.');
                return false;
            }
        });

        // Init selected count on page load
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('input[type="checkbox"]:checked').forEach(cb => {
                cb.closest('.delivery-boy-card')?.classList.add('selected');
            });
            updateSelectedCount();
        });
    </script>
@endpush