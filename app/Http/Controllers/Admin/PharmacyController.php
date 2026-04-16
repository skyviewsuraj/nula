<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PharmacyStatus;
use App\Models\Pharmacy;
use Illuminate\Http\Request;

class PharmacyController extends BaseShopController
{
    protected string $modelClass       = Pharmacy::class;
    protected string $statusClass      = PharmacyStatus::class;
    // protected string $permission       = 'manage-pharmacy';
    protected string $permission       = 'pharmacies';
    protected string $routePrefix      = 'admin.pharmacies';
    protected string $viewPrefix       = 'admin.pharmacy';
    protected string $mediaCollection  = 'pharmacy';
    protected string $logoCollection   = 'pharmacy_logo';
    protected string $businessCategory = 'Pharmacy';
    protected string $scopeMethod      = 'pharmacyowner';
    protected string $siteTitle        = 'Pharmacy';

    protected function fillModel($pharmacy, Request $request): Pharmacy
    {
        $pharmacy->name            = $request->name;
        $pharmacy->description     = $request->description;
        $pharmacy->lat             = $request->lat;
        $pharmacy->long            = $request->long;
        $pharmacy->opening_time    = $request->opening_time ? date('H:i:s', strtotime($request->opening_time)) : null;
        $pharmacy->closing_time    = $request->closing_time ? date('H:i:s', strtotime($request->closing_time)) : null;
        $pharmacy->address         = $request->pharmacyaddress;
        $pharmacy->current_status  = $request->current_status;
        $pharmacy->delivery_status = $request->delivery_status;
        $pharmacy->pickup_status   = $request->pickup_status;

        return $pharmacy;
    }

    protected function getAdminRequest(): string
    {
        return \App\Http\Requests\PharmacyRequest::class;
    }

    protected function getOwnerRequest(): string
    {
        return \App\Http\Requests\PharmacyStoreRequest::class;
    }
}