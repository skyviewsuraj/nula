{{--
    Reusable partial — create AND edit dono mein kaam karta hai.
    Edit page se $shop pass karo, create page mein kuch pass karne ki zaroorat nahi.
--}}
@php $shop = $shop ?? null; @endphp

<div class="db-card">
    <div class="db-card-header">
        <h3 class="db-card-title">{{ __('pharmacy.pharmacy_information') }}</h3>
    </div>
    <div class="db-card-body">
        <div class="row">

            {{-- Name --}}
            <div class="form-col-12 sm:form-col-12 md:form-col-12">
                <label class="db-field-title required" for="name">{{ __('levels.name') }}</label>
                <input type="text" name="name" id="name"
                    class="db-field-control @error('name') invalid @enderror"
                    value="{{ old('name', $shop?->name) }}">
                @error('name')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Opening Time --}}
            <div class="form-col-6 sm:form-col-6 md:form-col-6">
                <label class="db-field-title" for="opening_time">{{ __('levels.opening_time') }}</label>
                <input type="time" name="opening_time" id="opening_time"
                    class="db-field-control @error('opening_time') invalid @enderror"
                    value="{{ old('opening_time', $shop?->opening_time) }}">
                @error('opening_time')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Closing Time --}}
            <div class="form-col-6 sm:form-col-6 md:form-col-6">
                <label class="db-field-title" for="closing_time">{{ __('levels.closing_time') }}</label>
                <input type="time" name="closing_time" id="closing_time"
                    class="db-field-control @error('closing_time') invalid @enderror"
                    value="{{ old('closing_time', $shop?->closing_time) }}">
                @error('closing_time')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Pharmacy Address --}}
            <div class="form-col-12 sm:form-col-12 md:form-col-12">
                <label class="db-field-title required" for="pharmacyaddress">{{ __('levels.pharmacy_address') }}</label>
                <input type="text" name="pharmacyaddress" id="pharmacyaddress"
                    class="db-field-control @error('pharmacyaddress') invalid @enderror"
                    value="{{ old('pharmacyaddress', $shop?->address) }}">
                @error('pharmacyaddress')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Description --}}
            <div class="form-col-12 sm:form-col-12 md:form-col-12">
                <label class="db-field-title" for="description">{{ __('levels.description') }}</label>
                <textarea name="description" id="editor" style="height: 5rem"
                    class="db-field-control @error('description') invalid @enderror">{{ old('description', $shop?->description) }}</textarea>
                @error('description')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Pharmacy Logo --}}
            <div class="form-col-12 sm:form-col-12 md:form-col-12">
                <label class="db-field-title" for="pharmacy_logo">{{ __('restaurant.logo') }}</label>
                @if ($shop?->getFirstMediaUrl('pharmacy_logo'))
                    <div class="mb-2">
                        <img src="{{ $shop->getFirstMediaUrl('pharmacy_logo') }}" alt="logo" height="60" width="60">
                    </div>
                @endif
                <input type="file" name="pharmacy_logo" id="pharmacy_logo"
                    class="db-field-control @error('pharmacy_logo') invalid @enderror">
                @error('pharmacy_logo')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Pharmacy Image --}}
            <div class="form-col-12 sm:form-col-12 md:form-col-12">
                <label class="db-field-title" for="pharmacy_image">{{ __('levels.pharmacy_image') }}</label>
                @if ($shop?->getFirstMediaUrl('pharmacy'))
                    <div class="mb-2">
                        <img src="{{ $shop->getFirstMediaUrl('pharmacy') }}" alt="image" height="60" width="60">
                    </div>
                @endif
                <input type="file" name="image" id="pharmacy_image"
                    class="db-field-control @error('image') invalid @enderror">
                @error('image')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

        </div>
    </div>
</div>