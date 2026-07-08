@extends('admin.app')

@section('title', 'Zones')
@push('css')
    <link rel="stylesheet" href="{{ asset('backend/lib/datatable/css/dataTables.tailwindcss.css') }}">
@endpush

@section('content')
<div class="row">
    <div class="col-12">
        <div class="custome-breadcrumb">
            {{ Breadcrumbs::render('zones') }}
        </div>
    </div>

    {{-- Stats Cards --}}
    <div class="col-12 mb-6">
        <div class="row">
            <div class="col-12 sm:col-6 xl:col-3">
                <div class="db-card p-4 rounded-lg flex items-center gap-4 bg-indigo-50 border border-indigo-100">
                    <div class="w-12 h-12 rounded-full flex items-center justify-center bg-indigo-100 text-indigo-600">
                        <i class="fas fa-map-marked-alt fa-lg"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">{{ __('Total Zones') }}</p>
                        <h4 class="text-2xl font-bold text-gray-800">{{ $zones->count() }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-12 sm:col-6 xl:col-3">
                <div class="db-card p-4 rounded-lg flex items-center gap-4 bg-green-50 border border-green-100">
                    <div class="w-12 h-12 rounded-full flex items-center justify-center bg-green-100 text-green-600">
                        <i class="fas fa-check-circle fa-lg"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">{{ __('Active Zones') }}</p>
                        <h4 class="text-2xl font-bold text-gray-800">{{ $zones->where('is_active', true)->count() }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-12 sm:col-6 xl:col-3">
                <div class="db-card p-4 rounded-lg flex items-center gap-4 bg-yellow-50 border border-yellow-100">
                    <div class="w-12 h-12 rounded-full flex items-center justify-center bg-yellow-100 text-yellow-600">
                        <i class="fas fa-users fa-lg"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">{{ __('Assigned Boys') }}</p>
                        <h4 class="text-2xl font-bold text-gray-800">{{ $zones->sum('delivery_boys_count') }}</h4>
                    </div>
                </div>
            </div>
            <div class="col-12 sm:col-6 xl:col-3">
                <div class="db-card p-4 rounded-lg flex items-center gap-4 bg-blue-50 border border-blue-100">
                    <div class="w-12 h-12 rounded-full flex items-center justify-center bg-blue-100 text-blue-600">
                        <i class="fas fa-plus-circle fa-lg"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500">{{ __('Quick Action') }}</p>
                        <a href="{{ route('admin.zones.create') }}" class="text-sm font-semibold text-blue-600 hover:underline">+ New Zone</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Zones Table --}}
    <div class="col-12">
        <div class="db-card">
            <div class="db-card-header">
                <h3 class="db-card-title">{{ __('Delivery Zones') }}</h3>
                <div class="db-card-filter">
                    <a href="{{ route('admin.zones.create') }}" class="db-btn h-[38px] text-white bg-primary">
                        <i class="fa-solid fa-circle-plus"></i>
                        <span>{{ __('Add Zone') }}</span>
                    </a>
                </div>
            </div>
            <div class="db-table-responsive">
                <table class="db-table stripe" id="maintable" data-url="{{ route('admin.zones.get-data') }}">
                    <thead class="db-table-head">
                        <tr class="db-table-head-tr">
                            <th class="db-table-head-th">#</th>
                            <th class="db-table-head-th">{{ __('Zone Name') }}</th>
                            <th class="db-table-head-th">{{ __('Delivery Boys') }}</th>
                            <th class="db-table-head-th">{{ __('Status') }}</th>
                            <th class="db-table-head-th">{{ __('Created') }}</th>
                            <th class="db-table-head-th">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection


@push('js')
    <script src="{{ asset('backend/lib/datatable/js/dataTables.js') }}"></script>
    <script src="{{ asset('backend/lib/datatable/js/dataTables.tailwindcss.js') }}"></script>
    <script src="{{ asset('backend/lib/datatable/js/tailwindcss.js') }}"></script>
    <script src="{{ asset('js/zone/index.js') }}"></script>
@endpush