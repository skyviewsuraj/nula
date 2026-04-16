<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NewDashboardController extends Controller
{
    public function index()
    {
        return view('admin.new-dashboard.index');
    }
}
