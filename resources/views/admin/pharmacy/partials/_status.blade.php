{{--
    Reusable partial — create AND edit dono mein kaam karta hai.
    Edit page se $shop pass karo.
    
    $showStatus → Admin create/edit mein 'status' field dikhana ho toh true pass karo.
                  pharmacyCreate/pharmacyEdit (owner flow) mein false pass karo.
--}}
@php
    $shop   = $shop   ?? null;
    $showStatus = $showStatus ?? false;
@endphp

<div class="db-card mt-5">
    <div class="db-card-header">
        <h3 class="db-card-title">{{ __('pharmacy.pharmacy_status') }}</h3>
    </div>
    <div class="db-card-body">
        <div class="row">

            {{-- Delivery Status --}}
            <div class="form-col-12 sm:form-col-6 md:form-col-6">
                <label class="db-field-title required">{{ __('levels.delivery') }}</label>
                <div class="db-field-down-arrow">
                    <select name="delivery_status"
                        class="db-field-control appearance-none @error('delivery_status') invalid @enderror">
                        <option value="">---</option>
                        @foreach(trans('delivery_statuses') as $key => $label)
                            <option value="{{ $key }}"
                                {{ old('delivery_status', $shop?->delivery_status) == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @error('delivery_status')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Pickup Status --}}
            <div class="form-col-12 sm:form-col-6 md:form-col-6">
                <label class="db-field-title required">{{ __('levels.pickup') }}</label>
                <div class="db-field-down-arrow">
                    <select name="pickup_status"
                        class="db-field-control appearance-none @error('pickup_status') invalid @enderror">
                        <option value="">---</option>
                        @foreach(trans('pickup_statuses') as $key => $label)
                            <option value="{{ $key }}"
                                {{ old('pickup_status', $shop?->pickup_status) == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @error('pickup_status')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Current Status --}}
            <div class="form-col-12 sm:form-col-6 md:form-col-6">
                <label class="db-field-title required">{{ __('levels.current_status') }}</label>
                <div class="db-field-down-arrow">
                    <select name="current_status"
                        class="db-field-control appearance-none @error('current_status') invalid @enderror">
                        <option value="">---</option>
                        @foreach(trans('current_statuses') as $key => $label)
                            <option value="{{ $key }}"
                                {{ old('current_status', $shop?->current_status) == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @error('current_status')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Status — sirf admin flow mein dikhta hai --}}
            @if ($showStatus)
            <div class="form-col-12 sm:form-col-6 md:form-col-6">
                <label class="db-field-title required">{{ __('levels.status') }}</label>
                <div class="db-field-down-arrow">
                    <select name="status"
                        class="db-field-control appearance-none @error('status') invalid @enderror">
                        <option value="">---</option>
                        @foreach(trans('statuses') as $key => $label)
                            <option value="{{ $key }}"
                                {{ old('status', $shop?->status) == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @error('status')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>
            @endif

            {{-- Save Button --}}
            <div class="col-12 mt-4">
                <button type="submit" class="db-btn text-white bg-primary">
                    <i class="fa-solid fa-circle-check"></i>
                    <span>{{ __('levels.save') }}</span>
                </button>
            </div>

        </div>
    </div>
</div>