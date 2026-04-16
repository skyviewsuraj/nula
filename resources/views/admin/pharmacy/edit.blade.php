@extends('admin.app')

@push('css')
    <link rel="stylesheet" href="{{ asset('backend/lib/select2/dist/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/lib/bootstrap-social/bootstrap-social.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/lib/summernote/summernote-bs4.css') }}">
    <link rel="stylesheet" href="{{ asset('backend/lib/bootstrap-timepicker/css/bootstrap-timepicker.min.css') }}">
@endpush

@section('content')
<div class="row">
    <div class="col-12">
        <div class="custome-breadcrumb">
            {{ Breadcrumbs::render('pharmacy/edit') }}
        </div>
    </div>

    <div class="col-12">
        {{--
            $shop view se aata hai — partials automatically
            old() ke baad $shop ki value use karte hain.
        --}}
        <form action="{{ route('admin.pharmacies.update', $shop) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-6">
                    @include('admin.pharmacy.partials._information')
                    @include('admin.pharmacy.partials._status', ['showStatus' => true])
                </div>
                <div class="col-6">
                    @include('admin.pharmacy.partials._location')
                    @include('admin.pharmacy.partials._owner')
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
    <script src="{{ asset('backend/lib/select2/dist/js/select2.full.min.js') }}"></script>
    <script async src="https://maps.googleapis.com/maps/api/js?key={{ setting('google_map_api_key') }}&libraries=places&callback=initMap"></script>
    <script src="{{ asset('js/pharmacy/create.js') }}"></script>
    <script src="{{ asset('js/phone_validation/index.js') }}"></script>
@endpush