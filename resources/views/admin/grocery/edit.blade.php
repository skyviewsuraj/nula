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
            {{ Breadcrumbs::render('grocery/edit') }}
        </div>
    </div>

    <div class="col-12">
        
        <form action="{{ route('admin.groceries.update', $shop) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="row">
                <div class="col-6">
                    @include('admin.grocery.partials._information')
                    @include('admin.grocery.partials._status', ['showStatus' => true])
                </div>
                <div class="col-6">
                    @include('admin.grocery.partials._location')
                    @include('admin.grocery.partials._owner')
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('js')
    <script src="{{ asset('backend/lib/select2/dist/js/select2.full.min.js') }}"></script>
    <script async src="https://maps.googleapis.com/maps/api/js?key={{ setting('google_map_api_key') }}&libraries=places&callback=initMap"></script>
    <script src="{{ asset('js/grocery/create.js') }}"></script>
    <script src="{{ asset('js/phone_validation/index.js') }}"></script>
@endpush