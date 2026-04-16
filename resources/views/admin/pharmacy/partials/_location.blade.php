{{--
    Reusable partial — create AND edit dono mein kaam karta hai.
    Edit page se $shop pass karo.
--}}
@php $shop = $shop ?? null; @endphp

<div class="db-card">
    <div class="db-card-header">
        <h3 class="db-card-title">{{ __('pharmacy.pharmacy_location') }}</h3>
    </div>
    <div class="db-card-body">
        <div class="row">

            {{-- Latitude --}}
            <div class="form-col-6 sm:form-col-6 md:form-col-6">
                <label class="db-field-title required" for="lat">{{ __('levels.latitude') }}</label>
                <input type="text" name="lat" id="lat"
                    class="db-field-control @error('lat') invalid @enderror"
                    value="{{ old('lat', $shop?->lat) }}">
                @error('lat')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Longitude --}}
            <div class="form-col-6 sm:form-col-6 md:form-col-6">
                <label class="db-field-title required" for="long">{{ __('levels.longitude') }}</label>
                <input type="text" name="long" id="long"
                    class="db-field-control @error('long') invalid @enderror"
                    value="{{ old('long', $shop?->long) }}">
                @error('long')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Google Map --}}
            <div class="form-col-12 sm:form-col-12 md:form-col-12">
                <div id="googleMap"></div>
            </div>

        </div>
    </div>
</div>