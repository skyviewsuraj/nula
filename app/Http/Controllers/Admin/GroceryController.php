<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GroceryStatus;
use App\Models\Grocery;
use Illuminate\Http\Request;

class GroceryController extends BaseShopController
{
    protected string $modelClass       = Grocery::class;
    protected string $statusClass      = GroceryStatus::class;
    // protected string $permission       = 'manage-grocery';
    protected string $permission       = 'groceries';
    protected string $routePrefix      = 'admin.groceries';
    protected string $viewPrefix       = 'admin.grocery';
    protected string $mediaCollection  = 'grocery';
    protected string $logoCollection   = 'grocery_logo';
    protected string $businessCategory = 'Grocery';
    protected string $scopeMethod      = 'groceryowner';
    protected string $siteTitle        = 'Grocery';

    protected function fillModel($grocery, Request $request): Grocery
    {
        $grocery->name            = $request->name;
        $grocery->description     = $request->description;
        $grocery->lat             = $request->lat;
        $grocery->long            = $request->long;
        $grocery->opening_time    = $request->opening_time ? date('H:i:s', strtotime($request->opening_time)) : null;
        $grocery->closing_time    = $request->closing_time ? date('H:i:s', strtotime($request->closing_time)) : null;
        $grocery->address         = $request->groceryaddress;
        $grocery->current_status  = $request->current_status;
        $grocery->delivery_status = $request->delivery_status;
        $grocery->pickup_status   = $request->pickup_status;

        return $grocery;
    }

    protected function getAdminRequest(): string
    {
        return \App\Http\Requests\GroceryRequest::class;
    }

    protected function getOwnerRequest(): string
    {
        return \App\Http\Requests\GroceryStoreRequest::class;
    }
}