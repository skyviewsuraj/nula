<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FloristStatus;
use App\Models\Florist;
use Illuminate\Http\Request;

class FloristController extends BaseShopController
{
    protected string $modelClass       = Florist::class;
    protected string $statusClass      = FloristStatus::class;
    // protected string $permission       = 'manage-florist';
    protected string $permission       = 'florists';
    protected string $routePrefix      = 'admin.florists';
    protected string $viewPrefix       = 'admin.florist';
    protected string $mediaCollection  = 'florist';
    protected string $logoCollection   = 'florist_logo';
    protected string $businessCategory = 'Florist';
    protected string $scopeMethod      = 'floristowner';
    protected string $siteTitle        = 'Florist';

    protected function fillModel($florist, Request $request): Florist
    {
        $florist->name            = $request->name;
        $florist->description     = $request->description;
        $florist->lat             = $request->lat;
        $florist->long            = $request->long;
        $florist->opening_time    = $request->opening_time ? date('H:i:s', strtotime($request->opening_time)) : null;
        $florist->closing_time    = $request->closing_time ? date('H:i:s', strtotime($request->closing_time)) : null;
        $florist->address         = $request->floristaddress;
        $florist->current_status  = $request->current_status;
        $florist->delivery_status = $request->delivery_status;
        $florist->pickup_status   = $request->pickup_status;

        return $florist;
    }

    protected function getAdminRequest(): string
    {
        return \App\Http\Requests\FloristRequest::class;
    }

    protected function getOwnerRequest(): string
    {
        return \App\Http\Requests\FloristStoreRequest::class;
    }
}