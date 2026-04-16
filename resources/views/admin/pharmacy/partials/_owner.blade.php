{{--
    Reusable partial — create AND edit dono mein kaam karta hai.
    Edit page se $shop pass karo (user data $shop->user se aata hai).
--}}
@php
    $shop = $shop ?? null;
    $user     = $shop?->user;
@endphp

<div class="db-card mt-5">
    <div class="db-card-header">
        <h3 class="db-card-title">{{ __('pharmacy.pharmacy_owner_information') }}</h3>
    </div>
    <div class="db-card-body">
        <div class="row">

            {{-- First Name --}}
            <div class="form-col-6 sm:form-col-6 md:form-col-6">
                <label class="db-field-title required" for="first_name">{{ __('levels.first_name') }}</label>
                <input type="text" name="first_name" id="first_name"
                    class="db-field-control @error('first_name') invalid @enderror"
                    value="{{ old('first_name', $user?->first_name) }}">
                @error('first_name')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Last Name --}}
            <div class="form-col-6 sm:form-col-6 md:form-col-6">
                <label class="db-field-title required" for="last_name">{{ __('levels.last_name') }}</label>
                <input type="text" name="last_name" id="last_name"
                    class="db-field-control @error('last_name') invalid @enderror"
                    value="{{ old('last_name', $user?->last_name) }}">
                @error('last_name')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Email --}}
            <div class="form-col-6 sm:form-col-6 md:form-col-6">
                <label class="db-field-title required" for="email">{{ __('levels.email') }}</label>
                <input type="text" name="email" id="email"
                    class="db-field-control @error('email') invalid @enderror"
                    value="{{ old('email', $user?->email) }}">
                @error('email')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Username --}}
            <div class="form-col-6 sm:form-col-6 md:form-col-6">
                <label class="db-field-title" for="username">{{ __('levels.username') }}</label>
                <input type="text" name="username" id="username"
                    class="db-field-control @error('username') invalid @enderror"
                    value="{{ old('username', $user?->username) }}">
                @error('username')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Password --}}
            <div class="form-col-6 sm:form-col-6 md:form-col-6">
                <label class="db-field-title {{ $user ? '' : 'required' }}" for="password">
                    {{ __('levels.password') }}
                    @if ($user)
                        <small class="text-muted">({{ __('levels.leave_blank_to_keep') }})</small>
                    @endif
                </label>
                <input type="password" name="password" id="password"
                    class="db-field-control @error('password') invalid @enderror">
                @error('password')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Phone --}}
            <div class="form-col-6 sm:form-col-6 md:form-col-6">
                <label class="db-field-title required" for="phone">{{ __('levels.phone') }}</label>
                <input type="text" name="phone" id="phone"
                    class="db-field-control @error('phone') invalid @enderror"
                    value="{{ old('phone', $user?->phone) }}"
                    onkeypress="validate(event)">
                @error('phone')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Address --}}
            <div class="form-col-12 sm:form-col-12 md:form-col-12">
                <label class="db-field-title required" for="address">{{ __('levels.address') }}</label>
                <input type="text" name="address" id="address"
                    class="db-field-control @error('address') invalid @enderror"
                    value="{{ old('address', $user?->address) }}">
                @error('address')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- Deposit Amount --}}
            <div class="form-col-6 sm:form-col-6 md:form-col-6">
                <label class="db-field-title" for="deposit_amount">{{ __('levels.deposit_amount') }}</label>
                <input type="number" step="0.1" name="deposit_amount" id="deposit_amount"
                    class="db-field-control @error('deposit_amount') invalid @enderror"
                    value="{{ old('deposit_amount',$user?->deposit->deposit_amount) }}">
                @error('deposit_amount')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

            {{-- User Status --}}
            <div class="form-col-12 sm:form-col-6 md:form-col-6">
                <label class="db-field-title required">{{ __('levels.status') }}</label>
                <div class="db-field-down-arrow">
                    <select name="userstatus"
                        class="db-field-control appearance-none @error('userstatus') invalid @enderror">
                        <option value="">---</option>
                        @foreach(trans('user_statuses') as $key => $label)
                            <option value="{{ $key }}"
                                {{ old('userstatus', $user?->status) == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @error('userstatus')
                    <small class="db-field-alert">{{ $message }}</small>
                @enderror
            </div>

        </div>
    </div>
</div>