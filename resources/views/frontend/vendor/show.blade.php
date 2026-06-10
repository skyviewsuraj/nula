@extends('frontend.layouts.restaurent_app')
@push('body-data')
    data-bs-spy="scroll" data-bs-target="#scrollspy-menu" data-bs-smooth-scroll="true"
@endpush

@section('main-content')
    <section class="restaurant">
        <div class="container">
            <div class="row">
                <div class="col-12 col-lg-8 rest-col">
                    <div class="rest-content">
                        {{-- Vendor Image --}}
                        <figure class="rest-media">
                            <a class="d-block" href="#">
                                <img src="{{ asset($vendor->image) }}" alt="{{ $vendor->name }}">
                            </a>
                        </figure>

                        {{-- Vendor Info --}}
                        <div class="rest-profile">
                            <div class="rest-info">
                                <h1 class="rest-name">
                                    @if (!empty($vendor->opening_time) && !empty($vendor->closing_time) && $vendor->opening_time < $currenttime && $vendor->closing_time > $currenttime)
                                        <span class="dot on me-1" title="Open Now"></span>
                                    @else
                                        <span class="dot off me-1" title="Close Now"></span>
                                    @endif
                                    {{ $vendor->name }}
                                </h1>

                                {{-- Cuisines (only for restaurant) --}}
                                @if($vendor_type == 'restaurant' && !blank($vendor->cuisines))
                                    <p class="rest-title">
                                        @foreach ($vendor->cuisines as $cuisine)
                                            {{ $cuisine->name }}@if(!$loop->last),@endif
                                        @endforeach
                                    </p>
                                @endif

                                {{-- Ratings (common) --}}
                                @if($average_rating > 0)
                                    <div class="rest-review">
                                        @for ($i = 0; $i < 5; $i++)
                                            @if ($i < $average_rating)
                                                <i class="fa-solid fa-star active"></i>
                                            @else
                                                <i class="fa-solid fa-star"></i>
                                            @endif
                                        @endfor
                                        <span>({{ $rating_user_count }} {{ __('frontend.reviews') }})</span>
                                    </div>
                                @endif

                                {{-- Address --}}
                                <div class="rest-location">
                                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M7.99992 8.95346C9.14867 8.95346 10.0799 8.02221 10.0799 6.87346C10.0799 5.7247 9.14867 4.79346 7.99992 4.79346C6.85117 4.79346 5.91992 5.7247 5.91992 6.87346C5.91992 8.02221 6.85117 8.95346 7.99992 8.95346Z" stroke="#1F1F39" stroke-width="1.5" />
                                        <path d="M2.4133 5.66016C3.72664 -0.113169 12.28 -0.106502 13.5866 5.66683C14.3533 9.0535 12.2466 11.9202 10.4 13.6935C9.05997 14.9868 6.93997 14.9868 5.5933 13.6935C3.7533 11.9202 1.64664 9.04683 2.4133 5.66016Z" stroke="#1F1F39" stroke-width="1.5" />
                                    </svg>
                                    <span>{{ Str::limit($vendor->address, 65) }}</span>
                                </div>
                            </div>

                            {{-- Action Buttons (only for restaurant where table booking exists) --}}
                            <div class="rest-btns">
                                @if($vendor_type == 'restaurant' && $vendor->table_status == \App\Enums\TableStatus::ENABLE)
                                    <button type="button" class="rest-book-btn" data-bs-toggle="modal" data-bs-target="#booking-modal">
                                        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M5.3335 1.3335V3.3335" stroke="white" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M10.6665 1.3335V3.3335" stroke="white" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M2.3335 6.06006H13.6668" stroke="white" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M14 5.66683V11.3335C14 13.3335 13 14.6668 10.6667 14.6668H5.33333C3 14.6668 2 13.3335 2 11.3335V5.66683C2 3.66683 3 2.3335 5.33333 2.3335H10.6667C13 2.3335 14 3.66683 14 5.66683Z" stroke="white" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M10.463 9.13314H10.469" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M10.463 11.1331H10.469" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M7.99715 9.13314H8.00314" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M7.99715 11.1331H8.00314" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M5.52938 9.13314H5.53537" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            <path d="M5.52938 11.1331H5.53537" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        <span>{{ __('frontend.table') }}</span>
                                    </button>
                                @endif
                                <button type="button" class="rest-info-btn" data-bs-toggle="modal" data-bs-target="#shop-modal">
                                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M8.00016 14.6668C11.6668 14.6668 14.6668 11.6668 14.6668 8.00016C14.6668 4.3335 11.6668 1.3335 8.00016 1.3335C4.3335 1.3335 1.3335 4.3335 1.3335 8.00016C1.3335 11.6668 4.3335 14.6668 8.00016 14.6668Z" stroke="#EE1D48" stroke-linecap="round" stroke-linejoin="round" />
                                        <path d="M8 5.3335V8.66683" stroke="#EE1D48" stroke-linecap="round" stroke-linejoin="round" />
                                        <path d="M7.99609 10.6665H8.00208" stroke="#EE1D48" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        {{-- Vouchers (if any) --}}
                        {{-- @if(!empty($vouchers) && is_iterable($vouchers))
                            @foreach($vouchers as $voucher)
                                <div class="rest-voucher d-inline-block">
                                    @php
                                        $amount = $voucher->discount_type == \App\Enums\DiscountType::FIXED ? currencyName(round($voucher->amount)) : round($voucher->amount) . '%';
                                    @endphp
                                    <button class="me-2">
                                        {{ $voucher->restaurant_id == 0 ? __('frontend.coupon') : __('frontend.voucher') }}
                                        <span>{{ $voucher->slug }}</span>
                                    </button>
                                </div>
                            @endforeach
                        @endif --}}

                        {{-- Categories Navigation (only for restaurant) --}}
                        @if($vendor_type == 'restaurant')
                            <div class="rest-menu-wrapper" id="scrollspy-menu">
                                <div class="rest-menu-group">
                                    <button type="button" class="rest-swiper-prev fa-solid fa-chevron-left"></button>
                                    <div class="swiper rest-swiper">
                                        <nav class="swiper-wrapper">
                                            @foreach ($categories as $category)
                                                <a href="#listing_product{{ $category->id }}" class="swiper-slide">
                                                    {{ $category->name }}
                                                </a>
                                            @endforeach
                                            @if (!blank($other_products))
                                                <a href="#listing_product_other" class="swiper-slide">
                                                    {{ __('frontend.other') }}
                                                </a>
                                            @endif
                                        </nav>
                                    </div>
                                    <button type="button" class="rest-swiper-next fa-solid fa-chevron-right"></button>
                                </div>
                            </div>
                        @endif

                        {{-- Items Listing: Menu Items (Restaurant) OR Products (Others) --}}
                        @if($vendor_type == 'restaurant')
                            @livewire('show-page', ['restaurant' => $vendor])
                        @else
                            {{-- Pharmacy / Grocery / Florist – Product Listing --}}
                            @livewire('product-show-page', ['vendor' => $vendor])
                        @endif
                    </div>

                    @include('frontend.partials._footer')
                </div>

                {{-- Cart Sidebar – only for restaurant (for now) --}}
                    <aside class="cart-sidebar active">
                        <div class="cart-content">
                            <button class="cart-close fa-solid fa-xmark" type="button"></button>
                            @livewire('order-cart', ['restaurant' => $vendor])
                        </div>
                    </aside>
            </div>
        </div>
    </section>

    {{-- Add to Cart Modal (restaurant only) --}}
        @livewire('show-cart', ['restaurant' => $vendor])

    {{-- Table Booking Modal (restaurant only) --}}
    @if($vendor_type == 'restaurant')
        <div class="modal fade booking-modal" id="booking-modal" data-bs-backdrop="static">
            ... (पुराना booking modal कोड जैसा है) ...
        </div>
    @endif

    {{-- Shop Info Modal (common for all vendors) --}}
    <div class="modal fade shop-modal" id="shop-modal" data-bs-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="shop-modal-header">
                    <button class="fa-regular fa-circle-xmark" type="button" data-bs-dismiss="modal"></button>
                    <img src="{{ $vendor->image }}" alt="{{ $vendor->name }}">
                </div>
                <div class="shop-modal-meta">
                    <h3>{{ $vendor->name }}</h3>
                    @if($vendor_type == 'restaurant' && !blank($vendor->cuisines))
                        <h4>
                            @foreach ($vendor->cuisines as $cuisine)
                                {{ $cuisine->name }}@if(!$loop->last) - @endif
                            @endforeach
                        </h4>
                    @endif
                    <p>{{ __('frontend.open') }} {{ date('h:i A', strtotime($vendor->opening_time)) }} - {{ date('h:i A', strtotime($vendor->closing_time)) }}</p>
                </div>
                <div class="nav nav-tabs">
                    <a class="nav-link active" data-bs-toggle="tab" href="#about">{{ __('frontend.about') }}</a>
                    <a class="nav-link" data-bs-toggle="tab" href="#reviews">{{ __('frontend.reviews') }}</a>
                </div>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="about">
                        <div class="shop-modal-about">
                            <ul>
                                <li><h3>{{ __('frontend.delivery_hours') }}</h3><p>{{ date('h:i A', strtotime($vendor->opening_time)) }} - {{ date('h:i A', strtotime($vendor->closing_time)) }}</p></li>
                                <li><h3>{{ __('frontend.address') }}</h3><p>{{ $vendor->address }}</p></li>
                            </ul>
                            @if($vendor_type == 'restaurant' && isset($qrCode))
                                <img src="data:image/png;base64,{!! $qrCode !!}" alt="qr">
                            @endif
                        </div>
                    </div>
                    <div class="tab-pane fade" id="reviews">
                        {{-- Review form and list (only if ratings exist) --}}
                        @if($vendor_type == 'restaurant' && !blank($order_status))
                            <form action="{{ route('restaurant.ratings-update') }}" method="POST">
                                @csrf
                                ... (review form) ...
                            </form>
                        @endif
                        @if(!blank($ratings))
                            <ul class="shop-modal-review">
                                @foreach($ratings as $rating)
                                    <li>...</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script> const reservationUrl = "{{ route('reservation.check') }}";</script>
    <script src="{{ asset('frontend/js/booking.js') }}"></script>
    <script src="{{ asset('frontend/js/show.js') }}"></script>
    <script src="{{ asset('frontend/js/loader.js') }}"></script>
    <script src="{{ asset('frontend/js/navcount.js') }}"></script>
@endpush

@push('livewire')
    <script src="{{ asset('js/order-cart.js') }}"></script>
@endpush